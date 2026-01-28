<?php
/**
 * Base Email Handler
 * 
 * Common functionality for all email handlers
 * 
 * @package Simple_Donation_System
 * @subpackage Emails
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Base Email Handler
 * 
 * All email handlers extend this class
 */
class Base_Email_Handler {
    
    /**
     * Send email with proper locale handling
     * 
     * @param string $to Recipient email
     * @param string $subject Email subject
     * @param string $message Email message (HTML)
     * @return bool
     */
    protected static function send_email($to, $subject, $message) {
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
     * Execute a callback with the site's locale
     * 
     * @param callable $callback The callback to execute
     * @return mixed The callback's return value
     */
    protected static function with_locale($callback) {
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
     * Get email header
     * 
     * @return string HTML header
     */
    protected static function get_email_header() {
        $header = '<!DOCTYPE html>';
        $header .= '<html lang="' . get_locale() . '">';
        $header .= '<head>';
        $header .= '<meta charset="UTF-8">';
        $header .= '<meta name="viewport" content="width=device-width, initial-scale=1.0">';
        $header .= '<title>' . get_bloginfo('name') . '</title>';
        $header .= '</head>';
        $header .= '<body style="margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, \'Helvetica Neue\', Arial, sans-serif; background-color: #f5f5f5;">';
        $header .= '<table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f5f5f5; padding: 40px 20px;">';
        $header .= '<tr><td align="center">';
        $header .= '<table width="600" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); padding: 40px;">';
        $header .= '<tr><td>';
        
        // Logo/Site name
        $header .= '<div style="text-align: center; margin-bottom: 30px;">';
        $header .= '<h2 style="margin: 0; color: #333; font-size: 24px;">' . get_bloginfo('name') . '</h2>';
        $header .= '</div>';
        
        return $header;
    }
    
    /**
     * Get email footer
     * 
     * @return string HTML footer
     */
    protected static function get_email_footer() {
        $footer = '</td></tr>';
        $footer .= '</table>';
        
        // Footer info
        $footer .= '<table width="600" cellpadding="0" cellspacing="0" style="margin-top: 20px;">';
        $footer .= '<tr><td style="text-align: center; color: #666; font-size: 12px; line-height: 1.5;">';
        $footer .= '<p style="margin: 10px 0;">' . get_bloginfo('name') . '</p>';
        $footer .= '<p style="margin: 10px 0;">';
        $footer .= __('If you have any questions, please contact us.', 'simple-donation-system');
        $footer .= '</p>';
        $footer .= '<p style="margin: 10px 0;">';
        $footer .= '<a href="' . home_url() . '" style="color: #0066CC; text-decoration: none;">' . home_url() . '</a>';
        $footer .= '</p>';
        $footer .= '</td></tr>';
        $footer .= '</table>';
        
        $footer .= '</td></tr>';
        $footer .= '</table>';
        $footer .= '</body>';
        $footer .= '</html>';
        
        return $footer;
    }
    
    /**
     * Get frequency label in current language
     * 
     * @param string $frequency Frequency code
     * @return string Translated frequency label
     */
    protected static function get_frequency_label($frequency) {
        $labels = array(
            'monthly' => __('Monthly', 'simple-donation-system'),
            'quarterly' => __('Quarterly', 'simple-donation-system'),
            'yearly' => __('Yearly', 'simple-donation-system')
        );
        
        return isset($labels[$frequency]) ? $labels[$frequency] : $frequency;
    }
    
    /**
     * Mask IBAN for display (show first 4 and last 4 characters)
     * 
     * @param string $iban Full IBAN
     * @return string Masked IBAN
     */
    protected static function mask_iban($iban) {
        if (strlen($iban) <= 8) {
            return $iban;
        }
        
        $visible_start = substr($iban, 0, 4);
        $visible_end = substr($iban, -4);
        $masked_middle = str_repeat('*', strlen($iban) - 8);
        
        return $visible_start . ' ' . $masked_middle . ' ' . $visible_end;
    }
}
