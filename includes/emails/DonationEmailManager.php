<?php
/**
 * Donation Email Manager
 * 
 * Main coordinator for all donation-related emails.
 * Routes email requests to specific handlers based on payment method.
 * 
 * @package Simple_Donation_System
 * @subpackage Emails
 */

if (!defined('ABSPATH')) {
    exit;
}

class DonationEmailManager {
    
    /**
     * Send donation email
     * 
     * @param string $event Event type: 'pending', 'completed', 'subscription_created', 'recurring_payment'
     * @param string $payment_method Payment method: 'stripe', 'bacs', 'sepa-manual'
     * @param array $data Email data
     * @return bool Success
     */
    public static function send($event, $payment_method, $data) {
        // Force site locale for translations
        return self::withLocale(function() use ($event, $payment_method, $data) {
            // Route to appropriate handler
            switch ($payment_method) {
                case 'stripe':
                case 'stripe_sepa':
                case 'stripe_sepa_debit':
                    return StripeEmailHandler::handle($event, $data);
                    
                case 'bacs':
                    return BACSEmailHandler::handle($event, $data);
                    
                case 'sepa-manual':
                    return SEPAEmailHandler::handle($event, $data);
                    
                default:
                    return false;
            }
        });
    }
    
    /**
     * Execute callback with site locale
     * 
     * @param callable $callback
     * @return mixed
     */
    private static function withLocale($callback) {
        $site_locale = get_locale();
        $switched = false;
        
        if (function_exists('switch_to_locale')) {
            switch_to_locale($site_locale);
            $switched = true;
        }
        
        $result = call_user_func($callback);
        
        if ($switched && function_exists('restore_previous_locale')) {
            restore_previous_locale();
        }
        
        return $result;
    }
    
    /**
     * Disable WooCommerce emails for donation orders
     * 
     * @param bool $enabled
     * @param WC_Order $order
     * @return bool
     */
    public static function disableWooCommerceEmails($enabled, $order) {
        if (is_a($order, 'WC_Order') && $order->get_meta('_is_donation') === 'yes') {
            return false;
        }
        return $enabled;
    }
}
