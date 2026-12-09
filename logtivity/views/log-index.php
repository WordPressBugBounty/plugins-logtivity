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

$adminOptions = new Logtivity_Options();
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted plugin template.
echo logtivity_view('_admin-header');
?>
<h1><?php esc_html_e('Logs', 'logtivity'); ?></h1>

<?php if (!$adminOptions->getApiKey()) : ?>
    <p class="lgtvy-intro">
        <?php
        /* translators: %s: app name. */
        printf(
            esc_html__(
                "This site isn't sending activity to %s yet.",
                'logtivity'
            ),
            esc_html($adminOptions->appName())
        );
        ?>
    </p>
    <?php
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted plugin template.
    echo logtivity_view('welcome');
    ?>

<?php else : ?>
    <p class="lgtvy-intro"><?php esc_html_e('Everything recorded on this site, newest first.', 'logtivity'); ?></p>
    <div class="lgtvy-card lgtvy-log-card">
        <form
            id="logtivity-log-index-search-form"
            class="lgtvy-filters"
            method="get"
            action="<?php echo esc_url(admin_url('admin-ajax.php')); ?>">
            <input type="hidden" name="action" value="logtivity_log_index_filter">
            <?php wp_nonce_field('logtivity_log_index_filter', 'logtivity_log_index_nonce'); ?>
            <input id="logtivity_page" type="hidden" name="page">
            <label for="logtivity-search-action">
                <?php esc_html_e('Search', 'logtivity'); ?>
                <span class="lgtvy-search-field">
                    <?php logtivity_icon('search'); ?>
                    <input
                        id="logtivity-search-action"
                        type="search"
                        name="search_action"
                        placeholder="<?php esc_attr_e('User Created or %keyword%', 'logtivity'); ?>">
                </span>
            </label>
            <label for="logtivity-search-context">
                <?php esc_html_e('Context', 'logtivity'); ?>
                <span class="lgtvy-search-field">
                    <?php logtivity_icon('tag'); ?>
                    <input
                        id="logtivity-search-context"
                        type="search"
                        name="search_context"
                        placeholder="<?php esc_attr_e('admin or %keyword%', 'logtivity'); ?>">
                </span>
            </label>
            <label for="logtivity-search-user">
                <?php esc_html_e('User', 'logtivity'); ?>
                <span class="lgtvy-search-field">
                    <?php logtivity_icon('user'); ?>
                    <input
                        id="logtivity-search-user"
                        type="search"
                        name="action_user"
                        placeholder="<?php esc_attr_e('User ID / Username / IP Address', 'logtivity'); ?>">
                </span>
            </label>
            <button class="screen-reader-text" type="submit"><?php esc_html_e('Search logs', 'logtivity'); ?></button>
        </form>
        <div
            id="logtivity-log-index"
            role="region"
            aria-live="polite"
            aria-busy="true"
            aria-label="<?php esc_attr_e('Log results', 'logtivity'); ?>">
        </div>
    </div>

<?php endif; ?>

<?php
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted plugin template.
echo logtivity_view('_admin-footer');
