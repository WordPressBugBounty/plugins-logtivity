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

abstract class Logtivity_Abstract_Logger
{
    public const LAST_LOGGED_KEY     = 'logtivity_last_logged';
    public const LAST_LOGGED_SECONDS = 5;

    /**
     * Option names and array keys matching this pattern have their values
     * hidden. A changed value is still reported as changed.
     *
     * @var string
     */
    // phpcs:ignore Generic.Files.LineLength.TooLong
    protected const SENSITIVE_PATTERN = '/pass|pwd|secret|token|salt|credential|(^|[_-])key($|[_-])|(api|auth|license|private|access)_?key/i';

    public function __construct()
    {
        $this->registerHooks();
    }

    /**
     * @return void
     */
    abstract protected function registerHooks(): void;

    /**
     * @param string|int $id
     * @param ?string    $metaType
     *
     * @return bool
     */
    protected function recentlyLogged($id, ?string $metaType = null): bool
    {
        if ($metaType) {
            /* Use a metadata table */
            $lastLogged     = (int)get_metadata($metaType, $id, static::LAST_LOGGED_KEY, true);
            $loggedRecently = (time() - $lastLogged) < static::LAST_LOGGED_SECONDS;
        } else {
            /* Metadata not available, use transients */
            $key = $this->getLastLoggedKey($id);

            $loggedRecently = (bool)get_transient($key);
        }

        return $loggedRecently;
    }

    /**
     * @param string|int $id
     * @param ?string    $metaType
     *
     * @return void
     */
    protected function setRecentlyLogged($id, ?string $metaType = null): void
    {
        if ($metaType) {
            /* Use a metadata table */
            update_metadata($metaType, $id, static::LAST_LOGGED_KEY, time());
        } else {
            /* Metadata not available, using transients */
            $key = $this->getLastLoggedKey($id);

            $className = explode('\\', static::class);

            set_transient($key, $id . ': ' . array_pop($className), static::LAST_LOGGED_SECONDS);
        }
    }

    /**
     * @param string $id
     *
     * @return string
     */
    protected function getLastLoggedKey(string $id): string
    {
        $key = join(
            ':',
            [
                static::class,
                $id,
            ]
        );

        return static::LAST_LOGGED_KEY . '_' . md5($key);
    }

    /**
     * All metadata for an object, keyed by raw meta key. get_metadata() returns
     * every key as a list of its serialized rows. Each row is unserialized, and a
     * key with only one row (the usual case) is reduced to that one value.
     *
     * @param string $metaType
     * @param int    $parentId
     *
     * @return array
     */
    protected function getMetadata(string $metaType, int $parentId): array
    {
        return array_map(
            function ($rows) {
                $rows = array_map('maybe_unserialize', (array)$rows);

                return count($rows) == 1 ? reset($rows) : $rows;
            },
            get_metadata($metaType, $parentId) ?: []
        );
    }

    /**
     * Remove fields that should never be logged. Keys and values are returned
     * unchanged so they can still be compared; Logtivity_Logger converts them
     * for display.
     *
     * @param array $fields
     * @param array $ignoredKeys
     *
     * @return array
     */
    protected function sanitizeDataFields(array $fields, array $ignoredKeys = []): array
    {
        return array_diff_key($fields, array_flip($ignoredKeys));
    }

    /**
     * Compare two sets of values, hiding sensitive values first
     *
     * @param array $oldValues
     * @param array $newValues
     *
     * @return array[]
     */
    protected function getChanges(array $oldValues, array $newValues): array
    {
        [$oldValues, $newValues] = $this->redactPair(
            logtivity_normalize_value($oldValues),
            logtivity_normalize_value($newValues)
        );

        return logtivity_diff($oldValues, $newValues);
    }

    /**
     * Replace sensitive values in a before/after pair of normalized values. A
     * sensitive value that changed is replaced with distinct markers on each
     * side so the change is still reported; one that didn't change gets the
     * same marker on both sides so it drops out of the diff.
     *
     * @param mixed $oldValue
     * @param mixed $newValue
     *
     * @return array
     */
    protected function redactPair($oldValue, $newValue): array
    {
        if (is_array($oldValue) == false || is_array($newValue) == false) {
            return [$this->redactValue($oldValue), $this->redactValue($newValue)];
        }

        foreach (array_keys($oldValue + $newValue) as $key) {
            $hasOld = array_key_exists($key, $oldValue);
            $hasNew = array_key_exists($key, $newValue);

            if ($hasOld && $hasNew) {
                if ($this->isSensitive($key)) {
                    $changed        = $oldValue[$key] !== $newValue[$key];
                    $oldValue[$key] = '[Hidden]';
                    $newValue[$key] = $changed ? '[Hidden - Changed]' : '[Hidden]';
                } else {
                    [$oldValue[$key], $newValue[$key]] = $this->redactPair($oldValue[$key], $newValue[$key]);
                }
            } elseif ($hasOld) {
                $oldValue[$key] = $this->isSensitive($key) ? '[Hidden]' : $this->redactValue($oldValue[$key]);
            } else {
                $newValue[$key] = $this->isSensitive($key) ? '[Hidden]' : $this->redactValue($newValue[$key]);
            }
        }

        return [$oldValue, $newValue];
    }

    /**
     * @param mixed $value Normalized value
     *
     * @return mixed
     */
    protected function redactValue($value)
    {
        if (is_array($value)) {
            foreach ($value as $key => $item) {
                $value[$key] = $this->isSensitive($key) ? '[Hidden]' : $this->redactValue($item);
            }
        }

        return $value;
    }

    /**
     * @param int|string $key
     *
     * @return bool
     */
    protected function isSensitive($key): bool
    {
        return is_string($key) && preg_match(static::SENSITIVE_PATTERN, $key);
    }
}
