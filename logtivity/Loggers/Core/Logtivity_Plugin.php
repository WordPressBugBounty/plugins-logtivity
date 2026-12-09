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

class Logtivity_Plugin extends Logtivity_Abstract_Logger
{
    public const REASON_UPDATE        = 'Plugin update';
    public const REASON_REACTIVATED   = 'Reactivated after update';
    public const REASON_FILES_MISSING = 'Plugin files missing';

    /**
     * Plugin data captured before a destructive file operation — a deletion, or
     * an update that overwrites the files — keyed by plugin slug. Read back once
     * the operation completes, when the on-disk copy is gone or already replaced.
     *
     * @var array
     */
    protected array $capturedPluginData = [];

    /**
     * Whether each package install in this request succeeded, keyed by plugin
     * slug. A plugin install names no plugin, so it is keyed by an empty string.
     *
     * @var bool[]
     */
    protected array $installResults = [];

    /**
     * Plugins being updated in this request, keyed by slug. WordPress silently
     * deactivates the plugin before a single, non-cron update.
     *
     * @var bool[]
     */
    protected array $upgradingPlugins = [];

    /**
     * Plugins deleted through WordPress in this request, keyed by slug.
     *
     * @var bool[]
     */
    protected array $deletedPlugins = [];

    /**
     * The versions logged for each plugin update in this request, keyed by slug,
     * so an automatic update that is rolled back can report the failed version.
     *
     * @var string[]
     */
    protected array $updatedVersions = [];

    /**
     * Plugin files opened for saving in the file editor, keyed by file, with the
     * plugin and a hash of the content before the save.
     *
     * @var array
     */
    protected array $editedFiles = [];

    /**
     * @inheritDoc
     */
    protected function registerHooks(): void
    {
        /*
         * Track the active plugin lists directly rather than the activated_plugin/
         * deactivated_plugin actions. Those actions are skipped when a plugin is
         * (de)activated silently (the $silent argument to activate_plugin() /
         * deactivate_plugins()), whereas the underlying option is always written.
         * Diffing the option therefore catches every status change, silent or not.
         */
        add_action('update_option_active_plugins', [$this, 'activePluginsUpdated'], 10, 2);
        add_action('add_option_active_plugins', [$this, 'activePluginsAdded'], 10, 2);
        add_action('update_site_option_active_sitewide_plugins', [$this, 'networkPluginsUpdated'], 10, 3);
        add_action('add_site_option_active_sitewide_plugins', [$this, 'networkPluginsAdded'], 10, 2);

        add_action('delete_plugin', [$this, 'savePluginData'], 10, 1);
        add_action('deleted_plugin', [$this, 'pluginDeleted'], 10, 2);

        // Before Plugin_Upgrader's own priority 10 filter deactivates the plugin
        add_filter('upgrader_pre_install', [$this, 'savePreUpdateVersion'], 9, 2);
        add_filter('upgrader_install_package_result', [$this, 'recordInstallResult'], 10, 2);
        add_action('upgrader_process_complete', [$this, 'upgradeProcessComplete'], 10, 2);
        add_action('automatic_updates_complete', [$this, 'automaticUpdatesComplete'], 10, 1);

        add_filter('editable_extensions', [$this, 'pluginFileModified'], 10, 2);
    }

    /**
     * Read a plugin's header data from disk.
     *
     * @param string $slug
     *
     * @return ?array
     */
    protected function getPluginData(string $slug): ?array
    {
        if ($this->pluginFileExists($slug) == false) {
            return null;
        }

        if (function_exists('get_plugin_data') == false) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        return $this->withPluginDefaults(
            $slug,
            get_plugin_data(WP_PLUGIN_DIR . '/' . $slug, false, false)
        );
    }

    /**
     * @param string $slug
     * @param array  $pluginData
     *
     * @return array
     */
    protected function withPluginDefaults(string $slug, array $pluginData): array
    {
        return array_merge(
            [
                'Name'    => 'Not Set',
                'Slug'    => $slug,
                'Version' => 'Not Set',
            ],
            array_filter($pluginData)
        );
    }

