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

class Logtivity_User extends Logtivity_Abstract_Logger
{
    /**
     * User meta keys matching this pattern, or the SENSITIVE_PATTERN that every
     * logger uses, are never sent to the API in full, nor are array keys inside
     * a meta value that match. A change to one is still reported — only the
     * value is hidden — so e.g. a 2FA reset, a new application password, or a
     * fresh session stays visible in the audit trail without exposing the
     * credential itself.
     *
     * @var string
     */
    protected const SENSITIVE_META_PATTERN = '/totp|backup_code|jetpack_json_api|webauthn/i';

    /**
     * User meta keys left out of User Updated. WooCommerce sets last_update to
     * the time of every profile save, so it would make a log of a save that
     * changed nothing else.
     *
     * @var string[]
     */
    protected const IGNORED_META_KEYS = ['last_update'];

    /**
     * @var array
     */
    protected array $meta = [];

    /**
     * Each deleted user's meta, taken before WordPress deletes it, by ID
     *
     * @var array[]
     */
    protected array $deletedMeta = [];

    /**
     * True while WordPress inserts a new user, whose first role User Created reports
     *
     * @var bool
     */
    protected bool $inserting = false;

    /**
     * Each user's roles before the first write to their capabilities that has
     * not been logged yet, by ID
     *
     * @var string[][]
     */
    protected array $rolesBefore = [];

    /**
     * True while the REST API saves a user. It saves the user with no role, and
     * adds the roles it was sent only after that.
     *
     * @var bool
     */
    protected bool $restSaving = false;

    /**
     * Users the REST API created, whose User Created waits for their roles, by ID
     *
     * @var bool[]
     */
    protected array $restCreated = [];

    /**
     * Users the REST API updated, whose User Updated waits for the rest of the
     * request, with the user as it was before the save, by ID
     *
     * @var WP_User[]
     */
    protected array $restUpdated = [];

    /**
     * @inheritDoc
     */
    protected function registerHooks(): void
    {
        add_action('wp_login', [$this, 'wp_login'], 10, 2);
        add_action('wp_logout', [$this, 'wp_logout'], 10, 1);
        add_filter('wp_pre_insert_user_data', [$this, 'userInsertStarting'], 10, 3);
        add_action('user_register', [$this, 'user_register'], 10, 2);
        add_action('delete_user', [$this, 'userDeleting'], 10, 1);
        add_action('wpmu_delete_user', [$this, 'userDeleting'], 10, 1);
        add_action('deleted_user', [$this, 'deleted_user'], 10, 3);

        add_action('personal_options_update', [$this, 'saveOriginalMetadata'], 10, 1);  // Profile page
        add_action('edit_user_profile_update', [$this, 'saveOriginalMetadata'], 10, 1); // Editing other user
        add_action('add_user_meta', [$this, 'userMetaAdding'], 10, 2);
        add_action('update_user_meta', [$this, 'saveOriginalUser'], 10, 3);
        add_action('profile_update', [$this, 'profile_update'], 10, 3);
        add_action('retrieve_password', [$this, 'retrieve_password'], 10, 1);
        add_action('wp_set_password', [$this, 'wp_set_password'], 10, 3);

        // Every role change: the profile screen, the bulk action on All Users, REST, WP-CLI
        // and other plugins. WP_User::set_role() fires all three.
        add_action('set_user_role', [$this, 'userRoleChanged'], 10, 1);
        add_action('add_user_role', [$this, 'userRoleChanged'], 10, 1);
        add_action('remove_user_role', [$this, 'userRoleChanged'], 10, 1);

        add_filter('rest_pre_insert_user', [$this, 'restUserSaving'], 10, 1);
        add_action('rest_after_insert_user', [$this, 'restUserSaved'], 10, 1);

        add_action('shutdown', [$this, 'sendPending']);
    }

    /**
     * @param string  $username
     * @param WP_User $user
     *
     * @return void
     */
    public function wp_login($username, $user): void
    {
        $log = Logtivity::log()->setUser($user);

        $log->setAction('User Logged In')
            ->setContext($log->user->userLogin())
            ->addMeta('Role', $log->user->getRole())
            ->send();
    }

