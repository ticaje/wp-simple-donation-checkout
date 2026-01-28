<?php
/**
 * Stripe Email Handler
 *
 * Handles emails for Stripe payments (card and SEPA).
 * Supports both one-time and recurring payments.
 *
 * @package Simple_Donation_System
 * @subpackage Emails\Handlers
 */

if (!defined('ABSPATH')) {
    exit;
}

class StripeEmailHandler extends BaseEmailHandler {

    /**
     * Handle Stripe email event
     *
     * @param string $event Event type
     * @param array $data Email data
     * @return bool
     */
    public static function handle($event, $data) {
        $is_recurring = isset($data['frequency']) && $data['frequency'] !== 'one-time';

        switch ($event) {
            case 'completed':
                if ($is_recurring) {
                    // Recurring: Send subscription created + first payment
                    self::sendSubscriptionCreated($data);
                    return self::sendFirstPayment($data);
                } else {
                    // One-time: Send simple confirmation
                    return self::sendOneTimeConfirmation($data);
                }

            case 'recurring_payment':
                return self::sendRecurringPayment($data);

            default:
                return false;
        }
    }

    /**
     * Send one-time payment confirmation
     *
     * @param array $data
     * @return bool
     */
    private static function sendOneTimeConfirmation($data) {
        $to = $data['email'];
        $donation_id = $data['donation_id'] ?? '';

        $subject = sprintf(
            __('Donation #%s Confirmed - Thank You!', 'simple-donation-system'),
            $donation_id
        );

        $message = self::getEmailHeader();

        // Header - Primary color
        $message .= '<div style="background: #1d2327; color: white; padding: 30px; text-align: center; border-radius: 8px; margin-bottom: 30px;">';
        $message .= '<h1 style="margin: 0; font-size: 28px; font-family: \'Lexend\', sans-serif; font-weight: 600;">' . __('Thank You for Your Donation!', 'simple-donation-system') . '</h1>';
        $message .= '<p style="margin: 10px 0 0 0; font-size: 16px; opacity: 0.9; font-family: \'DM Sans\', sans-serif;">' . sprintf(__('Reference: #%s', 'simple-donation-system'), $donation_id) . '</p>';
        $message .= '</div>';

        // Greeting
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; line-height: 1.6;">' . sprintf(__('Dear %s,', 'simple-donation-system'), '<strong>' . esc_html($data['name']) . '</strong>') . '</p>';
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; line-height: 1.6;">' . __('Thank you for your generous donation. Your payment has been processed successfully.', 'simple-donation-system') . '</p>';

        // Payment details
        $message .= '<div style="background: #EFF6FF; border: 2px solid #635BFF; padding: 25px; margin: 25px 0; border-radius: 8px;">';
        $message .= '<h3 style="font-family: \'Lexend\', sans-serif; font-size: 20px; font-weight: 600; color: #635BFF; margin-top: 0;">' . __('Payment Details', 'simple-donation-system') . '</h3>';
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; line-height: 1.6;"><strong>' . __('Amount:', 'simple-donation-system') . '</strong> <span style="font-size: 24px; color: #10B981; font-weight: 600;">' . wc_price($data['amount']) . '</span></p>';
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; line-height: 1.6;"><strong>' . __('Date:', 'simple-donation-system') . '</strong> ' . date_i18n(get_option('date_format')) . '</p>';
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; line-height: 1.6;"><strong>' . __('Payment Method:', 'simple-donation-system') . '</strong> ' . __('Credit/Debit Card', 'simple-donation-system') . '</p>';
        $message .= '</div>';

        // Tax deduction info if applicable
        $message .= self::getTaxDeductionBlock(!empty($data['tax_deduction']));

        // Thank you
        $message .= '<div style="background: #F3F4F6; padding: 20px; margin: 30px 0; border-radius: 8px; text-align: center;">';
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; margin: 0; font-size: 16px; color: #374151; line-height: 1.6;">' . __('Your support makes a real difference. Thank you!', 'simple-donation-system') . '</p>';
        $message .= '</div>';

        $message .= self::getEmailFooterOneTime();

        return self::sendEmail($to, $subject, $message);
    }

