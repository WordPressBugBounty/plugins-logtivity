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

?>
<div class="lgtvy-table-scroll">
    <table class="lgtvy-table">
        <caption class="screen-reader-text"><?php esc_html_e('Activity logs', 'logtivity'); ?></caption>
        <colgroup>
            <col>
            <col>
            <col>
            <col class="lgtvy-date-col">
            <col class="lgtvy-actions-col">
        </colgroup>
        <thead>
            <tr>
                <th scope="col"><?php esc_html_e('Action', 'logtivity'); ?></th>
                <th scope="col"><?php esc_html_e('Context', 'logtivity'); ?></th>
                <th scope="col"><?php esc_html_e('User', 'logtivity'); ?></th>
                <th scope="col"><?php esc_html_e('Date', 'logtivity'); ?></th>
                <th scope="col">
                    <span class="screen-reader-text"><?php esc_html_e('Actions', 'logtivity'); ?></span>
                </th>
            </tr>
        </thead>
        <tbody>

            <?php foreach ($logs as $log) : ?>
                <tr>
                    <td class="lgtvy-action"><?php echo esc_html($log->action); ?></td>
                    <td class="lgtvy-context"><?php echo esc_html($log->context); ?></td>
                    <td>
                        <?php
                        $username   = (string)($log->action_username ?? $log->action_user_id);
                        $profileUrl = $username === '' ? null : logtivity_user_profile_url($log->action_user_id);
                        ?>
                        <span class="lgtvy-username">
                            <?php if ($profileUrl) : ?>
                                <a href="<?php echo esc_url($profileUrl); ?>"><?php echo esc_html($username); ?></a>
                            <?php else : ?>
                                <?php echo esc_html($username); ?>
                            <?php endif; ?>
                        </span>
                        <span class="lgtvy-ip"><?php echo esc_html($log->ip_address); ?></span>
                    </td>
                    <td class="lgtvy-date"><?php echo esc_html(logtivity_datetime($log->occurred_at)); ?></td>
                    <td class="lgtvy-row-action">
                        <button
                            type="button"
                            class="lgtvy-button lgtvy-button--text js-logtivity-view-log"
                            aria-haspopup="dialog"
                            aria-controls="logtivity-log-modal"
                            aria-label="<?php esc_attr_e('View log details', 'logtivity'); ?>">
                            <?php esc_html_e('View', 'logtivity'); ?>
                        </button>
                        <div hidden class="js-modal-content">
                            <?php
                            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted plugin template.
                            echo logtivity_view('_log-show', ['log' => $log]);
                            ?>
                        </div>
                    </td>
                </tr>

            <?php endforeach; ?>

            <?php if (!$logs) : ?>
                <tr>
                    <td colspan="5" class="lgtvy-empty">
                        <?php echo esc_html($message ?: __('No results found.', 'logtivity')); ?>
                    </td>
                </tr>

            <?php endif; ?>

        </tbody>
    </table>
</div>

<?php if ($meta->current_page ?? null) : ?>
    <nav
        class="lgtvy-pagination"
        data-current-page="<?php echo esc_attr($meta->current_page); ?>"
        aria-label="<?php esc_attr_e('Log pages', 'logtivity'); ?>">
        <span>
            <?php
            /* translators: %d: current page number. */
            printf(esc_html__('Page %d', 'logtivity'), (int)$meta->current_page);
            ?>
        </span>
        <div>
            <button
                type="button"
                <?php disabled((int)$meta->current_page, 1); ?>
                class="lgtvy-button js-logtivity-pagination"
                data-page="<?php echo esc_attr($meta->current_page - 1); ?>">
                <?php logtivity_icon('chevron-left'); ?>
                <?php esc_html_e('Previous', 'logtivity'); ?>
            </button>
            <button
                type="button"
                <?php disabled(!$hasNextPage); ?>
                class="lgtvy-button js-logtivity-pagination"
                data-page="<?php echo esc_attr($meta->current_page + 1); ?>">
                <?php esc_html_e('Next', 'logtivity'); ?>
                <?php logtivity_icon('chevron-right'); ?>
            </button>
        </div>
    </nav>

<?php endif; ?>

<div
    id="logtivity-log-modal"
    class="logtivity-modal"
    role="dialog"
    aria-modal="true"
    aria-hidden="true"
    aria-labelledby="logtivity-log-modal-title">
    <div class="logtivity-modal-dialog" tabindex="-1">
        <div class="logtivity-modal-content">
        </div>
    </div>
</div>