    /**
     * @param int $userId
     *
     * @return void
     */
    public function wp_logout($userId): void
    {
        if ($userId) {
            $logger = Logtivity::log()->setUser($userId);

            $logger
                ->setAction('User Logged Out')
                ->setContext($logger->user->userLogin())
                ->addMeta('Role', $logger->user->getRole())
                ->send();
        }
    }

    /**
     * @param int $userId
     *
     * @return void
     */
    public function user_register($userId): void
    {
        $userId = (int)$userId;

        $this->inserting = false;

        // The first role is part of the new user
        unset($this->rolesBefore[$userId]);

        if ($this->restSaving) {
            // Sent once the REST API has added the roles
            $this->restCreated[$userId] = true;
            return;
        }

        $this->sendUserCreated($userId);
    }

    /**
     * @param int $userId
     *
     * @return void
     */
    protected function sendUserCreated(int $userId): void
    {
        $user = new Logtivity_WP_User($userId);
        $meta = $this->getMetadata('user', $userId);

        // Self-registration has no logged-in actor, so the registering user is the actor.
        $actorId = is_user_logged_in() ? null : $userId;

        $roles = $user->getRoles();

        Logtivity::log('User Created', null, $actorId)
            ->setContext($user->userLogin())
            ->addMeta('Role', $roles ? implode(', ', $roles) : '[None]')
            ->addMetaArray($this->sanitizeDataFields($user->to_array()))
            ->addMetaArray($this->sanitizeDataFields($this->redactSensitiveMeta($meta)))
            ->send();
    }

    /**
     * Keep the user's meta, which WordPress deletes before it fires deleted_user
     *
     * @param int $userId
     *
     * @return void
     */
    public function userDeleting($userId): void
    {
        $userId = (int)$userId;

        $this->deletedMeta[$userId] = $this->getMetadata('user', $userId);
    }

    /**
     * @param int     $userId
     * @param ?int    $reassign
     * @param WP_User $user
     *
     * @return void
     */
    public function deleted_user($userId, $reassign, $user): void
    {
        $userId       = (int)$userId;
        $user         = new Logtivity_WP_User($user);
        $assignToUser = $reassign ? get_user($reassign) : null;
        $meta         = $this->deletedMeta[$userId] ?? $this->getMetadata('user', $userId);
        $roles        = $user->getRoles();

        unset($this->deletedMeta[$userId]);

        Logtivity::log('User Deleted')
            ->setContext($user->userLogin())
            ->addMeta('Role', $roles ? implode(', ', $roles) : '[None]')
            ->addMetaIf($assignToUser, 'Reassign Content To', $assignToUser ? $assignToUser->user_login : null)
            ->addMetaArray($this->sanitizeDataFields($user->to_array()))
            ->addMetaArray($this->sanitizeDataFields($this->redactSensitiveMeta($meta)))
            ->send();
    }

    /**
     * @param int     $userId
     * @param WP_User $oldUser
     *
     * @return void
     */
    public function profile_update($userId, $oldUser): void
    {
        $userId = (int)$userId;

        if ($this->restSaving) {
            // Sent once the REST API has added the roles and saved the rest of the request
            $this->restUpdated[$userId] = $this->restUpdated[$userId] ?? $oldUser;
            return;
        }

        $user = new Logtivity_Wp_User($userId);

        $oldUserdata = $oldUser->to_array();
        $userdata    = $user->to_array();

        // Without a copy taken before the save, every key would look new
        $hasOldMeta = array_key_exists($userId, $this->meta);
        $oldMeta    = $this->meta[$userId] ?? [];
        $meta       = $this->getMetadata('user', $userId);

        // The next save of this user takes a new copy
        unset($this->meta[$userId]);

        $activationKey  = $userdata['user_activation_key'];
        $passwordChange = $oldUserdata['user_pass'] !== $userdata['user_pass'];

        foreach (static::IGNORED_META_KEYS as $key) {
            unset($oldMeta[$key], $meta[$key]);
        }

        if ($this->hasPendingRoleChange($userId)) {
            // Role Changed will report these
            foreach ($this->getRoleMetaKeys() as $key) {
                unset($oldMeta[$key], $meta[$key]);
            }
        }

        [$safeOldMeta, $safeMeta] = $this->redactSensitiveMetaChanges($oldMeta, $meta);

        $dataChanges = logtivity_diff($this->sanitizeDataFields($oldUserdata), $this->sanitizeDataFields($userdata));
        $metaChanges = $hasOldMeta ? logtivity_diff($safeOldMeta, $safeMeta) : [];

        if ($passwordChange || $dataChanges || $metaChanges) {
            Logtivity::log('User Updated')
                ->setContext($user->userLogin())
                ->addMeta('User ID', $user->id())
                ->addMeta('Username', $user->userLogin())
                ->addMeta('Role', $user->getRole())
                ->addMetaIf($passwordChange, 'Password Changed', 'Yes')
                ->addMetaIf($activationKey, 'Activation Pending', 'Yes')
                ->addChanges($dataChanges)
                ->addChanges($metaChanges, $this->getRoleMetaKeys())
                ->send();
        }
    }

