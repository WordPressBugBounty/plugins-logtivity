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

class Logtivity_Core extends Logtivity_Abstract_Logger
{
    /**
     * @var string[]
     */
    protected array $ignoredOptions = [
        '_edd_table_check',
        '_wp_suggested_policy_text_has_changed',
        'action_scheduler_lock_async-request-runner',
        'active_plugins',
        'admin_email_lifespan',
        'adminhash',
        'akismet_spam_count',
        'allowedthemes',
        'auto_plugin_theme_update_emails',
        'cron',
        'db_upgraded',
        'delete_blog_hash',
        'fresh_site',
        'ftp_credentials',
        'gmt_offset',
        'jetpack_next_sync_time_sync',
        'jetpack_plugin_api_action_links',
        'jetpack_protect_blocked_attempts',
        'jetpack_sync_settings_dedicated_sync_enabled',
        'jetpack_updates_sync_checksum',
        'jp_sync_last_success_sync',
        'jp_sync_retry_after_sync',
        'limit_login_retries',
        'mepr_coupons_expire_last_run',
        'mepr_groups_db_cleanup_last_run',
        'mepr_products_db_cleanup_last_run',
        'mepr_rules_db_cleanup_last_run',
        'post_views_count',
        'postman_state',
        'recently_activated',
        'recently_edited',
        'rewrite_rules',
        'rxpp_blocked_methods_count',
        'stats_cache',
        'uninstall_plugins',
        'woocommerce_marketplace_suggestions',
        'wordfence_syncAttackDataAttempts',
        'wp_all_export_pro_addons_not_included',
        'wp_force_deactivated_plugins',
        'wpcf7',
        'ws_form_css',
    ];

    /**
     * @var string[]
     */
    protected array $ignoredWildcardOptions = [
        'auto_updater',
        'cache',
        'cron',
        'edd_api',
        'edd_sl',
        'frm_',
        'last_run',
        'logtivity_api',
        'logtivity_app',
        'logtivity_custom_plugin_name',
        'logtivity_disable',
        'logtivity_enable',
        'logtivity_global',
        'logtivity_hide_plugin_from_ui',
        'logtivity_last_settings_check_in_at',
        'logtivity_latest_response',
        'logtivity_settings',
        'logtivity_should',
        'logtivity_site_api_key',
        'logtivity_state',
        'logtivity_url_hash',
        'logtivity_version',
        'queue',
        'sync',
        'transient',
        'wpe',
    ];

    /**
     * Settings pages that come with WordPress. Saves from these are logged with
     * the context Core:<page>, and saves from other pages with the page name.
     *
     * @var string[]
     */
    protected array $coreOptionPages = [
        'discussion',
        'general',
        'media',
        'options',
        'privacy',
        'reading',
        'writing',
    ];

    /**
     * @var bool
     */
    protected bool $optionLogging = false;

    /**
     * The settings page being saved through options.php, once WordPress has
     * checked its nonce. Option changes are gathered while this is set.
     *
     * @var ?string
     */
    protected ?string $settingsPage = null;

    /**
     * @var bool[]
     */
    protected array $settingsSeen = [];

    /**
     * @var array
     */
    protected array $settingsOld = [];

    /**
     * @var array
     */
    protected array $settingsNew = [];

    /**
     * True while the Customizer publishes a changeset. Its settings are logged
     * together by the theme logger, so options aren't logged one at a time.
     *
     * @var bool
     */
    protected bool $customizerPublishing = false;

    /**
     * Values of options about to be deleted
     *
     * @var array
     */
    protected array $deletingOptions = [];

    /**
     * Old and new version of a core update that succeeded in this request
     *
     * @var ?string[]
     */
    protected ?array $coreUpdate = null;

    /**
     * True during the REST request that previews a legacy widget's form
     *
     * @var bool
     */
    protected bool $widgetPreview = false;

