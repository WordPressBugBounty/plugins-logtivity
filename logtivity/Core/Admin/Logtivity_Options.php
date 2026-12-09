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

class Logtivity_Options
{
    /**
     * Options table row holding all user/server configurable settings
     */
    public const SETTINGS_OPTION = 'logtivity_settings';

    /**
     * Options table row holding runtime connection state
     */
    public const STATE_OPTION = 'logtivity_state';

    /**
     * Checkin for settings updates in designated seconds
     *
     * @var int
     */
    public int $checkinDelay = 10 * MINUTE_IN_SECONDS;

    /**
     * The setting keys stored in the settings row
     *
     * @var array
     */
    protected array $settings = [
        'logtivity_app_verify_url'               => ['rule' => 'is_bool', 'default' => 1],
        'logtivity_custom_plugin_name'           => ['rule' => 'is_string', 'default' => null],
        'logtivity_disable_default_logging'      => ['rule' => 'is_bool', 'default' => null],
        'logtivity_disable_individual_logs'      => ['rule' => 'is_string', 'default' => null],
        'logtivity_enable_debug_mode'            => ['rule' => 'is_bool', 'default' => null],
        'logtivity_enable_options_table_logging' => ['rule' => 'is_bool', 'default' => null],
        'logtivity_enable_post_meta_logging'     => ['rule' => 'is_bool', 'default' => null],
        'logtivity_enable_white_label_mode'      => ['rule' => 'is_bool', 'default' => null],
        'logtivity_global_disabled_logs'         => ['rule' => 'is_string', 'default' => null],
        'logtivity_hide_plugin_from_ui'          => ['rule' => 'is_bool', 'default' => null],
        'logtivity_should_log_profile_link'      => ['rule' => 'is_bool', 'default' => 1],
        'logtivity_should_log_username'          => ['rule' => 'is_bool', 'default' => 1],
        'logtivity_should_store_ip'              => ['rule' => 'is_bool', 'default' => 1],
        'logtivity_should_store_user_id'         => ['rule' => 'is_bool', 'default' => 1],
        'logtivity_site_api_key'                 => ['rule' => 'is_string', 'default' => null],
    ];

    /**
     * The state keys stored in the state row. These are only written internally
     * and are kept apart from the settings so that frequent writes made while
     * talking to the API do not rewrite the settings row.
     *
     * @var array
     */
    protected array $state = [
        'logtivity_api_key_check'             => ['rule' => 'is_string', 'default' => null],
        'logtivity_last_error'                => ['rule' => 'is_array', 'default' => null],
        'logtivity_last_settings_check_in_at' => ['rule' => 'is_string', 'default' => null],
        'logtivity_url_hash'                  => ['rule' => 'is_string', 'default' => null],
    ];

    /**
     * Get the admin settings and state of the plugin
     *
     * @return array
     */
    public function getOptions(): array
    {
        $options = [];

        foreach (array_keys(array_merge($this->settings, $this->state)) as $key) {
            $options[$key] = $this->getOption($key);
        }

        return $options;
    }

    /**
     * Get a setting or state value from the database
     *
     * @param string $key
     *
     * @return mixed
     */
    public function getOption(string $key)
    {
        if (has_filter($key)) {
            return apply_filters($key, false);
        }

        if (isset($this->settings[$key])) {
            $definition = $this->settings[$key];
            $values     = $this->getStoredValues(static::SETTINGS_OPTION);
        } elseif (isset($this->state[$key])) {
            $definition = $this->state[$key];
            $values     = $this->getStoredValues(static::STATE_OPTION);
        } else {
            return null;
        }

        return array_key_exists($key, $values) ? $values[$key] : ($definition['default'] ?? null);
    }

    /**
     * @param string $option
     *
     * @return array
     */
    protected function getStoredValues(string $option): array
    {
        $values = get_option($option);

        if ($values === false) {
            $values = $this->migrateLegacyOptions($option);
        }

        return is_array($values) ? $values : [];
    }

    /**
     * Settings and state were previously stored in individual option rows.
     * Collect them into the consolidated row the first time it is requested.
     * The legacy rows are left in place so a rollback to an earlier version
     * still finds them.
     *
     * @param string $option
     *
     * @return array
     */
    protected function migrateLegacyOptions(string $option): array
    {
        $definitions = $option == static::SETTINGS_OPTION ? $this->settings : $this->state;

        $values = [];
        foreach (array_keys($definitions) as $key) {
            $value = get_option($key);
            if ($value !== false) {
                $values[$key] = $value;
            }
        }

        if ($option == static::STATE_OPTION) {
            // Legacy check-in time was stored as ['date' => ...]
            $lastCheckin = $values['logtivity_last_settings_check_in_at'] ?? null;
            if (is_array($lastCheckin)) {
                $values['logtivity_last_settings_check_in_at'] = (string)($lastCheckin['date'] ?? '');
            }

            // Obsolete since the debug log file was introduced
            delete_option('logtivity_latest_response');
        }

        update_option($option, $values);

        return $values;
    }