    /**
     * @param string $username
     *
     * @return void
     */
    public function retrieve_password($username): void
    {
        $user = get_user_by('login', $username);
        if ($user) {
            $this->saveOriginalUser(null, $user->ID);
        }

        Logtivity::log('Password Reset Sent')
            ->setContext($username)
            ->send();
    }

    /**
     * wp_insert_user() fires this for a new user too, before it saves the
     * user's meta. User Created reports that user.
     *
     * @param string  $password
     * @param int     $userId
     * @param WP_User $oldUser
     *
     * @return void
     */
    public function wp_set_password($password, $userId, $oldUser): void
    {
        if ($this->inserting) {
            return;
        }

        $this->saveOriginalMetadata($userId);

        $this->profile_update($userId, $oldUser);
    }

    /**
     * wp_insert_user() calls this before it writes anything. On an update, it
     * takes the copy of the user's meta that profile_update compares against.
     * A save that changes no meta otherwise takes none.
     *
     * @param array $data
     * @param bool  $update
     * @param ?int  $userId
     *
     * @return array
     */
    public function userInsertStarting($data, $update = false, $userId = null)
    {
        $this->inserting = $update == false;

        if ($update && $userId) {
            $this->saveOriginalMetadata((int)$userId);
        }

        return $data;
    }

    /**
     * WP_User fires this on every change to a user's roles. A change is logged
     * once, with the roles before and after it, so WP_User::set_role(), which
     * fires all three role actions, logs it only once.
     *
     * @param int $userId
     *
     * @return void
     */
    public function userRoleChanged($userId): void
    {
        if ($this->inserting || $this->restSaving) {
            // User Created reports a new user's first role, and a REST save is
            // logged once the REST API has added the roles
            return;
        }

        $this->sendRoleChanged((int)$userId);
    }

    /**
     * @param stdClass $preparedUser
     *
     * @return stdClass
     */
    public function restUserSaving($preparedUser)
    {
        $this->restSaving = true;

        return $preparedUser;
    }

    /**
     * The REST API has added the roles it was sent
     *
     * @param WP_User $user
     *
     * @return void
     */
    public function restUserSaved($user): void
    {
        $this->restSaving = false;

        $userId = (int)$user->ID;

        if ($this->restCreated[$userId] ?? false) {
            unset($this->restCreated[$userId], $this->rolesBefore[$userId]);

            $this->sendUserCreated($userId);
        } else {
            $this->sendRoleChanged($userId);
            $this->sendRestUpdated($userId);
        }
    }

    /**
     * @param int $userId
     *
     * @return void
     */
    protected function sendRestUpdated(int $userId): void
    {
        if (array_key_exists($userId, $this->restUpdated)) {
            $oldUser = $this->restUpdated[$userId];
            unset($this->restUpdated[$userId]);

            $this->profile_update($userId, $oldUser);
        }
    }

    /**
     * Send what a save that did not finish left behind
     *
     * @return void
     */
    public function sendPending(): void
    {
        $this->inserting  = false;
        $this->restSaving = false;

        foreach (array_keys($this->restCreated) as $userId) {
            unset($this->restCreated[$userId], $this->rolesBefore[$userId]);

            $this->sendUserCreated($userId);
        }

        foreach (array_keys($this->rolesBefore) as $userId) {
            $this->sendRoleChanged($userId);
        }

        foreach (array_keys($this->restUpdated) as $userId) {
            $this->sendRestUpdated($userId);
        }
    }