    /**
     * Each menu's name and items before this request changed them, by menu ID
     *
     * @var array[]
     */
    protected array $menuSnapshots = [];

    /**
     * Menus saved in this request, by ID. They are logged even when nothing in
     * them changed, as a save of the menu itself always was.
     *
     * @var bool[]
     */
    protected array $savedMenus = [];

    /**
     * @inheritDoc
     */
    protected function registerHooks(): void
    {
        $this->optionLogging = (bool)(new Logtivity_Options())->getOption('logtivity_enable_options_table_logging');

        // Core updates
        add_action('_core_updated_successfully', [$this, 'coreUpdatedSuccessfully'], 1, 1);
        add_action('upgrader_process_complete', [$this, 'upgradeProcessComplete'], 10, 2);

        // Menus
        add_action('wp_create_nav_menu', [$this, 'menuCreated'], 10, 2);
        add_action('wp_update_nav_menu', [$this, 'menuUpdated'], 10, 2);
        add_action('delete_nav_menu', [$this, 'menuDeleted'], 10, 3);
        add_action('edit_terms', [$this, 'menuRenaming'], 10, 2);
        add_filter('rest_pre_insert_nav_menu_item', [$this, 'restMenuItemSaving'], 10, 2);
        add_action('before_delete_post', [$this, 'menuItemDeleting'], 10, 2);
        add_action('customize_save', [$this, 'customizerMenusSaving'], 1, 0);
        add_action('shutdown', [$this, 'sendMenusUpdated']);
        add_filter('pre_set_theme_mod_nav_menu_locations', [$this, 'menuLocationsUpdated'], 10, 2);

        // Settings pages and individual options
        add_action('check_admin_referer', [$this, 'settingsSaveVerified'], 10, 2);
        add_action('added_option', [$this, 'optionAdded'], 10, 2);
        add_action('updated_option', [$this, 'optionUpdated'], 10, 3);
        add_action('delete_option', [$this, 'optionDeleting'], 10, 1);
        add_action('deleted_option', [$this, 'optionDeleted'], 10, 1);
        add_action('shutdown', [$this, 'sendSettingsUpdated']);
        add_action('customize_save', [$this, 'customizerPublishStarting'], 1, 0);
        add_action('customize_save_after', [$this, 'customizerPublishFinished'], 1, 0);

        add_action('permalink_structure_changed', [$this, 'permalinksUpdated'], 10, 2);

        // Widgets
        add_filter('rest_request_before_callbacks', [$this, 'restRequestStarting'], 10, 3);
        add_filter('rest_request_after_callbacks', [$this, 'restRequestFinished'], 10, 3);
        add_filter('widget_update_callback', [$this, 'widgetUpdated'], 10, 4);
    }

    // Core updates

    /**
     * update_core() passes the new version. The global still holds the old one
     * until the next request.
     *
     * @param string $newVersion
     *
     * @return void
     */
    public function coreUpdatedSuccessfully($newVersion): void
    {
        $this->coreUpdate = [
            'old' => (string)($GLOBALS['wp_version'] ?? ''),
            'new' => (string)$newVersion,
        ];
    }

    /**
     * Core_Upgrader fires this whether or not the update worked, and again when
     * it rolls back a failed update, so only an update that reported success,
     * to a different version, is logged.
     *
     * @param WP_Upgrader $upgrader
     * @param array       $options
     *
     * @return void
     */
    public function upgradeProcessComplete($upgrader, $options): void
    {
        $options = (array)$options;

        if (
            ($options['type'] ?? null) === 'core'
            && ($options['action'] ?? null) === 'update'
            && $this->coreUpdate
        ) {
            $update           = $this->coreUpdate;
            $this->coreUpdate = null;

            if ($update['old'] !== $update['new']) {
                Logtivity::log('WP Core Updated')
                    ->setContext($update['new'])
                    ->addMeta('Old Version', $update['old'])
                    ->addMeta('New Version', $update['new'])
                    ->send();
            }
        }
    }

