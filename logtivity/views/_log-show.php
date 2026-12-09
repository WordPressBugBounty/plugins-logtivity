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
<div class="lgtvy-drawer-header">
    <span><?php esc_html_e('Log overview', 'logtivity'); ?></span>
    <button
        type="button"
        class="lgtvy-icon-button js-logtivity-notice-dismiss"
        aria-label="<?php esc_attr_e('Dismiss this modal', 'logtivity'); ?>">
        <?php logtivity_icon('x'); ?>
    </button>
</div>
<div class="lgtvy-drawer-body">
    <h2 class="js-logtivity-modal-title"><?php echo esc_html($log->action); ?></h2>
    <p class="lgtvy-intro"><?php echo esc_html(logtivity_datetime($log->occurred_at)); ?></p>
    <dl class="lgtvy-detail-list">
        <?php
        $details = [
            __('Context', 'logtivity') => $log->context,
            __('User ID', 'logtivity') => $log->action_user_id,
            __('Username', 'logtivity') => $log->action_username,
        ];
        foreach ((array)json_decode($log->action_user_meta ?: '{}', true) as $key => $value) {
            $details[ucfirst(str_replace('_', ' ', $key))] = $value;
        }
        $details[__('IP', 'logtivity')] = $log->ip_address;

        $profileUrl = logtivity_user_profile_url($log->action_user_id);
        $links      = $profileUrl
            ? [__('User ID', 'logtivity') => $profileUrl, __('Username', 'logtivity') => $profileUrl]
            : [];
        foreach ($details as $label => $value) :
            if ($value === null || $value === '') {
                continue;
            }
            ?>
            <div>
                <dt><?php echo esc_html($label); ?></dt>
                <dd>
                    <?php
                    if (is_array($value) || is_object($value)) : ?>
                        <pre><?php
                            echo esc_html(wp_json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
                        ?></pre>

                    <?php elseif (isset($links[$label]) && is_scalar($value)) : ?>
                        <a href="<?php echo esc_url($links[$label]); ?>"><?php echo esc_html((string)$value); ?></a>

                    <?php elseif (is_string($value) && preg_match('#^https?://#', $value)) : ?>
                        <a target="_blank" rel="noopener noreferrer" href="<?php echo esc_url($value); ?>">
                            <?php echo esc_html($value); ?>
                        </a>

                    <?php else : ?>
                        <?php echo esc_html((string)$value); ?>

                    <?php endif; ?>

                </dd>
            </div>

        <?php endforeach; ?>

    </dl>
    <?php $logMeta = json_decode($log->meta ?: '{}', true); ?>

    <?php if ($logMeta) : ?>
        <h3 class="lgtvy-label lgtvy-meta-heading"><?php esc_html_e('Meta', 'logtivity'); ?></h3>
        <dl class="lgtvy-detail-list lgtvy-meta">
            <?php foreach ($logMeta as $key => $entry) : ?>
                <div>
                    <dt><?php echo esc_html($entry['key'] ?? $key); ?></dt>
                    <dd>
                        <?php
                        $value = is_array($entry) ? ($entry['value'] ?? '') : $entry;
                        if (is_array($value) || is_object($value)) : ?>
                            <pre><?php
                                echo esc_html(wp_json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
                            ?></pre>
                        <?php elseif (is_string($value) && preg_match('#^https?://#', ltrim($value))) : ?>
                            <a href="<?php echo esc_url($value); ?>" target="_blank" rel="noopener noreferrer">
                                <?php esc_html_e('Visit Link', 'logtivity'); ?>
                                <?php logtivity_icon('arrow-up-right'); ?>
                            </a>

                        <?php else : ?>
                            <?php echo esc_html((string)$value); ?>
                        <?php endif; ?>

                    </dd>
                </div>

            <?php endforeach; ?>

        </dl>

    <?php endif; ?>

</div>
