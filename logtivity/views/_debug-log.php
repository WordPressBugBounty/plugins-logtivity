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

$debugLogEntries = (new Logtivity_Debug_Log())->recent();
$debugEnabled = (new Logtivity_Options())->getOption('logtivity_enable_debug_mode');
$downloadUrl = wp_nonce_url(
    admin_url('admin-post.php?action=logtivity_download_debug_log'),
    'logtivity_download_debug_log',
    'logtivity_download_debug_log'
);
?>
<div id="logtivity-debug-log" class="lgtvy-card lgtvy-debug"<?php echo $debugEnabled ? '' : ' hidden'; ?>>
    <div class="lgtvy-card-heading">
        <h3><?php esc_html_e('Debug Log', 'logtivity'); ?></h3>
        <div class="lgtvy-actions">

            <?php if ($debugLogEntries) : ?>
                <a id="logtivity-download-debug-log" class="lgtvy-button" href="<?php echo esc_url($downloadUrl); ?>">
                    <?php logtivity_icon('download'); ?>
                    <?php esc_html_e('Download Debug Log', 'logtivity'); ?>
                </a>

            <?php endif; ?>

            <button
                id="logtivity-clear-debug-log"
                class="lgtvy-button lgtvy-button--danger"
                type="submit"
                form="logtivity-clear-debug-log-form">
                <?php esc_html_e('Clear Debug Log', 'logtivity'); ?>
            </button>
        </div>
    </div>

    <?php foreach ($debugLogEntries as $entry) : ?>
        <?php $responseCode = $entry['response_code'] ?? null; ?>
        <div class="lgtvy-debug-entry">
            <div class="lgtvy-debug-summary">
                <span class="lgtvy-mono">
                    <?php echo esc_html(($entry['method'] ?? '') . ' ' . ($entry['endpoint'] ?? '')); ?>
                </span>
                <span class="lgtvy-badge <?php echo $responseCode === 200 ? 'lgtvy-badge--success' : ''; ?>">
                    <?php
                    echo $responseCode === null ? esc_html__(
                        'Response not captured',
                        'logtivity'
                    ) : esc_html(
                        sprintf(
                            '%s - %s (%sms)',
                            $responseCode,
                            $entry['response_message'] ?? '',
                            $entry['response_time_ms'] ?? ''
                        )
                    );
                    ?>
                </span>
                <time><?php echo esc_html($entry['timestamp'] ?? ''); ?></time>
            </div>

            <?php if ($responseCode === null) : ?>
                <p class="lgtvy-help"><?php esc_html_e('Sent without waiting for a response.', 'logtivity'); ?></p>
            <?php endif; ?>

            <pre><?php
                esc_html_e('Request:', 'logtivity');
                echo ' ' . esc_html(wp_json_encode($entry['request_body'] ?? null));
            ?></pre>

            <?php if ($responseCode !== null) : ?>
                <pre><?php
                    esc_html_e('Response:', 'logtivity');
                    echo ' ' . esc_html(wp_json_encode($entry['response_body'] ?? null));
                ?></pre>
            <?php endif; ?>
        </div>

    <?php endforeach; ?>

    <?php if (!$debugLogEntries) : ?>
        <p class="lgtvy-pad lgtvy-help">
            <?php esc_html_e('The debug log will appear here after an API call has been made.', 'logtivity'); ?>
        </p>
    <?php endif; ?>

</div>
