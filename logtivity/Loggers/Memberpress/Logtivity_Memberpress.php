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

class Logtivity_Memberpress extends Logtivity_Abstract_Logger
{
    public function freeSubscriptionCreated($event): void
    {
        $user         = $event->get_data();
        $subscription = $this->getSubscription($user);

        if ($subscription && $subscription->gateway == 'free') {
            $product = $subscription->product();

            Logtivity::log(
                'Free Subscription Created',
                [
                    'Subscription ID' => $subscription->id,
                ]
            )
                ->setContext($product->post_title)
                ->send();
        }
    }

    protected function getSubscription($user)
    {
        foreach ($user->subscriptions() as $subscription) {
            return $subscription;
        }

        return null;
    }

    /**
     * @param $event
     *
     * @return void
     */
    public function subscriptionCreated($event): void
    {
        $subscription  = $event->get_data();
        $user          = $subscription->user();
        $product       = $subscription->product();
        $paymentMethod = $subscription->payment_method();

        Logtivity::log(
            'Subscription Created',
            [
                'Transaction Total' => $subscription->total,
                'Payment Method'    => $paymentMethod->name,
                'Subscription ID'   => $subscription->id,
            ],
            $user->ID
        )
            ->setContext($product->post_title)
            ->send();
    }

    public function subscriptionPaused($event)
    {
        $subscription = $event->get_data();
        $product      = $subscription->product();

        Logtivity::log()
            ->setAction('Subscription Paused')
            ->setContext($product->post_title)
            ->addMeta('Subscription ID', $subscription->id)
            ->send();
    }

    public function subscriptionResumed($event)
    {
        $subscription = $event->get_data();
        $product      = $subscription->product();

        Logtivity::log()
            ->setAction('Subscription Resumed')
            ->setContext($product->post_title)
            ->addMeta('Subscription ID', $subscription->id)
            ->send();
    }

    public function subscriptionStopped($event)
    {
        $subscription = $event->get_data();
        $product      = $subscription->product();

        Logtivity::log()
            ->setAction('Subscription Stopped')
            ->setContext($product->post_title)
            ->addMeta('Subscription ID', $subscription->id)
            ->send();
    }

    public function profileUpdated()
    {
        $processAccount = isset($_POST['mepr-process-account'])
            ? sanitize_text_field(wp_unslash($_POST['mepr-process-account']))
            : '';
        $nonce = isset($_POST['mepr_account_nonce'])
            ? sanitize_text_field(wp_unslash($_POST['mepr_account_nonce']))
            : '';

        if (
            MeprUtils::is_post_request()
            && $processAccount == 'Y'
            && wp_verify_nonce($nonce, 'update_account')
        ) {
            $user = new Logtivity_Wp_User();

            Logtivity::log()
                ->setAction('Profile Updated')
                ->setContext($user->getRole())
                ->send();
        }
    }

    public function transactionCreated($rowId, $args, $user_id)
    {
        (new Logtivity_Logger($user_id))
            ->setAction('Transaction Created')
            ->setContext($args['status'])
            ->addMeta('Total', $args['total'])
            ->addMeta('Transaction ID', $rowId)
            ->addMeta('Transaction Type', $args['txn_type'])
            ->addMeta('Subscription ID', $args['subscription_id'])
            ->addMeta('Product ID', $args['product_id'])
            ->send();

        return $rowId;
    }

    public function transactionUpdated($rowId, $args, $user_id)
    {
        $log = (new Logtivity_Logger($user_id))
            ->setAction('Transaction Updated')
            ->setContext($args['status']);

        if ($args['total'] != '0') {
            $log->addMeta('Total', $args['total']);
        }

        $log->addMeta('Transaction ID', $args['id'])
            ->addMeta('Transaction Type', $args['txn_type'])
            ->addMeta('Subscription ID', $args['subscription_id'])
            ->addMeta('Product ID', $args['product_id'])
            ->send();

        return $rowId;
    }

    public function emailSent($MeprBaseEmail, $values, $attachments)
    {
        (new Logtivity_Logger())
            ->setAction(wp_strip_all_tags($MeprBaseEmail->title) . ' Sent')
            ->setContext($MeprBaseEmail->to)
            ->send();
    }

    public function settingsUpdated($postData)
    {
        $slug = defined('MEPR_PLUGIN_SLUG') ? MEPR_PLUGIN_SLUG : 'memberpress/memberpress.php';
        $name = '';

        if (is_file(WP_PLUGIN_DIR . '/' . $slug)) {
            if (function_exists('get_plugin_data') == false) {
                require_once ABSPATH . 'wp-admin/includes/plugin.php';
            }

            $name = get_plugin_data(WP_PLUGIN_DIR . '/' . $slug, false, false)['Name'] ?? '';
        }

        Logtivity::log()
            ->setAction('Settings Updated')
            ->setContext($slug)
            ->addMeta('Name', $name ?: 'MemberPress')
            ->send();
    }

    /**
     * @inheritDoc
     */
    protected function registerHooks(): void
    {
        add_action('mepr-event-member-signup-completed', [$this, 'freeSubscriptionCreated']);
        add_action('mepr-event-subscription-created', [$this, 'subscriptionCreated']);
        add_action('mepr-event-subscription-paused', [$this, 'subscriptionPaused']);
        add_action('mepr-event-subscription-resumed', [$this, 'subscriptionResumed']);
        add_action('mepr-event-subscription-stopped', [$this, 'subscriptionStopped']);
        add_action('init', [$this, 'profileUpdated']);
        add_filter('mepr_create_transaction', [$this, 'transactionCreated'], 10, 3);
        add_filter('mepr_update_transaction', [$this, 'transactionUpdated'], 10, 3);
        add_action('mepr_email_sent', [$this, 'emailSent'], 10, 3);
        add_action('mepr-process-options', [$this, 'settingsUpdated'], 10, 1);
    }
}

new Logtivity_Memberpress();