    /**
     * @param string  $state
     * @param string  $slug
     * @param bool    $networkWide
     * @param ?string $reason
     *
     * @return void
     */
    public function pluginStateChanged(string $state, string $slug, bool $networkWide, ?string $reason = null): void
    {
        $plugin = $this->getPluginData($slug)
            ?? $this->capturedPluginData[$slug]
            ?? ($reason == static::REASON_FILES_MISSING ? $this->withPluginDefaults($slug, []) : null);

        if ($plugin) {
            $log = Logtivity::log()
                ->setAction('Plugin ' . $state)
                ->setContext($plugin['Slug'])
                ->addMeta('Name', $plugin['Name'])
                ->addMeta('Version', $plugin['Version'])
                ->addMeta('Network Wide', $networkWide ? 'Yes' : 'No');

            if ($reason) {
                $log->addMeta('Reason', $reason);
            }

            $log->addInventory()->send();
        }
    }

    /**
     * The active_plugins option was updated (single site).
     *
     * @param mixed $oldValue
     * @param mixed $value
     *
     * @return void
     */
    public function activePluginsUpdated($oldValue, $value): void
    {
        $this->logPluginListChanges((array)$oldValue, (array)$value, false);
    }

    /**
     * The active_plugins option was created (single site, first activation).
     *
     * @param string $option
     * @param mixed  $value
     *
     * @return void
     */
    public function activePluginsAdded($option, $value): void
    {
        $this->logPluginListChanges([], (array)$value, false);
    }

    /**
     * The active_sitewide_plugins network option was updated (multisite).
     *
     * The value is keyed by plugin slug, so compare against the keys.
     *
     * @param string $option
     * @param mixed  $value
     * @param mixed  $oldValue
     *
     * @return void
     */
    public function networkPluginsUpdated($option, $value, $oldValue): void
    {
        $this->logPluginListChanges(
            array_keys((array)$oldValue),
            array_keys((array)$value),
            true
        );
    }

    /**
     * The active_sitewide_plugins network option was created (multisite).
     *
     * @param string $option
     * @param mixed  $value
     *
     * @return void
     */
    public function networkPluginsAdded($option, $value): void
    {
        $this->logPluginListChanges([], array_keys((array)$value), true);
    }

    /**
     * Diff a previous and current list of active plugin slugs and log each
     * activation/deactivation. A set-based diff means a pure reordering of the
     * list (e.g. PublishPress Activity moving itself to load first) produces no events.
     *
     * @param string[] $previous
     * @param string[] $current
     * @param bool     $networkWide
     *
     * @return void
     */
    protected function logPluginListChanges(array $previous, array $current, bool $networkWide): void
    {
        foreach (array_diff($current, $previous) as $slug) {
            $reason = $this->isReactivationAfterUpdate($slug) ? static::REASON_REACTIVATED : null;

            $this->pluginStateChanged('Activated', $slug, $networkWide, $reason);
        }

        foreach (array_diff($previous, $current) as $slug) {
            if ($this->pluginFileExists($slug) == false) {
                if (isset($this->deletedPlugins[$slug])) {
                    // The deletion was already logged in this request
                    continue;
                }

                /*
                 * WordPress doesn't change the active list when it deletes a
                 * plugin. A plugin whose files are gone is deactivated later, on
                 * the next Plugins page load, whether it was deleted through
                 * WordPress or removed from the server directly.
                 */
                $reason = static::REASON_FILES_MISSING;
            } elseif (isset($this->upgradingPlugins[$slug])) {
                $reason = static::REASON_UPDATE;
            } else {
                $reason = null;
            }

            $this->pluginStateChanged('Deactivated', $slug, $networkWide, $reason);
        }
    }

