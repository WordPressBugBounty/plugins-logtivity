<?php

/**
 * Plugin Name:       PublishPress Activity
 * Plugin URI:        https://publishpress.com
 * Description:       Record activity logs across all your WordPress sites.
 * Author:            PublishPress
 * Version:           3.3.15
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       logtivity
 * Requires at least: 6.6
 * Requires PHP:      7.4
 */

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

// phpcs:disable PSR1.Files.SideEffects.FoundWithSymbols
// phpcs:disable PSR1.Classes.ClassDeclaration.MissingNamespace

if (!defined('LOGTIVITY_VERSION')) {
    define('LOGTIVITY_VERSION', '3.3.15');
}

// Libraries the plugin ships with, from lib/composer.json
if (!defined('LOGTIVITY_LIB_VENDOR_PATH')) {
    define('LOGTIVITY_LIB_VENDOR_PATH', __DIR__ . '/lib/vendor');
}
if (is_readable(LOGTIVITY_LIB_VENDOR_PATH . '/autoload.php')) {
    require_once LOGTIVITY_LIB_VENDOR_PATH . '/autoload.php';
}

class Logtivity
{
    public const ACCESS_LOGS     = 'view_logs';
    public const ACCESS_SETTINGS = 'view_log_settings';

    /**
     * @var string
     */
    protected string $version = LOGTIVITY_VERSION;

    /**
     * Integrations with other plugins
     *
     * @var array[]
     */
    protected array $integrations = [
        WP_DLM::class                 => 'Download_Monitor',
        MeprCtrlFactory::class        => 'Memberpress',
        Easy_Digital_Downloads::class => 'Easy_Digital_Downloads',
        EDD_Software_Licensing::class => 'Easy_Digital_Downloads/Licensing',
        EDD_Recurring::class          => 'Easy_Digital_Downloads/Recurring',
        FrmHooksController::class     => 'Formidable',
        PMXI_Plugin::class            => 'WP_All_Import',
        \Code_Snippets\Plugin::class  => 'Code_Snippets',
    ];

    /**
     * @var bool
     */
    protected bool $coreLoaded = false;

    public function __construct()
    {
        $this->loadCore();
        $this->activateLoggers();

        add_action('upgrader_process_complete', [$this, 'upgradeProcessComplete'], 10, 2);
        add_action('activated_plugin', [$this, 'setLogtivityToLoadFirst']);
        add_action('admin_notices', [$this, 'welcomeMessage']);
        add_action('admin_notices', [$this, 'checkForSiteUrlChange']);
        add_action('admin_enqueue_scripts', [$this, 'loadScripts']);
        add_action('admin_init', [$this, 'redirectOnActivate']);

        add_filter('plugin_action_links_' . plugin_basename(__FILE__), [$this, 'addSettingsLinkFromPluginsPage']);

        register_activation_hook(__FILE__, [$this, 'activated']);
    }

    /**
     * @return self
     */
    public static function init(): self
    {
        return new static();
    }

    /**
     * @return void
     */
    protected function loadCore(): void
    {
        if ($this->coreLoaded == false) {
            $requires = array_merge(
                $this->getFiles(__DIR__ . '/functions'),
                $this->getFiles(__DIR__ . '/Base')
            );
            foreach ($requires as $file) {
                require_once $file;
            }

            $coreFiles   = $this->getFiles(__DIR__ . '/Core');
            $initClasses = [];
            foreach ($coreFiles as $file) {
                require_once $file;
                $className = basename($file, '.php');
                if (is_callable([$className, 'init'])) {
                    $initClasses[] = $className;
                }
            }
            foreach ($initClasses as $class) {
                call_user_func([$class, 'init']);
            }

            $this->coreLoaded = true;
        }
    }

    /**
     * @return void
     */
    protected function activateLoggers(): void
    {
        add_action('plugins_loaded', function () {
            $this->loadCore();
            $this->updateCheck();

            if ($this->defaultLoggingDisabled() == false) {
                $this->loadCoreLoggers();
                $this->loadIntegrations();
            }
        });
    }