    // Menus

    /**
     * @param int   $menuId
     * @param array $menuData
     *
     * @return void
     */
    public function menuCreated($menuId, $menuData = null): void
    {
        Logtivity::log('Menu Created')
            ->setContext($menuData['menu-name'] ?? $this->getMenuName($menuId))
            ->addMeta('Menu ID', $menuId)
            ->send();
    }

    /**
     * Saving a menu fires this twice on the Menus screen: with the menu's data
     * before its items are saved, then with none once they are. The items are
     * recorded at the first, and compared with what was saved at the second.
     * Where the second never comes, the menu is logged at shutdown.
     *
     * @param int    $menuId
     * @param ?array $menuData
     *
     * @return void
     */
    public function menuUpdated($menuId, $menuData = null): void
    {
        $menuId = (int)$menuId;

        if (isset($menuData['menu-name'])) {
            $this->snapshotMenu($menuId);
            $this->savedMenus[$menuId] = true;
        } elseif (isset($this->menuSnapshots[$menuId])) {
            $this->sendMenuUpdated($menuId);
        }
    }

    /**
     * Fires before a menu's name is saved, so the old name is recorded
     *
     * @param int    $termId
     * @param string $taxonomy
     *
     * @return void
     */
    public function menuRenaming($termId, $taxonomy = ''): void
    {
        if ($taxonomy === 'nav_menu') {
            $this->snapshotMenu((int)$termId);
        }
    }

    /**
     * The REST API saves one menu item at a time, without a menu save
     *
     * @param object          $preparedItem
     * @param WP_REST_Request $request
     *
     * @return object
     */
    public function restMenuItemSaving($preparedItem, $request)
    {
        $menuIds = [];
        if ($request instanceof WP_REST_Request) {
            $menuIds[] = (int)$request->get_param('menus');

            if ($request->get_param('id')) {
                $menuIds = array_merge($menuIds, $this->getItemMenuIds((int)$request->get_param('id')));
            }
        }

        foreach (array_filter($menuIds) as $menuId) {
            $this->snapshotMenu((int)$menuId);
        }

        return $preparedItem;
    }

    /**
     * A menu item is deleted from the Menus screen, the Customizer or the REST
     * API, or along with the post or page it links to
     *
     * @param int     $postId
     * @param WP_Post $post
     *
     * @return void
     */
    public function menuItemDeleting($postId, $post = null): void
    {
        if (($post->post_type ?? get_post_type($postId)) === 'nav_menu_item') {
            foreach ($this->getItemMenuIds((int)$postId) as $menuId) {
                $this->snapshotMenu($menuId);
            }
        }
    }

    /**
     * @param int $itemId
     *
     * @return int[]
     */
    protected function getItemMenuIds(int $itemId): array
    {
        $menuIds = wp_get_object_terms($itemId, 'nav_menu', ['fields' => 'ids']);

        return is_array($menuIds) ? array_map('intval', $menuIds) : [];
    }

    /**
     * The Customizer saves menus and their items as separate settings, in no
     * set order, so every menu is recorded before any of them is saved
     *
     * @return void
     */
    public function customizerMenusSaving(): void
    {
        foreach (wp_get_nav_menus() as $menu) {
            $this->snapshotMenu((int)$menu->term_id);
        }
    }

    /**
     * @return void
     */
    public function sendMenusUpdated(): void
    {
        foreach (array_keys($this->menuSnapshots + $this->savedMenus) as $menuId) {
            $this->sendMenuUpdated($menuId);
        }
    }

