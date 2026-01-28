<?php
/**
 * SEPA Email Handler
 *
 * Handles emails for SEPA Direct Debit (Manual) donations.
 * Only supports recurring payments.
 *
 * @package Simple_Donation_System
 * @subpackage Emails\Handlers
 */

if (!defined('ABSPATH')) {
    exit;
}

class SEPAEmailHandler extends BaseEmailHandler {

    /**
     * Handle SEPA email event
     *
     * @param string $event Event type
     * @param array $data Email data
     * @return bool
     */
    public static function handle($event, $data) {
        switch ($event) {
            case 'subscription_created':
                return self::sendSubscriptionCreated($data);

            case 'recurring_payment':
                return self::sendRecurringPayment($data);

            default:
                return false;
        }
    }

    /**
     * Send subscription created email
     * Email sent when user creates SEPA subscription
     *
     * @param array $data
     * @return bool
     */
    private static function sendSubscriptionCreated($data) {
        $to = $data['email'];
        $subscription_id = $data['subscription_id'] ?? '';

        $subject = __('Recurring Donation Subscription Created', 'simple-donation-system');

        $message = self::getEmailHeader();

        // Header - Primary color
        $message .= '<div style="background: #1d2327; color: white; padding: 30px; text-align: center; border-radius: 8px; margin-bottom: 30px;">';
        $message .= '<h1 style="margin: 0; font-size: 28px; font-family: \'Lexend\', sans-serif; font-weight: 600;">' . __('Subscription Created', 'simple-donation-system') . '</h1>';
        if ($subscription_id) {
            $message .= '<p style="margin: 10px 0 0 0; font-size: 14px; opacity: 0.9; font-family: \'DM Sans\', sans-serif;">' . sprintf(__('Subscription ID: %s', 'simple-donation-system'), $subscription_id) . '</p>';
        }
        $message .= '</div>';

        // Greeting
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; line-height: 1.6;">' . sprintf(__('Dear %s,', 'simple-donation-system'), '<strong>' . esc_html($data['name']) . '</strong>') . '</p>';
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; line-height: 1.6;">' . __('Thank you for setting up a recurring donation via SEPA Direct Debit. Your subscription has been created successfully.', 'simple-donation-system') . '</p>';

        // Subscription details
        $message .= '<div style="background: #EFF6FF; border: 2px solid #0066CC; padding: 25px; margin: 25px 0; border-radius: 8px;">';
        $message .= '<h3 style="font-family: \'Lexend\', sans-serif; font-size: 20px; font-weight: 600; color: #0066CC; margin-top: 0;">' . __('Subscription Details', 'simple-donation-system') . '</h3>';
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; line-height: 1.6;"><strong>' . __('Amount per charge:', 'simple-donation-system') . '</strong> <span style="font-size: 18px; color: #10B981; font-weight: 600;">' . wc_price($data['amount']) . '</span></p>';
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; line-height: 1.6;"><strong>' . __('Frequency:', 'simple-donation-system') . '</strong> ' . self::getFrequencyLabel($data['frequency']) . '</p>';
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; line-height: 1.6;"><strong>' . __('Payment Method:', 'simple-donation-system') . '</strong> ' . __('SEPA Direct Debit', 'simple-donation-system') . '</p>';

        if (isset($data['donor_iban'])) {
            $iban_masked = self::maskIBAN($data['donor_iban']);
            $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; line-height: 1.6;"><strong>' . __('IBAN:', 'simple-donation-system') . '</strong> <code style="font-family: monospace; background: #F3F4F6; padding: 4px 8px; border-radius: 4px;">' . esc_html($iban_masked) . '</code></p>';
        }

        $message .= '</div>';

        // Info about charges
        $message .= '<div style="background: #F3F4F6; padding: 20px; margin: 25px 0; border-radius: 8px;">';
        $message .= '<h4 style="font-family: \'Lexend\', sans-serif; font-size: 18px; font-weight: 600; margin: 0 0 10px 0; color: #374151;">' . __('How it works', 'simple-donation-system') . '</h4>';
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; margin: 0; font-size: 16px; color: #6B7280; line-height: 1.6;">';
        $message .= sprintf(
            __('You will be charged %s on a %s basis. You will receive a confirmation email each time a charge is processed.', 'simple-donation-system'),
            '<strong>' . wc_price($data['amount']) . '</strong>',
            '<strong>' . strtolower(self::getFrequencyLabel($data['frequency'])) . '</strong>'
        );
        $message .= '</p>';
        $message .= '</div>';

        // SEPA Mandate info
        $message .= '<div style="background: #FEF3C7; border-left: 4px solid #F59E0B; padding: 15px; margin: 25px 0; border-radius: 4px;">';
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; margin: 0 0 5px 0; font-size: 14px; font-weight: 600; color: #92400E; line-height: 1.6;">' . __('SEPA Direct Debit Mandate', 'simple-donation-system') . '</p>';
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; margin: 0; font-size: 14px; color: #92400E; line-height: 1.6;">';
        $message .= __('By providing your IBAN and confirming this payment, you authorize us and our payment service provider to send instructions to your bank to debit your account. You are entitled to a refund from your bank under the terms and conditions of your agreement with your bank. A refund must be claimed within 8 weeks starting from the date on which your account was debited.', 'simple-donation-system');
        $message .= '</p>';
        $message .= '</div>';

        // Tax deduction info if applicable
        $message .= self::getTaxDeductionBlock(!empty($data['tax_deduction']));

        // Thank you
        $message .= '<div style="background: #EFF6FF; padding: 20px; margin: 25px 0; border-radius: 8px; text-align: center;">';
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; margin: 0; font-size: 16px; color: #1E40AF; line-height: 1.6;">' . __('Your continued support makes a real difference!', 'simple-donation-system') . '</p>';
        $message .= '</div>';

        $message .= self::getEmailFooterRecurring('sepa-manual');

        return self::sendEmail($to, $subject, $message);
    }

