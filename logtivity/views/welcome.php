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

$adminOptions = new Logtivity_Options(); ?>
<div class="lgtvy-welcome-layout">
    <div class="lgtvy-stack">
        <div class="lgtvy-card lgtvy-welcome">
            <div class="lgtvy-pad-lg">
                <h2>
                    <?php
                    /* translators: %s: plugin name. */
                    printf(
                        esc_html__(
                            'Welcome to %s! We make activity logs simple!',
                            'logtivity'
                        ),
                        esc_html($adminOptions->pluginName())
                    );
                    ?>
                </h2>

                <p class="lgtvy-intro">
                    <?php esc_html_e("Here's how to start your activity log for this site:", 'logtivity'); ?>
                </p>
            </div>

            <?php if (!$adminOptions->isWhiteLabelMode()) : ?>
                <ol class="lgtvy-manual-steps">
                    <li>
                        <span>1</span>
                        <div>
                            <strong>
                                <?php esc_html_e('Create a PublishPress Activity account or log in', 'logtivity'); ?>
                            </strong>
                            <p class="lgtvy-help"><?php esc_html_e('The trial runs for 10 days.', 'logtivity'); ?></p>
                        </div>
                        <div class="lgtvy-actions">
                            <a
                                class="lgtvy-button"
                                href="<?php echo esc_url(logtivity_get_app_url() . '/login'); ?>"
                                target="_blank"
                                rel="noopener noreferrer">
                                <?php esc_html_e('Log in to PublishPress Activity', 'logtivity'); ?>
                            </a>
                            <a
                                class="lgtvy-button lgtvy-button--trial"
                                href="<?php echo esc_url(logtivity_get_app_url() . '/register'); ?>"
                                target="_blank"
                                rel="noopener noreferrer">
                                <?php esc_html_e('Start your free 10 day trial', 'logtivity'); ?>
                                <?php logtivity_icon('arrow-up-right'); ?>
                            </a>
                        </div>
                    </li>
                    <li>
                        <span>2</span>
                        <div>
                            <strong><?php esc_html_e('Get your API Key', 'logtivity'); ?></strong>
                            <p class="lgtvy-help">
                                <?php
                                esc_html_e(
                                    'The "Add Site" instructions show where to find it in your account.',
                                    'logtivity'
                                );
                                ?>
                            </p>
                        </div>
                        <a
                            class="lgtvy-button"
                            href="https://activity.publishpress.com/docs/connect-your-site-to-logtivity/"
                            target="_blank"
                            rel="noopener noreferrer">
                            <?php esc_html_e('Read the "Add Site" instructions', 'logtivity'); ?>
                            <?php logtivity_icon('arrow-up-right'); ?>
                        </a>
                    </li>
                    <li>
                        <span>3</span>
                        <div>
                            <strong><?php esc_html_e('Add your API Key on this site', 'logtivity'); ?></strong>
                            <p class="lgtvy-help">
                                <?php
                                /* translators: %s: plugin name. */
                                printf(
                                    esc_html__('Paste it into the %s Settings area and logging starts.', 'logtivity'),
                                    esc_html($adminOptions->pluginName())
                                );
                                ?>
                            </p>
                        </div>
                        <a
                            class="lgtvy-button"
                            href="<?php echo esc_url(admin_url('admin.php?page=logtivity-settings')); ?>">
                            <?php esc_html_e('Open Settings', 'logtivity'); ?>
                            <?php logtivity_icon('arrow-right'); ?>
                        </a>
                    </li>
                </ol>
            <?php else : ?>
                <p class="lgtvy-pad-lg">
                    <a href="<?php echo esc_url(admin_url('admin.php?page=logtivity-settings')); ?>">
                        <?php esc_html_e('Add your API Key in Settings.', 'logtivity'); ?>
                    </a>
                </p>

            <?php endif; ?>

            <div class="lgtvy-team-row">
                <?php logtivity_icon('users'); ?>
                <span><?php esc_html_e('Already have a team API key?', 'logtivity'); ?></span>
                <a href="<?php echo esc_url(admin_url('admin.php?page=logtivity-register-site')); ?>">
                    <?php esc_html_e('Register this site', 'logtivity'); ?>
                </a>
            </div>
        </div>
        <div class="lgtvy-card lgtvy-example">
            <div class="lgtvy-card-heading">
                <h3><?php esc_html_e("What you'll see once connected", 'logtivity'); ?></h3>
                <span class="lgtvy-badge"><?php esc_html_e('Example', 'logtivity'); ?></span>
            </div>
            <div class="lgtvy-table-scroll">
                <table class="lgtvy-table">
                    <thead>
                        <tr>
                            <th scope="col"><?php esc_html_e('Action', 'logtivity'); ?></th>
                            <th scope="col"><?php esc_html_e('Context', 'logtivity'); ?></th>
                            <th scope="col"><?php esc_html_e('User', 'logtivity'); ?></th>
                            <th scope="col"><?php esc_html_e('Date', 'logtivity'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="lgtvy-action"><?php esc_html_e('User logged in', 'logtivity'); ?></td>
                            <td>admin</td>
                            <td>admin<span class="lgtvy-ip">203.0.113.42</span>
                            </td>
                            <td class="lgtvy-date">
                                <?php echo esc_html(logtivity_datetime('2026-11-10 02:49:00')); ?>
                            </td>
                        </tr>
                        <tr>
                            <td class="lgtvy-action"><?php esc_html_e('Plugin Activated', 'logtivity'); ?></td>
                            <td><?php echo esc_html($adminOptions->pluginName()); ?></td>
                            <td>admin<span class="lgtvy-ip">203.0.113.42</span>
                            </td>
                            <td class="lgtvy-date">
                                <?php echo esc_html(logtivity_datetime('2026-11-10 02:21:00')); ?>
                            </td>
                        </tr>
                        <tr>
                            <td class="lgtvy-action"><?php esc_html_e('Post Published', 'logtivity'); ?></td>
                            <td><?php esc_html_e('Autumn opening hours', 'logtivity'); ?></td>
                            <td>mira.okafor<span class="lgtvy-ip">198.51.100.7</span>
                            </td>
                            <td class="lgtvy-date">
                                <?php echo esc_html(logtivity_datetime('2026-11-09 17:58:00')); ?>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php if (!$adminOptions->isWhiteLabelMode()) : ?>
        <aside class="lgtvy-card lgtvy-pad-lg lgtvy-why">
            <h3><?php esc_html_e('Why a hosted activity log', 'logtivity'); ?></h3>
            <ul>
                <li>
                    <?php logtivity_icon('database'); ?>
                    <div>
                        <strong><?php esc_html_e('Nothing piles up on your server', 'logtivity'); ?></strong>
                        <p class="lgtvy-help">
                            <?php esc_html_e(
                                "PublishPress Activity is a hosted service, so you don't need to store huge amounts of " .
                                "data on your own server.",
                                'logtivity'
                            ); ?>
                        </p>
                    </div>
                </li>
                <li>
                    <?php logtivity_icon('layout-dashboard'); ?>
                    <div>
                        <strong><?php esc_html_e('One place for every site', 'logtivity'); ?></strong>
                        <p class="lgtvy-help">
                            <?php esc_html_e(
                                "PublishPress Activity's dashboard lets you monitor changes and activity across all " .
                                "your WordPress sites.",
                                'logtivity'
                            ); ?>
                        </p>
                    </div>
                </li>
                <li>
                    <?php logtivity_icon('bell'); ?>
                    <div>
                        <strong><?php esc_html_e('Alerts for any action', 'logtivity'); ?></strong>
                        <p class="lgtvy-help">
                            <?php
                            esc_html_e(
                                'For example, you can get a Slack notification for all Administrator logins.',
                                'logtivity'
                            );
                            ?>
                        </p>
                    </div>
                </li>
                <li>
                    <?php logtivity_icon('chart-column'); ?>
                    <div>
                        <strong><?php esc_html_e('Charts from your logs', 'logtivity'); ?></strong>
                        <p class="lgtvy-help">
                            <?php esc_html_e('Visualise the actions made on your site with ease.', 'logtivity'); ?>
                        </p>
                    </div>
                </li>
            </ul>
        </aside>
    <?php endif; ?>

</div>
