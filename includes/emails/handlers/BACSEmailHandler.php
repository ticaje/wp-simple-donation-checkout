<?php
/**
 * BACS Email Handler
 *
 * Handles emails for Bank Transfer (Transferencia Bancaria) donations.
 * Only supports one-time payments.
 *
 * @package Simple_Donation_System
 * @subpackage Emails\Handlers
 */

if (!defined('ABSPATH')) {
    exit;
}

class BACSEmailHandler extends BaseEmailHandler {

    /**
     * Handle BACS email event
     *
     * @param string $event Event type
     * @param array $data Email data
     * @return bool
     */
    public static function handle($event, $data) {
        switch ($event) {
            case 'pending':
            case 'on-hold':
                return self::sendInstructions($data);

            case 'completed':
                return self::sendConfirmation($data);

            default:
                return false;
        }
    }

    /**
     * Send bank transfer instructions
     * Email sent when donation is created
     *
     * @param array $data
     * @return bool
     */
    private static function sendInstructions($data) {
        $to = $data['email'];
        $donation_id = $data['donation_id'];

        $subject = sprintf(
            __('Donation #%s Registered - Bank Transfer Instructions', 'simple-donation-system'),
            $donation_id
        );

        $message = self::getEmailHeader();

        // Header - Primary color
        $message .= '<div style="background: #1d2327; color: white; padding: 30px; text-align: center; border-radius: 8px; margin-bottom: 30px;">';
        $message .= '<h1 style="margin: 0; font-size: 28px; font-family: \'Lexend\', sans-serif; font-weight: 600;">' . __('Donation Registered', 'simple-donation-system') . '</h1>';
        $message .= '<p style="margin: 10px 0 0 0; font-size: 16px; opacity: 0.9; font-family: \'DM Sans\', sans-serif;">' . sprintf(__('Reference: #%s', 'simple-donation-system'), $donation_id) . '</p>';
        $message .= '</div>';

        // Greeting
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; line-height: 1.6;">' . sprintf(__('Dear %s,', 'simple-donation-system'), '<strong>' . esc_html($data['name']) . '</strong>') . '</p>';
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; line-height: 1.6;">' . __('Thank you for your generous intention to donate. To complete the process, please make a bank transfer using the details below.', 'simple-donation-system') . '</p>';

        // Important notice
        $message .= '<div style="background: #FEF3C7; border-left: 4px solid #F59E0B; padding: 15px; margin: 25px 0; border-radius: 4px;">';
        $message .= '<p style="margin: 0; font-family: \'DM Sans\', sans-serif; font-size: 14px; color: #92400E; line-height: 1.6;">';
        $message .= '<strong>' . __('Important:', 'simple-donation-system') . '</strong> ';
        $message .= sprintf(__('Please include %s in the transfer reference so we can identify your donation.', 'simple-donation-system'), '<strong>#' . $donation_id . '</strong>');
        $message .= '</p>';
        $message .= '</div>';

        // Bank details
        $bank_details = self::getBankDetails();

        $message .= '<div style="background: #EFF6FF; border: 2px solid #3B82F6; padding: 25px; margin: 25px 0; border-radius: 8px;">';
        $message .= '<h3 style="font-family: \'Lexend\', sans-serif; font-size: 20px; font-weight: 600; color: #1E40AF; margin-top: 0;">' . __('Bank Account Details', 'simple-donation-system') . '</h3>';

        if (!empty($bank_details['account_name'])) {
            $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; margin: 10px 0; line-height: 1.6;"><strong>' . __('Account Holder:', 'simple-donation-system') . '</strong> ' . esc_html($bank_details['account_name']) . '</p>';
        }
        if (!empty($bank_details['bank_name'])) {
            $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; margin: 10px 0; line-height: 1.6;"><strong>' . __('Bank:', 'simple-donation-system') . '</strong> ' . esc_html($bank_details['bank_name']) . '</p>';
        }
        if (!empty($bank_details['iban'])) {
            $message .= '<div style="background: #DBEAFE; padding: 12px; border-radius: 4px; margin: 15px 0;">';
            $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; margin: 0; line-height: 1.6;"><strong>' . __('IBAN:', 'simple-donation-system') . '</strong></p>';
            $message .= '<p style="margin: 5px 0 0 0; font-size: 16px; font-family: monospace; font-weight: 600; letter-spacing: 1px; color: #333333;">' . esc_html($bank_details['iban']) . '</p>';
            $message .= '</div>';
        }
        if (!empty($bank_details['bic'])) {
            $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; margin: 10px 0; line-height: 1.6;"><strong>' . __('BIC/SWIFT:', 'simple-donation-system') . '</strong> <span style="font-family: monospace;">' . esc_html($bank_details['bic']) . '</span></p>';
        }
        if (!empty($bank_details['cif'])) {
            $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; margin: 10px 0; line-height: 1.6;"><strong>' . __('CIF/NIF:', 'simple-donation-system') . '</strong> ' . esc_html($bank_details['cif']) . '</p>';
        }

        $message .= '</div>';

        // Amount and reference
        $message .= '<div style="background: #F9FAFB; padding: 20px; margin: 25px 0; border-radius: 8px;">';
        $message .= '<h3 style="font-family: \'Lexend\', sans-serif; font-size: 20px; font-weight: 600; color: #333333; margin-top: 0;">' . __('Transfer Details', 'simple-donation-system') . '</h3>';
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; line-height: 1.6;"><strong>' . __('Amount:', 'simple-donation-system') . '</strong> <span style="font-size: 20px; color: #10B981; font-weight: 600;">' . wc_price($data['amount']) . '</span></p>';
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; line-height: 1.6;"><strong>' . __('Reference:', 'simple-donation-system') . '</strong> <code style="background: #E5E7EB; padding: 4px 8px; border-radius: 4px; font-family: monospace;">#' . $donation_id . '</code></p>';
        $message .= '</div>';

        // Tax deduction info if applicable
        $message .= self::getTaxDeductionBlock(!empty($data['tax_deduction']));

        // Next steps
        $message .= '<div style="background: #F3F4F6; padding: 20px; margin: 25px 0; border-radius: 8px;">';
        $message .= '<h4 style="font-family: \'Lexend\', sans-serif; font-size: 18px; font-weight: 600; margin: 0 0 10px 0; color: #374151;">' . __('What happens next?', 'simple-donation-system') . '</h4>';
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; margin: 0; font-size: 16px; color: #6B7280; line-height: 1.6;">';
        $message .= __('Once we receive and verify your transfer, you will receive a confirmation email. This usually takes 1-3 business days.', 'simple-donation-system');
        $message .= '</p>';
        $message .= '</div>';

        $message .= self::getEmailFooterOneTime();

        return self::sendEmail($to, $subject, $message);
    }

