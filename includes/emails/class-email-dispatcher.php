<?php
/**
 * Email Dispatcher
 * 
 * Routes email requests to the appropriate handler based on payment method and event
 * 
 * @package Simple_Donation_System
 * @subpackage Emails
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Email Dispatcher Class
 * 
 * Clean, simple router for emails
 */
class Email_Dispatcher {
    
    /**
     * Send email with locale handling
     * 
     * @param string $email_type Email type (pending, completed, subscription_created, payment_processed)
     * @param string $payment_method Payment method (bacs, sepa-manual, stripe, etc.)
     * @param array $data Email data
     * @return bool
     */
    public static function send($email_type, $payment_method, $data) {
        
        // Wrap in locale handler
        $result = self::with_locale(function() use ($email_type, $payment_method, $data) {
            return self::dispatch_email($email_type, $payment_method, $data);
        });
        
        return $result;
    }
    
    /**
     * Dispatch email to the appropriate handler
     * 
     * @param string $email_type Email type
     * @param string $payment_method Payment method
     * @param array $data Email data
     * @return bool
     */
    private static function dispatch_email($email_type, $payment_method, $data) {
        switch ($payment_method) {
            case 'bacs':
                return self::dispatch_bacs_email($email_type, $data);
                
            case 'sepa-manual':
                return self::dispatch_sepa_email($email_type, $data);
                
            case 'stripe':
            case 'stripe_sepa':
            case 'stripe_sepa_debit':
                return self::dispatch_stripe_email($email_type, $data);
                
            case 'redsys':
                return self::dispatch_redsys_email($email_type, $data);
                
            case 'bizum':
            case 'bizumredsys':
                return self::dispatch_bizum_email($email_type, $data);
                
            default:
                return false;
        }
    }
    
    /**
     * Dispatch BACS (Bank Transfer) emails
     * 
     * @param string $email_type Email type
     * @param array $data Email data
     * @return bool
     */
    private static function dispatch_bacs_email($email_type, $data) {
        switch ($email_type) {
            case 'pending':
            case 'registered':
                // Use the existing correct email from Simple_Donation_Emails
                return Simple_Donation_Emails::send_donation_receipt($data);
                
            case 'completed':
                return BACS_Emails::send_completed_email($data);
                
            default:
                return false;
        }
    }
    
    /**
     * Dispatch SEPA (Direct Debit) emails
     * 
     * @param string $email_type Email type
     * @param array $data Email data
     * @return bool
     */
    private static function dispatch_sepa_email($email_type, $data) {
        switch ($email_type) {
            case 'subscription_created':
                return SEPA_Emails::send_subscription_created_email($data);
                
            case 'payment_processed':
                return SEPA_Emails::send_payment_processed_email($data);
                
            default:
                return false;
        }
    }
    
    /**
     * Dispatch Stripe emails
     * 
     * @param string $email_type Email type
     * @param array $data Email data
     * @return bool
     */
    private static function dispatch_stripe_email($email_type, $data) {
        // TODO: Implement Stripe emails when needed
        return true;
    }
    
    /**
     * Dispatch Redsys emails
     * 
     * @param string $email_type Email type
     * @param array $data Email data
     * @return bool
     */
    private static function dispatch_redsys_email($email_type, $data) {
        // TODO: Implement Redsys emails when needed
        return true;
    }
    
    /**
     * Dispatch Bizum emails
     * 
     * @param string $email_type Email type
     * @param array $data Email data
     * @return bool
     */
    private static function dispatch_bizum_email($email_type, $data) {
        // TODO: Implement Bizum emails when needed
        return true;
    }
    
    /**
     * Execute a callback with the site's locale
     * 
     * @param callable $callback The callback to execute
     * @return mixed The callback's return value
     */
    private static function with_locale($callback) {
        $original_locale = determine_locale();
        $site_locale = get_locale();
        $switched_locale = false;
        
        // Switch to site locale if function exists (WordPress 4.7+)
        if (function_exists('switch_to_locale') && $original_locale !== $site_locale) {
            switch_to_locale($site_locale);
            $switched_locale = true;
        }
        
        // Execute callback
        $result = call_user_func($callback);
        
        // Restore previous locale
        if ($switched_locale && function_exists('restore_previous_locale')) {
            restore_previous_locale();
        }
        
        return $result;
    }
}
