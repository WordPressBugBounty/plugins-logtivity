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

// phpcs:disable PSR1.Classes.ClassDeclaration.MissingNamespace
// phpcs:disable Squiz.Classes.ValidClassName.NotCamelCaps

class Logtivity_Logger extends Logtivity_Api
{
    use Logtivity_User_Logger_Trait;

    /**
     * Can this instance log something
     *
     * @var bool
     */
    public bool $active = true;

    /**
     * @var ?string
     */
    public ?string $action = null;

    /**
     * @var ?string
     */
    public ?string $context = null;

    /**
     * @var ?string
     */
    public ?string $post_type = null;

    /**
     * @var ?int
     */
    public ?int $post_id = null;

    /**
     * @var array
     */
    public array $meta = [];

    /**
     * @var array
     */
    public array $userMeta = [];

    /**
     * @var bool
     */
    protected bool $includeInventory = false;

    /**
     * @param ?int $userId
     */
    public function __construct(?int $userId = null)
    {
        $this->setUser($userId);

        parent::__construct();
    }

    /**
     * Way into class.
     *
     * @param ?string        $action
     * @param ?array|array[] $meta
     * @param ?int           $userId
     *
     * @return Logtivity_Logger
     */
    public static function log(?string $action = null, ?array $meta = null, ?int $userId = null): Logtivity_Logger
    {
        $logtivityLogger = new Logtivity_Logger($userId);

        if ($action) {
            $logtivityLogger->setAction($action);
        }

        if ($meta) {
            // Convert legacy form to current
            // @deprecated v3.1.8
            $key   = $meta['key'] ?? null;
            $value = $meta['value'] ?? null;
            if ($key && $value) {
                $meta = [$key => $value];
            }

            if (logtivity_is_associative($meta)) {
                // Associative array of keys and values
                foreach ($meta as $key => $value) {
                    $logtivityLogger->addMeta($key, $value);
                }
            }
        }

        return $logtivityLogger;
    }

    /**
     * @param string $action
     *
     * @return $this
     */
    public function setAction(string $action): self
    {
        $this->action = ucfirst(str_replace(['-', '_'], ' ', strtolower(trim($action))));

        return $this;
    }

    /**
     * @param ?string $context
     *
     * @return $this
     */
    public function setContext(?string $context): self
    {
        $this->context = $context;

        return $this;
    }

    /**
     * @param ?string $postType
     *
     * @return $this
     */
    public function setPostType(?string $postType): self
    {
        $this->post_type = $postType;

        return $this;
    }

    /**
     * @param int $postId
     *
     * @return $this
     */
    public function setPostId(int $postId): self
    {
        $this->post_id = $postId;

        return $this;
    }

    /**
     * @param string $key
     * @param mixed  $value
     *
     * @return $this
     */
    public function addMeta(string $key, $value): self
    {
        $this->meta[] = [
            'key'   => logtivity_logger_label($key),
            'value' => logtivity_logger_value($value),
        ];

        return $this;
    }

    /**
     * @param array  $values
     * @param string $key (optional)
     *
     * @return $this
     */
    public function addMetaArray(array $values, string $key = ''): self
    {
        if ($key) {
            $title   = str_pad(' ' . $key . ' ', strlen($key) + 8, '*', STR_PAD_BOTH);
            $comment = str_pad(' ' . count($values) . ' ', strlen($key) + 8, '*', STR_PAD_BOTH);
            $this->addMeta($title, $comment);
        }

        foreach ($values as $key => $value) {
            $this->addMeta($key, $value);
        }

        return $this;
    }

    /**
     * Add a meta entry for each value that differs between the two arrays.
     * Pass raw keys and values, not display labels.
     *
     * @param array $oldValues
     * @param array $newValues
     *
     * @return $this
     */
    public function addMetaChanges(array $oldValues, array $newValues): self
    {
        return $this->addChanges(logtivity_diff($oldValues, $newValues));
    }

