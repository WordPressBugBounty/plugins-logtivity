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
$api = new Logtivity_Api();
$apiKey = $adminOptions->getApiKey();
$options = $adminOptions->getOptions();
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted plugin template.
echo logtivity_view('_admin-header');
?>
<h1><?php esc_html_e('Settings', 'logtivity'); ?></h1>
<p class="lgtvy-intro">
    <?php
    /* translators: %s: app name. */
    printf(
        esc_html__(
            'How this site connects to %s and what it sends.',
            'logtivity'
        ),
        esc_html($adminOptions->appName())
    );
    ?>
</p>

<?php if ($apiKey && logtivity_has_site_url_changed()) : ?>
    <div class="lgtvy-notice lgtvy-notice--danger">
        <?php logtivity_icon('octagon-alert'); ?>
        <div>
            <strong><?php esc_html_e("We've detected a change in your site URL.", 'logtivity'); ?></strong>
            <p>
                <?php esc_html_e(
                    "As a precaution, we've stopped logging. Click Update Settings to start recording again.",
                    'logtivity'
                ); ?>
            </p>
        </div>
    </div>

<?php endif; ?>

<?php if (logtivity_url_environment_mismatch()) : ?>
    <div class="lgtvy-notice lgtvy-notice--danger">
        <?php logtivity_icon('octagon-alert'); ?>
        <div>
            <strong>
                <?php esc_html_e('The connection is misconfigured and logging has stopped.', 'logtivity'); ?>
            </strong>
            <p>
                <?php
                /* translators: 1: application URL, 2: API URL. */
                printf(
                    esc_html__(
                        'Your App URL (%1$s) and API URL (%2$s) point to different environments. ' .
                        'Set both LOGTIVITY_APP_URL and LOGTIVITY_API_URL to the same environment, ' .
                        'or remove both constants.',
                        'logtivity'
                    ),
                    esc_html(logtivity_get_app_url()),
                    esc_html(logtivity_get_api_url())
                );
                ?>
            </p>
        </div>
    </div>

<?php elseif (!logtivity_is_production()) : ?>
    <div class="lgtvy-notice lgtvy-notice--warning">
        <?php logtivity_icon('triangle-alert'); ?>
        <div>
            <strong>
                <?php esc_html_e('This site is not sending logs to the production application.', 'logtivity'); ?>
            </strong>
            <p>
                <?php esc_html_e('See your dashboard at', 'logtivity'); ?> <a
                    target="_blank"
                    rel="noopener noreferrer"
                    href="<?php echo esc_url(logtivity_get_app_url()); ?>"
                ><?php esc_html_e('PublishPress Activity dashboard', 'logtivity'); ?></a>.
            </p>
        </div>
    </div>

<?php endif; ?>