    /**
     * Send subscription created email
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

        $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; line-height: 1.6;">' . sprintf(__('Dear %s,', 'simple-donation-system'), '<strong>' . esc_html($data['name']) . '</strong>') . '</p>';
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; line-height: 1.6;">' . __('Thank you for setting up a recurring donation. Your subscription has been created successfully.', 'simple-donation-system') . '</p>';

        // Subscription details
        $message .= '<div style="background: #EFF6FF; border: 2px solid #635BFF; padding: 25px; margin: 25px 0; border-radius: 8px;">';
        $message .= '<h3 style="font-family: \'Lexend\', sans-serif; font-size: 20px; font-weight: 600; color: #635BFF; margin-top: 0;">' . __('Subscription Details', 'simple-donation-system') . '</h3>';
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; line-height: 1.6;"><strong>' . __('Amount per charge:', 'simple-donation-system') . '</strong> <span style="font-size: 18px; color: #10B981; font-weight: 600;">' . wc_price($data['amount']) . '</span></p>';
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; line-height: 1.6;"><strong>' . __('Frequency:', 'simple-donation-system') . '</strong> ' . self::getFrequencyLabel($data['frequency']) . '</p>';
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; line-height: 1.6;"><strong>' . __('Payment Method:', 'simple-donation-system') . '</strong> ' . __('Credit/Debit Card', 'simple-donation-system') . '</p>';
        $message .= '</div>';

        // Info about charges
        $message .= '<div style="background: #F3F4F6; padding: 20px; margin: 25px 0; border-radius: 8px;">';
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; margin: 0; font-size: 16px; color: #6B7280; line-height: 1.6;">';
        $message .= sprintf(
            __('You will be charged %s on a %s basis. You will receive a confirmation email each time a payment is processed.', 'simple-donation-system'),
            '<strong>' . wc_price($data['amount']) . '</strong>',
            '<strong>' . strtolower(self::getFrequencyLabel($data['frequency'])) . '</strong>'
        );
        $message .= '</p>';
        $message .= '</div>';

        // Tax deduction info if applicable
        $message .= self::getTaxDeductionBlock(!empty($data['tax_deduction']));

        $message .= self::getEmailFooterRecurring('stripe');

        return self::sendEmail($to, $subject, $message);
    }

    /**
     * Send first payment email (for new subscriptions)
     *
     * @param array $data
     * @return bool
     */
    private static function sendFirstPayment($data) {
        $to = $data['email'];
        $donation_id = $data['donation_id'];

        $subject = sprintf(
            __('First Payment Processed - Donation #%s', 'simple-donation-system'),
            $donation_id
        );

        $message = self::getEmailHeader();

        // Header - Primary color
        $message .= '<div style="background: #1d2327; color: white; padding: 30px; text-align: center; border-radius: 8px; margin-bottom: 30px;">';
        $message .= '<h1 style="margin: 0; font-size: 28px; font-family: \'Lexend\', sans-serif; font-weight: 600;">' . __('First Payment Processed', 'simple-donation-system') . '</h1>';
        $message .= '</div>';

        $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; line-height: 1.6;">' . sprintf(__('Dear %s,', 'simple-donation-system'), '<strong>' . esc_html($data['name']) . '</strong>') . '</p>';
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; line-height: 1.6;">' . __('Your first recurring donation payment has been charged successfully.', 'simple-donation-system') . '</p>';

        // Payment details
        $message .= '<div style="background: #D1FAE5; border: 2px solid #10B981; padding: 25px; margin: 25px 0; border-radius: 8px;">';
        $message .= '<h3 style="font-family: \'Lexend\', sans-serif; font-size: 20px; font-weight: 600; color: #065F46; margin-top: 0;">' . __('Payment Details', 'simple-donation-system') . '</h3>';
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; line-height: 1.6;"><strong>' . __('Amount:', 'simple-donation-system') . '</strong> <span style="font-size: 20px; color: #10B981; font-weight: 700;">' . wc_price($data['amount']) . '</span></p>';
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; line-height: 1.6;"><strong>' . __('Date:', 'simple-donation-system') . '</strong> ' . date_i18n(get_option('date_format')) . '</p>';
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; line-height: 1.6;"><strong>' . __('Next charge:', 'simple-donation-system') . '</strong> ' . self::getNextChargeDate($data['frequency']) . ' (' . self::getFrequencyLabel($data['frequency']) . ')</p>';
        $message .= '</div>';

        $message .= '<p style="font-family: \'DM Sans\', sans-serif; margin: 0; font-size: 16px; text-align: center; color: #374151; line-height: 1.6;">' . __('Thank you for your continued support!', 'simple-donation-system') . '</p>';

        $message .= self::getEmailFooterRecurring('stripe');

        return self::sendEmail($to, $subject, $message);
    }

