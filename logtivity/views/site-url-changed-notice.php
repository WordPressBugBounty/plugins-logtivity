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
?>
<div
    class="notice notice-error is-dismissible"
    notice="logtivity-site-url-has-changed-notice"
    dismiss-until="<?php echo esc_attr(WEEK_IN_SECONDS); ?>">
    <p>
        <strong>
            <?php
            /* translators: %s: plugin name. */
            printf(
                esc_html__("%s: We've detected a change in your site URL.", 'logtivity'),
                esc_html($adminOptions->pluginName())
            );
            ?>
        </strong>
        <?php esc_html_e(
            "As a precaution, we've stopped logging. Click Update Settings to start recording again.",
            'logtivity'
        ); ?>
        <a href="<?php echo esc_url(admin_url('admin.php?page=logtivity-settings')); ?>">
            <?php esc_html_e('Open Settings', 'logtivity'); ?>
        </a>
    </p>
</div>
