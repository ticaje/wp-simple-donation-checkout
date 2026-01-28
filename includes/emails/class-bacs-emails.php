<?php
/**
 * BACS (Bank Transfer) Email Handler
 * 
 * Handles all emails for Bank Transfer payment method
 * 
 * @package Simple_Donation_System
 * @subpackage Emails
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * BACS Email Handler
 */
class BACS_Emails extends Base_Email_Handler {
    
    /**
     * Send email when donation is registered (pending payment)
     * 
     * Email 1: Instrucciones de transferencia bancaria
     * 
     * @param array $donation_data Donation data
     * @return bool
     */
    public static function send_pending_email($donation_data) {
        
        $to = $donation_data['email'];
        $donation_id = $donation_data['donation_id'] ?? '';
        $order_id = $donation_data['order_id'] ?? '';
        
        
        // Subject: Donación #X Registrada - Instrucciones de Transferencia
        $subject = sprintf(
            __('Donation #%s Registered - Transfer Instructions', 'simple-donation-system'),
            $donation_id
        );
        
        
        $message = self::get_email_header();
        
        // Header - Blue background
        $message .= '<div style="background: #0066CC; color: white; padding: 30px; text-align: center; border-radius: 8px; margin-bottom: 30px;">';
        $message .= '<h1 style="margin: 0; font-size: 28px;">✓ ' . __('Donation Registered!', 'simple-donation-system') . '</h1>';
        $message .= '<p style="margin: 10px 0 0 0; font-size: 16px; opacity: 0.9;">' . sprintf(__('Donation #%s', 'simple-donation-system'), $donation_id) . '</p>';
        $message .= '</div>';
        
        // Greeting
        $message .= '<p style="font-size: 16px;">' . sprintf(__('Dear %s,', 'simple-donation-system'), '<strong>' . esc_html($donation_data['name']) . '</strong>') . '</p>';
        $message .= '<p style="font-size: 15px; line-height: 1.6;">' . __('Thank you for registering your donation! We have received your request and are waiting for your bank transfer.', 'simple-donation-system') . '</p>';
        
        // Donation Amount - Large and prominent
        $message .= '<div style="background: #EFF6FF; border: 3px solid #0066CC; padding: 25px; margin: 25px 0; border-radius: 8px; text-align: center;">';
        $message .= '<p style="margin: 0 0 10px 0; font-size: 14px; color: #666; text-transform: uppercase; letter-spacing: 1px;">' . __('Amount to Transfer', 'simple-donation-system') . '</p>';
        $message .= '<p style="margin: 0; font-size: 42px; color: #0066CC; font-weight: 700;">' . wc_price($donation_data['amount']) . '</p>';
        $message .= '</div>';
        
        // Bank Transfer Instructions
        $message .= '<div style="background: #F3F4F6; border-left: 4px solid #10B981; padding: 25px; margin: 25px 0; border-radius: 4px;">';
        $message .= '<h3 style="margin: 0 0 20px 0; color: #10B981; font-size: 18px;">🏦 ' . __('Bank Transfer Instructions', 'simple-donation-system') . '</h3>';
        
        // Get bank details from WooCommerce BACS gateway
        $bacs_settings = get_option('woocommerce_bacs_settings', array());
        
        // LOG EVERYTHING TO SEE WHERE THE DATA IS
        foreach ($bacs_settings as $key => $value) {
            if (!is_array($value)) {
            } else {
            }
        }
        
        // Try to find account data
        $bank_details = array(
            'account_name' => '',
            'account_number' => '',
            'bank_name' => '',
            'iban' => '',
            'bic' => ''
        );
        
        // Loop through all keys to find account data
        foreach ($bacs_settings as $key => $value) {
            if (strpos($key, 'account_name') !== false && !empty($value)) {
                $bank_details['account_name'] = $value;
            }
            if (strpos($key, 'account_number') !== false && !empty($value)) {
                $bank_details['account_number'] = $value;
            }
            if (strpos($key, 'bank_name') !== false && !empty($value)) {
                $bank_details['bank_name'] = $value;
            }
            if (strpos($key, 'iban') !== false && !empty($value)) {
                $bank_details['iban'] = $value;
            }
            if (strpos($key, 'bic') !== false && !empty($value)) {
                $bank_details['bic'] = $value;
            }
        }
        
        
        $message .= '<table style="width: 100%; border-collapse: collapse; font-size: 14px;">';
        
        if (!empty($bank_details['account_name'])) {
            $message .= '<tr style="border-bottom: 1px solid #E5E7EB;">';
            $message .= '<td style="padding: 10px 0; font-weight: 600; color: #374151;">' . __('Account Holder:', 'simple-donation-system') . '</td>';
            $message .= '<td style="padding: 10px 0; color: #1F2937; text-align: right;">' . esc_html($bank_details['account_name']) . '</td>';
            $message .= '</tr>';
        }
        
        if (!empty($bank_details['iban'])) {
            $message .= '<tr style="border-bottom: 1px solid #E5E7EB;">';
            $message .= '<td style="padding: 10px 0; font-weight: 600; color: #374151;">IBAN:</td>';
            $message .= '<td style="padding: 10px 0; color: #1F2937; text-align: right;"><code style="background: white; padding: 5px 10px; border-radius: 4px; font-size: 13px;">' . esc_html($bank_details['iban']) . '</code></td>';
            $message .= '</tr>';
        }
        
        if (!empty($bank_details['bic'])) {
            $message .= '<tr style="border-bottom: 1px solid #E5E7EB;">';
            $message .= '<td style="padding: 10px 0; font-weight: 600; color: #374151;">BIC/SWIFT:</td>';
            $message .= '<td style="padding: 10px 0; color: #1F2937; text-align: right;"><code style="background: white; padding: 5px 10px; border-radius: 4px; font-size: 13px;">' . esc_html($bank_details['bic']) . '</code></td>';
            $message .= '</tr>';
        }
        
        if (!empty($bank_details['bank_name'])) {
            $message .= '<tr>';
            $message .= '<td style="padding: 10px 0; font-weight: 600; color: #374151;">' . __('Bank:', 'simple-donation-system') . '</td>';
            $message .= '<td style="padding: 10px 0; color: #1F2937; text-align: right;">' . esc_html($bank_details['bank_name']) . '</td>';
            $message .= '</tr>';
        }
        
        if (!empty($bank_details['account_number'])) {
            $message .= '<tr>';
            $message .= '<td style="padding: 10px 0; font-weight: 600; color: #374151;">' . __('Account Number:', 'simple-donation-system') . '</td>';
            $message .= '<td style="padding: 10px 0; color: #1F2937; text-align: right;"><code style="background: white; padding: 5px 10px; border-radius: 4px; font-size: 13px;">' . esc_html($bank_details['account_number']) . '</code></td>';
            $message .= '</tr>';
        }
        
        $message .= '</table>';
        
        $message .= '</div>';
        
        // Important: Reference number
        $message .= '<div style="background: #FEF3C7; border-left: 4px solid #F59E0B; padding: 20px; margin: 25px 0; border-radius: 4px;">';
        $message .= '<p style="margin: 0 0 10px 0; font-weight: 600; color: #78350F; font-size: 16px;">⚠️ ' . __('IMPORTANT: Include Reference', 'simple-donation-system') . '</p>';
        $message .= '<p style="margin: 0; color: #78350F; font-size: 14px; line-height: 1.6;">';
        $message .= sprintf(
            __('Please include <strong>Donation #%s</strong> in the transfer reference/concept so we can identify your payment.', 'simple-donation-system'),
            $donation_id
        );
        $message .= '</p>';
        $message .= '</div>';
        
        // Next steps
        $message .= '<div style="background: #EFF6FF; padding: 20px; margin: 25px 0; border-radius: 8px;">';
        $message .= '<h4 style="margin: 0 0 15px 0; color: #1E40AF; font-size: 16px;">📋 ' . __('Next Steps', 'simple-donation-system') . '</h4>';
        $message .= '<ol style="margin: 0; padding-left: 20px; color: #1E3A8A; font-size: 14px; line-height: 1.8;">';
        $message .= '<li>' . __('Make the bank transfer using the details above', 'simple-donation-system') . '</li>';
        $message .= '<li>' . sprintf(__('Include <strong>Donation #%s</strong> in the reference', 'simple-donation-system'), $donation_id) . '</li>';
        $message .= '<li>' . __('Once we receive your transfer, we will send you a confirmation email', 'simple-donation-system') . '</li>';
        $message .= '</ol>';
        $message .= '</div>';
        
        // Footer note
        $message .= '<div style="background: #F3F4F6; padding: 20px; margin: 30px 0; border-radius: 8px; text-align: center;">';
        $message .= '<p style="margin: 0; font-size: 15px; color: #6B7280;">';
        $message .= '💙 ' . __('Thank you for your generous support!', 'simple-donation-system');
        $message .= '</p>';
        $message .= '</div>';
        
        $message .= self::get_email_footer();
        
        
        $result = self::send_email($to, $subject, $message);

        return $result;
    }
    
