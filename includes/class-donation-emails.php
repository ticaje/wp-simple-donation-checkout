<?php
/**
 * Donation Emails Class
 * Handles email notifications for donations
 *
 * @package Simple_Donation_System
 * @since 2.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class Simple_Donation_Emails {
    
    /**
     * Send donation receipt email
     * 
     * @param array $donation_data Donation data
     * @return bool True on success, false on failure
     */
    public static function send_donation_receipt($donation_data) {
        // Switch to site locale for proper translations
        return self::with_locale(function() use ($donation_data) {
            $payment_method = isset($donation_data['payment_method']) ? $donation_data['payment_method'] : 'unknown';
            
            // Check if this is a completion email
            $is_completion = isset($donation_data['email_type']) && $donation_data['email_type'] === 'completed';
            
            switch ($payment_method) {
                case 'stripe':
                    return self::send_stripe_receipt($donation_data);
                case 'stripe_sepa':
                case 'stripe_sepa_debit':
                    return self::send_stripe_sepa_confirmation($donation_data);
                case 'bacs':
                    // If it's a completion email, send thank you, otherwise send instructions
                    if ($is_completion) {
                        return self::send_bacs_completion($donation_data);
                    } else {
                        return self::send_bacs_instructions($donation_data);
                    }
                case 'sepa':
                case 'sepa_debit':
                    return self::send_sepa_confirmation($donation_data);
                case 'sepa-manual':
                    return self::send_sepa_manual_mandate($donation_data);
                case 'redsys':
                    return self::send_redsys_receipt($donation_data);
                case 'bizum':
                case 'bizumredsys':
                    return self::send_bizum_confirmation($donation_data);
                default:
                    return self::send_generic_receipt($donation_data);
            }
        });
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
    
    /**
     * Send Stripe payment receipt
     * 
     * @param array $donation_data Donation data
     * @return bool
     */
    private static function send_stripe_receipt($donation_data) {
        $to = $donation_data['email'];
        $order_id = $donation_data['order_id'] ?? '';
        $subject = sprintf(__('✓ Payment Confirmed - Donation #%s', 'simple-donation-system'), $order_id);
        
        $message = self::get_email_header();
        
        // Header
        $message .= '<div style="background: #635BFF; color: white; padding: 30px; text-align: center; border-radius: 8px; margin-bottom: 30px;">';
        $message .= '<h1 style="margin: 0; font-size: 28px;">✓ ' . __('Payment Successful!', 'simple-donation-system') . '</h1>';
        $message .= '<p style="margin: 10px 0 0 0; font-size: 16px; opacity: 0.9;">' . sprintf(__('Order #%s', 'simple-donation-system'), $order_id) . '</p>';
        $message .= '</div>';
        
        // Greeting
        $message .= '<p style="font-size: 16px;">' . sprintf(__('Dear %s,', 'simple-donation-system'), '<strong>' . esc_html($donation_data['name']) . '</strong>') . '</p>';
        $message .= '<p style="font-size: 15px; line-height: 1.6;">' . __('Thank you for your generous donation! Your payment has been processed successfully through Stripe. We have received your contribution and it will make a real difference.', 'simple-donation-system') . '</p>';
        
        // Payment details
        $message .= '<div style="background: #EFF6FF; border: 2px solid #635BFF; padding: 25px; margin: 25px 0; border-radius: 8px;">';
        $message .= '<h3 style="color: #635BFF; margin-top: 0; font-size: 18px;">💳 ' . __('Payment Details', 'simple-donation-system') . '</h3>';
        $message .= '<p style="margin: 10px 0; font-size: 15px;"><strong>' . __('Amount:', 'simple-donation-system') . '</strong> <span style="font-size: 18px; color: #10B981; font-weight: 600;">' . wc_price($donation_data['amount']) . '</span></p>';
        $message .= '<p style="margin: 10px 0; font-size: 14px;"><strong>' . __('Frequency:', 'simple-donation-system') . '</strong> ' . self::get_frequency_label($donation_data['frequency']) . '</p>';
        $message .= '<p style="margin: 10px 0; font-size: 14px;"><strong>' . __('Payment Method:', 'simple-donation-system') . '</strong> ' . __('Credit/Debit Card (Stripe)', 'simple-donation-system') . '</p>';
        $message .= '<p style="margin: 10px 0; font-size: 14px;"><strong>' . __('Transaction Date:', 'simple-donation-system') . '</strong> ' . date_i18n(get_option('date_format') . ' ' . get_option('time_format')) . '</p>';
        
        if (isset($donation_data['tax_deduction']) && $donation_data['tax_deduction']) {
            $message .= '<p style="margin: 10px 0; font-size: 14px;"><strong>' . __('Tax Deduction:', 'simple-donation-system') . '</strong> <span style="color: #10B981;">✓ ' . __('Requested', 'simple-donation-system') . '</span></p>';
        }
        $message .= '</div>';
        
        // Success message
        $message .= '<div style="background: #F0FDF4; border-left: 4px solid #10B981; padding: 15px; margin: 25px 0; border-radius: 4px;">';
        $message .= '<p style="margin: 0; font-size: 14px; color: #065F46;">';
        $message .= '<strong>✓ ' . __('Confirmed:', 'simple-donation-system') . '</strong> ';
        $message .= __('Your payment has been processed and your donation is now active. You can use this email as your receipt for tax purposes.', 'simple-donation-system');
        $message .= '</p>';
        $message .= '</div>';
        
        // Footer note
        $message .= '<div style="background: #F3F4F6; padding: 20px; margin: 30px 0; border-radius: 8px; text-align: center;">';
        $message .= '<p style="margin: 0; font-size: 15px; color: #6B7280;">';
        $message .= '💙 ' . __('Your support makes a real difference. Thank you for being part of our community!', 'simple-donation-system');
        $message .= '</p>';
        $message .= '</div>';
        
        $message .= self::get_email_footer();
        
        return self::send_email($to, $subject, $message);
    }
    
    /**
     * Send bank transfer instructions
     * 
     * @param array $donation_data Donation data
     * @return bool
     */
    /**
     * Send BACS completion/thank you email
     */
    private static function send_bacs_completion($donation_data) {
        $to = $donation_data['email'];
        $order_id = $donation_data['order_id'] ?? '';
        $subject = sprintf(__('✓ Donation #%s Completed - Thank You!', 'simple-donation-system'), $order_id);
        
        $message = self::get_email_header();
        
        $message .= '<div style="background: #10B981; color: white; padding: 30px; text-align: center; border-radius: 8px; margin-bottom: 30px;">';
        $message .= '<h1 style="margin: 0; font-size: 28px;">✓ ' . __('Donation Completed!', 'simple-donation-system') . '</h1>';
        $message .= '<p style="margin: 10px 0 0 0; font-size: 16px; opacity: 0.9;">' . sprintf(__('Order #%s', 'simple-donation-system'), $order_id) . '</p>';
        $message .= '</div>';
        
        $message .= '<p style="font-size: 16px;">' . sprintf(__('Dear %s,', 'simple-donation-system'), '<strong>' . esc_html($donation_data['name']) . '</strong>') . '</p>';
        $message .= '<p style="font-size: 15px; line-height: 1.6;">' . __('We have received your bank transfer! Your donation has been successfully processed.', 'simple-donation-system') . '</p>';
        
        $message .= '<div style="background: #D1FAE5; border: 2px solid #10B981; padding: 25px; margin: 25px 0; border-radius: 8px;">';
        $message .= '<h3 style="color: #10B981; margin-top: 0; font-size: 18px;">✓ ' . __('Payment Confirmed', 'simple-donation-system') . '</h3>';
        $message .= '<p style="margin: 10px 0; font-size: 15px;"><strong>' . __('Amount Received:', 'simple-donation-system') . '</strong> <span style="font-size: 24px; color: #10B981; font-weight: 600;">' . wc_price($donation_data['amount']) . '</span></p>';
        $message .= '<p style="margin: 10px 0; font-size: 14px;"><strong>' . __('Date:', 'simple-donation-system') . '</strong> ' . date_i18n(get_option('date_format')) . '</p>';
        $message .= '<p style="margin: 10px 0; font-size: 14px;"><strong>' . __('Payment Method:', 'simple-donation-system') . '</strong> ' . __('Bank Transfer', 'simple-donation-system') . '</p>';
        $message .= '</div>';
        
        $message .= '<div style="background: #EFF6FF; padding: 25px; margin: 25px 0; border-radius: 8px; text-align: center;">';
        $message .= '<h3 style="color: #0066CC; margin: 0 0 15px 0; font-size: 20px;">💙 ' . __('Thank You!', 'simple-donation-system') . '</h3>';
        $message .= '<p style="margin: 0; font-size: 16px; color: #1E3A8A; line-height: 1.6;">';
        $message .= __('Your generous support makes a real difference. Thank you for being part of our community!', 'simple-donation-system');
        $message .= '</p>';
        $message .= '</div>';
        
        if (isset($donation_data['tax_deduction']) && $donation_data['tax_deduction']) {
            $message .= '<div style="background: #F3F4F6; border-left: 4px solid #6B7280; padding: 20px; margin: 25px 0; border-radius: 4px;">';
            $message .= '<p style="margin: 0; font-size: 14px; color: #374151;">';
            $message .= '📄 ' . __('Tax deduction certificate: We will send you the official certificate at the end of the fiscal year.', 'simple-donation-system');
            $message .= '</p>';
            $message .= '</div>';
        }
        
        $message .= self::get_email_footer();
        
        return self::send_email($to, $subject, $message);
    }
    
    private static function send_bacs_instructions($donation_data) {
        $to = $donation_data['email'];
        $order_id = $donation_data['order_id'] ?? '';
        $subject = sprintf(__('✓ Donation #%s Registered - Bank Transfer Instructions', 'simple-donation-system'), $order_id);
        
        $message = self::get_email_header();
        
        // Header
        $message .= '<div style="background: #10B981; color: white; padding: 30px; text-align: center; border-radius: 8px; margin-bottom: 30px;">';
        $message .= '<h1 style="margin: 0; font-size: 28px;">✓ ' . __('Donation Registered!', 'simple-donation-system') . '</h1>';
        $message .= '<p style="margin: 10px 0 0 0; font-size: 16px; opacity: 0.9;">' . sprintf(__('Order #%s', 'simple-donation-system'), $order_id) . '</p>';
        $message .= '</div>';
        
        // Greeting
        $message .= '<p style="font-size: 16px;">' . sprintf(__('Dear %s,', 'simple-donation-system'), '<strong>' . esc_html($donation_data['name']) . '</strong>') . '</p>';
        $message .= '<p style="font-size: 15px; line-height: 1.6;">' . __('Thank you for your generous intention to donate! Your donation has been registered in our system. To complete the process, please make a bank transfer using the details below.', 'simple-donation-system') . '</p>';
        
        // Important notice box
        $message .= '<div style="background: #FEF3C7; border-left: 4px solid #F59E0B; padding: 15px; margin: 25px 0; border-radius: 4px;">';
        $message .= '<p style="margin: 0; font-size: 14px; color: #92400E;">';
        $message .= '<strong>⚠️ ' . __('Important:', 'simple-donation-system') . '</strong> ';
        $message .= sprintf(__('Please include <strong>Order #%s</strong> in the transfer reference/concept so we can identify your payment.', 'simple-donation-system'), $order_id);
        $message .= '</p>';
        $message .= '</div>';
        
        // Get bank account details (plugin settings or WooCommerce fallback)
        $bank_account_name = get_option('simple_donation_bank_account_name', '');
        $bank_name = get_option('simple_donation_bank_name', '');
        $iban = get_option('simple_donation_iban', '');
        $bic = get_option('simple_donation_bic', '');
        $account_number = get_option('simple_donation_account_number', '');
        
        $has_plugin_bank = !empty($iban);
        
        // If plugin settings don't have bank details, fallback to WooCommerce
        if (!$has_plugin_bank) {
            $bacs_accounts = get_option('woocommerce_bacs_accounts');
            if (!empty($bacs_accounts) && is_array($bacs_accounts)) {
                $account = reset($bacs_accounts);
                $bank_account_name = $account['account_name'] ?? '';
                $bank_name = $account['bank_name'] ?? '';
                $iban = $account['iban'] ?? '';
                $bic = $account['bic'] ?? '';
                $account_number = $account['account_number'] ?? '';
            }
        }
        
        // Bank details section
        $message .= '<div style="background: #EFF6FF; border: 2px solid #3B82F6; padding: 25px; margin: 25px 0; border-radius: 8px;">';
        $message .= '<h3 style="color: #1E40AF; margin-top: 0; font-size: 18px;">🏦 ' . __('Bank Account Details', 'simple-donation-system') . '</h3>';
        
        if (!empty($bank_account_name)) {
            $message .= '<p style="margin: 10px 0; font-size: 14px;"><strong style="color: #1E40AF;">' . __('Account Holder:', 'simple-donation-system') . '</strong> ' . esc_html($bank_account_name) . '</p>';
        }
        
        if (!empty($bank_name)) {
            $message .= '<p style="margin: 10px 0; font-size: 14px;"><strong style="color: #1E40AF;">' . __('Bank:', 'simple-donation-system') . '</strong> ' . esc_html($bank_name) . '</p>';
        }
        
        if (!empty($iban)) {
            $message .= '<div style="background: #FEF3C7; padding: 12px; border-radius: 4px; margin: 15px 0;">';
            $message .= '<p style="margin: 0; font-size: 14px;"><strong style="color: #1E40AF;">' . __('IBAN:', 'simple-donation-system') . '</strong></p>';
            $message .= '<p style="margin: 5px 0 0 0; font-size: 16px; font-family: monospace; color: #1F2937; font-weight: 600;">' . esc_html($iban) . '</p>';
            $message .= '</div>';
        }
        
        if (!empty($bic)) {
            $message .= '<p style="margin: 10px 0; font-size: 14px;"><strong style="color: #1E40AF;">' . __('BIC/SWIFT:', 'simple-donation-system') . '</strong> <span style="font-family: monospace;">' . esc_html($bic) . '</span></p>';
        }
        
        if (!empty($account_number)) {
            $message .= '<p style="margin: 10px 0; font-size: 14px;"><strong style="color: #1E40AF;">' . __('Account Number:', 'simple-donation-system') . '</strong> <span style="font-family: monospace;">' . esc_html($account_number) . '</span></p>';
        }
        
        $message .= '</div>';
        
        // Transfer details section
        $message .= '<div style="background: #F9FAFB; border: 1px solid #E5E7EB; padding: 20px; margin: 25px 0; border-radius: 8px;">';
        $message .= '<h3 style="color: #374151; margin-top: 0; font-size: 16px;">💰 ' . __('Transfer Details', 'simple-donation-system') . '</h3>';
        $message .= '<p style="margin: 10px 0; font-size: 15px;"><strong>' . __('Amount to transfer:', 'simple-donation-system') . '</strong> <span style="font-size: 18px; color: #10B981; font-weight: 600;">' . wc_price($donation_data['amount']) . '</span></p>';
        $message .= '<p style="margin: 10px 0; font-size: 15px;"><strong>' . __('Concept/Reference:', 'simple-donation-system') . '</strong> <span style="font-family: monospace; background: #FEF3C7; padding: 4px 8px; border-radius: 3px; font-weight: 600;">Order #' . esc_html($order_id) . '</span></p>';
        $message .= '<p style="margin: 10px 0; font-size: 14px;"><strong>' . __('Frequency:', 'simple-donation-system') . '</strong> ' . self::get_frequency_label($donation_data['frequency']) . '</p>';
        $message .= '</div>';
        
        // Instructions
        $message .= '<div style="border-top: 2px solid #E5E7EB; padding-top: 20px; margin-top: 30px;">';
        $message .= '<h4 style="color: #374151; font-size: 16px;">📋 ' . __('Next Steps:', 'simple-donation-system') . '</h4>';
        $message .= '<ol style="line-height: 1.8; color: #4B5563; padding-left: 20px;">';
        $message .= '<li>' . __('Log in to your online banking or go to your bank branch', 'simple-donation-system') . '</li>';
        $message .= '<li>' . sprintf(__('Make a transfer to the IBAN provided above (<strong>%s</strong>)', 'simple-donation-system'), esc_html($iban)) . '</li>';
        $message .= '<li>' . sprintf(__('Use <strong>Order #%s</strong> as the concept/reference', 'simple-donation-system'), $order_id) . '</li>';
        $message .= '<li>' . __('Complete the transfer within the next 7 days', 'simple-donation-system') . '</li>';
        $message .= '<li>' . __('We will send you a confirmation email once we receive your payment', 'simple-donation-system') . '</li>';
        $message .= '</ol>';
        $message .= '</div>';
        
        // Footer note
        $message .= '<div style="background: #F3F4F6; padding: 20px; margin: 30px 0; border-radius: 8px; text-align: center;">';
        $message .= '<p style="margin: 0; font-size: 15px; color: #6B7280;">';
        $message .= '💙 ' . __('Your support makes a real difference. Thank you for being part of our community!', 'simple-donation-system');
        $message .= '</p>';
        $message .= '</div>';
        
        $message .= self::get_email_footer();
        
        return self::send_email($to, $subject, $message);
    }
    
    /**
     * Send Stripe SEPA Direct Debit confirmation
     * 
     * @param array $donation_data Donation data
     * @return bool
     */
    private static function send_stripe_sepa_confirmation($donation_data) {
        $to = $donation_data['email'];
        $subject = sprintf(__('SEPA Direct Debit Mandate Confirmed - %s', 'simple-donation-system'), get_bloginfo('name'));
        
        $message = self::get_email_header();
        $message .= '<h2>' . __('SEPA Direct Debit Mandate Confirmation', 'simple-donation-system') . '</h2>';
        $message .= '<p>' . sprintf(__('Dear %s,', 'simple-donation-system'), esc_html($donation_data['name'])) . '</p>';
        $message .= '<p>' . __('Thank you for setting up a SEPA Direct Debit mandate with us! Your donation will be processed automatically.', 'simple-donation-system') . '</p>';
        
        $message .= '<div style="background: #EFF6FF; padding: 20px; margin: 20px 0; border-radius: 8px; border-left: 4px solid #635BFF;">';
        $message .= '<h3 style="color: #635BFF; margin-top: 0;">' . __('Donation Details', 'simple-donation-system') . '</h3>';
        $message .= '<p><strong>' . __('Amount:', 'simple-donation-system') . '</strong> ' . wc_price($donation_data['amount']) . '</p>';
        $message .= '<p><strong>' . __('Frequency:', 'simple-donation-system') . '</strong> ' . self::get_frequency_label($donation_data['frequency']) . '</p>';
        $message .= '<p><strong>' . __('Payment Method:', 'simple-donation-system') . '</strong> ' . __('SEPA Direct Debit (Stripe)', 'simple-donation-system') . '</p>';
        
        if (isset($donation_data['tax_deduction']) && $donation_data['tax_deduction']) {
            $message .= '<p><strong>' . __('Tax Deduction:', 'simple-donation-system') . '</strong> ' . __('Yes', 'simple-donation-system') . '</p>';
        }
        
        $message .= '</div>';
        
        $message .= '<div style="background: #F3F4F6; padding: 15px; border-radius: 8px; margin: 20px 0;">';
        $message .= '<p style="margin: 0; font-size: 14px; color: #4B5563;">';
        $message .= '<strong>ℹ️ ' . __('Important Information', 'simple-donation-system') . '</strong><br>';
        $message .= __('SEPA Direct Debit payments typically take 3-5 business days to process. You will receive another email once the payment has been completed successfully.', 'simple-donation-system');
        $message .= '</p>';
        $message .= '</div>';
        
        $message .= '<p>' . __('By setting up this mandate, you authorize ', 'simple-donation-system') . get_bloginfo('name') . __(' and Stripe to send instructions to your bank to debit your account. You are entitled to a refund from your bank under the terms and conditions of your agreement with your bank.', 'simple-donation-system') . '</p>';
        
        $message .= '<p>' . __('Your support makes a real difference. Thank you for being part of our community!', 'simple-donation-system') . '</p>';
        $message .= self::get_email_footer();
        
        return self::send_email($to, $subject, $message);
    }
    
    /**
     * Send SEPA confirmation (Generic)
     * 
     * @param array $donation_data Donation data
     * @return bool
     */
    private static function send_sepa_confirmation($donation_data) {
        $to = $donation_data['email'];
        $subject = sprintf(__('SEPA Direct Debit Authorization - %s', 'simple-donation-system'), get_bloginfo('name'));
        
        $message = self::get_email_header();
        $message .= '<h2>' . __('SEPA Direct Debit Confirmation', 'simple-donation-system') . '</h2>';
        $message .= '<p>' . sprintf(__('Dear %s,', 'simple-donation-system'), esc_html($donation_data['name'])) . '</p>';
        $message .= '<p>' . __('Thank you for setting up a SEPA direct debit donation!', 'simple-donation-system') . '</p>';
        
        $message .= '<div style="background: #f5f5f5; padding: 20px; margin: 20px 0; border-radius: 5px;">';
        $message .= '<h3>' . __('Donation Details', 'simple-donation-system') . '</h3>';
        $message .= '<p><strong>' . __('Amount:', 'simple-donation-system') . '</strong> ' . wc_price($donation_data['amount']) . '</p>';
        $message .= '<p><strong>' . __('Frequency:', 'simple-donation-system') . '</strong> ' . self::get_frequency_label($donation_data['frequency']) . '</p>';
        $message .= '</div>';
        
        $message .= '<p>' . __('Your first payment will be processed within the next few days. You will receive a confirmation once the payment is completed.', 'simple-donation-system') . '</p>';
        $message .= self::get_email_footer();
        
        return self::send_email($to, $subject, $message);
    }
    
    /**
     * Send Redsys payment receipt
     * 
     * @param array $donation_data Donation data
     * @return bool
     */
    private static function send_redsys_receipt($donation_data) {
        $to = $donation_data['email'];
        $order_id = $donation_data['order_id'] ?? '';
        $subject = sprintf(__('✓ Payment Confirmed - Donation #%s', 'simple-donation-system'), $order_id);
        
        $message = self::get_email_header();
        
        // Header
        $message .= '<div style="background: #DC2626; color: white; padding: 30px; text-align: center; border-radius: 8px; margin-bottom: 30px;">';
        $message .= '<h1 style="margin: 0; font-size: 28px;">✓ ' . __('Payment Successful!', 'simple-donation-system') . '</h1>';
        $message .= '<p style="margin: 10px 0 0 0; font-size: 16px; opacity: 0.9;">' . sprintf(__('Order #%s', 'simple-donation-system'), $order_id) . '</p>';
        $message .= '</div>';
        
        // Greeting
        $message .= '<p style="font-size: 16px;">' . sprintf(__('Dear %s,', 'simple-donation-system'), '<strong>' . esc_html($donation_data['name']) . '</strong>') . '</p>';
        $message .= '<p style="font-size: 15px; line-height: 1.6;">' . __('Thank you for your generous donation! Your payment has been processed successfully through Redsys secure payment gateway. We have received your contribution and it will make a real difference.', 'simple-donation-system') . '</p>';
        
        // Payment details
        $message .= '<div style="background: #FEF2F2; border: 2px solid #DC2626; padding: 25px; margin: 25px 0; border-radius: 8px;">';
        $message .= '<h3 style="color: #DC2626; margin-top: 0; font-size: 18px;">🏦 ' . __('Payment Details', 'simple-donation-system') . '</h3>';
        $message .= '<p style="margin: 10px 0; font-size: 15px;"><strong>' . __('Amount:', 'simple-donation-system') . '</strong> <span style="font-size: 18px; color: #10B981; font-weight: 600;">' . wc_price($donation_data['amount']) . '</span></p>';
        $message .= '<p style="margin: 10px 0; font-size: 14px;"><strong>' . __('Frequency:', 'simple-donation-system') . '</strong> ' . self::get_frequency_label($donation_data['frequency']) . '</p>';
        $message .= '<p style="margin: 10px 0; font-size: 14px;"><strong>' . __('Payment Method:', 'simple-donation-system') . '</strong> ' . __('Redsys/Servired', 'simple-donation-system') . '</p>';
        $message .= '<p style="margin: 10px 0; font-size: 14px;"><strong>' . __('Transaction Date:', 'simple-donation-system') . '</strong> ' . date_i18n(get_option('date_format') . ' ' . get_option('time_format')) . '</p>';
        
        if (isset($donation_data['tax_deduction']) && $donation_data['tax_deduction']) {
            $message .= '<p style="margin: 10px 0; font-size: 14px;"><strong>' . __('Tax Deduction:', 'simple-donation-system') . '</strong> <span style="color: #10B981;">✓ ' . __('Requested', 'simple-donation-system') . '</span></p>';
        }
        $message .= '</div>';
        
        // Success message
        $message .= '<div style="background: #F0FDF4; border-left: 4px solid #10B981; padding: 15px; margin: 25px 0; border-radius: 4px;">';
        $message .= '<p style="margin: 0; font-size: 14px; color: #065F46;">';
        $message .= '<strong>🔒 ' . __('Secure Transaction:', 'simple-donation-system') . '</strong> ';
        $message .= __('Your payment was processed through Redsys secure banking system. You can use this email as your receipt for tax purposes.', 'simple-donation-system');
        $message .= '</p>';
        $message .= '</div>';
        
        // Footer note
        $message .= '<div style="background: #F3F4F6; padding: 20px; margin: 30px 0; border-radius: 8px; text-align: center;">';
        $message .= '<p style="margin: 0; font-size: 15px; color: #6B7280;">';
        $message .= '💙 ' . __('Your support makes a real difference. Thank you for being part of our community!', 'simple-donation-system');
        $message .= '</p>';
        $message .= '</div>';
        
        $message .= self::get_email_footer();
        
        return self::send_email($to, $subject, $message);
    }
    
    /**
     * Send Bizum confirmation
     * 
     * @param array $donation_data Donation data
     * @return bool
     */
    private static function send_bizum_confirmation($donation_data) {
        $to = $donation_data['email'];
        $order_id = $donation_data['order_id'] ?? '';
        $subject = sprintf(__('✓ Payment Confirmed - Donation #%s', 'simple-donation-system'), $order_id);
        
        $message = self::get_email_header();
        
        // Header
        $message .= '<div style="background: #F97316; color: white; padding: 30px; text-align: center; border-radius: 8px; margin-bottom: 30px;">';
        $message .= '<h1 style="margin: 0; font-size: 28px;">✓ ' . __('Payment Successful!', 'simple-donation-system') . '</h1>';
        $message .= '<p style="margin: 10px 0 0 0; font-size: 16px; opacity: 0.9;">' . sprintf(__('Order #%s', 'simple-donation-system'), $order_id) . '</p>';
        $message .= '</div>';
        
        // Greeting
        $message .= '<p style="font-size: 16px;">' . sprintf(__('Dear %s,', 'simple-donation-system'), '<strong>' . esc_html($donation_data['name']) . '</strong>') . '</p>';
        $message .= '<p style="font-size: 15px; line-height: 1.6;">' . __('Thank you for your generous donation! Your payment has been processed successfully through Bizum. We have received your contribution and it will make a real difference.', 'simple-donation-system') . '</p>';
        
        // Payment details
        $message .= '<div style="background: #FFF7ED; border: 2px solid #F97316; padding: 25px; margin: 25px 0; border-radius: 8px;">';
        $message .= '<h3 style="color: #F97316; margin-top: 0; font-size: 18px;">📱 ' . __('Payment Details', 'simple-donation-system') . '</h3>';
        $message .= '<p style="margin: 10px 0; font-size: 15px;"><strong>' . __('Amount:', 'simple-donation-system') . '</strong> <span style="font-size: 18px; color: #10B981; font-weight: 600;">' . wc_price($donation_data['amount']) . '</span></p>';
        $message .= '<p style="margin: 10px 0; font-size: 14px;"><strong>' . __('Frequency:', 'simple-donation-system') . '</strong> ' . self::get_frequency_label($donation_data['frequency']) . '</p>';
        $message .= '<p style="margin: 10px 0; font-size: 14px;"><strong>' . __('Payment Method:', 'simple-donation-system') . '</strong> ' . __('Bizum', 'simple-donation-system') . '</p>';
        $message .= '<p style="margin: 10px 0; font-size: 14px;"><strong>' . __('Transaction Date:', 'simple-donation-system') . '</strong> ' . date_i18n(get_option('date_format') . ' ' . get_option('time_format')) . '</p>';
        
        if (isset($donation_data['tax_deduction']) && $donation_data['tax_deduction']) {
            $message .= '<p style="margin: 10px 0; font-size: 14px;"><strong>' . __('Tax Deduction:', 'simple-donation-system') . '</strong> <span style="color: #10B981;">✓ ' . __('Requested', 'simple-donation-system') . '</span></p>';
        }
        $message .= '</div>';
        
        // Success message
        $message .= '<div style="background: #F0FDF4; border-left: 4px solid #10B981; padding: 15px; margin: 25px 0; border-radius: 4px;">';
        $message .= '<p style="margin: 0; font-size: 14px; color: #065F46;">';
        $message .= '<strong>📲 ' . __('Instant Payment:', 'simple-donation-system') . '</strong> ';
        $message .= __('Your Bizum payment was processed instantly. You can use this email as your receipt for tax purposes.', 'simple-donation-system');
        $message .= '</p>';
        $message .= '</div>';
        
        // Footer note
        $message .= '<div style="background: #F3F4F6; padding: 20px; margin: 30px 0; border-radius: 8px; text-align: center;">';
        $message .= '<p style="margin: 0; font-size: 15px; color: #6B7280;">';
        $message .= '💙 ' . __('Your support makes a real difference. Thank you for being part of our community!', 'simple-donation-system');
        $message .= '</p>';
        $message .= '</div>';
        
        $message .= self::get_email_footer();
        
        return self::send_email($to, $subject, $message);
    }
    
    /**
     * Send generic receipt
     * 
     * @param array $donation_data Donation data
     * @return bool
     */
    private static function send_generic_receipt($donation_data) {
        return self::send_stripe_receipt($donation_data);
    }
    
    /**
     * Send email using wp_mail
     * 
     * @param string $to Recipient email
     * @param string $subject Email subject
     * @param string $message Email message (HTML)
     * @return bool
     */
    private static function send_email($to, $subject, $message) {
        $locale = get_locale();
        
        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . get_bloginfo('name') . ' <' . get_bloginfo('admin_email') . '>'
        );
        
        $result = wp_mail($to, $subject, $message, $headers);
        
        if ($result) {
        } else {
        }
        
        return $result;
    }
    
    /**
     * Get email header
     * 
     * @return string
     */
    private static function get_email_header() {
        $header = '<html><head><style>';
        $header .= 'body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }';
        $header .= 'h2 { color: #1d2327; }';
        $header .= 'h3 { color: #555; margin-bottom: 10px; }';
        $header .= '</style></head><body>';
        $header .= '<div style="max-width: 600px; margin: 0 auto; padding: 20px;">';
        
        return $header;
    }
    
    /**
     * Get email footer
     * 
     * @return string
     */
    private static function get_email_footer() {
        $donation_slug = get_option('simple_donation_page_slug', 'donation');
        $donation_url = esc_url(home_url('/' . $donation_slug . '/'));
        
        $footer = '<hr style="margin: 30px 0; border: none; border-top: 1px solid #ddd;">';
        $footer .= '<p style="color: #666; font-size: 12px;">';
        $footer .= sprintf(
            __('This email was sent from %s. If you have any questions, please contact us.', 'simple-donation-system'),
            '<a href="' . home_url() . '">' . get_bloginfo('name') . '</a>'
        );
        $footer .= '</p>';
        $footer .= '<p style="color: #666; font-size: 12px;">';
        $footer .= sprintf(
            __('Want to make another donation? <a href="%s">Click here</a>', 'simple-donation-system'),
            $donation_url
        );
        $footer .= '</p>';
        $footer .= '</div></body></html>';
        
        return $footer;
    }
    
    /**
     * Send SEPA manual mandate email (subscription creation confirmation)
     * 
     * @param array $donation_data Donation data
     * @return bool
     */
    private static function send_sepa_manual_mandate($donation_data) {

        $to = $donation_data['email'];
        $order_id = $donation_data['order_id'] ?? '';

        $subject = __('✓ Recurring Donation Subscription Created', 'simple-donation-system');

        $message = self::get_email_header();
        
        // Header
        $message .= '<div style="background: #0066CC; color: white; padding: 30px; text-align: center; border-radius: 8px; margin-bottom: 30px;">';
        $message .= '<h1 style="margin: 0; font-size: 28px;">✓ ' . __('Subscription Created Successfully!', 'simple-donation-system') . '</h1>';
        $message .= '<p style="margin: 10px 0 0 0; font-size: 16px; opacity: 0.9;">' . sprintf(__('Order #%s', 'simple-donation-system'), $order_id) . '</p>';
        $message .= '</div>';
        
        // Greeting
        $message .= '<p style="font-size: 16px;">' . sprintf(__('Dear %s,', 'simple-donation-system'), '<strong>' . esc_html($donation_data['name']) . '</strong>') . '</p>';
        $message .= '<p style="font-size: 15px; line-height: 1.6;">' . __('Thank you for setting up a recurring donation via SEPA Direct Debit! Your subscription has been created successfully and charges will begin according to your selected frequency.', 'simple-donation-system') . '</p>';
        
        // Subscription details
        $message .= '<div style="background: #EFF6FF; border: 2px solid #0066CC; padding: 25px; margin: 25px 0; border-radius: 8px;">';
        $message .= '<h3 style="color: #0066CC; margin-top: 0; font-size: 18px;">🔄 ' . __('Subscription Details', 'simple-donation-system') . '</h3>';
        $message .= '<p style="margin: 10px 0; font-size: 15px;"><strong>' . __('Amount per charge:', 'simple-donation-system') . '</strong> <span style="font-size: 18px; color: #10B981; font-weight: 600;">' . wc_price($donation_data['amount']) . '</span></p>';
        $message .= '<p style="margin: 10px 0; font-size: 14px;"><strong>' . __('Billing Frequency:', 'simple-donation-system') . '</strong> ' . self::get_frequency_label($donation_data['frequency']) . '</p>';
        $message .= '<p style="margin: 10px 0; font-size: 14px;"><strong>' . __('Payment Method:', 'simple-donation-system') . '</strong> ' . __('Domiciliación Bancaria (SEPA)', 'simple-donation-system') . '</p>';
        
        if (isset($donation_data['donor_iban'])) {
            $iban_masked = self::mask_iban($donation_data['donor_iban']);
            $message .= '<p style="margin: 10px 0; font-size: 14px;"><strong>' . __('IBAN:', 'simple-donation-system') . '</strong> <code style="background: #F3F4F6; padding: 4px 8px; border-radius: 4px;">' . esc_html($iban_masked) . '</code></p>';
        }
        
        $message .= '<p style="margin: 10px 0; font-size: 14px;"><strong>' . __('Subscription Start Date:', 'simple-donation-system') . '</strong> ' . date_i18n(get_option('date_format')) . '</p>';
        $message .= '</div>';
        
        // Important info about recurring charges
        $message .= '<div style="background: #EFF6FF; border-left: 4px solid #0066CC; padding: 20px; margin: 25px 0; border-radius: 4px;">';
        $message .= '<h4 style="margin: 0 0 15px 0; color: #1E40AF; font-size: 16px;">🔄 ' . __('Recurring Charges', 'simple-donation-system') . '</h4>';
        $message .= '<p style="margin: 0 0 10px 0; color: #1E3A8A; font-size: 14px; line-height: 1.6;">';
        $message .= sprintf(
            __('Your account will be charged <strong>%s</strong> on a <strong>%s</strong> basis. You will receive a confirmation email each time a charge is processed.', 'simple-donation-system'),
            wc_price($donation_data['amount']),
            strtolower(self::get_frequency_label($donation_data['frequency']))
        );
        $message .= '</p>';
        $message .= '<p style="margin: 0; color: #1E3A8A; font-size: 14px; line-height: 1.6;">';
        $message .= __('Our team will process the charges manually and notify you via email after each successful transaction.', 'simple-donation-system');
        $message .= '</p>';
        $message .= '</div>';
        
        // Status notice
        $message .= '<div style="background: #FEF3C7; border-left: 4px solid #F59E0B; padding: 15px; margin: 25px 0; border-radius: 4px;">';
        $message .= '<p style="margin: 0; font-size: 14px; color: #78350F;">';
        $message .= '<strong>ℹ️ ' . __('Next Steps:', 'simple-donation-system') . '</strong> ';
        $message .= __('Your first charge will be processed shortly. You will receive a separate confirmation email once the payment has been completed.', 'simple-donation-system');
        $message .= '</p>';
        $message .= '</div>';
        
        // Footer note
        $message .= '<div style="background: #F3F4F6; padding: 20px; margin: 30px 0; border-radius: 8px; text-align: center;">';
        $message .= '<p style="margin: 0; font-size: 15px; color: #6B7280;">';
        $message .= '💙 ' . __('Your continued support makes a real difference. Thank you for being part of our community!', 'simple-donation-system');
        $message .= '</p>';
        $message .= '</div>';
        
        $message .= self::get_email_footer();
        
        return self::send_email($to, $subject, $message);
    }
    
    /**
     * Send SEPA payment confirmation email (for recurring payments)
     * 
     * @param array $payment_data Payment data including donation and subscription info
     * @return bool
     */
    public static function send_sepa_payment_confirmation($payment_data) {
        // Switch to site locale for proper translations
        return self::with_locale(function() use ($payment_data) {
            return self::send_sepa_payment_confirmation_internal($payment_data);
        });
    }
    
    /**
     * Internal method to generate SEPA payment confirmation email
     * 
     * @param array $payment_data Payment data
     * @return bool
     */
    private static function send_sepa_payment_confirmation_internal($payment_data) {
        $to = $payment_data['donor_email'];
        $subscription_id = $payment_data['subscription_id'] ?? '';
        $subject = sprintf(__('💰 Donation Charged - Subscription #%s', 'simple-donation-system'), $subscription_id);
        
        $message = self::get_email_header();
        
        // Header - More direct and clear
        $message .= '<div style="background: #10B981; color: white; padding: 30px; text-align: center; border-radius: 8px; margin-bottom: 30px;">';
        $message .= '<h1 style="margin: 0; font-size: 28px;">✓ ' . __('Charge Processed', 'simple-donation-system') . '</h1>';
        $message .= '<p style="margin: 10px 0 0 0; font-size: 16px; opacity: 0.9;">' . sprintf(__('Subscription #%s', 'simple-donation-system'), $subscription_id) . '</p>';
        $message .= '</div>';
        
        // Greeting - More concise
        $message .= '<p style="font-size: 16px;">' . sprintf(__('Hi %s,', 'simple-donation-system'), '<strong>' . esc_html($payment_data['donor_name']) . '</strong>') . '</p>';
        
        // Direct explanation with subscription ID
        $message .= '<p style="font-size: 15px; line-height: 1.6; background: #F0FDF4; padding: 15px; border-radius: 6px; border-left: 4px solid #10B981;">';
        $message .= sprintf(
            __('We have successfully charged <strong>%s</strong> to your account corresponding to your recurring donation subscription <strong>#%s</strong>.', 'simple-donation-system'),
            wc_price($payment_data['amount']),
            $subscription_id
        );
        $message .= '</p>';
        
        // Payment details - Simple and clean
        $message .= '<div style="background: #FFFFFF; border: 1px solid #E5E7EB; padding: 20px; margin: 25px 0; border-radius: 8px;">';
        $message .= '<h3 style="color: #374151; margin-top: 0; font-size: 16px; border-bottom: 2px solid #10B981; padding-bottom: 10px;">📋 ' . __('Transaction Summary', 'simple-donation-system') . '</h3>';
        
        $message .= '<table style="width: 100%; border-collapse: collapse;">';
        $message .= '<tr><td style="padding: 8px 0; color: #6B7280; font-size: 14px;">' . __('Amount Charged:', 'simple-donation-system') . '</td><td style="padding: 8px 0; text-align: right;"><strong style="font-size: 18px; color: #10B981;">' . wc_price($payment_data['amount']) . '</strong></td></tr>';
        $message .= '<tr><td style="padding: 8px 0; color: #6B7280; font-size: 14px;">' . __('Date:', 'simple-donation-system') . '</td><td style="padding: 8px 0; text-align: right; font-size: 14px;">' . date_i18n(get_option('date_format')) . '</td></tr>';
        $message .= '<tr><td style="padding: 8px 0; color: #6B7280; font-size: 14px;">' . __('Payment Method:', 'simple-donation-system') . '</td><td style="padding: 8px 0; text-align: right; font-size: 14px;">' . __('SEPA Direct Debit', 'simple-donation-system') . '</td></tr>';
        $message .= '<tr><td style="padding: 8px 0; color: #6B7280; font-size: 14px;">' . __('Frequency:', 'simple-donation-system') . '</td><td style="padding: 8px 0; text-align: right; font-size: 14px;">' . self::get_frequency_label($payment_data['frequency']) . '</td></tr>';
        
        if (isset($payment_data['donor_iban'])) {
            $iban_masked = self::mask_iban($payment_data['donor_iban']);
            $message .= '<tr><td style="padding: 8px 0; color: #6B7280; font-size: 14px;">' . __('IBAN:', 'simple-donation-system') . '</td><td style="padding: 8px 0; text-align: right; font-size: 14px;"><code style="background: #F3F4F6; padding: 4px 8px; border-radius: 4px;">' . esc_html($iban_masked) . '</code></td></tr>';
        }
        
        if (isset($payment_data['next_payment_date']) && !empty($payment_data['next_payment_date'])) {
            $message .= '<tr style="border-top: 1px solid #E5E7EB;"><td style="padding: 12px 0 0 0; color: #1F2937; font-size: 14px; font-weight: 600;">' . __('Next Charge:', 'simple-donation-system') . '</td><td style="padding: 12px 0 0 0; text-align: right; font-size: 14px; color: #0066CC; font-weight: 600;">' . date_i18n(get_option('date_format'), strtotime($payment_data['next_payment_date'])) . '</td></tr>';
        }
        
        $message .= '</table>';
        $message .= '</div>';
        
        // Subscription reference
        $message .= '<div style="background: #F9FAFB; padding: 15px; margin: 20px 0; border-radius: 6px; border: 1px solid #E5E7EB;">';
        $message .= '<p style="margin: 0; font-size: 13px; color: #6B7280; line-height: 1.5;">';
        $message .= '<strong style="color: #374151;">' . __('Subscription Reference:', 'simple-donation-system') . '</strong> #' . $subscription_id . '<br>';
        $message .= __('This charge is part of your recurring donation agreement. This email serves as your official receipt.', 'simple-donation-system');
        $message .= '</p>';
        $message .= '</div>';
        
        // Simple thank you
        $message .= '<p style="font-size: 15px; color: #6B7280; text-align: center; margin: 30px 0;">';
        $message .= '💙 ' . __('Thank you for your continued support!', 'simple-donation-system');
        $message .= '</p>';
        
        $message .= self::get_email_footer();
        
        return self::send_email($to, $subject, $message);
    }
    
    /**
     * Mask IBAN for privacy (show only last 4 digits)
     * 
     * @param string $iban IBAN to mask
     * @return string
     */
    private static function mask_iban($iban) {
        if (empty($iban)) {
            return '';
        }
        
        $iban = str_replace(' ', '', $iban);
        $length = strlen($iban);
        
        if ($length <= 4) {
            return $iban;
        }
        
        return str_repeat('*', $length - 4) . substr($iban, -4);
    }
    
    /**
     * Get frequency label
     * 
     * @param string $frequency Frequency slug
     * @return string
     */
    private static function get_frequency_label($frequency) {
        $labels = array(
            'one-time' => __('One-time', 'simple-donation-system'),
            'monthly' => __('Monthly', 'simple-donation-system'),
            'quarterly' => __('Quarterly', 'simple-donation-system'),
            'biannual' => __('Biannual', 'simple-donation-system'),
            'annual' => __('Annual', 'simple-donation-system')
        );
        
        return isset($labels[$frequency]) ? $labels[$frequency] : $frequency;
    }
    
    /**
     * Send Stripe subscription created confirmation email
     * Note: Stripe charges the first payment immediately when creating a subscription
     *
     * @param array $subscription_data Subscription data
     * @return bool
     */
    public static function send_stripe_subscription_created($subscription_data) {
        return self::with_locale(function() use ($subscription_data) {
            $to = $subscription_data['email'];
            $subject = __('✓ Subscription Created & First Payment Completed', 'simple-donation-system');

            $message = self::get_email_header();

            // Header
            $message .= '<div style="background: #635BFF; color: white; padding: 30px; text-align: center; border-radius: 8px; margin-bottom: 30px;">';
            $message .= '<h1 style="margin: 0; font-size: 28px;">✓ ' . __('Subscription Active!', 'simple-donation-system') . '</h1>';
            $message .= '<p style="margin: 10px 0 0 0; font-size: 16px; opacity: 0.9;">' . __('First payment processed successfully', 'simple-donation-system') . '</p>';
            $message .= '</div>';

            // Greeting
            $message .= '<p style="font-size: 16px;">' . sprintf(__('Dear %s,', 'simple-donation-system'), '<strong>' . esc_html($subscription_data['name']) . '</strong>') . '</p>';
            $message .= '<p style="font-size: 15px; line-height: 1.6;">' . __('Thank you for setting up a recurring donation! Your subscription has been created and your first payment has been charged successfully.', 'simple-donation-system') . '</p>';

            // First payment confirmation box
            $message .= '<div style="background: #F0FDF4; border: 2px solid #10B981; padding: 25px; margin: 25px 0; border-radius: 8px;">';
            $message .= '<h3 style="color: #10B981; margin-top: 0; font-size: 18px;">✓ ' . __('First Payment Completed', 'simple-donation-system') . '</h3>';
            $message .= '<p style="margin: 10px 0; font-size: 15px;"><strong>' . __('Amount charged:', 'simple-donation-system') . '</strong> <span style="font-size: 20px; color: #10B981; font-weight: 600;">' . wc_price($subscription_data['amount']) . '</span></p>';
            $message .= '<p style="margin: 10px 0; font-size: 14px;"><strong>' . __('Date:', 'simple-donation-system') . '</strong> ' . date_i18n(get_option('date_format') . ' ' . get_option('time_format')) . '</p>';
            $message .= '<p style="margin: 10px 0; font-size: 14px;"><strong>' . __('Payment Method:', 'simple-donation-system') . '</strong> ' . __('Credit/Debit Card (Stripe)', 'simple-donation-system') . '</p>';
            $message .= '</div>';

            // Subscription details
            $message .= '<div style="background: #EFF6FF; border: 2px solid #635BFF; padding: 25px; margin: 25px 0; border-radius: 8px;">';
            $message .= '<h3 style="color: #635BFF; margin-top: 0; font-size: 18px;">🔄 ' . __('Subscription Details', 'simple-donation-system') . '</h3>';
            $message .= '<p style="margin: 10px 0; font-size: 14px;"><strong>' . __('Billing Frequency:', 'simple-donation-system') . '</strong> ' . self::get_frequency_label($subscription_data['frequency']) . '</p>';
            $message .= '<p style="margin: 10px 0; font-size: 14px;"><strong>' . __('Amount per charge:', 'simple-donation-system') . '</strong> ' . wc_price($subscription_data['amount']) . '</p>';
            $message .= '<p style="margin: 10px 0; font-size: 14px;"><strong>' . __('Subscription Start Date:', 'simple-donation-system') . '</strong> ' . date_i18n(get_option('date_format')) . '</p>';
            $message .= '</div>';

            // Info about future automatic charges
            $message .= '<div style="background: #FEF3C7; border-left: 4px solid #F59E0B; padding: 20px; margin: 25px 0; border-radius: 4px;">';
            $message .= '<h4 style="margin: 0 0 15px 0; color: #92400E; font-size: 16px;">🔄 ' . __('Future Charges', 'simple-donation-system') . '</h4>';
            $message .= '<p style="margin: 0; color: #92400E; font-size: 14px; line-height: 1.6;">';
            $message .= sprintf(
                __('Your card will be charged <strong>%s</strong> automatically on a <strong>%s</strong> basis. You will receive a confirmation email each time a charge is processed.', 'simple-donation-system'),
                wc_price($subscription_data['amount']),
                strtolower(self::get_frequency_label($subscription_data['frequency']))
            );
            $message .= '</p>';
            $message .= '</div>';

            // Receipt note
            $message .= '<div style="background: #F9FAFB; padding: 15px; margin: 20px 0; border-radius: 6px; border: 1px solid #E5E7EB;">';
            $message .= '<p style="margin: 0; font-size: 13px; color: #6B7280; line-height: 1.5;">';
            $message .= '📄 ' . __('This email serves as your receipt for the first payment. You can use it for tax purposes if applicable.', 'simple-donation-system');
            $message .= '</p>';
            $message .= '</div>';

            // Footer note
            $message .= '<div style="background: #F3F4F6; padding: 20px; margin: 30px 0; border-radius: 8px; text-align: center;">';
            $message .= '<p style="margin: 0; font-size: 15px; color: #6B7280;">';
            $message .= '💙 ' . __('Your continued support makes a real difference. Thank you for being part of our community!', 'simple-donation-system');
            $message .= '</p>';
            $message .= '</div>';

            $message .= self::get_email_footer();

            return self::send_email($to, $subject, $message);
        });
    }

    /**
     * Get payment method name
     *
     * @param string $method Payment method slug
     * @return string
     */
    private static function get_payment_method_name($method) {
        $names = array(
            'stripe' => __('Credit/Debit Card (Stripe)', 'simple-donation-system'),
            'stripe_sepa' => __('SEPA Direct Debit (Stripe)', 'simple-donation-system'),
            'stripe_sepa_debit' => __('SEPA Direct Debit (Stripe)', 'simple-donation-system'),
            'bacs' => __('Bank Transfer', 'simple-donation-system'),
            'sepa' => __('SEPA Direct Debit', 'simple-donation-system'),
            'sepa_debit' => __('SEPA Direct Debit', 'simple-donation-system'),
            'sepa-manual' => __('Domiciliación Bancaria (SEPA)', 'simple-donation-system'),
            'redsys' => __('Redsys (Credit/Debit Card)', 'simple-donation-system'),
            'bizum' => __('Bizum', 'simple-donation-system'),
            'bizumredsys' => __('Bizum', 'simple-donation-system')
        );

        return isset($names[$method]) ? $names[$method] : ucfirst($method);
    }
}

