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

class Logtivity_Theme extends Logtivity_Abstract_Logger
{
    public const REASON_UPDATE = 'Theme update';
    public const REASON_BROKEN = 'Active theme missing or broken';

    /**
     * Longest value logged for a Customizer setting
     *
     * @var int
     */
    protected const MAX_VALUE_LENGTH = 250;

    /**
     * Themes about to be deleted, by stylesheet, captured while their files still exist
     *
     * @var WP_Theme[]
     */
    protected array $deletingThemes = [];

    /**
     * Theme data captured before an install or update overwrites the files,
     * keyed by stylesheet
     *
     * @var array
     */
    protected array $capturedThemeData = [];

    /**
     * True once every installed theme has been captured for an install
     *
     * @var bool
     */
    protected bool $capturedAllThemes = false;

    /**
     * The folder each package was installed to in this request, or false if it
     * failed, keyed by stylesheet. A theme install names no theme, so it is
     * keyed by an empty string.
     *
     * @var array
     */
    protected array $installResults = [];

    /**
     * Themes being updated in this request, keyed by stylesheet
     *
     * @var bool[]
     */
    protected array $upgradingThemes = [];

    /**
     * Theme files opened for saving in the file editor, keyed by path, with the
     * theme, the file and a hash of the content before the save
     *
     * @var array
     */
    protected array $editedFiles = [];

    /**
     * @inheritDoc
     */
    protected function registerHooks(): void
    {
        add_action('switch_theme', [$this, 'themeSwitched'], 10, 3);

        add_filter('upgrader_pre_install', [$this, 'savePreUpdateVersion'], 9, 2);
        add_filter('upgrader_install_package_result', [$this, 'recordInstallResult'], 10, 2);
        add_action('upgrader_process_complete', [$this, 'upgradeProcessComplete'], 10, 2);

        add_filter('wp_theme_editor_filetypes', [$this, 'themeFileModified'], 10, 2);
        add_action('customize_save_after', [$this, 'themeCustomizerModified'], 10, 1);

        add_action('delete_theme', [$this, 'themeDeleting'], 10, 1);
        add_action('deleted_theme', [$this, 'themeDeleted'], 10, 2);
    }

    /**
     * @param string   $newName
     * @param WP_Theme $newTheme
     * @param WP_Theme $oldTheme
     *
     * @return void
     */
    public function themeSwitched($newName, $newTheme, $oldTheme): void
    {
        // No type hints: another plugin firing this hook with other arguments must not cause a fatal error
        $stylesheet = $newTheme instanceof WP_Theme ? $newTheme->get_stylesheet() : get_stylesheet();

        $log = Logtivity::log()
            ->setAction('Theme Activated')
            ->setContext($stylesheet)
            ->addMeta('Name', $newTheme instanceof WP_Theme ? $newTheme->get('Name') : $newName)
            ->addMeta('Version', $newTheme instanceof WP_Theme ? $newTheme->get('Version') : null);

        if ($oldTheme instanceof WP_Theme) {
            $oldStylesheet = $oldTheme->get_stylesheet();

            $log->addMeta('Old Theme', $oldStylesheet)
                ->addMeta('Old Name', $oldTheme->get('Name') ?: $oldStylesheet);

            $oldVersion = $this->capturedThemeData[$oldStylesheet]['Version'] ?? $oldTheme->get('Version');
            if ($oldVersion) {
                $log->addMeta('Old Version', $oldVersion);
            }

            if (isset($this->upgradingThemes[$oldStylesheet])) {
                // Theme_Upgrader switches to the new folder when an update renames the active theme
                $log->addMeta('Reason', static::REASON_UPDATE);
            } elseif ($oldTheme->exists() == false || $oldTheme->errors()) {
                // validate_current_theme() switched to the default theme
                $log->addMeta('Reason', static::REASON_BROKEN);
            }
        }

        $log->addInventory()->send();
    }

    /**
     * Fires before delete_theme() removes the files, while the theme's headers can still be read
     *
     * @param string $stylesheet
     *
     * @return void
     */
    public function themeDeleting($stylesheet): void
    {
        if (is_string($stylesheet)) {
            $this->deletingThemes[$stylesheet] = wp_get_theme($stylesheet);
        }
    }