    /**
     * @param int $userId
     *
     * @return void
     */
    protected function sendRoleChanged(int $userId): void
    {
        if (array_key_exists($userId, $this->rolesBefore) == false) {
            return;
        }

        $oldRoles = $this->rolesBefore[$userId];
        unset($this->rolesBefore[$userId]);

        if (get_userdata($userId) == false) {
            return;
        }

        $newRoles = $this->getRoles($userId);
        if ($this->sameRoles($oldRoles, $newRoles)) {
            return;
        }

        $user = new Logtivity_Wp_User($userId);

        $this->updateOriginalRoleMeta($userId);

        Logtivity::log('Role Changed')
            ->setContext($user->userLogin())
            ->addMeta('User ID', $user->id())
            ->addMeta('Username', $user->userLogin())
            ->addMeta('Old Role', $oldRoles ? implode(', ', $oldRoles) : '[None]')
            ->addMeta('New Role', $newRoles ? implode(', ', $newRoles) : '[None]')
            ->send();
    }

    /**
     * Bring the role meta in the copy that profile_update compares against up
     * to date, so that User Updated leaves out the change Role Changed reports
     *
     * @param int $userId
     *
     * @return void
     */
    protected function updateOriginalRoleMeta(int $userId): void
    {
        if (array_key_exists($userId, $this->meta) == false) {
            return;
        }

        $meta = $this->getMetadata('user', $userId);
        foreach ($this->getRoleMetaKeys() as $key) {
            if (array_key_exists($key, $meta)) {
                $this->meta[$userId][$key] = $meta[$key];
            } else {
                unset($this->meta[$userId][$key]);
            }
        }
    }

    /**
     * True when the user's roles changed and the change is not logged yet
     *
     * @param int $userId
     *
     * @return bool
     */
    protected function hasPendingRoleChange(int $userId): bool
    {
        return array_key_exists($userId, $this->rolesBefore)
            && $this->sameRoles($this->rolesBefore[$userId], $this->getRoles($userId)) == false;
    }

    /**
     * The user's roles as stored, read as WP_User reads them
     *
     * @param int $userId
     *
     * @return string[]
     */
    protected function getRoles(int $userId): array
    {
        $capabilities = get_user_meta($userId, $this->getCapabilitiesKey(), true);
        if (is_array($capabilities) == false) {
            return [];
        }

        $roles = array_map('strval', array_keys($capabilities));

        return array_values(array_filter($roles, [wp_roles(), 'is_role']));
    }

    /**
     * @param string[] $roles
     * @param string[] $otherRoles
     *
     * @return bool
     */
    protected function sameRoles(array $roles, array $otherRoles): bool
    {
        sort($roles);
        sort($otherRoles);

        return $roles === $otherRoles;
    }

    /**
     * The user meta key that holds the user's roles on this site
     *
     * @return string
     */
    protected function getCapabilitiesKey(): string
    {
        global $wpdb;

        return $wpdb->get_blog_prefix() . 'capabilities';
    }

    /**
     * The user meta keys that hold the user's roles on this site
     *
     * @return string[]
     */
    protected function getRoleMetaKeys(): array
    {
        global $wpdb;

        $prefix = $wpdb->get_blog_prefix();

        return [$prefix . 'capabilities', $prefix . 'user_level'];
    }

    /**
     * Keep the user's roles before a role is first written for a new user
     *
     * @param int    $userId
     * @param string $metaKey
     *
     * @return void
     */
    public function userMetaAdding($userId, $metaKey): void
    {
        $this->saveOriginalRoles((int)$userId, (string)$metaKey);
    }

    /**
     * @param int    $userId
     * @param string $metaKey
     *
     * @return void
     */
    protected function saveOriginalRoles(int $userId, string $metaKey): void
    {
        if ($metaKey === $this->getCapabilitiesKey() && array_key_exists($userId, $this->rolesBefore) == false) {
            $this->rolesBefore[$userId] = $this->getRoles($userId);
        }
    }

    /**
     * Called before a user meta value is updated, so the copies hold the values before it
     *
     * @param ?int   $metaId
     * @param int    $objectId
     * @param string $metaKey
     *
     * @return void
     */
    public function saveOriginalUser($metaId, $objectId, $metaKey = ''): void
    {
        $this->saveOriginalMetadata((int)$objectId);
        $this->saveOriginalRoles((int)$objectId, (string)$metaKey);
    }