    /**
     * Send payment confirmation
     * Email sent when admin marks order as completed
     *
     * @param array $data
     * @return bool
     */
    private static function sendConfirmation($data) {
        $to = $data['email'];
        $donation_id = $data['donation_id'];

        $subject = sprintf(
            __('Donation #%s Completed - Thank You!', 'simple-donation-system'),
            $donation_id
        );

        $message = self::getEmailHeader();

        // Header - Primary color
        $message .= '<div style="background: #1d2327; color: white; padding: 30px; text-align: center; border-radius: 8px; margin-bottom: 30px;">';
        $message .= '<h1 style="margin: 0; font-size: 28px; font-family: \'Lexend\', sans-serif; font-weight: 600;">' . __('Thank You for Your Donation!', 'simple-donation-system') . '</h1>';
        $message .= '<p style="margin: 10px 0 0 0; font-size: 16px; opacity: 0.9; font-family: \'DM Sans\', sans-serif;">' . sprintf(__('Donation #%s', 'simple-donation-system'), $donation_id) . '</p>';
        $message .= '</div>';

        // Greeting
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; line-height: 1.6;">' . sprintf(__('Dear %s,', 'simple-donation-system'), '<strong>' . esc_html($data['name']) . '</strong>') . '</p>';
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; line-height: 1.6;">' . __('We have received your bank transfer. Your donation has been successfully processed.', 'simple-donation-system') . '</p>';

        // Payment confirmed
        $message .= '<div style="background: #D1FAE5; border: 2px solid #10B981; padding: 25px; margin: 25px 0; border-radius: 8px;">';
        $message .= '<h3 style="font-family: \'Lexend\', sans-serif; font-size: 20px; font-weight: 600; color: #065F46; margin-top: 0;">' . __('Payment Confirmed', 'simple-donation-system') . '</h3>';
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; line-height: 1.6;"><strong>' . __('Amount Received:', 'simple-donation-system') . '</strong> <span style="font-size: 24px; color: #10B981; font-weight: 600;">' . wc_price($data['amount']) . '</span></p>';
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; line-height: 1.6;"><strong>' . __('Date:', 'simple-donation-system') . '</strong> ' . date_i18n(get_option('date_format')) . '</p>';
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; line-height: 1.6;"><strong>' . __('Payment Method:', 'simple-donation-system') . '</strong> ' . __('Bank Transfer', 'simple-donation-system') . '</p>';
        $message .= '</div>';

        // Tax deduction info if applicable
        $message .= self::getTaxDeductionBlock(!empty($data['tax_deduction']));

        // Thank you message
        $message .= '<div style="background: #EFF6FF; padding: 25px; margin: 25px 0; border-radius: 8px; text-align: center;">';
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; margin: 0; font-size: 16px; color: #1E40AF; line-height: 1.6;">' . __('Your generosity makes a real difference. Thank you for your support!', 'simple-donation-system') . '</p>';
        $message .= '</div>';

        $message .= self::getEmailFooterOneTime();

        return self::sendEmail($to, $subject, $message);
    }

    /**
     * Get bank account details from plugin settings
     *
     * @return array
     */
    private static function getBankDetails() {
        return array(
            'account_name' => get_option('simple_donation_bank_account_name', ''),
            'bank_name' => get_option('simple_donation_bank_name', ''),
            'iban' => get_option('simple_donation_iban', ''),
            'bic' => get_option('simple_donation_bic', ''),
            'account_number' => get_option('simple_donation_account_number', ''),
            'cif' => get_option('simple_donation_org_cif', '')
        );
    }
}