    /**
     * @param string $stylesheet
     * @param bool   $deleted
     *
     * @return void
     */
    public function themeDeleted($stylesheet, $deleted): void
    {
        if (is_string($stylesheet) == false) {
            return;
        }

        $theme = $this->deletingThemes[$stylesheet] ?? null;
        unset($this->deletingThemes[$stylesheet]);

        Logtivity::log()
            ->setAction($deleted ? 'Theme Deleted' : 'Theme Deletion Failed')
            ->setContext($stylesheet)
            ->addMeta('Name', $theme ? $theme->get('Name') : null)
            ->addMeta('Version', $theme ? $theme->get('Version') : null)
            ->addMeta('URI', $theme ? $theme->get('ThemeURI') : null)
            ->addInventory()
            ->send();
    }

    /**
     * Read a theme's headers from disk, bypassing the theme cache, which can
     * still hold the headers from before an update
     *
     * @param string $stylesheet
     *
     * @return ?WP_Theme
     */
    protected function getTheme(string $stylesheet): ?WP_Theme
    {
        if ($stylesheet == '' || validate_file($stylesheet) !== 0) {
            return null;
        }

        wp_get_theme($stylesheet)->cache_delete();

        $theme = wp_get_theme($stylesheet);

        return $theme->exists() ? $theme : null;
    }

    /**
     * @param string $stylesheet
     *
     * @return void
     */
    protected function captureThemeData(string $stylesheet): void
    {
        if (isset($this->capturedThemeData[$stylesheet]) == false) {
            $theme = $this->getTheme($stylesheet);
            if ($theme) {
                $this->capturedThemeData[$stylesheet] = [
                    'Name'    => $theme->get('Name'),
                    'Version' => $theme->get('Version'),
                ];
            }
        }
    }

    /**
     * Snapshot every installed theme. A theme install doesn't name the theme, so
     * this resolves the version an upload replaced, and shows whether a parent
     * theme was installed along with a child theme.
     *
     * @return void
     */
    protected function captureAllThemeData(): void
    {
        foreach (wp_get_themes(['errors' => null]) as $stylesheet => $theme) {
            if (isset($this->capturedThemeData[$stylesheet]) == false) {
                $this->capturedThemeData[$stylesheet] = [
                    'Name'    => $theme->get('Name'),
                    'Version' => $theme->get('Version'),
                ];
            }
        }

        $this->capturedAllThemes = true;
    }

    /**
     * Capture theme data before an install or update overwrites the files.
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
        $theme     = $hookExtra['theme'] ?? null;

        if ($theme && is_string($theme)) {
            $this->captureThemeData($theme);
            $this->upgradingThemes[$theme] = true;
        } elseif (($hookExtra['type'] ?? null) == 'theme') {
            $this->captureAllThemeData();
        }

        return $response;
    }

    /**
     * Record where each theme package was installed, or that it failed.
     * upgrader_process_complete fires whether or not the install worked, and
     * for a bulk update it lists every theme requested. Registered as a filter,
     * so the value is returned as-is.
     *
     * @param array|WP_Error $result
     * @param array          $hookExtra
     *
     * @return array|WP_Error
     */
    public function recordInstallResult($result, $hookExtra)
    {
        $hookExtra = (array)$hookExtra;
        $theme     = $hookExtra['theme'] ?? null;

        if ($theme && is_string($theme)) {
            $key = $theme;
        } elseif (($hookExtra['type'] ?? null) == 'theme') {
            $key = '';
        } else {
            return $result;
        }

        $this->installResults[$key] = is_array($result) && empty($result['destination_name']) == false
            ? (string)$result['destination_name']
            : false;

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

        if (($options['type'] ?? null) != 'theme') {
            return;
        }

        switch ($options['action'] ?? null) {
            case 'update':
                $this->themeUpdated($options);
                break;

            case 'install':
                $this->themeInstalled();
                break;
        }
    }