    /**
     * Whether this request is WordPress reactivating a plugin after a single
     * plugin update (update.php?action=activate-plugin, loaded in an iframe by
     * Plugin_Upgrader_Skin). WordPress has checked the nonce before activating.
     *
     * @param string $slug
     *
     * @return bool
     */
    protected function isReactivationAfterUpdate(string $slug): bool
    {
        global $pagenow;

        if ($pagenow != 'update.php') {
            return false;
        }

        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Passive logger reads the request WordPress has already validated.
        $action = isset($_REQUEST['action'])
            ? sanitize_text_field(wp_unslash($_REQUEST['action']))
            : null;
        $plugin = isset($_REQUEST['plugin'])
            ? trim(sanitize_text_field(wp_unslash($_REQUEST['plugin'])))
            : null;
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        return $action == 'activate-plugin' && $plugin == $slug;
    }

    /**
     * Whether the plugin's main file still exists on disk.
     *
     * @param string $slug
     *
     * @return bool
     */
    protected function pluginFileExists(string $slug): bool
    {
        return $slug && validate_file($slug) === 0 && is_readable(WP_PLUGIN_DIR . '/' . $slug);
    }

    /**
     * Capture a plugin's data before its files are removed or overwritten, so it
     * can still be reported once the on-disk copy is gone or replaced. Keyed by
     * slug and captured at most once per plugin per request.
     *
     * @param string $slug
     *
     * @return void
     */
    protected function capturePluginData(string $slug): void
    {
        if (isset($this->capturedPluginData[$slug]) == false) {
            $pluginData = $this->getPluginData($slug);
            if ($pluginData) {
                $this->capturedPluginData[$slug] = $pluginData;
            }
        }
    }

    /**
     * Snapshot the version of every installed plugin. Used when an install does
     * not name the plugin being written (an upload, including one overwriting an
     * existing plugin), so the prior version can still be resolved by slug once
     * the install completes. Runs while the old files are still on disk, and
     * never overwrites data already captured for a specific plugin.
     *
     * @return void
     */
    protected function captureAllPluginData(): void
    {
        if (function_exists('get_plugins') == false) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        foreach (get_plugins() as $slug => $pluginData) {
            if (isset($this->capturedPluginData[$slug]) == false) {
                $this->capturedPluginData[$slug] = $this->withPluginDefaults($slug, $pluginData);
            }
        }
    }

    /**
     * @param string $plugin
     *
     * @return void
     */
    public function savePluginData($plugin): void
    {
        if (is_string($plugin)) {
            $this->capturePluginData($plugin);
        }
    }

    /**
     * @param string $pluginFile
     * @param bool   $deleted
     *
     * @return void
     */
    public function pluginDeleted($pluginFile, $deleted): void
    {
        if (is_string($pluginFile) == false) {
            return;
        }

        $plugin = $this->capturedPluginData[$pluginFile]
            ?? $this->getPluginData($pluginFile)
            ?? $this->withPluginDefaults($pluginFile, []);

        if ($deleted) {
            $this->deletedPlugins[$pluginFile] = true;
        }

        Logtivity::log()
            ->setAction($deleted ? 'Plugin Deleted' : 'Plugin Deletion Failed')
            ->setContext($plugin['Slug'])
            ->addMeta('Name', $plugin['Name'])
            ->addMeta('Version', $plugin['Version'])
            ->addInventory()
            ->send();
    }

    /**
     * Capture plugin data before an install/update overwrites the files, so the
     * old version can be logged once it completes. Fires while the old files are
     * still on disk. Updates name the plugin in $hookExtra, so only that one is
     * captured; plugin uploads (including one overwriting an existing plugin) do
     * not, so every installed plugin is snapshotted and the replaced one resolved
     * by slug at completion. Theme and translation installs are ignored.
     * Registered as a filter, so the value is returned as-is.
     *
     * @param bool|WP_Error $response
     * @param array         $hookExtra
     *
     * @return bool|WP_Error
     */
    public function savePreUpdateVersion($response, $hookExtra)
    {
        $hookExtra = (array)$hookExtra;
        $slug      = $hookExtra['plugin'] ?? null;

        if ($slug && is_string($slug)) {
            $this->capturePluginData($slug);
            $this->upgradingPlugins[$slug] = true;
        } elseif (($hookExtra['type'] ?? null) == 'plugin') {
            $this->captureAllPluginData();
        }

        return $response;
    }

