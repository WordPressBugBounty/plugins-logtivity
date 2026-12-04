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
$logsPage = $adminOptions->isWhiteLabelMode() ? 'lgtvy-logs' : 'logtivity'; ?>
<div class="notice notice-info is-dismissible">
    <p>
        <strong>
            <?php
            /* translators: %s: plugin name. */
            printf(
                esc_html__('Welcome to %s! We make activity logs simple!', 'logtivity'),
                esc_html($adminOptions->pluginName())
            );
            ?>
        </strong>
        <?php esc_html_e("Here's how to start your activity log for this site.", 'logtivity'); ?>
        <a href="<?php echo esc_url(admin_url('admin.php?page=' . $logsPage)); ?>">
            <?php esc_html_e('Start setup', 'logtivity'); ?>
        </a>
    </p>
</div>