    /**
     * @param int $menuId
     *
     * @return void
     */
    protected function sendMenuUpdated(int $menuId): void
    {
        $saved  = $this->savedMenus[$menuId] ?? false;
        $before = $this->menuSnapshots[$menuId] ?? null;

        unset($this->savedMenus[$menuId], $this->menuSnapshots[$menuId]);

        $after = $this->getMenuState($menuId);
        if ($after === null) {
            // Deleted, and Menu Deleted says so
            return;
        }

        $changes = $before ? $this->getMenuChanges($before, $after) : [];

        if ($saved || $changes) {
            Logtivity::log('Menu Updated')
                ->setContext($after['name'])
                ->addMeta('Menu ID', $menuId)
                ->addMetaIf($changes['added'] ?? null, 'Items Added', implode(', ', $changes['added'] ?? []))
                ->addMetaIf($changes['removed'] ?? null, 'Items Removed', implode(', ', $changes['removed'] ?? []))
                ->addMetaIf($changes['reordered'] ?? null, 'Items Reordered', 'Yes')
                ->addChanges($changes['changed'] ?? [])
                ->send();
        }
    }

    /**
     * Keeps the first state seen in this request, from before anything changed
     *
     * @param int $menuId
     *
     * @return void
     */
    protected function snapshotMenu(int $menuId): void
    {
        if ($menuId > 0 && isset($this->menuSnapshots[$menuId]) == false) {
            $state = $this->getMenuState($menuId);

            if ($state) {
                $this->menuSnapshots[$menuId] = $state;
            }
        }
    }

    /**
     * @param int $menuId
     *
     * @return ?array The menu's name and its published items, by item ID, in menu order
     */
    protected function getMenuState(int $menuId): ?array
    {
        $menu = wp_get_nav_menu_object($menuId);
        if ($menu == false) {
            return null;
        }

        $items = [];
        foreach ((array)wp_get_nav_menu_items($menu->term_id) as $item) {
            $items[(int)$item->ID] = [
                'title'  => (string)$item->title,
                'url'    => (string)$item->url,
                'parent' => (int)$item->menu_item_parent,
                'order'  => (int)$item->menu_order,
            ];
        }

        uasort($items, function (array $a, array $b): int {
            return $a['order'] <=> $b['order'];
        });

        return [
            'name'  => $menu->name,
            'items' => $items,
        ];
    }

    /**
     * @param array $before
     * @param array $after
     *
     * @return array Item titles added and removed, whether the remaining items
     *               were reordered, and changes in the form logtivity_diff() returns
     */
    protected function getMenuChanges(array $before, array $after): array
    {
        $oldItems = $before['items'];
        $newItems = $after['items'];

        $kept      = array_intersect_key($oldItems, $newItems);
        $oldFields = [];
        $newFields = [];
        foreach (array_keys($kept) as $itemId) {
            $label = $this->getMenuItemLabel($itemId, $oldItems, $oldFields);

            $oldFields[$label] = $this->getMenuItemFields($oldItems[$itemId], $oldItems);
            $newFields[$label] = $this->getMenuItemFields($newItems[$itemId], $newItems);
        }

        $changed = logtivity_diff(['Name' => $before['name']], ['Name' => $after['name']])
            + logtivity_diff($oldFields, $newFields);

        $changes = [
            'added'     => array_column(array_diff_key($newItems, $oldItems), 'title'),
            'removed'   => array_column(array_diff_key($oldItems, $newItems), 'title'),
            'reordered' => array_keys($kept) !== array_keys(array_intersect_key($newItems, $oldItems)),
            'changed'   => $changed,
        ];

        return array_filter($changes);
    }

    /**
     * @param int   $itemId
     * @param array $items
     * @param array $labelsUsed
     *
     * @return string Unique among the labels used so far
     */
    protected function getMenuItemLabel(int $itemId, array $items, array $labelsUsed): string
    {
        $label = 'Item ' . ($items[$itemId]['title'] !== '' ? $items[$itemId]['title'] : '#' . $itemId);

        return isset($labelsUsed[$label]) ? $label . ' (#' . $itemId . ')' : $label;
    }

