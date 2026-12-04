<?php

/**
 * @package   Logtivity
 * @contact   logtivity.io, hello@logtivity.io
 * @copyright 2024-2026 Logtivity. All rights reserved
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

$adminOptions = new Logtivity_Options();
$logsPage = $adminOptions->isWhiteLabelMode() ? 'lgtvy-logs' : 'logtivity';
$tabs = [];
if (!apply_filters('logtivity_hide_from_menu', false) && current_user_can(Logtivity::ACCESS_LOGS)) {
    $tabs[$logsPage] = __('Logs', 'logtivity');
}
if (!apply_filters('logtivity_hide_settings_page', false) && current_user_can(Logtivity::ACCESS_SETTINGS)) {
    $tabs['logtivity-settings'] = __('Settings', 'logtivity');
}
if (!$adminOptions->getApiKey() && current_user_can(Logtivity::ACCESS_SETTINGS)) {
    $tabs['logtivity-register-site'] = __('Register Site', 'logtivity');
}
$activePage = $GLOBALS['plugin_page'] ?? $logsPage;
// The logs page isn't registered when the plugin is hidden, so link the logo to the first available tab
$logoPage = array_key_first($tabs);
?>
<div class="wrap lgtvy">
    <header class="lgtvy-header">

        <?php if (!$adminOptions->isWhiteLabelMode()) : ?>
            <a class="lgtvy-logo"
                <?php if ($logoPage) : ?>
                href="<?php echo esc_url(admin_url('admin.php?page=' . $logoPage)); ?>"
                <?php endif; ?>>
                <img
                    src="<?php echo esc_url(plugins_url('assets/publishpress-logo.png', dirname(__FILE__))); ?>"
                    alt="PublishPress Activity"
                    width="191"
                    height="32">
            </a>

        <?php endif; ?>

        <nav class="lgtvy-tabs" aria-label="<?php esc_attr_e('Activity log navigation', 'logtivity'); ?>">

            <?php foreach ($tabs as $slug => $label) : ?>
                <a
                    href="<?php echo esc_url(admin_url('admin.php?page=' . $slug)); ?>"
                    <?php if ($activePage === $slug) : ?>
                    aria-current="page"
                    <?php endif; ?>>
                    <?php echo esc_html($label); ?>
                </a>
            <?php endforeach; ?>

        </nav>
        <div class="lgtvy-header-links">
            <?php logtivity_connection_pill(); ?>

            <?php if (!$adminOptions->isWhiteLabelMode()) : ?>
                <a href="<?php echo esc_url(logtivity_get_app_url()); ?>" target="_blank" rel="noopener noreferrer">
                    <?php esc_html_e('PublishPress Activity Dashboard', 'logtivity'); ?>
                    <?php logtivity_icon('arrow-up-right'); ?>
                </a>
                <a href="https://logtivity.io/docs/" target="_blank" rel="noopener noreferrer">
                    <?php esc_html_e('Documentation', 'logtivity'); ?>
                    <?php logtivity_icon('arrow-up-right'); ?>
                </a>

            <?php endif; ?>

        </div>
    </header>
    <main class="lgtvy-main">
        <hr class="wp-header-end">