    /**
     * @param array $options
     *
     * @return void
     */
    protected function themeUpdated(array $options): void
    {
        if ($options['bulk'] ?? false) {
            $stylesheets = array_filter((array)($options['themes'] ?? []), 'is_string');
        } else {
            $stylesheets = array_filter([$options['theme'] ?? null], 'is_string');
        }

        $bulk = count($stylesheets) > 1;

        foreach ($stylesheets as $stylesheet) {
            $destination = $this->installResults[$stylesheet] ?? false;
            unset($this->installResults[$stylesheet]);

            if ($destination == false) {
                // Failed, skipped as up to date or incompatible, or never reached
                continue;
            }

            $theme = $this->getTheme($destination);
            if ($theme) {
                $log = Logtivity::log()
                    ->setAction('Theme Updated')
                    ->setContext($theme->get_stylesheet())
                    ->addMeta('Name', $theme->get('Name'))
                    ->addMeta('Version', $theme->get('Version'));

                $oldVersion = $this->capturedThemeData[$stylesheet]['Version'] ?? null;
                if ($oldVersion) {
                    $log->addMeta('Old Version', $oldVersion);
                }

                $log->addMeta('Bulk Update', $bulk ? 'Yes' : 'No')
                    ->addInventory()
                    ->send();
            }
        }
    }

    /**
     * @return void
     */
    protected function themeInstalled(): void
    {
        $destination = $this->installResults[''] ?? false;
        unset($this->installResults['']);

        $theme = $destination ? $this->getTheme($destination) : null;
        if ($theme == null) {
            return;
        }

        $stylesheet = $theme->get_stylesheet();

        $log = Logtivity::log()
            ->setAction('Theme Installed')
            ->setContext($stylesheet)
            ->addMeta('Name', $theme->get('Name'))
            ->addMeta('Version', $theme->get('Version'));

        $oldVersion = $this->capturedThemeData[$stylesheet]['Version'] ?? null;
        if ($oldVersion) {
            $log->addMeta('Old Version', $oldVersion);
        }

        $log->addInventory()->send();

        /*
         * WordPress installs a missing parent theme along with a child theme.
         * That install runs without naming a theme, so it is found by comparing
         * against the themes installed beforehand.
         */
        $parent = $theme->parent();
        if (
            $this->capturedAllThemes
            && $parent instanceof WP_Theme
            && $parent->exists()
            && isset($this->capturedThemeData[$parent->get_stylesheet()]) == false
        ) {
            Logtivity::log()
                ->setAction('Theme Installed')
                ->setContext($parent->get_stylesheet())
                ->addMeta('Name', $parent->get('Name'))
                ->addMeta('Version', $parent->get('Version'))
                ->addMeta('Parent Of', $stylesheet)
                ->addInventory()
                ->send();
        }
    }

    /**
     * WordPress filters the editable file types while saving a theme file in the
     * file editor, after checking the capability and nonce but before checking
     * and writing the file. Remember the file's content so the edit can be logged
     * at shutdown, only if the file changed. That also skips a PHP edit
     * WordPress reverts for causing a fatal error.
     *
     * @param string[] $defaultTypes
     * @param WP_Theme $theme
     *
     * @return string[]
     */
    public function themeFileModified($defaultTypes, $theme = null)
    {
        // No type hints: an earlier filter returning something else must not cause a fatal error
        // phpcs:disable WordPress.Security.NonceVerification.Missing -- Passive logger reads core theme-editor request after WordPress validates it.
        $action = isset($_POST['action'])
            ? sanitize_text_field(wp_unslash($_POST['action']))
            : null;
        $themeSlug = isset($_POST['theme'])
            ? sanitize_text_field(wp_unslash($_POST['theme']))
            : null;
        $file = isset($_POST['file'])
            ? sanitize_text_field(wp_unslash($_POST['file']))
            : null;
        // phpcs:enable WordPress.Security.NonceVerification.Missing

        if (
            $action == 'edit-theme-plugin-file'
            && $themeSlug
            && $file
            && $theme instanceof WP_Theme
            && validate_file($file) === 0
        ) {
            $path = $theme->get_stylesheet_directory() . '/' . $file;

            if (isset($this->editedFiles[$path]) == false && is_file($path)) {
                $this->editedFiles[$path] = [
                    'theme' => $theme->get_stylesheet(),
                    'file'  => $file,
                    'hash'  => md5_file($path),
                ];

                if (has_action('shutdown', [$this, 'sendThemeFileEdited']) === false) {
                    add_action('shutdown', [$this, 'sendThemeFileEdited']);
                }
            }
        }

        return $defaultTypes;
    }