<form
    id="logtivity-settings-form"
    method="post"
    action="<?php echo esc_url(admin_url('admin-ajax.php?action=logtivity_update_settings')); ?>">
    <?php wp_nonce_field('logtivity_update_settings', 'logtivity_update_settings'); ?>
    <div class="lgtvy-settings-grid">
        <div class="lgtvy-section-label">
            <h3><?php esc_html_e('Connection', 'logtivity'); ?></h3>
            <p class="lgtvy-help">
                <?php
                /* translators: %s: app name. */
                printf(
                    esc_html__(
                        'Links this site to your %s account.',
                        'logtivity'
                    ),
                    esc_html($adminOptions->appName())
                );
                ?>
            </p>
        </div>
        <div class="lgtvy-card lgtvy-pad lgtvy-connection <?php echo !$apiKey ? 'lgtvy-connection--empty' : ''; ?>">
            <label for="logtivity_site_api_key"><?php esc_html_e('Site API Key', 'logtivity'); ?></label>
            <input
                id="logtivity_site_api_key"
                name="logtivity_site_api_key"
                type="text"
                class="lgtvy-field lgtvy-mono"
                value="<?php echo esc_attr($apiKey); ?>"
                placeholder="<?php esc_attr_e("Paste this site's API Key", 'logtivity'); ?>"
                <?php echo has_filter('logtivity_site_api_key') ? 'readonly' : ''; ?>
                autocomplete="off"
                spellcheck="false">
            <?php logtivity_option_lock('logtivity_site_api_key'); ?>
            <div class="lgtvy-connection-help">

                <?php if ($apiKey) : ?>
                    <?php logtivity_connection_pill(); ?>
                <?php else : ?>
                    <span class="lgtvy-status lgtvy-status--none">
                        <span>
                        </span>
                        <?php esc_html_e("Enter this site's API Key", 'logtivity'); ?>
                    </span>
                <?php endif; ?>

                <p class="lgtvy-help">
                    <?php esc_html_e(
                        "You can find this value by logging into your account and navigating to " .
                        "this site's settings page.",
                        'logtivity'
                    ); ?>
                </p>
            </div>
            <?php if ($apiKey && $api->getConnectionStatus() !== 'success') : ?>
                <p class="lgtvy-help"><?php echo esc_html($api->getConnectionMessage()); ?></p>
            <?php endif; ?>

            <?php if (!$apiKey) : ?>
                <p class="lgtvy-help lgtvy-connection-alt">
                    <?php esc_html_e('Setting up several sites?', 'logtivity'); ?> <a
                        href="<?php echo esc_url(admin_url('admin.php?page=logtivity-register-site')); ?>">
                        <?php esc_html_e('Register this site', 'logtivity'); ?>
                    </a> <?php esc_html_e('with your team API key instead.', 'logtivity'); ?>
                </p>
            <?php endif; ?>

        </div>

        <div class="lgtvy-section-label">
            <h3><?php esc_html_e('User data', 'logtivity'); ?></h3>
            <p class="lgtvy-help">
                <?php
                esc_html_e(
                    'Choose which details about the acting user are stored with each log.',
                    'logtivity'
                );
                ?>
            </p>
        </div>
        <div class="lgtvy-card lgtvy-switches">
            <?php
            logtivity_switch(
                'logtivity_should_store_user_id',
                __(
                    'Store User ID',
                    'logtivity'
                ),
                __(
                    "Include the user's ID in each logged action.",
                    'logtivity'
                )
            );
            logtivity_switch(
                'logtivity_should_log_profile_link',
                __(
                    'Store Profile Link',
                    'logtivity'
                ),
                __(
                    "Include a link to the user's profile in each logged action.",
                    'logtivity'
                )
            );
            logtivity_switch(
                'logtivity_should_log_username',
                __(
                    'Store Username',
                    'logtivity'
                ),
                __(
                    "Include the user's username in each logged action.",
                    'logtivity'
                )
            );
            logtivity_switch(
                'logtivity_should_store_ip',
                __(
                    'Store IP Address',
                    'logtivity'
                ),
                __(
                    "Include the user's IP address in each logged action.",
                    'logtivity'
                )
            );
            ?>
        </div>

        <div class="lgtvy-section-label">
            <h3><?php esc_html_e('Site URL check', 'logtivity'); ?></h3>
            <p class="lgtvy-help">
                <?php esc_html_e('Protects your logs when a site is cloned to staging.', 'logtivity'); ?>
            </p>
        </div>
        <div class="lgtvy-card lgtvy-switches">
            <?php
            logtivity_switch(
                'logtivity_app_verify_url',
                __(
                    'Verify Site URL',
                    'logtivity'
                ),
                sprintf(
                    /* translators: 1: app name, 2: app name. */
                    __(
                        'When messages are sent to %1$s, the site URL is checked against the URL %2$s has on file ' .
                        'for this API Key. If they do not match, logging is paused.',
                        'logtivity'
                    ),
                    $adminOptions->appName(),
                    $adminOptions->appName()
                )
            );
            ?>
        </div>

        <div class="lgtvy-section-label">
            <h3><?php esc_html_e('Disable Individual Logs', 'logtivity'); ?></h3>
            <p class="lgtvy-help"><?php esc_html_e("Stop recording actions you don't need.", 'logtivity'); ?></p>
        </div>
        <div class="lgtvy-card lgtvy-pad">
            <label for="logtivity_disable_individual_logs"><?php esc_html_e('Actions to skip', 'logtivity'); ?></label>
            <textarea
                id="logtivity_disable_individual_logs"
                name="logtivity_disable_individual_logs"
                class="lgtvy-field lgtvy-mono"
                rows="5"
                placeholder="<?php esc_attr_e("User Logged In\nUser Created && subscriber", 'logtivity'); ?>"
                <?php echo has_filter('logtivity_disable_individual_logs') ? 'readonly' : ''; ?>><?php
                    echo esc_textarea($options['logtivity_disable_individual_logs'] ?? '');
                ?></textarea>
            <?php logtivity_option_lock('logtivity_disable_individual_logs'); ?>
            <p class="lgtvy-help lgtvy-space">
                <?php esc_html_e(
                    'List the action names, one per line. To specify the context field as well, ' .
                    'separate the action and context keywords with an && symbol.',
                    'logtivity'
                ); ?>
            </p>

            <?php if (!$adminOptions->isWhiteLabelMode()) : ?>
                <p class="lgtvy-help lgtvy-space-sm">
                    <?php esc_html_e(
                        'If you have multiple sites on PublishPress Activity and would rather control disabled ' .
                        'logs globally, go to the',
                        'logtivity'
                    ); ?> <a
                        href="<?php echo esc_url(logtivity_get_app_url() . '/team-settings/activity-log-settings'); ?>"
                        target="_blank"
                        rel="noopener noreferrer">
                        <?php esc_html_e('Activity Log Settings page', 'logtivity'); ?>
                    </a> <?php esc_html_e('in your PublishPress Activity dashboard.', 'logtivity'); ?>
                </p>
            <?php endif; ?>

        </div>

        <div class="lgtvy-section-label">
            <h3><?php esc_html_e('Troubleshooting', 'logtivity'); ?></h3>
            <p class="lgtvy-help">
                <?php esc_html_e('For diagnosing connection problems with support.', 'logtivity'); ?>
            </p>
        </div>
        <div class="lgtvy-card lgtvy-switches">
            <?php
            logtivity_switch(
                'logtivity_enable_debug_mode',
                __(
                    'Enable debug mode',
                    'logtivity'
                ),
                __(
                    'Records a history of request and response data for API calls to a debug ' .
                    'log file (wp-content/uploads/logtivity-logs/debug.log), viewable below. ' .
                    'Response details are only captured for calls that already wait for a ' .
                    'response (periodic settings check-ins, roughly every 10 minutes); other ' .
                    'calls log the outgoing request only. Enabling this does not affect ' .
                    'performance.',
                    'logtivity'
                )
            );
            ?>
        </div>
    </div>
    <div class="lgtvy-save-bar">
        <div>
            <button id="submit" name="submit" type="submit" class="lgtvy-button lgtvy-button--primary">
                <?php esc_html_e('Update Settings', 'logtivity'); ?>
            </button>
            <?php if (!$apiKey) : ?>
                <span class="lgtvy-help">
                    <?php esc_html_e('Logging starts once a valid API Key is saved.', 'logtivity'); ?>
                </span>
            <?php endif; ?>
        </div>
    </div>
    <div class="lgtvy-debug-row">
        <?php
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted plugin template.
        echo logtivity_view('_debug-log');
        ?>
    </div>
</form>
<form id="logtivity-clear-debug-log-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <input type="hidden" name="action" value="logtivity_clear_debug_log">
    <?php wp_nonce_field('logtivity_clear_debug_log', 'logtivity_clear_debug_log'); ?>
</form>
<?php
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted plugin template.
echo logtivity_view('_admin-footer');