    /**
     * Record whether each plugin package was installed. upgrader_process_complete
     * fires whether or not the install worked, and for a bulk update it lists
     * every plugin requested, including ones that were skipped or never reached.
     * Registered as a filter, so the value is returned as-is.
     *
     * @param array|WP_Error $result
     * @param array          $hookExtra
     *
     * @return array|WP_Error
     */
    public function recordInstallResult($result, $hookExtra)
    {
        $hookExtra = (array)$hookExtra;
        $slug      = $hookExtra['plugin'] ?? null;

        if ($slug && is_string($slug)) {
            $this->installResults[$slug] = $result && is_wp_error($result) == false;
        } elseif (($hookExtra['type'] ?? null) == 'plugin') {
            $this->installResults[''] = $result && is_wp_error($result) == false;
        }

        return $result;
    }

    /**
     * @param WP_Upgrader $upgrader
     * @param array       $options
     *
     * @return void
     */
    public function upgradeProcessComplete($upgrader, $options): void
    {
        // No type hints: another plugin firing this hook with other arguments must not cause a fatal error
        $options = (array)$options;
        $action  = $options['action'] ?? null;

        if ($upgrader instanceof Plugin_Upgrader) {
            switch ($action) {
                case 'install':
                    $this->pluginInstalled('Installed', $upgrader, $options);
                    break;

                case 'update':
                    $this->pluginInstalled('Updated', $upgrader, $options);
                    break;
            }
        }
    }

    /**
     * The plugins named by a completed upgrader run, as slugs keyed by the key
     * their install result was recorded under.
     *
     * @param Plugin_Upgrader $upgrader
     * @param array           $options
     *
     * @return string[]
     */
    protected function getPluginList(Plugin_Upgrader $upgrader, array $options): array
    {
        if ($options['bulk'] ?? false) {
            $plugins = array_filter((array)($options['plugins'] ?? []), 'is_string');

            return array_combine($plugins, $plugins);
        }

        $slug = $options['plugin'] ?? null;
        if ($slug && is_string($slug)) {
            return [$slug => $slug];
        }

        // A plugin install doesn't name the plugin until it has been unpacked
        $slug = $upgrader->plugin_info();

        return $slug ? ['' => $slug] : [];
    }

    /**
     * @param string          $action
     * @param Plugin_Upgrader $upgrader
     * @param array           $options
     *
     * @return void
     */
    public function pluginInstalled(string $action, Plugin_Upgrader $upgrader, array $options): void
    {
        $plugins = $this->getPluginList($upgrader, $options);
        $bulk    = count($plugins) > 1;

        foreach ($plugins as $resultKey => $slug) {
            $installed = $this->installResults[$resultKey] ?? false;
            unset($this->installResults[$resultKey]);

            if ($installed == false) {
                // Failed, skipped as up to date or incompatible, or never reached
                continue;
            }

            $pluginData = $this->getPluginData($slug);
            if ($pluginData) {
                $log = Logtivity::log()
                    ->setAction('Plugin ' . $action)
                    ->setContext($pluginData['Slug'])
                    ->addMeta('Name', $pluginData['Name'])
                    ->addMeta('Version', $pluginData['Version']);

                $oldVersion = $this->capturedPluginData[$slug]['Version'] ?? null;
                if ($oldVersion) {
                    $log->addMeta('Old Version', $oldVersion);
                }

                $log->addMeta('Bulk', $bulk ? 'Yes' : 'No')
                    ->addInventory()
                    ->send();

                $this->updatedVersions[$slug] = $pluginData['Version'];
            }
        }
    }