    /**
     * Log each theme file the file editor changed in this request.
     *
     * @return void
     */
    public function sendThemeFileEdited(): void
    {
        foreach ($this->editedFiles as $path => $edit) {
            clearstatcache(true, $path);

            $hash = is_file($path) ? md5_file($path) : null;
            if ($hash == false || $hash === $edit['hash']) {
                continue;
            }

            $theme = $this->getTheme($edit['theme']);
            if ($theme) {
                Logtivity::log('Theme File Edited')
                    ->setContext($theme->get_stylesheet())
                    ->addMeta('Name', $theme->get('Name'))
                    ->addMeta('File', $edit['file'])
                    ->addMeta('Version', $theme->get('Version'))
                    ->send();
            }
        }

        $this->editedFiles = [];
    }

    /**
     * The Customizer has published a changeset. Log each setting it saved with
     * its new value, hiding values that look like passwords, keys or tokens.
     *
     * @param WP_Customize_Manager $manager
     *
     * @return void
     */
    public function themeCustomizerModified($manager): void
    {
        // No type hints: another plugin firing this hook with other arguments must not cause a fatal error
        if ($manager instanceof WP_Customize_Manager == false) {
            return;
        }

        $values = $this->getCustomizerValues($manager);
        if ($values == []) {
            // A theme switch with no other changes is logged as Theme Activated
            return;
        }

        $theme = $manager->theme();
        $log   = Logtivity::log(null, null, $this->getCustomizerUserId($manager))
            ->setAction('Theme Customizer Updated')
            ->setContext($theme->get_stylesheet())
            ->addMeta('Name', $theme->get('Name'));

        foreach ($values as $settingId => $value) {
            $log->addMeta($settingId, $value);
        }

        $log->send();
    }

    /**
     * The display value of each setting the published changeset saved
     *
     * @param WP_Customize_Manager $manager
     *
     * @return string[]
     */
    protected function getCustomizerValues(WP_Customize_Manager $manager): array
    {
        $settingIds = array_keys(
            $manager->unsanitized_post_values([
                'exclude_post_data' => true,
                'exclude_changeset' => false,
            ])
        );

        $values = [];
        foreach ($settingIds as $settingId) {
            $setting = $manager->get_setting($settingId);
            if ($setting == null) {
                continue;
            }

            $value = $manager->post_value($setting);
            if ($value === null || is_wp_error($value)) {
                // Not saved
                continue;
            }

            $settingId = (string)$settingId;
            if ($this->isSensitive($settingId)) {
                $value = '[Hidden]';
            } else {
                $value = logtivity_format_value($this->redactValue(logtivity_normalize_value($value)));
            }

            $values[$settingId] = $this->shortenValue($value);
        }

        return $values;
    }

    /**
     * A changeset scheduled for later is published by cron, with no current
     * user, so it is credited to the user who saved it.
     *
     * @param WP_Customize_Manager $manager
     *
     * @return ?int
     */
    protected function getCustomizerUserId(WP_Customize_Manager $manager): ?int
    {
        if (get_current_user_id()) {
            return null;
        }

        $changeset = get_post($manager->changeset_post_id());

        return $changeset && $changeset->post_author ? (int)$changeset->post_author : null;
    }

    /**
     * @param string $value
     *
     * @return string
     */
    protected function shortenValue(string $value): string
    {
        if (mb_strlen($value) > static::MAX_VALUE_LENGTH) {
            $value = mb_substr($value, 0, static::MAX_VALUE_LENGTH - 1) . '…';
        }

        return $value;
    }
}

new Logtivity_Theme();