    /**
     * @param int $userId
     *
     * @return void
     */
    public function saveOriginalMetadata(int $userId): void
    {
        if (array_key_exists($userId, $this->meta) == false) {
            $this->meta[$userId] = $this->getMetadata('user', $userId);
        }
    }

    /**
     * @inheritDoc
     */
    protected function sanitizeDataFields(array $fields, array $ignoredKeys = []): array
    {
        if (array_key_exists('user_pass', $fields)) {
            unset($fields['user_pass']);
        }
        if (array_key_exists('user_activation_key', $fields)) {
            unset($fields['user_activation_key']);
        }

        return parent::sanitizeDataFields($fields);
    }

    /**
     * Mask sensitive values in a meta snapshot that is about to be logged in
     * full (user creation or deletion), where there is no "before" state to
     * diff against.
     *
     * @param array $meta
     *
     * @return array
     */
    protected function redactSensitiveMeta(array $meta): array
    {
        $roleMetaKeys = $this->getRoleMetaKeys();

        foreach ($meta as $key => $value) {
            if ($this->isSensitive($key)) {
                $meta[$key] = '[Hidden]';
            } elseif (in_array((string)$key, $roleMetaKeys, true) == false) {
                $meta[$key] = $this->redactNestedValue($value);
            }
        }

        return $meta;
    }

    /**
     * Hide the sensitive array keys inside a meta value. A value with nothing
     * to hide is returned as it was, so it is displayed as before.
     *
     * @param mixed $value
     *
     * @return mixed
     */
    protected function redactNestedValue($value)
    {
        if (is_array($value) == false && is_object($value) == false) {
            return $value;
        }

        $normalized = logtivity_normalize_value($value);
        $redacted   = $this->redactValue($normalized);

        return $redacted === $normalized ? $value : $redacted;
    }

    /**
     * @inheritDoc
     */
    protected function isSensitive($key): bool
    {
        return parent::isSensitive($key)
            || (is_string($key) && preg_match(static::SENSITIVE_META_PATTERN, $key));
    }

    /**
     * Mask sensitive values in a before/after meta pair that is about to be
     * diffed and logged. A sensitive key that changed is still reported as
     * changed, with both sides replaced by distinct markers so the diff still
     * renders; a sensitive key that did not change is dropped entirely so it
     * never reaches the API. Sensitive array keys inside other meta values are
     * hidden the same way.
     *
     * @param array $oldMeta
     * @param array $meta
     *
     * @return array
     */
    protected function redactSensitiveMetaChanges(array $oldMeta, array $meta): array
    {
        $roleMetaKeys = $this->getRoleMetaKeys();

        foreach (array_unique(array_merge(array_keys($oldMeta), array_keys($meta))) as $key) {
            if ($this->isSensitive($key) == false) {
                if (in_array((string)$key, $roleMetaKeys, true)) {
                    // Capabilities are logged in full, and a capability's name is not a secret
                    continue;
                }

                if (array_key_exists($key, $oldMeta) && array_key_exists($key, $meta)) {
                    [$oldMeta[$key], $meta[$key]] = $this->redactPair(
                        logtivity_normalize_value($oldMeta[$key]),
                        logtivity_normalize_value($meta[$key])
                    );
                } elseif (array_key_exists($key, $oldMeta)) {
                    $oldMeta[$key] = $this->redactNestedValue($oldMeta[$key]);
                } else {
                    $meta[$key] = $this->redactNestedValue($meta[$key]);
                }

                continue;
            }

            if (
                array_key_exists($key, $oldMeta) == array_key_exists($key, $meta)
                && logtivity_normalize_value($oldMeta[$key] ?? null) === logtivity_normalize_value($meta[$key] ?? null)
            ) {
                unset($oldMeta[$key], $meta[$key]);
                continue;
            }

            if (array_key_exists($key, $oldMeta)) {
                $oldMeta[$key] = '[Hidden]';
            }
            if (array_key_exists($key, $meta)) {
                $meta[$key] = '[Hidden - Changed]';
            }
        }

        return [$oldMeta, $meta];
    }
}

new Logtivity_User();