    /**
     * Add a meta entry for each change returned by logtivity_diff(). Use this
     * instead of addMetaChanges() when the caller already has the diff, e.g.
     * because it decides whether to log based on whether anything changed.
     *
     * @param array[]  $changes
     * @param string[] $fullKeys Keys whose values are never shortened
     *
     * @return $this
     */
    public function addChanges(array $changes, array $fullKeys = []): self
    {
        foreach ($changes as $key => $change) {
            // Already formatted, so bypass addMeta()'s value conversion
            $this->meta[] = [
                'key'   => logtivity_logger_label((string)$key),
                'value' => in_array((string)$key, $fullKeys, true)
                    ? logtivity_format_change($change, PHP_INT_MAX)
                    : logtivity_format_change($change),
            ];
        }

        return $this;
    }

    /**
     * Add the meta if the first condition is true
     *
     * @param mixed  $condition
     * @param string $key
     * @param mixed  $value
     *
     * @return $this
     */
    public function addMetaIf($condition, string $key, $value): self
    {
        if ($condition) {
            $this->addMeta($key, $value);
        }

        return $this;
    }

    /**
     * Add to an array of user meta you would like to pass to this log.
     *
     * @param string $key
     * @param mixed  $value
     *
     * @return $this
     */
    public function addUserMeta(string $key, $value): self
    {
        $this->userMeta[$key] = $value;

        return $this;
    }

    /**
     * @return $this
     */
    public function addTrace(): self
    {
        $stack = (new Exception())->getTrace();
        array_shift($stack);
        $stack = array_slice($stack, 0, 12);

        $this->addMeta('Stack Trace', '**********');

        foreach ($stack as $index => $stackItem) {
            $file = str_replace(ABSPATH, '', $stackItem['file'] ?? 'NULL');
            $line = $stackItem['line'] ?? 'NULL';
            $this->addMeta($index, sprintf('%s: %s', $line, $file));
        }

        return $this;
    }

    /**
     * Send the current plugin/theme inventory with this log so the API's stored
     * copy stays in step with the change being logged. Captured at send time.
     *
     * @return $this
     */
    public function addInventory(): self
    {
        $this->includeInventory = true;

        return $this;
    }

    /**
     * @return $this
     */
    public function stop(): self
    {
        $this->active = false;

        return $this;
    }

    /**
     * Send the logged data to PublishPress Activity
     *
     * @return void
     */
    public function send(): ?array
    {
        $this->maybeAddProfileLink();

        do_action('wp_logtivity_instance', $this);

        return $this->active
            ? $this->makeRequest('/logs/store', $this->getData())
            : null;
    }

    /**
     * @return array
     */
    protected function getData(): array
    {
        $data = [
            'action'     => $this->action,
            'context'    => $this->context,
            'post_type'  => $this->post_type,
            'post_id'    => $this->post_id,
            'meta'       => $this->getMeta(),
            'user_id'    => $this->getUserID(),
            'username'   => $this->maybeGetUsersUsername(),
            'user_meta'  => $this->getUserMeta(),
            'ip_address' => $this->maybeGetUsersIp(),
        ];

        if ($this->includeInventory) {
            $data = array_merge($data, (new Logtivity_Site_Inventory())->get());
        }

        return $data;
    }

    /**
     * Build the user meta array
     *
     * @return array
     */
    public function getUserMeta(): array
    {
        return (array)apply_filters('wp_logtivity_get_user_meta', $this->userMeta);
    }

    /**
     * Build the meta array
     *
     * @return array
     */
    public function getMeta(): array
    {
        return (array)apply_filters('wp_logtivity_get_meta', $this->meta);
    }

    /**
     * @return $this
     */
    protected function maybeAddProfileLink(): self
    {
        if (
            $this->options->shouldStoreProfileLink()
            && $this->user->isLoggedIn()
        ) {
            $profileLink = $this->user->profileLink();
            if ($profileLink) {
                $this->addUserMeta('Profile Link', $profileLink);
            }
        }

        return $this;
    }
}