    /**
     * @param array $item
     * @param array $items The menu's items, to name the parent
     *
     * @return string[]
     */
    protected function getMenuItemFields(array $item, array $items): array
    {
        $parent = $item['parent'];

        return [
            'Title'  => $item['title'],
            'URL'    => $item['url'],
            'Parent' => $parent ? ($items[$parent]['title'] ?? '#' . $parent) : '',
        ];
    }

    /**
     * @param int     $termId
     * @param int     $ttId
     * @param WP_Term $deletedTerm
     *
     * @return void
     */
    public function menuDeleted($termId, $ttId, $deletedTerm): void
    {
        // Its items were deleted first, which isn't an update
        unset($this->menuSnapshots[(int)$termId], $this->savedMenus[(int)$termId]);

        Logtivity::log('Menu Deleted')
            ->setContext($deletedTerm instanceof WP_Term ? $deletedTerm->name : null)
            ->addMeta('Menu ID', $termId)
            ->send();
    }

    /**
     * @param array $locations
     * @param array $oldLocations
     *
     * @return array
     */
    public function menuLocationsUpdated($locations, $oldLocations)
    {
        $changes = logtivity_diff($this->getMenuLocations($oldLocations), $this->getMenuLocations($locations));

        if ($changes) {
            Logtivity::log('Menu Locations Updated')
                ->setContext(get_stylesheet())
                ->addChanges($changes)
                ->send();
        }

        return $locations;
    }

    /**
     * Assigned menus keyed by location name
     *
     * @param ?array $locations Menu IDs keyed by location slug
     *
     * @return string[]
     */
    protected function getMenuLocations($locations): array
    {
        $registered = get_registered_nav_menus();

        $menus = [];
        foreach ((array)$locations as $location => $menuId) {
            if ($menuId) {
                $menus[$registered[$location] ?? $location] = $this->getMenuName($menuId);
            }
        }

        return $menus;
    }

    /**
     * @param int $menuId
     *
     * @return string
     */
    protected function getMenuName($menuId): string
    {
        $menu = wp_get_nav_menu_object($menuId);

        return $menu ? $menu->name : 'ID ' . $menuId;
    }

    // Settings pages and individual options

    /**
     * options.php checks the nonce for the page being saved before it updates
     * any options. Once that passes, option changes are gathered for one
     * Settings Updated log, sent at shutdown.
     *
     * @param string    $action
     * @param false|int $result
     *
     * @return void
     */
    public function settingsSaveVerified($action, $result): void
    {
        if ($result == false || ($GLOBALS['pagenow'] ?? null) !== 'options.php') {
            return;
        }

        // phpcs:disable WordPress.Security.NonceVerification.Missing -- WordPress has just verified the nonce
        $optionPage = isset($_POST['option_page'])
            ? sanitize_text_field(wp_unslash($_POST['option_page']))
            : '';
        $postAction = isset($_POST['action'])
            ? sanitize_text_field(wp_unslash($_POST['action']))
            : '';
        // phpcs:enable WordPress.Security.NonceVerification.Missing

        $expected = $optionPage === 'options' ? 'update-options' : $optionPage . '-options';

        if ($optionPage && $postAction === 'update' && $action === $expected) {
            $this->settingsPage = $optionPage;
        }
    }

