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
$logsPage     = $adminOptions->isWhiteLabelMode() ? 'lgtvy-logs' : 'logtivity';
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted plugin template.
echo logtivity_view('_admin-header');
?>
<h1><?php esc_html_e('Register This Site', 'logtivity'); ?></h1>
<p class="lgtvy-intro">
    <?php
    /* translators: %s: app name. */
    printf(
        esc_html__(
            'Add this site to an existing %s team in one step.',
            'logtivity'
        ),
        esc_html($adminOptions->appName())
    );
    ?>
</p>

<?php if ($adminOptions->getApiKey()) : ?>
    <div class="lgtvy-notice lgtvy-notice--info">
        <?php logtivity_icon('info'); ?>
        <div>
            <strong><?php esc_html_e('The API Key has already been set', 'logtivity'); ?></strong>
            <p><?php esc_html_e('This site is registered. Manage it from Settings.', 'logtivity'); ?></p>
        </div>
    </div>

<?php else : ?>
    <div class="lgtvy-settings-grid">
        <div class="lgtvy-section-label">
            <h3><?php esc_html_e('Team API key', 'logtivity'); ?></h3>
            <p class="lgtvy-help">
                <?php esc_html_e('One key for your whole team, useful when you set up many sites.', 'logtivity'); ?>
            </p>
        </div>
        <div class="lgtvy-card">
            <form
                action="<?php echo esc_url(admin_url('admin-ajax.php')); ?>"
                id="logtivity-register-site"
                data-logs-url="<?php echo esc_url(admin_url('admin.php?page=' . $logsPage)); ?>"
                data-redirect-text="<?php esc_attr_e('Opening your logs…', 'logtivity'); ?>"
                method="post">
                <?php wp_nonce_field('logtivity_register_site', 'logtivity_register_site'); ?>
                <input type="hidden" name="action" value="logtivity_register_site">
                <div class="lgtvy-pad">
                    <div class="lgtvy-notice lgtvy-notice--info lgtvy-notice--inline">
                        <?php logtivity_icon('info'); ?>
                        <p>
                            <?php
                            /* translators: %s: app name. */
                            printf(
                                esc_html__(
                                    'If you already have an account with %s, you can register this site using ' .
                                    'your team API key. You can find this value by logging into your account ' .
                                    'and navigating to the',
                                    'logtivity'
                                ),
                                esc_html($adminOptions->appName())
                            );
                            ?> <a
                                href="<?php echo esc_url(logtivity_get_app_url() . '/team-settings'); ?>"
                                target="_blank"
                                rel="noopener noreferrer"><?php esc_html_e('Team Settings page', 'logtivity'); ?></a>.
                        </p>
                    </div>
                    <label for="logtivity_team_api_key" class="lgtvy-space-lg">
                        <?php esc_html_e('Team API Key', 'logtivity'); ?>
                    </label>
                    <input
                        id="logtivity_team_api_key"
                        name="logtivity_team_api_key"
                        type="text"
                        class="lgtvy-field lgtvy-mono"
                        placeholder="<?php esc_attr_e('Paste your team API key', 'logtivity'); ?>"
                        autocomplete="off"
                        spellcheck="false"
                        required>
                </div>
                <div class="lgtvy-card-footer">
                    <button type="submit" class="lgtvy-button lgtvy-button--primary">
                        <?php esc_html_e('Register Site', 'logtivity'); ?>
                    </button>
                    <span class="lgtvy-help">
                        <?php esc_html_e('The result appears here after you register.', 'logtivity'); ?>
                    </span>
                </div>
            </form>
            <div id="logtivity-register-response" role="status" aria-live="polite" aria-atomic="true" hidden>
            </div>
        </div>
        <div class="lgtvy-section-label">
            <h3><?php esc_html_e('Other ways to connect', 'logtivity'); ?></h3>
            <p class="lgtvy-help"><?php esc_html_e('Pick whichever matches your account.', 'logtivity'); ?></p>
        </div>
        <div class="lgtvy-card lgtvy-switches">
            <div class="lgtvy-switch-row">
                <div>
                    <strong><?php esc_html_e('I have an API Key for this site', 'logtivity'); ?></strong>
                    <p class="lgtvy-help"><?php esc_html_e('Paste the Site API Key into Settings.', 'logtivity'); ?></p>
                </div>
                <a class="lgtvy-button" href="<?php echo esc_url(admin_url('admin.php?page=logtivity-settings')); ?>">
                    <?php esc_html_e('Open Settings', 'logtivity'); ?>
                    <?php logtivity_icon('arrow-right'); ?>
                </a>
            </div>

            <?php if (!$adminOptions->isWhiteLabelMode()) : ?>
                <div class="lgtvy-switch-row">
                    <div>
                        <strong><?php esc_html_e("I don't have an account yet", 'logtivity'); ?></strong>
                        <p class="lgtvy-help">
                            <?php esc_html_e('Create one, then come back with your key.', 'logtivity'); ?>
                        </p>
                    </div>
                    <a
                        class="lgtvy-button lgtvy-button--trial"
                        href="<?php echo esc_url(logtivity_get_app_url() . '/register'); ?>"
                        target="_blank"
                        rel="noopener noreferrer">
                        <?php esc_html_e('Start your free 10 day trial', 'logtivity'); ?>
                        <?php logtivity_icon('arrow-up-right'); ?>
                    </a>
                </div>
            <?php endif; ?>

        </div>
    </div>

<?php endif; ?>
<?php
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted plugin template.
echo logtivity_view('_admin-footer');