    /**
     * Get the API Key for the site
     *
     * @return string
     */
    public function getApiKey(): string
    {
        return (string)$this->getOption('logtivity_site_api_key');
    }

    /**
     * Should we store the user id?
     *
     * @return bool
     */
    public function shouldStoreUserId(): bool
    {
        return (bool)$this->getOption('logtivity_should_store_user_id');
    }

    /**
     * Should we store the users IP?
     *
     * @return bool
     */
    public function shouldStoreIp(): bool
    {
        return (bool)$this->getOption('logtivity_should_store_ip');
    }

    /**
     * Should we store the users profile link?
     *
     * @return bool
     */
    public function shouldStoreProfileLink(): bool
    {
        return (bool)$this->getOption('logtivity_should_log_profile_link');
    }

    /**
     * Should we store the user's username?
     *
     * @return bool
     */
    public function shouldStoreUsername(): bool
    {
        return (bool)$this->getOption('logtivity_should_log_username');
    }


    /**
     * Should we be logging the response from the API
     *
     * @return bool
     */
    public function shouldLogLatestResponse(): bool
    {
        return $this->shouldCheckInWithApi();
    }

    /**
     * @return bool
     */
    public function shouldCheckInWithApi(): bool
    {
        $lastCheckin = $this->getOption('logtivity_last_settings_check_in_at');

        if ($lastCheckin) {
            return time() - strtotime($lastCheckin) > $this->checkinDelay;
        }

        return true;
    }

    /**
     * @return string
     */
    public function urlHash(): string
    {
        return (string)$this->getOption('logtivity_url_hash');
    }

    /**
     * @return string
     */
    public function disabledLogs(): string
    {
        return (string)$this->getOption('logtivity_global_disabled_logs');
    }

    /**
     * @return bool
     */
    public function isWhiteLabelMode(): bool
    {
        return (bool)$this->getOption('logtivity_enable_white_label_mode');
    }

    /**
     * @return bool
     */
    public function isPluginHiddenFromUI(): bool
    {
        return (bool)$this->getOption('logtivity_hide_plugin_from_ui');
    }

    /**
     * The name of this WordPress plugin, for the admin menu, page titles and
     * anything else that refers to the plugin itself. The custom name applies only
     * in White Label Mode, so a page never mixes the PublishPress logo with another name.
     *
     * @return string
     */
    public function pluginName(): string
    {
        $name = $this->isWhiteLabelMode() ? $this->customPluginName() : '';

        return $name ?: __('PublishPress Activity', 'logtivity');
    }

    /**
     * The name of the hosted service this plugin sends logs to: its accounts,
     * teams, dashboard and API. In White Label Mode the custom name stands in for
     * both, so the service is never named on a white-labelled site.
     *
     * @return string
     */
    public function appName(): string
    {
        $name = $this->isWhiteLabelMode() ? $this->customPluginName() : '';

        return $name ?: __('PublishPress Activity', 'logtivity');
    }

    public function customPluginName(): string
    {
        return (string)$this->getOption('logtivity_custom_plugin_name');
    }

    /**
     * Update the options for this plugin
     *
     * @param array $data
     * @param bool  $checkApiKey
     *
     * @return void
     */
    public function update(array $data = [], bool $checkApiKey = true): void
    {
        if (!$data) {
            if (!current_user_can(Logtivity::ACCESS_SETTINGS)) {
                return;
            }

            check_ajax_referer('logtivity_update_settings', 'logtivity_update_settings');

            $data = wp_unslash($_POST);
        }

        $settings = array_intersect_key($data, $this->settings);
        $stored   = $this->getStoredValues(static::SETTINGS_OPTION);

        $changes   = [];
        $oldValues = [];
        foreach ($settings as $key => $value) {
            $value = $this->sanitizeSetting($this->settings[$key], $value);

            if ($this->validateSetting($this->settings[$key], $value)) {
                $changes[$key]   = $value;
                $oldValues[$key] = array_key_exists($key, $stored) ? $stored[$key] : $this->settings[$key]['default'];
            }
        }

        $this->saveChanges(static::SETTINGS_OPTION, $changes);

        if ($checkApiKey) {
            $this->checkApiKey(
                $settings['logtivity_site_api_key'] ?? null,
                $this->getSettingChanges($oldValues, $changes)
            );
        }
    }