    /**
     * Send recurring payment email
     * Email sent when admin records manual payment
     *
     * @param array $data
     * @return bool
     */
    private static function sendRecurringPayment($data) {
        $to = $data['email'];
        $subscription_id = $data['subscription_id'] ?? '';

        $subject = sprintf(
            __('Donation Charged - Subscription #%s', 'simple-donation-system'),
            $subscription_id
        );

        $message = self::getEmailHeader();

        // Header - Primary color
        $message .= '<div style="background: #1d2327; color: white; padding: 30px; text-align: center; border-radius: 8px; margin-bottom: 30px;">';
        $message .= '<h1 style="margin: 0; font-size: 28px; font-family: \'Lexend\', sans-serif; font-weight: 600;">' . __('Payment Processed', 'simple-donation-system') . '</h1>';
        $message .= '<p style="margin: 10px 0 0 0; font-size: 14px; opacity: 0.9; font-family: \'DM Sans\', sans-serif;">' . sprintf(__('Subscription #%s', 'simple-donation-system'), $subscription_id) . '</p>';
        $message .= '</div>';

        // Greeting
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; line-height: 1.6;">' . sprintf(__('Dear %s,', 'simple-donation-system'), '<strong>' . esc_html($data['name']) . '</strong>') . '</p>';
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; line-height: 1.6;">' . __('We have successfully processed a charge for your recurring donation subscription.', 'simple-donation-system') . '</p>';

        // Transaction summary
        $message .= '<div style="background: #D1FAE5; border: 2px solid #10B981; padding: 25px; margin: 25px 0; border-radius: 8px;">';
        $message .= '<h3 style="font-family: \'Lexend\', sans-serif; font-size: 20px; font-weight: 600; color: #065F46; margin-top: 0;">' . __('Transaction Summary', 'simple-donation-system') . '</h3>';
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; line-height: 1.6;"><strong>' . __('Amount Charged:', 'simple-donation-system') . '</strong> <span style="font-size: 20px; color: #10B981; font-weight: 700;">' . wc_price($data['amount']) . '</span></p>';
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; line-height: 1.6;"><strong>' . __('Date:', 'simple-donation-system') . '</strong> ' . date_i18n(get_option('date_format')) . '</p>';
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; line-height: 1.6;"><strong>' . __('Next charge:', 'simple-donation-system') . '</strong> ' . self::getNextChargeDate($data['frequency']) . ' (' . self::getFrequencyLabel($data['frequency']) . ')</p>';
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; line-height: 1.6;"><strong>' . __('Payment Method:', 'simple-donation-system') . '</strong> ' . __('SEPA Direct Debit', 'simple-donation-system') . '</p>';
        $message .= '</div>';

        // Thank you
        $message .= '<div style="background: #EFF6FF; padding: 25px; margin: 25px 0; border-radius: 8px; text-align: center;">';
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; margin: 0; font-size: 16px; color: #1E40AF; line-height: 1.6;">' . __('Thank you for your continued support!', 'simple-donation-system') . '</p>';
        $message .= '</div>';

        $message .= self::getEmailFooterRecurring('sepa-manual');

        return self::sendEmail($to, $subject, $message);
    }
}