    /**
     * WordPress rolls back an automatic plugin update that causes a fatal error,
     * after upgrader_process_complete has already reported the update. Log the
     * rollback, or its failure.
     *
     * @param array $results
     *
     * @return void
     */
    public function automaticUpdatesComplete($results): void
    {
        // No type hints: another plugin firing this hook with other arguments must not cause a fatal error
        $updates = ((array)$results)['plugin'] ?? [];

        foreach ((array)$updates as $update) {
            $result = $update->result ?? null;
            $slug   = $update->item->plugin ?? null;
            if (is_wp_error($result) == false || is_string($slug) == false) {
                continue;
            }

            $codes = $result->get_error_codes();
            if (in_array('plugin_update_fatal_error_rollback_successful', $codes, true)) {
                $action = 'Plugin Update Rolled Back';
            } elseif (in_array('plugin_update_fatal_error_rollback_failed', $codes, true)) {
                $action = 'Plugin Update Rollback Failed';
            } else {
                continue;
            }

            $plugin = $this->getPluginData($slug)
                ?? $this->withPluginDefaults($slug, ['Name' => is_string($update->name ?? null) ? $update->name : '']);

            $log = Logtivity::log()
                ->setAction($action)
                ->setContext($plugin['Slug'])
                ->addMeta('Name', $plugin['Name'])
                ->addMeta('Version', $plugin['Version']);

            if (isset($this->updatedVersions[$slug])) {
                $log->addMeta('Failed Version', $this->updatedVersions[$slug]);
            }

            $log->addInventory()->send();
        }
    }

    /**
     * WordPress filters the editable extensions while saving a plugin file in the
     * file editor, after checking the capability and nonce but before checking
     * and writing the file. Remember the file's content so the edit can be logged
     * at shutdown, only if the file changed. That also skips a PHP edit
     * WordPress reverts for causing a fatal error.
     *
     * @param string[] $defaultTypes
     *
     * @return string[]
     */
    public function pluginFileModified($defaultTypes)
    {
        // No type hints: an earlier filter returning something else must not cause a fatal error
        // phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.NonceVerification.Recommended -- Passive logger reads core plugin-editor request after WordPress validates it.
        $action = isset($_POST['action'])
            ? sanitize_text_field(wp_unslash($_POST['action']))
            : null;
        $plugin = isset($_POST['plugin'])
            ? sanitize_text_field(wp_unslash($_POST['plugin']))
            : null;
        $file   = isset($_REQUEST['file'])
            ? sanitize_text_field(wp_unslash($_REQUEST['file']))
            : null;
        // phpcs:enable WordPress.Security.NonceVerification.Missing, WordPress.Security.NonceVerification.Recommended

        if (
            $file
            && $plugin
            && $action == 'edit-theme-plugin-file'
            && validate_file($file) === 0
            && isset($this->editedFiles[$file]) == false
        ) {
            $path = WP_PLUGIN_DIR . '/' . $file;
            if (is_file($path)) {
                $this->editedFiles[$file] = [
                    'plugin' => $plugin,
                    'hash'   => md5_file($path),
                ];

                if (has_action('shutdown', [$this, 'sendPluginFileEdited']) === false) {
                    add_action('shutdown', [$this, 'sendPluginFileEdited']);
                }
            }
        }

        return $defaultTypes;
    }

    /**
     * Log each plugin file the file editor changed in this request.
     *
     * @return void
     */
    public function sendPluginFileEdited(): void
    {
        foreach ($this->editedFiles as $file => $edit) {
            $path = WP_PLUGIN_DIR . '/' . $file;
            clearstatcache(true, $path);

            $hash = is_file($path) ? md5_file($path) : null;
            if ($hash == false || $hash === $edit['hash']) {
                continue;
            }

            $pluginData = $this->getPluginData($edit['plugin']);
            if ($pluginData) {
                Logtivity::log('Plugin File Edited')
                    ->setContext($pluginData['Slug'])
                    ->addMeta('Name', $pluginData['Name'])
                    ->addMeta('File', $file)
                    ->addMeta('Version', $pluginData['Version'])
                    ->send();
            }
        }

        $this->editedFiles = [];
    }
}

new Logtivity_Plugin();