    /**
     * The settings whose effective value changed, for the Settings Updated log.
     * Values are compared as the type their rule expects, so a setting saved for
     * the first time with its default value isn't reported, and the API key is
     * hidden.
     *
     * @param array $oldValues
     * @param array $newValues
     *
     * @return array[] Keyed by display label, in the form logtivity_diff() returns
     */
    protected function getSettingChanges(array $oldValues, array $newValues): array
    {
        $changes = [];
        foreach ($newValues as $key => $new) {
            $old = $oldValues[$key] ?? null;

            if (($this->settings[$key]['rule'] ?? null) === 'is_bool') {
                $old = (bool)$old;
                $new = (bool)$new;
            } else {
                $old = (string)$old;
                $new = (string)$new;
            }

            if ($old !== $new) {
                if ($key === 'logtivity_site_api_key') {
                    $old = $old === '' ? '' : '[Hidden]';
                    $new = $new === '' ? '' : '[Hidden - Changed]';
                }

                $changes[preg_replace('/^logtivity_/', '', $key)] = ['old' => $old, 'new' => $new];
            }
        }

        return $changes;
    }

    /**
     * Update the runtime state for this plugin. A null value removes the key.
     *
     * @param array $data
     *
     * @return void
     */
    public function updateState(array $data): void
    {
        $changes = [];
        foreach (array_intersect_key($data, $this->state) as $key => $value) {
            if ($value === null) {
                $changes[$key] = null;
                continue;
            }

            $value = $this->sanitizeSetting($this->state[$key], $value);

            if ($this->validateSetting($this->state[$key], $value)) {
                $changes[$key] = $value;
            }
        }

        $this->saveChanges(static::STATE_OPTION, $changes);
    }

    /**
     * Save only the values that differ from what this request has already read,
     * merged into a fresh copy of the row. Options are cached for the whole
     * request, so saving the cached row could otherwise overwrite changes made
     * by another request in the meantime, e.g. an admin saving settings while
     * a blocking settings check-in is waiting on the API.
     *
     * @param string $option
     * @param array  $changes A null value removes the key
     *
     * @return void
     */
    protected function saveChanges(string $option, array $changes): void
    {
        $current = $this->getStoredValues($option);

        foreach ($changes as $key => $value) {
            $stored = array_key_exists($key, $current) ? $current[$key] : null;
            if ($stored === $value) {
                unset($changes[$key]);
            }
        }

        if ($changes) {
            $values = $this->getFreshValues($option) ?? $current;
            foreach ($changes as $key => $value) {
                if ($value === null) {
                    unset($values[$key]);
                } else {
                    $values[$key] = $value;
                }
            }

            update_option($option, $values);
        }
    }

    /**
     * Read the row directly from the database, bypassing the request's option cache
     *
     * @param string $option
     *
     * @return ?array
     */
    protected function getFreshValues(string $option): ?array
    {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- the cached value is exactly what must be bypassed here.
        $values = $wpdb->get_var(
            $wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1", $option)
        );
        $values = maybe_unserialize($values);

        return is_array($values) ? $values : null;
    }

    /**
     * Sanitize setting values before saving.
     *
     * @param array $setting
     * @param mixed $value
     *
     * @return mixed
     */
    protected function sanitizeSetting(array $setting, $value)
    {
        if (($setting['rule'] ?? null) === 'is_string' && is_scalar($value)) {
            return sanitize_textarea_field((string)$value);
        }

        return $value;
    }

    /**
     * Validate that the passed parameters are in the correct format
     *
     * @param array $setting
     * @param mixed $value
     *
     * @return bool
     */
    protected function validateSetting(array $setting, $value): bool
    {
        switch ($setting['rule'] ?? null) {
            case 'is_bool':
                return is_bool($value) || in_array($value, [0, 1, '0', '1', ''], true);

            case 'is_array':
                return is_array($value);

            case 'is_string':
                return is_string($value);
        }

        return false;
    }

    /**
     * @param ?string $apiKey
     * @param array[] $changes The changed settings, from getSettingChanges()
     *
     * @return void
     */
    public function checkApiKey(?string $apiKey, array $changes = []): void
    {
        if ($apiKey) {
            Logtivity::log()
                ->setAction('Settings Updated')
                ->setContext(basename(dirname(__DIR__, 2)) . '/logtivity.php')
                ->addMeta('Name', $this->pluginName())
                ->addChanges($changes)
                ->waitForResponse()
                ->send();
        }
    }
}
