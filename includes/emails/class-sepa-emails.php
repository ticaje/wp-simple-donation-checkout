<?php
/**
 * SEPA Direct Debit Email Handler
 * 
 * Handles all emails for SEPA Direct Debit (Manual) payment method
 * 
 * @package Simple_Donation_System
 * @subpackage Emails
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * SEPA Email Handler
 */
class SEPA_Emails extends Base_Email_Handler {
    
    /**
     * Send email when subscription is created
     * 
     * Email 1: Suscripción creada - Se cobrará periódicamente
     * 
     * @param array $subscription_data Subscription data
     * @return bool
     */
    public static function send_subscription_created_email($subscription_data) {
        $to = $subscription_data['email'];
        $subscription_id = $subscription_data['subscription_id'] ?? '';
        $order_id = $subscription_data['order_id'] ?? '';
        
        // Subject
        $subject = __('✓ Recurring Donation Subscription Created', 'simple-donation-system');
        
        $message = self::get_email_header();
        
        // Header
        $message .= '<div style="background: #0066CC; color: white; padding: 30px; text-align: center; border-radius: 8px; margin-bottom: 30px;">';
        $message .= '<h1 style="margin: 0; font-size: 28px;">✓ ' . __('Subscription Created Successfully!', 'simple-donation-system') . '</h1>';
        $message .= '<p style="margin: 10px 0 0 0; font-size: 16px; opacity: 0.9;">' . sprintf(__('Order #%s', 'simple-donation-system'), $order_id) . '</p>';
        $message .= '</div>';
        
        // Greeting
        $message .= '<p style="font-size: 16px;">' . sprintf(__('Dear %s,', 'simple-donation-system'), '<strong>' . esc_html($subscription_data['name']) . '</strong>') . '</p>';
        $message .= '<p style="font-size: 15px; line-height: 1.6;">' . __('Thank you for setting up a recurring donation via SEPA Direct Debit! Your subscription has been created successfully and charges will begin according to your selected frequency.', 'simple-donation-system') . '</p>';
        
        // Subscription details
        $message .= '<div style="background: #EFF6FF; border: 2px solid #0066CC; padding: 25px; margin: 25px 0; border-radius: 8px;">';
        $message .= '<h3 style="color: #0066CC; margin-top: 0; font-size: 18px;">🔄 ' . __('Subscription Details', 'simple-donation-system') . '</h3>';
        $message .= '<p style="margin: 10px 0; font-size: 15px;"><strong>' . __('Amount per charge:', 'simple-donation-system') . '</strong> <span style="font-size: 18px; color: #10B981; font-weight: 600;">' . wc_price($subscription_data['amount']) . '</span></p>';
        $message .= '<p style="margin: 10px 0; font-size: 14px;"><strong>' . __('Billing Frequency:', 'simple-donation-system') . '</strong> ' . self::get_frequency_label($subscription_data['frequency']) . '</p>';
        $message .= '<p style="margin: 10px 0; font-size: 14px;"><strong>' . __('Payment Method:', 'simple-donation-system') . '</strong> ' . __('Domiciliación Bancaria (SEPA)', 'simple-donation-system') . '</p>';
        
        if (isset($subscription_data['donor_iban'])) {
            $iban_masked = self::mask_iban($subscription_data['donor_iban']);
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
            wc_price($subscription_data['amount']),
            strtolower(self::get_frequency_label($subscription_data['frequency']))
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
        
        $result = self::send_email($to, $subject, $message);

        return $result;
    }
    
    /**
     * Send email when manual payment is recorded (admin)
     * 
     * Email 2: Cargo procesado por la suscripción
     * 
     * @param array $payment_data Payment data
     * @return bool
     */
    public static function send_payment_processed_email($payment_data) {
        $to = $payment_data['email'];
        $subscription_id = $payment_data['subscription_id'] ?? '';
        $donation_id = $payment_data['donation_id'] ?? '';
        
        // Subject
        $subject = sprintf(
            __('💰 Donation Charged - Subscription #%s', 'simple-donation-system'),
            $subscription_id
        );
        
        $message = self::get_email_header();
        
        // Header - Green for successful charge
        $message .= '<div style="background: #10B981; color: white; padding: 30px; text-align: center; border-radius: 8px; margin-bottom: 30px;">';
        $message .= '<h1 style="margin: 0; font-size: 28px;">✓ ' . __('Charge Processed', 'simple-donation-system') . '</h1>';
        $message .= '<p style="margin: 10px 0 0 0; font-size: 16px; opacity: 0.9;">' . sprintf(__('Subscription #%s', 'simple-donation-system'), $subscription_id) . '</p>';
        $message .= '</div>';
        
        // Greeting
        $message .= '<p style="font-size: 16px;">' . sprintf(__('Dear %s,', 'simple-donation-system'), '<strong>' . esc_html($payment_data['name']) . '</strong>') . '</p>';
        $message .= '<p style="font-size: 15px; line-height: 1.6;">' . __('We have successfully processed a charge for your recurring donation subscription.', 'simple-donation-system') . '</p>';
        
        // Transaction summary
        $message .= '<div style="background: #D1FAE5; border: 2px solid #10B981; padding: 25px; margin: 25px 0; border-radius: 8px;">';
        $message .= '<h3 style="color: #10B981; margin-top: 0; font-size: 18px;">📋 ' . __('Transaction Summary', 'simple-donation-system') . '</h3>';
        $message .= '<table style="width: 100%; border-collapse: collapse; font-size: 14px;">';
        
        $message .= '<tr style="border-bottom: 1px solid #A7F3D0;">';
        $message .= '<td style="padding: 10px 0; font-weight: 600; color: #065F46;">' . __('Amount Charged:', 'simple-donation-system') . '</td>';
        $message .= '<td style="padding: 10px 0; text-align: right;"><span style="font-size: 20px; color: #10B981; font-weight: 700;">' . wc_price($payment_data['amount']) . '</span></td>';
        $message .= '</tr>';
        
        $message .= '<tr style="border-bottom: 1px solid #A7F3D0;">';
        $message .= '<td style="padding: 10px 0; font-weight: 600; color: #065F46;">' . __('Date:', 'simple-donation-system') . '</td>';
        $message .= '<td style="padding: 10px 0; color: #047857; text-align: right;">' . date_i18n(get_option('date_format')) . '</td>';
        $message .= '</tr>';
        
        $message .= '<tr style="border-bottom: 1px solid #A7F3D0;">';
        $message .= '<td style="padding: 10px 0; font-weight: 600; color: #065F46;">' . __('Frequency:', 'simple-donation-system') . '</td>';
        $message .= '<td style="padding: 10px 0; color: #047857; text-align: right;">' . self::get_frequency_label($payment_data['frequency']) . '</td>';
        $message .= '</tr>';
        
        if ($donation_id) {
            $message .= '<tr>';
            $message .= '<td style="padding: 10px 0; font-weight: 600; color: #065F46;">' . __('Donation ID:', 'simple-donation-system') . '</td>';
            $message .= '<td style="padding: 10px 0; color: #047857; text-align: right;">#' . esc_html($donation_id) . '</td>';
            $message .= '</tr>';
        }
        
        $message .= '</table>';
        $message .= '</div>';
        
        // Thank you
        $message .= '<div style="background: #EFF6FF; padding: 25px; margin: 25px 0; border-radius: 8px; text-align: center;">';
        $message .= '<h3 style="color: #0066CC; margin: 0 0 15px 0; font-size: 20px;">💙 ' . __('Thank You!', 'simple-donation-system') . '</h3>';
        $message .= '<p style="margin: 0; font-size: 16px; color: #1E3A8A; line-height: 1.6;">';
        $message .= __('Thank you for your continued support!', 'simple-donation-system');
        $message .= '</p>';
        $message .= '</div>';
        
        // Next charge info
        if (isset($payment_data['next_charge_date'])) {
            $message .= '<div style="background: #F3F4F6; border-left: 4px solid #6B7280; padding: 15px; margin: 25px 0; border-radius: 4px;">';
            $message .= '<p style="margin: 0; font-size: 14px; color: #374151;">';
            $message .= '<strong>ℹ️ ' . __('Next Charge:', 'simple-donation-system') . '</strong> ';
            $message .= sprintf(
                __('Your next charge will be processed on or around %s.', 'simple-donation-system'),
                '<strong>' . date_i18n(get_option('date_format'), strtotime($payment_data['next_charge_date'])) . '</strong>'
            );
            $message .= '</p>';
            $message .= '</div>';
        }
        
        $message .= self::get_email_footer();
        
        $result = self::send_email($to, $subject, $message);

        return $result;
    }
}
