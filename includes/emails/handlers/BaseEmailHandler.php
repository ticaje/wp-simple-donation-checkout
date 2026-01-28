<?php
/**
 * Base Email Handler
 *
 * Common functionality for all email handlers.
 *
 * @package Simple_Donation_System
 * @subpackage Emails\Handlers
 */

if (!defined('ABSPATH')) {
    exit;
}

abstract class BaseEmailHandler {

    /**
     * Send email using wp_mail
     *
     * @param string $to
     * @param string $subject
     * @param string $message HTML message
     * @return bool
     */
    protected static function sendEmail($to, $subject, $message) {
        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . get_bloginfo('name') . ' <' . get_bloginfo('admin_email') . '>'
        );

        return wp_mail($to, $subject, $message, $headers);
    }

    /**
     * Get email header HTML
     *
     * @return string
     */
    protected static function getEmailHeader() {
        $header = '<!DOCTYPE html>';
        $header .= '<html lang="' . get_locale() . '">';
        $header .= '<head>';
        $header .= '<meta charset="UTF-8">';
        $header .= '<meta name="viewport" content="width=device-width, initial-scale=1.0">';
        $header .= '<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Lexend:wght@400;500;600;700&family=Forum&display=swap" rel="stylesheet">';
        $header .= '</head>';
        $header .= '<body style="margin: 0; padding: 0; font-family: \'DM Sans\', sans-serif; font-size: 16px; background-color: #F9F4EC; color: #333333;">';
        $header .= '<table width="100%" cellpadding="0" cellspacing="0" style="background-color: #F9F4EC; padding: 40px 20px; font-family: \'DM Sans\', sans-serif;">';
        $header .= '<tr><td align="center">';
        $header .= '<table width="600" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 8px; padding: 40px; font-family: \'DM Sans\', sans-serif; font-size: 16px; color: #333333;">';
        $header .= '<tr><td style="font-family: \'DM Sans\', sans-serif;">';

        // Logo/Site name
        $header .= '<div style="text-align: center; margin-bottom: 30px;">';
        $header .= '<h2 style="margin: 0; color: #333333; font-family: \'Lexend\', sans-serif; font-size: 30px; font-weight: 600;">' . get_bloginfo('name') . '</h2>';
        $header .= '</div>';

        return $header;
    }

    /**
     * Get email footer HTML for one-time donations
     *
     * @return string
     */
    protected static function getEmailFooter() {
        return self::getEmailFooterOneTime();
    }

    /**
     * Get email footer HTML for one-time donations
     *
     * @return string
     */
    protected static function getEmailFooterOneTime() {
        $org_name = get_bloginfo('name');
        $org_address = get_option('simple_donation_org_address', '');
        $org_cif = get_option('simple_donation_org_cif', '');

        $footer = '</td></tr></table>';

        // Organization info
        $footer .= '<table width="600" cellpadding="0" cellspacing="0" style="margin-top: 20px; font-family: \'DM Sans\', sans-serif;">';
        $footer .= '<tr><td style="text-align: center; color: #666; font-size: 12px; padding: 20px; font-family: \'DM Sans\', sans-serif;">';

        $footer .= '<p style="font-family: \'DM Sans\', sans-serif; margin: 10px 0; font-weight: 600;">' . esc_html($org_name) . '</p>';

        if (!empty($org_address)) {
            $footer .= '<p style="font-family: \'DM Sans\', sans-serif; margin: 5px 0;">' . esc_html($org_address) . '</p>';
        }

        if (!empty($org_cif)) {
            $footer .= '<p style="font-family: \'DM Sans\', sans-serif; margin: 5px 0;">' . sprintf(__('Tax ID: %s', 'simple-donation-system'), esc_html($org_cif)) . '</p>';
        }

        $footer .= '<p style="font-family: \'DM Sans\', sans-serif; margin: 15px 0 5px 0;"><a href="' . home_url() . '" style="color: #0066CC;">' . home_url() . '</a></p>';

        // Legal text for one-time
        $footer .= '<p style="font-family: \'DM Sans\', sans-serif; margin: 15px 0 5px 0; font-size: 11px; color: #888;">';
        $footer .= __('This email confirms your donation. Please keep it for your records.', 'simple-donation-system');
        $footer .= '</p>';

        $footer .= '</td></tr></table>';

        $footer .= '</td></tr></table>';
        $footer .= '</body></html>';

        return $footer;
    }

    /**
     * Get email footer HTML for recurring/subscription donations
     *
     * @param string $payment_method Payment method (stripe, sepa-manual, bacs)
     * @return string
     */
    protected static function getEmailFooterRecurring($payment_method = 'stripe') {
        $org_name = get_bloginfo('name');
        $org_address = get_option('simple_donation_org_address', '');
        $org_cif = get_option('simple_donation_org_cif', '');
        $contact_email = get_option('simple_donation_contact_email', get_bloginfo('admin_email'));

        $footer = '</td></tr></table>';

        // Subscription management info
        $footer .= '<table width="600" cellpadding="0" cellspacing="0" style="margin-top: 20px; font-family: \'DM Sans\', sans-serif;">';
        $footer .= '<tr><td style="background: #F9FAFB; padding: 20px; border-radius: 8px; font-family: \'DM Sans\', sans-serif;">';

        $footer .= '<p style="font-family: \'DM Sans\', sans-serif; margin: 0 0 10px 0; font-size: 13px; font-weight: 600; color: #374151;">';
        $footer .= __('Subscription Information', 'simple-donation-system');
        $footer .= '</p>';

        $footer .= '<p style="font-family: \'DM Sans\', sans-serif; margin: 0 0 10px 0; font-size: 12px; color: #6B7280; line-height: 1.5;">';
        $footer .= __('This is a recurring donation. You will be charged automatically according to the frequency you selected.', 'simple-donation-system');
        $footer .= '</p>';

        // Cancellation info
        $footer .= '<p style="font-family: \'DM Sans\', sans-serif; margin: 0 0 5px 0; font-size: 12px; color: #6B7280;">';
        $footer .= '<strong>' . __('To cancel or modify your subscription:', 'simple-donation-system') . '</strong>';
        $footer .= '</p>';

        $footer .= '<p style="font-family: \'DM Sans\', sans-serif; margin: 0 0 10px 0; font-size: 12px; color: #6B7280;">';
        $footer .= sprintf(
            __('Contact us at %s or reply to this email.', 'simple-donation-system'),
            '<a href="mailto:' . esc_attr($contact_email) . '" style="color: #0066CC;">' . esc_html($contact_email) . '</a>'
        );
        $footer .= '</p>';

        // SEPA specific rights
        if ($payment_method === 'sepa-manual' || $payment_method === 'stripe_sepa') {
            $footer .= '<p style="font-family: \'DM Sans\', sans-serif; margin: 10px 0 0 0; font-size: 11px; color: #9CA3AF; border-top: 1px solid #E5E7EB; padding-top: 10px;">';
            $footer .= __('SEPA Direct Debit: You have the right to request a refund within 8 weeks of the debit date under the terms of your agreement with your bank.', 'simple-donation-system');
            $footer .= '</p>';
        }

        $footer .= '</td></tr></table>';

        // Organization info
        $footer .= '<table width="600" cellpadding="0" cellspacing="0" style="margin-top: 20px; font-family: \'DM Sans\', sans-serif;">';
        $footer .= '<tr><td style="text-align: center; color: #666; font-size: 12px; padding: 20px; font-family: \'DM Sans\', sans-serif;">';

        $footer .= '<p style="font-family: \'DM Sans\', sans-serif; margin: 10px 0; font-weight: 600;">' . esc_html($org_name) . '</p>';

        if (!empty($org_address)) {
            $footer .= '<p style="font-family: \'DM Sans\', sans-serif; margin: 5px 0;">' . esc_html($org_address) . '</p>';
        }

        if (!empty($org_cif)) {
            $footer .= '<p style="font-family: \'DM Sans\', sans-serif; margin: 5px 0;">' . sprintf(__('Tax ID: %s', 'simple-donation-system'), esc_html($org_cif)) . '</p>';
        }

        $footer .= '<p style="font-family: \'DM Sans\', sans-serif; margin: 15px 0 5px 0;"><a href="' . home_url() . '" style="color: #0066CC;">' . home_url() . '</a></p>';

        $footer .= '</td></tr></table>';

        $footer .= '</td></tr></table>';
        $footer .= '</body></html>';

        return $footer;
    }

    /**
     * Get tax deduction info block
     *
     * @param bool $has_tax_deduction Whether donor requested tax deduction
     * @return string
     */
    protected static function getTaxDeductionBlock($has_tax_deduction = false) {
        if (!$has_tax_deduction) {
            return '';
        }

        $block = '<div style="background: #FEF3C7; border-left: 4px solid #F59E0B; padding: 15px; margin: 25px 0; border-radius: 4px;">';
        $block .= '<p style="font-family: \'DM Sans\', sans-serif; margin: 0 0 5px 0; font-size: 14px; font-weight: 600; color: #92400E; line-height: 1.6;">';
        $block .= '📄 ' . __('Tax Deduction Certificate', 'simple-donation-system');
        $block .= '</p>';
        $block .= '<p style="font-family: \'DM Sans\', sans-serif; margin: 0; font-size: 14px; color: #92400E; line-height: 1.6;">';
        $block .= __('You requested a tax deduction certificate. We will send you the official certificate at the end of the fiscal year to the email address provided.', 'simple-donation-system');
        $block .= '</p>';
        $block .= '</div>';

        return $block;
    }

    /**
     * Get frequency label
     *
     * @param string $frequency
     * @return string
     */
    protected static function getFrequencyLabel($frequency) {
        $labels = array(
            'monthly' => __('Monthly', 'simple-donation-system'),
            'quarterly' => __('Quarterly', 'simple-donation-system'),
            'biannual' => __('Biannual', 'simple-donation-system'),
            'yearly' => __('Yearly', 'simple-donation-system'),
            'one-time' => __('One-time', 'simple-donation-system')
        );

        return isset($labels[$frequency]) ? $labels[$frequency] : $frequency;
    }

    /**
     * Mask IBAN for display
     *
     * @param string $iban
     * @return string
     */
    protected static function maskIBAN($iban) {
        if (strlen($iban) <= 8) {
            return $iban;
        }

        $start = substr($iban, 0, 4);
        $end = substr($iban, -4);
        $middle = str_repeat('*', strlen($iban) - 8);

        return $start . ' ' . $middle . ' ' . $end;
    }

    /**
     * Calculate next charge date based on frequency
     *
     * @param string $frequency Frequency (monthly, quarterly, yearly)
     * @param string|null $from_date Starting date (defaults to today)
     * @return string Formatted date
     */
    protected static function getNextChargeDate($frequency, $from_date = null) {
        $date = $from_date ? new DateTime($from_date) : new DateTime();

        switch ($frequency) {
            case 'monthly':
                $date->modify('+1 month');
                break;
            case 'quarterly':
                $date->modify('+3 months');
                break;
            case 'biannual':
                $date->modify('+6 months');
                break;
            case 'yearly':
            case 'annual':
                $date->modify('+1 year');
                break;
            default:
                $date->modify('+1 month');
        }

        return date_i18n(get_option('date_format'), $date->getTimestamp());
    }
}