    /**
     * Send email when donation is completed (payment received)
     * 
     * Email 2: Confirmación de pago recibido
     * 
     * @param array $donation_data Donation data
     * @return bool
     */
    public static function send_completed_email($donation_data) {
        $to = $donation_data['email'];
        $donation_id = $donation_data['donation_id'] ?? '';
        
        // Subject: Donación Completada
        $subject = sprintf(
            __('Donation #%s Completed - Thank You!', 'simple-donation-system'),
            $donation_id
        );
        
        $message = self::get_email_header();
        
        // Header - Green background (success)
        $message .= '<div style="background: #10B981; color: white; padding: 30px; text-align: center; border-radius: 8px; margin-bottom: 30px;">';
        $message .= '<h1 style="margin: 0; font-size: 28px;">✓ ' . __('Donation Completed!', 'simple-donation-system') . '</h1>';
        $message .= '<p style="margin: 10px 0 0 0; font-size: 16px; opacity: 0.9;">' . sprintf(__('Donation #%s', 'simple-donation-system'), $donation_id) . '</p>';
        $message .= '</div>';
        
        // Greeting
        $message .= '<p style="font-size: 16px;">' . sprintf(__('Dear %s,', 'simple-donation-system'), '<strong>' . esc_html($donation_data['name']) . '</strong>') . '</p>';
        $message .= '<p style="font-size: 15px; line-height: 1.6;">' . __('We have received your bank transfer! Your donation has been successfully processed.', 'simple-donation-system') . '</p>';
        
        // Payment confirmation box
        $message .= '<div style="background: #D1FAE5; border: 2px solid #10B981; padding: 25px; margin: 25px 0; border-radius: 8px;">';
        $message .= '<h3 style="color: #10B981; margin-top: 0; font-size: 18px;">✓ ' . __('Payment Confirmed', 'simple-donation-system') . '</h3>';
        $message .= '<p style="margin: 10px 0; font-size: 15px;"><strong>' . __('Amount Received:', 'simple-donation-system') . '</strong> <span style="font-size: 24px; color: #10B981; font-weight: 600;">' . wc_price($donation_data['amount']) . '</span></p>';
        $message .= '<p style="margin: 10px 0; font-size: 14px;"><strong>' . __('Date:', 'simple-donation-system') . '</strong> ' . date_i18n(get_option('date_format')) . '</p>';
        $message .= '<p style="margin: 10px 0; font-size: 14px;"><strong>' . __('Payment Method:', 'simple-donation-system') . '</strong> ' . __('Bank Transfer', 'simple-donation-system') . '</p>';
        $message .= '</div>';
        
        // Thank you message
        $message .= '<div style="background: #EFF6FF; padding: 25px; margin: 25px 0; border-radius: 8px; text-align: center;">';
        $message .= '<h3 style="color: #0066CC; margin: 0 0 15px 0; font-size: 20px;">💙 ' . __('Thank You!', 'simple-donation-system') . '</h3>';
        $message .= '<p style="margin: 0; font-size: 16px; color: #1E3A8A; line-height: 1.6;">';
        $message .= __('Your generous support makes a real difference. Thank you for being part of our community!', 'simple-donation-system');
        $message .= '</p>';
        $message .= '</div>';
        
        // Tax deduction info if applicable
        if (isset($donation_data['tax_deduction']) && $donation_data['tax_deduction']) {
            $message .= '<div style="background: #F3F4F6; border-left: 4px solid #6B7280; padding: 20px; margin: 25px 0; border-radius: 4px;">';
            $message .= '<p style="margin: 0; font-size: 14px; color: #374151;">';
            $message .= '📄 ' . __('Tax deduction certificate: We will send you the official certificate at the end of the fiscal year.', 'simple-donation-system');
            $message .= '</p>';
            $message .= '</div>';
        }
        
        $message .= self::get_email_footer();
        
        $result = self::send_email($to, $subject, $message);

        return $result;
    }
}