    /**
     * Send recurring payment email (for subsequent charges)
     *
     * @param array $data
     * @return bool
     */
    private static function sendRecurringPayment($data) {
        $to = $data['email'];
        $subscription_id = $data['subscription_id'] ?? '';

        $subject = sprintf(
            __('Recurring Donation Charged - Subscription #%s', 'simple-donation-system'),
            $subscription_id
        );

        $message = self::getEmailHeader();

        // Header - Primary color
        $message .= '<div style="background: #1d2327; color: white; padding: 30px; text-align: center; border-radius: 8px; margin-bottom: 30px;">';
        $message .= '<h1 style="margin: 0; font-size: 28px; font-family: \'Lexend\', sans-serif; font-weight: 600;">' . __('Payment Processed', 'simple-donation-system') . '</h1>';
        $message .= '<p style="margin: 10px 0 0 0; font-size: 14px; opacity: 0.9; font-family: \'DM Sans\', sans-serif;">' . sprintf(__('Subscription #%s', 'simple-donation-system'), $subscription_id) . '</p>';
        $message .= '</div>';

        $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; line-height: 1.6;">' . sprintf(__('Dear %s,', 'simple-donation-system'), '<strong>' . esc_html($data['name']) . '</strong>') . '</p>';
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; line-height: 1.6;">' . __('Your recurring donation has been charged successfully.', 'simple-donation-system') . '</p>';

        $message .= '<div style="background: #D1FAE5; border: 2px solid #10B981; padding: 25px; margin: 25px 0; border-radius: 8px;">';
        $message .= '<h3 style="font-family: \'Lexend\', sans-serif; font-size: 20px; font-weight: 600; color: #065F46; margin-top: 0;">' . __('Transaction Summary', 'simple-donation-system') . '</h3>';
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; line-height: 1.6;"><strong>' . __('Amount:', 'simple-donation-system') . '</strong> <span style="font-size: 20px; color: #10B981; font-weight: 700;">' . wc_price($data['amount']) . '</span></p>';
        $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; line-height: 1.6;"><strong>' . __('Date:', 'simple-donation-system') . '</strong> ' . date_i18n(get_option('date_format')) . '</p>';
        if (isset($data['frequency'])) {
            $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333; line-height: 1.6;"><strong>' . __('Next charge:', 'simple-donation-system') . '</strong> ' . self::getNextChargeDate($data['frequency']) . ' (' . self::getFrequencyLabel($data['frequency']) . ')</p>';
        }
        $message .= '</div>';

        $message .= '<p style="font-family: \'DM Sans\', sans-serif; font-size: 16px; text-align: center; color: #374151; line-height: 1.6;">' . __('Thank you for your continued support!', 'simple-donation-system') . '</p>';

        $message .= self::getEmailFooterRecurring('stripe');

        return self::sendEmail($to, $subject, $message);
    }
}