    /**
     * @param string $path
     * @param bool   $recurse
     * @param string $extension
     *
     * @return array
     */
    protected function getFiles(string $path, bool $recurse = true, string $extension = 'php'): array
    {
        if (is_dir($path)) {
            $files = new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS);
        } elseif (is_file($path)) {
            return [realpath($path)];
        } else {
            return [];
        }

        $list = [];
        foreach ($files as $file) {
            if ($file->isFile()) {
                if ($file->getExtension() == $extension) {
                    $list[] = $file->getRealPath();
                }
            } elseif ($recurse) {
                $list = array_merge($list, $this->getFiles($file->getRealPath(), $recurse, $extension));
            }
        }

        return $list;
    }

    /**
     * Review updates based on version
     *
     * @return void
     */
    public function updateCheck(): void
    {
        $currentVersion = get_option('logtivity_version');

        if (version_compare($currentVersion, '3.1.6', '<=')) {
            $this->checkCapabilities();
        }

        if ($currentVersion && version_compare($currentVersion, '3.1.7', '<=')) {
            // Default for updating sites should be no behavior change
            (new Logtivity_Options())->update(['logtivity_app_verify_url' => 0], false);
        }

        update_option('logtivity_version', $this->version);
    }

    /**
     * Custom capabilities added prior to v3.1.7
     *
     * @return void
     */
    protected function checkCapabilities(): void
    {
        $capabilities = array_filter(
            array_keys(logtivity_get_capabilities()),
            function (string $capability): bool {
                return in_array($capability, [Logtivity::ACCESS_LOGS, Logtivity::ACCESS_SETTINGS]);
            }
        );

        $administrator = get_role('administrator');
        if ($administrator) {
            if (array_search(Logtivity::ACCESS_LOGS, $capabilities) === false) {
                $administrator->add_cap(Logtivity::ACCESS_LOGS);
            }

            if (array_search(Logtivity::ACCESS_SETTINGS, $capabilities) === false) {
                $administrator->add_cap(Logtivity::ACCESS_SETTINGS);
            }
        }
    }

    /**
     * Is the default Event logging from within the plugin enabled
     *
     * @return bool
     */
    protected function defaultLoggingDisabled(): bool
    {
        return (bool)(new Logtivity_Options())->getOption('logtivity_disable_default_logging');
    }

    /**
     * @return void
     */
    protected function loadCoreLoggers(): void
    {
        $coreLoggers = $this->getFiles(__DIR__ . '/Loggers/Core');
        foreach ($coreLoggers as $logger) {
            require_once $logger;
        }
    }

    /**
     * @return void
     */
    protected function loadIntegrations(): void
    {
        $loggerFolder = __DIR__ . '/Loggers/';

        foreach ($this->integrations as $key => $folder) {
            $integrationFolder = $loggerFolder . $folder;
            if (class_exists($key)) {
                if (is_dir($integrationFolder . '/Base')) {
                    // Load any base classes
                    $baseFiles = $this->getFiles($integrationFolder . '/Base');
                    foreach ($baseFiles as $file) {
                        require_once $file;
                    }
                }

                $files = $this->getFiles($integrationFolder, false);
                foreach ($files as $file) {
                    require_once $file;
                }
            }
        }
    }

    /**
     * Main entry for registering a site using the team API Key
     *
     * @param ?string $teamApi
     * @param ?string $teamName
     * @param ?string $siteName
     * @param ?string $url
     *
     * @return null|Logtivity_Response|WP_Error
     */
    public static function registerSite(
        ?string $teamApi,
        ?string $teamName = null,
        ?string $siteName = null,
        ?string $url = null
    ) {
        $logtivityOptions = new Logtivity_Options();

        if ($logtivityOptions->getApiKey()) {
            $response = new WP_Error(
                'logtivity_register_site_error',
                __('You have already entered an API Key for this site.', 'logtivity')
            );
        } elseif ($teamApi) {
            $response = new Logtivity_Response(
                '/sites',
                [
                    'team_name' => $teamName,
                    'name'      => $siteName ?: get_bloginfo('name'),
                    'url'       => $url ?: home_url(),
                ],
                'POST',
                true,
                $teamApi
            );
            if ($response->code == 200 && $response->error == false) {
                $apikey   = $response->body['api_key'] ?? null;
                $teamName = $response->body['team_name'] ?? '*unknown*';
                $created  = $response->body['created_at'] ?? null;
                $isNew    = $response->body['is_new'] ?? null;

                if ($apikey) {
                    $logtivityOptions->update(['logtivity_site_api_key' => $apikey]);

                    // A failure from an earlier key must not outlive the new key, so check in at once.
                    $logtivityOptions->updateState([
                        'logtivity_url_hash'      => md5(home_url()),
                        'logtivity_api_key_check' => null,
                        'logtivity_last_error'    => null,
                    ]);
                    (new Logtivity_Check_For_New_Settings())->checkForNewSettings();

                    // After the check-in, so a White Label Mode name from the server applies
                    $appName = esc_html($logtivityOptions->appName());

                    $createdTimestamp = $created ? strtotime($created) : false;

                    if ($isNew) {
                        $response->message = sprintf(
                            /* translators: 1: app URL, 2: app name, 3: team name. */
                            __(
                                'This site has been created on <a href="%1$s" target="_blank">%2$s</a>'
                                . ' for team \'%3$s\'. Logging is now enabled.',
                                'logtivity'
                            ),
                            logtivity_get_app_url(),
                            $appName,
                            $teamName
                        );
                    } elseif ($createdTimestamp) {
                        $response->message = sprintf(
                            /* translators: 1: app URL, 2: app name, 3: date, 4: time, 5: team name. */
                            __(
                                'This site was found on <a href="%1$s" target="_blank">%2$s</a>.'
                                . ' It was created on %3$s at %4$s for the team \'%5$s\'. Logging is now enabled.',
                                'logtivity'
                            ),
                            logtivity_get_app_url(),
                            $appName,
                            wp_date(get_option('date_format'), $createdTimestamp),
                            wp_date(get_option('time_format'), $createdTimestamp),
                            $teamName
                        );
                    } else {
                        $response->message = sprintf(
                            /* translators: 1: app URL, 2: app name, 3: team name. */
                            __(
                                'This site was found on <a href="%1$s" target="_blank">%2$s</a>'
                                . ' for the team \'%3$s\'. Logging is now enabled.',
                                'logtivity'
                            ),
                            logtivity_get_app_url(),
                            $appName,
                            $teamName
                        );
                    }
                }
            }
        } else {
            $response = new WP_Error('logtivity_missing_data', __('Team API Key is required.', 'logtivity'));
        }

        return $response;
    }

    /**
     * @param ?string $action
     * @param ?array  $meta
     * @param ?int    $userId
     *
     * @return Logtivity_Logger
     */
    public static function log(?string $action = null, ?array $meta = null, ?int $userId = null): Logtivity_Logger
    {
        return Logtivity_Logger::log($action, $meta, $userId);
    }


    /**
     * @param WP_Upgrader $upgraderObject
     * @param array       $options
     *
     * @return void
     */
    public function upgradeProcessComplete($upgraderObject, $options): void
    {
        // No type hints: another plugin firing this hook with other arguments must not cause a fatal error
        $options = (array)$options;
        $type    = $options['type'] ?? null;
        $action = $options['action'] ?? null;

        if ($type == 'plugin' && $action == 'update') {
            $this->setLogtivityToLoadFirst();
        }
    }

    /**
     * @return void
     */
    public function setLogtivityToLoadFirst(): void
    {
        $path = str_replace(WP_PLUGIN_DIR . '/', '', __FILE__);

        $plugins = get_option('active_plugins');
        if ($plugins) {
            $key = array_search($path, $plugins);
            if ($key !== false) {
                array_splice($plugins, $key, 1);
                array_unshift($plugins, $path);
                update_option('active_plugins', $plugins);
            }
        }
    }

    /**
     * @param array $links
     *
     * @return string[]
     */
    public function addSettingsLinkFromPluginsPage(array $links): array
    {
        if (apply_filters('logtivity_hide_settings_page', false)) {
            return $links;
        }

        return array_merge(
            [
                sprintf(
                    '<a href="%s">%s</a>',
                    esc_url(admin_url('admin.php?page=logtivity-settings')),
                    esc_html__('Settings', 'logtivity')
                ),
            ],
            $links
        );
    }

    /**
     * @param bool $networkWide
     *
     * @return void
     */
    public function activated($networkWide = false): void
    {
        add_option('logtivity_activate', true, '', 'no');

        $this->checkCapabilities();
        $this->logActivated((bool)$networkWide);

        if (apply_filters('logtivity_hide_settings_page', false)) {
            return;
        }

        set_transient('logtivity-welcome-notice', true, 5);
    }

    /**
     * While this plugin was inactive its loggers weren't loaded, so the plugin
     * logger can't see its activation. Report it here, as the plugin logger would.
     *
     * @param bool $networkWide
     *
     * @return void
     */
    protected function logActivated(bool $networkWide): void
    {
        if ($this->defaultLoggingDisabled()) {
            return;
        }

        if (function_exists('get_plugin_data') == false) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        $plugin = get_plugin_data(__FILE__, false, false);

        Logtivity::log('Plugin Activated')
            ->setContext(plugin_basename(__FILE__))
            ->addMeta('Name', $plugin['Name'] ?: 'Not Set')
            ->addMeta('Version', $plugin['Version'] ?: $this->version)
            ->addMeta('Network Wide', $networkWide ? 'Yes' : 'No')
            ->addInventory()
            ->send();
    }

    /**
     * Redirect to Settings page
     *
     * @return void
     * @since 3.1.11
     *
     */
    public function redirectOnActivate()
    {
        if (get_option('logtivity_activate')) {
            delete_option('logtivity_activate');

            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- activate-multi is a core activation redirect flag.
            if (!isset($_GET['activate-multi'])) {
                wp_safe_redirect(admin_url('admin.php?page=' . Logtivity_Admin::LOGS_PAGE));
                exit;
            }
        }
    }

    /**
     * @return void
     */
    public function welcomeMessage(): void
    {
        if (get_transient('logtivity-welcome-notice')) {
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- logtivity_view() renders trusted plugin templates.
            echo logtivity_view('activation');

            delete_transient('logtivity-welcome-notice');
        }
    }

    /**
     * @return void
     */
    public function checkForSiteUrlChange(): void
    {
        $options = new Logtivity_Options();
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reads the current admin page only.
        $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';

        // Without an API key nothing was logging, and the settings page prints its own copy of this notice.
        if (
            current_user_can(static::ACCESS_SETTINGS)
            && $options->getApiKey()
            && $page !== 'logtivity-settings'
            && logtivity_has_site_url_changed()
            && $options->isWhiteLabelMode() == false
            && !get_transient('dismissed-logtivity-site-url-has-changed-notice')
        ) {
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- logtivity_view() renders trusted plugin templates.
            echo logtivity_view('site-url-changed-notice');
        }
    }

    /**
     * @return void
     */
    public function loadScripts(): void
    {
        wp_enqueue_style(
            'logtivity_admin_css',
            plugin_dir_url(__FILE__) . 'assets/admin.css',
            [],
            $this->version
        );
        wp_enqueue_script(
            'logtivity_admin_js',
            plugin_dir_url(__FILE__) . 'assets/app.js',
            ['jquery'],
            $this->version,
            true
        );
        wp_localize_script('logtivity_admin_js', 'logtivityAdminA11y', [
            'loadingLogs'   => __('Loading logs...', 'logtivity'),
            'loadLogsError' => __('Unable to load logs. Please try again.', 'logtivity'),
        ]);
        wp_localize_script('logtivity_admin_js', 'logtivityAdmin', [
            'dismissNonce' => wp_create_nonce('logtivity_dismiss_notice'),
            'unknownError' => __('An unexpected error occurred. Please try again.', 'logtivity'),
            'clearDebugLog' => __('Are you sure you want to clear the debug log?', 'logtivity'),
        ]);
    }
}

Logtivity::init();