    /**
     * Settings page saves are always logged, with the options that changed.
     * Their old and new values are included only when option logging is on.
     *
     * @return void
     */
    public function sendSettingsUpdated(): void
    {
        if ($this->settingsPage === null) {
            return;
        }

        // One level deep gives one entry per changed option
        $changedOptions = logtivity_diff($this->settingsOld, $this->settingsNew, 1);

        if ($changedOptions) {
            $context = in_array($this->settingsPage, $this->coreOptionPages, true)
                ? 'Core:' . $this->settingsPage
                : $this->settingsPage;

            $log = Logtivity::log('Settings Updated')->setContext($context);

            if ($this->optionLogging) {
                $log->addChanges($this->getChanges($this->settingsOld, $this->settingsNew));
            } else {
                foreach ($changedOptions as $option => $change) {
                    if (array_key_exists('old', $change) == false) {
                        $log->addMeta((string)$option, 'Added');
                    } elseif (array_key_exists('new', $change) == false) {
                        $log->addMeta((string)$option, 'Deleted');
                    } else {
                        $log->addMeta((string)$option, 'Changed');
                    }
                }
            }

            $log->send();
        }

        $this->settingsPage = null;
        $this->settingsSeen = [];
        $this->settingsOld  = [];
        $this->settingsNew  = [];
    }

    /**
     * @return void
     */
    public function customizerPublishStarting(): void
    {
        $this->customizerPublishing = true;
    }

    /**
     * @return void
     */
    public function customizerPublishFinished(): void
    {
        $this->customizerPublishing = false;
    }

    /**
     * @param string $option
     * @param mixed  $value
     *
     * @return void
     */
    public function optionAdded($option, $value): void
    {
        $this->optionChanged((string)$option, false, null, true, $value, 'Option Added');
    }

    /**
     * @param string $option
     * @param mixed  $oldValue
     * @param mixed  $newValue
     *
     * @return void
     */
    public function optionUpdated($option, $oldValue, $newValue): void
    {
        $this->optionChanged((string)$option, true, $oldValue, true, $newValue, 'Option Updated');
    }

    /**
     * @param string $option
     *
     * @return void
     */
    public function optionDeleting($option): void
    {
        $option = (string)$option;

        if ($this->watchingOptions() && $this->ignoreOption($option) == false) {
            $this->deletingOptions[$option] = get_option($option);
        }
    }

    /**
     * @param string $option
     *
     * @return void
     */
    public function optionDeleted($option): void
    {
        $option = (string)$option;

        if (array_key_exists($option, $this->deletingOptions)) {
            $oldValue = $this->deletingOptions[$option];
            unset($this->deletingOptions[$option]);

            $this->optionChanged($option, true, $oldValue, false, null, 'Option Deleted');
        }
    }

    /**
     * During a settings page save the change is added to the Settings Updated
     * log. Otherwise it is logged on its own when option logging is on.
     *
     * @param string $option
     * @param bool   $hasOld
     * @param mixed  $oldValue
     * @param bool   $hasNew
     * @param mixed  $newValue
     * @param string $action
     *
     * @return void
     */
    protected function optionChanged(
        string $option,
        bool $hasOld,
        $oldValue,
        bool $hasNew,
        $newValue,
        string $action
    ): void {
        if ($this->watchingOptions() == false || $this->ignoreOption($option)) {
            return;
        }

        if ($this->settingsPage !== null) {
            if (isset($this->settingsSeen[$option]) == false) {
                $this->settingsSeen[$option] = true;
                if ($hasOld) {
                    $this->settingsOld[$option] = $oldValue;
                }
            }

            if ($hasNew) {
                $this->settingsNew[$option] = $newValue;
            } else {
                unset($this->settingsNew[$option]);
            }

            return;
        }

        if ($this->customizerPublishing == false && $this->shouldLogOptionRequest()) {
            $changes = $this->getChanges(
                $hasOld ? [$option => $oldValue] : [],
                $hasNew ? [$option => $newValue] : []
            );

            if ($changes) {
                Logtivity::log($action)
                    ->setContext($option)
                    ->addChanges($changes)
                    ->send();
            }
        }
    }

    /**
     * Option hooks fire for every option write, transients included, so this
     * is checked before anything else
     *
     * @return bool
     */
    protected function watchingOptions(): bool
    {
        return $this->settingsPage !== null || $this->optionLogging;
    }

