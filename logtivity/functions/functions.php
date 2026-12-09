<?php

/**
 * @package   Logtivity
 * @author    PublishPress <help@publishpress.com>
 * @copyright 2024-2026 PublishPress. All rights reserved
 * @license   https://www.gnu.org/licenses/gpl.html GNU/GPL
 *
 * This file is part of PublishPress Activity.
 *
 * PublishPress Activity is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 2 of the License, or
 * (at your option) any later version.
 *
 * PublishPress Activity is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with PublishPress Activity.  If not, see <https://www.gnu.org/licenses/>.
 */

if (function_exists('logtivity_dd') == false) {
    // Levels of arrays and objects logtivity_normalize_value() walks into
    define('LOGTIVITY_NORMALIZE_MAX_DEPTH', 32);

    /**
     *
     * Dump and Die variable or whatever
     *
     * @param $dump
     *
     */
    function logtivity_dd($dump)
    {
        if (!defined('WP_DEBUG') || !WP_DEBUG) {
            return;
        }

        echo '<pre>';
        echo esc_html(wp_json_encode($dump, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        echo '</pre>';
        wp_die();
    }

    /**
     * Global function for easy use in themes/plugins for logging custom actions
     *
     * @param ?string $action
     * @param ?string $meta
     * @param ?string $user_id
     *
     * @return ?mixed
     * @deprecated v3.1.8 - use Logtivity::log() instead
     */
    function logtivity_log(?string $action = null, ?string $meta = null, ?string $user_id = null): void
    {
        Logtivity::log($action, $meta, $user_id)->send();
    }

    /**
     * Load a view and pass variables into it
     *
     * To output a view you would want to echo it
     *
     * @param string $fileName excluding file extension
     * @param array  $vars
     *
     * @return string
     */
    function logtivity_view(string $fileName, array $vars = []): string
    {
        $options     = $vars['options'] ?? [];
        $log         = $vars['log'] ?? null;
        $logs        = $vars['logs'] ?? [];
        $message     = $vars['message'] ?? null;
        $meta        = $vars['meta'] ?? null;
        $hasNextPage = $vars['hasNextPage'] ?? null;
        $display     = $vars['display'] ?? false;
        $logo        = $vars['logo'] ?? true;
        unset($vars);

        ob_start();

        include(__DIR__ . '/../views/' . str_replace('.', '/', $fileName) . '.php');

        return ob_get_clean();
    }

    /**
     * @param ?int $postId
     *
     * @return string
     */
    function logtivity_get_the_title(?int $postId): string
    {
        $wpTexturize = remove_filter('the_title', 'wptexturize');

        $title = get_the_title($postId);

        if ($wpTexturize) {
            add_filter('the_title', 'wptexturize');
        }

        return $title;
    }

    /**
     * @return string
     */
    function logtivity_get_api_url(): string
    {
        if (defined('LOGTIVITY_API_URL')) {
            $customUrl = rtrim(sanitize_url(LOGTIVITY_API_URL), '/');
        }

        return $customUrl ?? logtivity_get_production_api_url();
    }

    /**
     * @return string
     */
    function logtivity_get_production_api_url(): string
    {
        return 'https://api.publishpress.com';
    }

    /**
     * @return string
     */
    function logtivity_get_app_url(): string
    {
        if (defined('LOGTIVITY_APP_URL')) {
            $customUrl = rtrim(sanitize_url(LOGTIVITY_APP_URL), '/');
        }

        return $customUrl ?? logtivity_get_production_app_url();
    }

    /**
     * @return string
     */
    function logtivity_get_production_app_url(): string
    {
        return 'https://app.publishpress.com';
    }

    /**
     * @return bool
     */
    function logtivity_is_production(): bool
    {
        return logtivity_get_app_url() === logtivity_get_production_app_url()
            && logtivity_get_api_url() === logtivity_get_production_api_url();
    }

    /**
     * True when exactly one of the app/api URLs has been overridden away from
     * production. This is a configuration error: the two endpoints must belong
     * to the same environment.
     *
     * @return bool
     */
    function logtivity_url_environment_mismatch(): bool
    {
        $appIsProduction = logtivity_get_app_url() === logtivity_get_production_app_url();
        $apiIsProduction = logtivity_get_api_url() === logtivity_get_production_api_url();

        return $appIsProduction !== $apiIsProduction;
    }

    /**
     * @return bool
     */
    function logtivity_has_site_url_changed(): bool
    {
        $hash = (new Logtivity_Options())->urlHash();

        return $hash != md5(home_url());
    }


    /**
     * @param array $array
     *
     * @return bool
     */
    function logtivity_is_associative(array $array): bool
    {
        foreach ($array as $key => $value) {
            if (is_string($key)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get all known capabilities
     *
     * @return array
     */
    function logtivity_get_capabilities(): array
    {
        $capabilities = [];
        $roles        = wp_roles();
        if ($roles) {
            foreach ($roles->roles as $role) {
                $capabilities = array_merge($capabilities, $role['capabilities']);
            }
        }

        return $capabilities;
    }

    /**
     * @param string $label
     *
     * @return string
     */
    function logtivity_logger_label(string $label): string
    {
        global $wpdb;

        return ucwords(
            str_replace(
                ['_', '-'],
                ' ',
                str_replace($wpdb->get_blog_prefix(), '', $label)
            )
        );
    }

    /**
     * @param mixed $value
     *
     * @return string
     */
    function logtivity_logger_value($value): string
    {
        $value = is_string($value) ? maybe_unserialize($value) : $value;

        return logtivity_format_value($value);
    }

    /**
     * Display form of a value that has already been unserialized
     *
     * @param mixed $value
     *
     * @return string
     */
    function logtivity_format_value($value): string
    {
        switch (gettype($value)) {
            case 'NULL':
                return 'NULL';

            case 'object':
                $value = get_object_vars($value);
            // fall through to array type
            case 'array':
                return wp_json_encode($value, JSON_UNESCAPED_SLASHES) ?: '';

            case 'boolean':
                return $value ? 'True' : 'False';

            default:
                $value = (string)$value;

                return $value === '' ? '[Empty]' : $value;
        }
    }

    /**
     * Reduce a value to a canonical form so two values can be compared with ===.
     *
     * A top-level serialized string is unserialized (nested strings are left
     * alone), objects become arrays, associative arrays are sorted by key so
     * key order doesn't count as a change, and numbers become strings so an int
     * read from memory matches the same number read back from the database.
     * Null and booleans are kept as they are.
     *
     * Values can hold themselves: unserialize() rebuilds an object that points
     * back to its parent, and an array can hold a reference to itself. An
     * object met again inside itself becomes '[Circular Reference]', and
     * anything nested deeper than LOGTIVITY_NORMALIZE_MAX_DEPTH levels becomes
     * '[Nested Too Deeply]', so the walk always ends.
     *
     * @param mixed $value
     * @param bool  $unserialize
     *
     * @return mixed
     */
    function logtivity_normalize_value($value, bool $unserialize = true)
    {
        if ($unserialize && is_string($value)) {
            $value = maybe_unserialize($value);
        }

        return logtivity_normalize_nested($value, 0, []);
    }

    /**
     * The recursive part of logtivity_normalize_value()
     *
     * @param mixed  $value
     * @param int    $depth     Levels above this value
     * @param bool[] $ancestors The objects this value is inside, keyed by spl_object_id()
     *
     * @return mixed
     */
    function logtivity_normalize_nested($value, int $depth, array $ancestors)
    {
        if (is_object($value)) {
            $id = spl_object_id($value);
            if (isset($ancestors[$id])) {
                return '[Circular Reference]';
            }

            $ancestors[$id] = true;
            $value          = get_object_vars($value);
        }

        if (is_array($value)) {
            if ($depth >= LOGTIVITY_NORMALIZE_MAX_DEPTH) {
                return '[Nested Too Deeply]';
            }

            // A new array, because writing to an element that is a reference
            // would change the caller's value
            $normalized = [];
            foreach ($value as $key => $item) {
                $normalized[$key] = logtivity_normalize_nested($item, $depth + 1, $ancestors);
            }

            if (logtivity_is_list($normalized) == false) {
                ksort($normalized, SORT_STRING);
            }

            return $normalized;
        }

        if (is_int($value) || is_float($value)) {
            return (string)$value;
        }

        return $value;
    }

    /**
     * True for an array with sequential keys starting at 0
     *
     * @param array $array
     *
     * @return bool
     */
    function logtivity_is_list(array $array): bool
    {
        return $array === [] || array_keys($array) === range(0, count($array) - 1);
    }

    /**
     * Compare two sets of values and return only what changed.
     *
     * Keys are compared as given, so the caller should not convert them to
     * display labels first. Where both sides of a key are associative arrays,
     * the arrays are compared key by key (up to $maxDepth levels) and only the
     * changed entries are returned, with their path joined by ' > '. Lists are
     * compared as a whole, because an insert shifts every index after it.
     * logtivity_format_change() shortens long values for display.
     *
     * Each change is an array with 'old' and/or 'new'. A key that was added has
     * no 'old' entry and a key that was removed has no 'new' entry, so that an
     * added or removed key can be told apart from one whose value is null.
     *
     * @param array  $oldValues
     * @param array  $newValues
     * @param int    $maxDepth
     * @param string $path
     *
     * @return array[]
     */
    function logtivity_diff(array $oldValues, array $newValues, int $maxDepth = 4, string $path = ''): array
    {
        $changes = [];

        $keys = array_unique(array_merge(array_keys($oldValues), array_keys($newValues)));
        foreach ($keys as $key) {
            $label  = $path === '' ? (string)$key : $path . ' > ' . $key;
            $hasOld = array_key_exists($key, $oldValues);
            $hasNew = array_key_exists($key, $newValues);

            $old = $hasOld ? logtivity_normalize_value($oldValues[$key], $path === '') : null;
            $new = $hasNew ? logtivity_normalize_value($newValues[$key], $path === '') : null;

            if ($hasOld == false) {
                $changes[$label] = ['new' => $new];
            } elseif ($hasNew == false) {
                $changes[$label] = ['old' => $old];
            } elseif ($old === $new) {
                continue;
            } elseif (
                $maxDepth > 1
                && is_array($old)
                && is_array($new)
                && logtivity_is_list($old) == false
                && logtivity_is_list($new) == false
            ) {
                // Nested labels are unique paths. Don't use array_merge(), which renumbers numeric keys
                $changes += logtivity_diff($old, $new, $maxDepth - 1, $label);
            } else {
                $changes[$label] = ['old' => $old, 'new' => $new];
            }
        }

        return $changes;
    }

    /**
     * Display form of a single change returned by logtivity_diff(). Each side
     * is shortened to about $maxLength characters.
     *
     * @param array $change
     * @param int   $maxLength
     *
     * @return string
     */
    function logtivity_format_change(array $change, int $maxLength = 250): string
    {
        [$old, $new] = logtivity_truncate_change(
            array_key_exists('old', $change) ? logtivity_format_value($change['old']) : '[None]',
            array_key_exists('new', $change) ? logtivity_format_value($change['new']) : '[None]',
            $maxLength
        );

        return sprintf('%s => %s', $old, $new);
    }

    /**
     * Shorten the old and new display values of a change so that the place
     * where they first differ stays in view. When that place is far into the
     * values, both are cut at the same point near it, so they still line up,
     * and the cut is marked with '…'. Anything still longer than $maxLength
     * after that is cut at the end.
     *
     * @param string $old
     * @param string $new
     * @param int    $maxLength
     * @param int    $context Characters kept before the first difference
     *
     * @return string[]
     */
    function logtivity_truncate_change(string $old, string $new, int $maxLength, int $context = 40): array
    {
        if (mb_strlen($old) <= $maxLength && mb_strlen($new) <= $maxLength) {
            return [$old, $new];
        }

        // Length in bytes of the start the two values share, backed up to a whole character
        $prefixBytes = strspn($old ^ $new, "\0");
        while ($prefixBytes > 0 && isset($old[$prefixBytes]) && (ord($old[$prefixBytes]) & 0xC0) == 0x80) {
            $prefixBytes--;
        }

        $start = max(0, mb_strlen(substr($old, 0, $prefixBytes)) - $context);

        $truncate = function (string $value) use ($start, $maxLength): string {
            if ($start > 0) {
                $value = '…' . mb_substr($value, $start);
            }

            return mb_strlen($value) > $maxLength
                ? mb_substr($value, 0, $maxLength) . '…'
                : $value;
        };

        return [$truncate($old), $truncate($new)];
    }

    /**
     * @param string $time
     *
     * @return string
     */
    function logtivity_datetime(string $time): string
    {
        $format = get_option('date_format') . ' ' . get_option('time_format');

        return get_date_from_gmt($time, $format);
    }
}
