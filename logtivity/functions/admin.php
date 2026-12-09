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

/**
 * Print one inline SVG icon. The path data is from Lucide (ISC license).
 *
 * @param string $name
 *
 * @return void
 */
function logtivity_icon(string $name): void
{
    $paths = [
        'chart-column' => '<path d="M3 3v16a2 2 0 0 0 2 2h16" />'
        . '<path d="M18 17V9" />'
        . '<path d="M13 17V5" />'
        . '<path d="M8 17v-3" />',
        'arrow-up-right' => '<path d="M7 7h10v10" />'
        . '<path d="M7 17 17 7" />',
        'arrow-right' => '<path d="M5 12h14" />'
        . '<path d="m12 5 7 7-7 7" />',
        'search' => '<circle cx="11" cy="11" r="8" />'
        . '<path d="m21 21-4.3-4.3" />',
        'tag' => '<path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 '
            . '.586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 '
            . '0 0-3.42z" />'
        . '<circle cx="7.5" cy="7.5" r=".5" fill="currentColor" />',
        'user' => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2" />'
        . '<circle cx="12" cy="7" r="4" />',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />'
        . '<circle cx="9" cy="7" r="4" />'
        . '<path d="M22 21v-2a4 4 0 0 0-3-3.87" />'
        . '<path d="M16 3.13a4 4 0 0 1 0 7.75" />',
        'chevron-left' => '<path d="m15 18-6-6 6-6" />',
        'chevron-right' => '<path d="m9 18 6-6-6-6" />',
        'chevron-down' => '<path d="m6 9 6 6 6-6" />',
        'x' => '<path d="M18 6 6 18" />'
        . '<path d="m6 6 12 12" />',
        'check' => '<path d="M20 6 9 17l-5-5" />',
        'lock' => '<rect width="18" height="11" x="3" y="11" rx="2" ry="2" />'
        . '<path d="M7 11V7a5 5 0 0 1 10 0v4" />',
        'info' => '<circle cx="12" cy="12" r="10" />'
        . '<path d="M12 16v-4" />'
        . '<path d="M12 8h.01" />',
        'triangle-alert' => '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3" />'
        . '<path d="M12 9v4" />'
        . '<path d="M12 17h.01" />',
        'octagon-alert' => '<path d="M12 16h.01" />'
        . '<path d="M12 8v4" />'
        . '<path d="M15.312 2a2 2 0 0 1 1.414.586l4.688 4.688A2 2 0 0 1 22 '
            . '8.688v6.624a2 2 0 0 1-.586 1.414l-4.688 4.688a2 2 0 0 1-1.414.586H8.688a2 '
            . '2 0 0 1-1.414-.586l-4.688-4.688A2 2 0 0 1 2 15.312V8.688a2 2 0 0 1 '
            . '.586-1.414l4.688-4.688A2 2 0 0 1 8.688 2z" />',
        'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />'
        . '<polyline points="7 10 12 15 17 10" />'
        . '<line x1="12" x2="12" y1="15" y2="3" />',
        'database' => '<ellipse cx="12" cy="5" rx="9" ry="3" />'
        . '<path d="M3 5V19A9 3 0 0 0 21 19V5" />'
        . '<path d="M3 12A9 3 0 0 0 21 12" />',
        'layout-dashboard' => '<rect width="7" height="9" x="3" y="3" rx="1" />'
        . '<rect width="7" height="5" x="14" y="3" rx="1" />'
        . '<rect width="7" height="9" x="14" y="12" rx="1" />'
        . '<rect width="7" height="5" x="3" y="16" rx="1" />',
        'bell' => '<path d="M10.268 21a2 2 0 0 0 3.464 0" />'
        . '<path d="M3.262 15.326A1 1 0 0 0 4 17h16a1 1 0 0 0 .74-1.673C19.41 13.956 '
            . '18 12.499 18 8A6 6 0 0 0 6 8c0 4.499-1.411 5.956-2.738 7.326" />',
    ];

    if (isset($paths[$name])) {
        echo '<svg class="lgtvy-icon" width="16" height="16" viewBox="0 0 24 24" ' .
        'fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" ' .
        'stroke-linejoin="round" aria-hidden="true" focusable="false">';
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG paths, never user input.
        echo $paths[$name];
        echo '</svg>';
    }
}

/**
 * Print the connection status pill for the header and the settings page.
 *
 * @return void
 */
function logtivity_connection_pill(): void
{
    $options = new Logtivity_Options();
    $status = $options->getApiKey() ? (new Logtivity_Api())->getConnectionStatus() : 'none';
    $statuses = [
        'success' => [__('Connected', 'logtivity'), 'success'],
        'paused' => [__('Logging is paused', 'logtivity'), 'paused'],
        'staging' => [__('Staging site', 'logtivity'), 'staging'],
        'fail' => [__('Connection failed', 'logtivity'), 'fail'],
        'none' => [__('Not connected', 'logtivity'), 'none'],
    ];
    [$label, $modifier] = $statuses[$status] ?? $statuses['fail'];
    echo '<span class="lgtvy-status lgtvy-status--' . esc_attr($modifier) . '"><span></span>'
        . esc_html($label) . '</span>';
}

/**
 * Print the "set in code" note when a filter overrides the option.
 *
 * @param string $key
 *
 * @return void
 */
function logtivity_option_lock(string $key): void
{
    if (has_filter($key)) {
        echo '<p class="lgtvy-lock">';
        logtivity_icon('lock');
        esc_html_e('This option has been set in code.', 'logtivity');
        echo '</p>';
    }
}

/**
 * The profile screen of the user a log names, while that user still exists
 * and the viewer may edit them
 *
 * @param mixed $userId
 *
 * @return ?string
 */
function logtivity_user_profile_url($userId): ?string
{
    $userId = (int)$userId;

    if ($userId > 0 && get_userdata($userId)) {
        // Empty when the viewer may not edit this user
        return get_edit_user_link($userId) ?: null;
    }

    return null;
}

/**
 * Print one settings row with a checkbox drawn as a switch.
 *
 * @param string $key
 * @param string $label
 * @param string $description
 *
 * @return void
 */
function logtivity_switch(string $key, string $label, string $description): void
{
    $locked = has_filter($key);
    echo '<div class="lgtvy-switch-row"><div><label for="' . esc_attr($key) . '">' . esc_html($label) . '</label>';
    if ($key === 'logtivity_enable_debug_mode') {
        echo ' <span class="lgtvy-badge">' . esc_html__('Recommended off', 'logtivity') . '</span>';
    }
    echo '<p class="lgtvy-help">' . esc_html($description) . '</p>';
    logtivity_option_lock($key);
    echo '</div><input type="hidden" name="' . esc_attr($key) . '" value="0">';
    echo '<input class="lgtvy-switch" type="checkbox" role="switch" id="' . esc_attr($key)
        . '" name="' . esc_attr($key) . '" value="1" ';
    checked((bool)(new Logtivity_Options())->getOption($key));
    disabled($locked);
    echo '></div>';
}