    /**
     * Individual option changes are logged for admin, REST and WP-CLI requests
     * that change something, but not for page views or cron.
     *
     * @return bool
     */
    protected function shouldLogOptionRequest(): bool
    {
        if (wp_doing_cron()) {
            return false;
        }

        if (defined('WP_CLI') && WP_CLI) {
            return true;
        }

        $method = $this->getRequestMethod();
        if ($method === '' || $method === 'GET') {
            return false;
        }

        return is_admin() || (defined('REST_REQUEST') && REST_REQUEST);
    }

    /**
     * @param string $option
     *
     * @return bool
     */
    protected function ignoreOption(string $option): bool
    {
        if (in_array($option, $this->ignoredOptions, true)) {
            return true;
        }

        foreach ($this->ignoredWildcardOptions as $wildcard) {
            if (strpos($option, $wildcard) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return string
     */
    private function getRequestMethod(): string
    {
        return isset($_SERVER['REQUEST_METHOD'])
            ? strtoupper(sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'])))
            : '';
    }

    // Permalinks

    /**
     * @param string $oldStructure
     * @param string $newStructure
     *
     * @return void
     */
    public function permalinksUpdated($oldStructure, $newStructure): void
    {
        Logtivity::log()
            ->setAction('Permalinks Updated')
            ->setContext($this->getPermalinkStructure((string)$newStructure))
            ->addMeta('Old Structure', $this->getPermalinkStructure((string)$oldStructure))
            ->send();
    }

    /**
     * @param string $structure
     *
     * @return string
     */
    private function getPermalinkStructure(string $structure): string
    {
        return $structure ?: 'Plain';
    }

    // Widgets

    /**
     * The block widget editor renders a legacy widget's form through this
     * endpoint as it is edited, running widget_update_callback without saving.
     *
     * @param mixed           $response
     * @param array           $handler
     * @param WP_REST_Request $request
     *
     * @return mixed
     */
    public function restRequestStarting($response, $handler, $request)
    {
        if (
            $request instanceof WP_REST_Request
            && preg_match('#^/wp/v2/widget-types/[^/]+/encode$#', $request->get_route())
        ) {
            $this->widgetPreview = true;
        }

        return $response;
    }

    /**
     * @param mixed           $response
     * @param array           $handler
     * @param WP_REST_Request $request
     *
     * @return mixed
     */
    public function restRequestFinished($response, $handler, $request)
    {
        $this->widgetPreview = false;

        return $response;
    }

    /**
     * $instance is false when the widget rejected the change or an earlier
     * filter cancelled the save.
     *
     * @param array|false $instance
     * @param array       $newInstance
     * @param array       $oldInstance
     * @param WP_Widget   $widget
     *
     * @return array|false
     */
    public function widgetUpdated($instance, $newInstance, $oldInstance, $widget)
    {
        if (
            is_array($instance)
            && $widget instanceof WP_Widget
            && $this->widgetPreview == false
            && $widget->is_preview() == false
        ) {
            $changes = $this->getChanges((array)$oldInstance, $instance);

            if ($changes) {
                $title   = is_string($instance['title'] ?? null) ? $instance['title'] : '';
                $sidebar = $this->getWidgetSidebarName($widget);

                Logtivity::log('Widget Updated')
                    ->setContext($title ?: $widget->name)
                    ->addMeta('Widget', $widget->name)
                    ->addMeta('Widget ID', $widget->id)
                    ->addMetaIf($sidebar, 'Sidebar', $sidebar)
                    ->addChanges($changes)
                    ->send();
            }
        }

        return $instance;
    }

    /**
     * @param WP_Widget $widget
     *
     * @return ?string
     */
    protected function getWidgetSidebarName(WP_Widget $widget): ?string
    {
        global $wp_registered_sidebars;

        $sidebarId = is_active_widget(false, $widget->id, $widget->id_base, true);

        return $sidebarId ? ($wp_registered_sidebars[$sidebarId]['name'] ?? $sidebarId) : null;
    }
}

new Logtivity_Core();
