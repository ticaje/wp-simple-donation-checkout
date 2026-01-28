<?php
/**
 * Donation System Class
 * Handles the unified donation page with integrated payment methods
 *
 * @package Simple_Donation_System
 * @since 2.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class Simple_Donation_System {
    
    /**
     * @var Simple_Donation_Registry
     */
    private $registry;

    /**
     * Constructor
     */
    public function __construct() {
        // Initialize registry
        $this->registry = new Simple_Donation_Registry();
        
        // Register custom page template
        add_filter('template_include', array($this, 'load_donation_template'), 99);
        
        // Enqueue scripts and styles
        add_action('wp_enqueue_scripts', array($this, 'enqueue_donation_assets'));
        
        // AJAX handlers - Isolated donation processing
        add_action('wp_ajax_process_donation_isolated', array($this, 'ajax_process_donation_isolated'));
        add_action('wp_ajax_nopriv_process_donation_isolated', array($this, 'ajax_process_donation_isolated'));
        
        add_action('wp_ajax_finalize_donation_payment', array($this, 'ajax_finalize_donation_payment'));
        add_action('wp_ajax_nopriv_finalize_donation_payment', array($this, 'ajax_finalize_donation_payment'));
        
        add_action('wp_ajax_get_payment_methods', array($this, 'get_payment_methods'));
        add_action('wp_ajax_nopriv_get_payment_methods', array($this, 'get_payment_methods'));
        
        // WooCommerce order status change hook - for BACS completion emails
        add_action('woocommerce_order_status_completed', array($this, 'handle_order_completed'), 10, 2);
        
        // Stripe webhook handler for subscriptions
        add_action('wp_ajax_stripe_subscription_webhook', array($this, 'handle_stripe_webhook'));
        add_action('wp_ajax_nopriv_stripe_subscription_webhook', array($this, 'handle_stripe_webhook'));
        
        // Disable WooCommerce emails for donation orders
        // Disable ALL WooCommerce emails for donations - we use our own email system
        add_filter('woocommerce_email_enabled_new_order', array('DonationEmailManager', 'disableWooCommerceEmails'), 10, 2);
        add_filter('woocommerce_email_enabled_customer_processing_order', array('DonationEmailManager', 'disableWooCommerceEmails'), 10, 2);
        add_filter('woocommerce_email_enabled_customer_completed_order', array('DonationEmailManager', 'disableWooCommerceEmails'), 10, 2);
        add_filter('woocommerce_email_enabled_customer_on_hold_order', array('DonationEmailManager', 'disableWooCommerceEmails'), 10, 2);
        add_filter('woocommerce_email_enabled_customer_refunded_order', array('DonationEmailManager', 'disableWooCommerceEmails'), 10, 2);
        add_filter('woocommerce_email_enabled_customer_invoice', array('DonationEmailManager', 'disableWooCommerceEmails'), 10, 2);
        
        // Handle payment gateway callbacks (Redsys, Bizum, etc.)
        add_action('woocommerce_order_status_completed', array($this, 'handle_donation_order_completed'), 10, 1);
        add_action('woocommerce_order_status_processing', array($this, 'handle_donation_order_processing'), 10, 1);
        add_action('woocommerce_order_status_failed', array($this, 'handle_donation_order_failed'), 10, 1);
        
        // Custom return URL for donation orders
        add_filter('woocommerce_get_return_url', array($this, 'donation_return_url'), 10, 2);
        
        // Custom cancel URL for donation orders
        add_filter('woocommerce_get_cancel_order_url', array($this, 'donation_cancel_url'), 10, 2);
        add_filter('woocommerce_get_cancel_order_url_raw', array($this, 'donation_cancel_url'), 10, 2);
        
        // Manual completion endpoint for local testing
        add_action('wp_ajax_complete_donation_order', array($this, 'ajax_complete_donation_order'));
        add_action('wp_ajax_nopriv_complete_donation_order', array($this, 'ajax_complete_donation_order'));
        
        // Privacy policy content endpoint
        add_action('wp_ajax_get_privacy_page_content', array($this, 'ajax_get_privacy_page_content'));
        add_action('wp_ajax_nopriv_get_privacy_page_content', array($this, 'ajax_get_privacy_page_content'));
        
        // Show accept_communications in WooCommerce order admin
        add_action('woocommerce_admin_order_data_after_billing_address', array($this, 'display_accept_communications_in_order'));
    }
    
    /**
     * Load custom template for donation page
     */
    public function load_donation_template($template) {
        $donation_slug = get_option('simple_donation_page_slug', 'donation');
        $donation_page_id = get_option('simple_donation_page_id', 0);
        
        if (is_page($donation_slug) || is_page($donation_page_id)) {
            $custom_template = SIMPLE_DONATION_PLUGIN_DIR . 'templates/page-donation.php';
            if (file_exists($custom_template)) {
                return $custom_template;
            }
        }
        return $template;
    }
    
    /**
     * Enqueue assets for donation page
     */
    public function enqueue_donation_assets() {
        $donation_slug = get_option('simple_donation_page_slug', 'donation');
        $donation_page_id = get_option('simple_donation_page_id', 0);
        
        if (!is_page($donation_slug) && !is_page($donation_page_id)) {
            return;
        }

        // Check if Stripe Gateway is available
        $has_stripe = function_exists('simple_donation_has_stripe') && simple_donation_has_stripe();

        // Only load Stripe JS if gateway is available
        $js_dependencies = array('jquery');
        $stripe_key = '';

        if ($has_stripe) {
            wp_enqueue_script('stripe-js', 'https://js.stripe.com/v3/', array(), null, false);
            $js_dependencies[] = 'stripe-js';

            // Get Stripe publishable key (test or live)
            $stripe_settings = get_option('woocommerce_stripe_settings', array());
            $test_mode = !empty($stripe_settings['testmode']) && $stripe_settings['testmode'] === 'yes';

            if ($test_mode) {
                $stripe_key = !empty($stripe_settings['test_publishable_key']) ? $stripe_settings['test_publishable_key'] : '';
            } else {
                $stripe_key = !empty($stripe_settings['publishable_key']) ? $stripe_settings['publishable_key'] : '';
            }
        }

        // Plugin CSS
        wp_enqueue_style(
            'simple-donation',
            SIMPLE_DONATION_PLUGIN_URL . 'assets/css/donation-page.css',
            array(),
            SIMPLE_DONATION_VERSION
        );

        // Add inline CSS with theme-aware variables
        $inline_css = $this->get_theme_aware_css();
        if (!empty($inline_css)) {
            wp_add_inline_style('simple-donation', $inline_css);
        }

        // Plugin JS
        wp_enqueue_script(
            'simple-donation',
            SIMPLE_DONATION_PLUGIN_URL . 'assets/js/donation-page.js',
            $js_dependencies,
            SIMPLE_DONATION_VERSION,
            true
        );

        // Localize script
        wp_localize_script('simple-donation', 'simpleDonation', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('donation-nonce'),
            'stripe_key' => $stripe_key,
            'has_stripe' => $has_stripe,
            'currency' => get_woocommerce_currency(),
            'currency_symbol' => get_woocommerce_currency_symbol(),
            'i18n' => array(
                'select_amount' => __('Please select an amount', 'simple-donation-system'),
                'select_frequency' => __('Please select frequency', 'simple-donation-system'),
                'select_payment' => __('Please select a payment method', 'simple-donation-system'),
                'processing' => __('Processing...', 'simple-donation-system'),
                'error' => __('An error occurred. Please try again.', 'simple-donation-system'),
                'donate' => __('Donate', 'simple-donation-system'),
            )
        ));
    }

    /**
     * Get theme-aware CSS variables
     * 
     * Attempts to detect colors from the active WordPress theme (theme.json)
     * and generates CSS custom properties to override defaults.
     * 
     * FREE version: Uses theme colors or neutral defaults
     * PRO version: Will allow admin customization (future)
     * 
     * @return string CSS to inject inline
     */
    private function get_theme_aware_css() {
        $css_vars = array();
        
        // Try to get colors from WordPress theme.json (WP 5.9+)
        $theme_colors = $this->get_theme_json_colors();
        
        // If we got theme colors, use them
        if (!empty($theme_colors['primary'])) {
            $css_vars['--sds-color-primary'] = $theme_colors['primary'];
            // Generate a darker version for hover
            $css_vars['--sds-color-primary-hover'] = $this->adjust_brightness($theme_colors['primary'], -15);
        }
        
        if (!empty($theme_colors['background'])) {
            $css_vars['--sds-color-background'] = $theme_colors['background'];
        }
        
        if (!empty($theme_colors['foreground'])) {
            $css_vars['--sds-color-text'] = $theme_colors['foreground'];
        }
        
        // PRO feature placeholder: Custom colors from settings
        // if (simple_donation_is_pro()) {
        //     $custom_primary = get_option('simple_donation_style_primary_color', '');
        //     if (!empty($custom_primary)) {
        //         $css_vars['--sds-color-primary'] = $custom_primary;
        //         $css_vars['--sds-color-primary-hover'] = $this->adjust_brightness($custom_primary, -15);
        //     }
        // }
        
        // If no custom variables, return empty (use CSS defaults)
        if (empty($css_vars)) {
            return '';
        }
        
        // Build CSS string
        $css = ":root {\n";
        foreach ($css_vars as $var => $value) {
            $css .= "    {$var}: {$value};\n";
        }
        $css .= "}\n";
        
        return $css;
    }

    /**
     * Get colors from WordPress theme.json
     * 
     * @return array Associative array with 'primary', 'background', 'foreground' keys
     */
    private function get_theme_json_colors() {
        $colors = array(
            'primary' => '',
            'background' => '',
            'foreground' => ''
        );
        
        // WordPress 5.9+ with theme.json support
        if (!function_exists('wp_get_global_settings')) {
            return $colors;
        }
        
        // Get theme settings
        $settings = wp_get_global_settings();
        
        if (empty($settings['color']['palette']['theme'])) {
            // Try custom palette
            $palette = isset($settings['color']['palette']['custom']) ? $settings['color']['palette']['custom'] : array();
        } else {
            $palette = $settings['color']['palette']['theme'];
        }
        
        if (empty($palette)) {
            return $colors;
        }
        
        // Map common color slugs to our variables
        $primary_slugs = array('primary', 'accent', 'brand', 'link', 'vivid-cyan-blue');
        $background_slugs = array('base', 'background', 'white');
        $foreground_slugs = array('contrast', 'foreground', 'text', 'black');
        
        foreach ($palette as $color) {
            $slug = isset($color['slug']) ? $color['slug'] : '';
            $hex = isset($color['color']) ? $color['color'] : '';
            
            if (empty($slug) || empty($hex)) {
                continue;
            }
            
            // Check for primary color
            if (empty($colors['primary'])) {
                foreach ($primary_slugs as $primary_slug) {
                    if (stripos($slug, $primary_slug) !== false) {
                        $colors['primary'] = $hex;
                        break;
                    }
                }
            }
            
            // Check for background color
            if (empty($colors['background'])) {
                foreach ($background_slugs as $bg_slug) {
                    if (stripos($slug, $bg_slug) !== false) {
                        $colors['background'] = $hex;
                        break;
                    }
                }
            }
            
            // Check for foreground/text color
            if (empty($colors['foreground'])) {
                foreach ($foreground_slugs as $fg_slug) {
                    if (stripos($slug, $fg_slug) !== false) {
                        $colors['foreground'] = $hex;
                        break;
                    }
                }
            }
        }
        
        return $colors;
    }

    /**
     * Adjust color brightness
     * 
     * @param string $hex Hex color code
     * @param int $percent Percentage to adjust (-100 to 100)
     * @return string Adjusted hex color
     */
    private function adjust_brightness($hex, $percent) {
        // Remove # if present
        $hex = ltrim($hex, '#');
        
        // Convert to RGB
        if (strlen($hex) === 3) {
            $r = hexdec(str_repeat(substr($hex, 0, 1), 2));
            $g = hexdec(str_repeat(substr($hex, 1, 1), 2));
            $b = hexdec(str_repeat(substr($hex, 2, 1), 2));
        } else {
            $r = hexdec(substr($hex, 0, 2));
            $g = hexdec(substr($hex, 2, 2));
            $b = hexdec(substr($hex, 4, 2));
        }
        
        // Adjust brightness
        $r = max(0, min(255, $r + ($r * $percent / 100)));
        $g = max(0, min(255, $g + ($g * $percent / 100)));
        $b = max(0, min(255, $b + ($b * $percent / 100)));
        
        // Convert back to hex
        return sprintf('#%02x%02x%02x', $r, $g, $b);
    }
    
    /**
     * Get available payment methods (AJAX endpoint)
     */
    public function get_payment_methods() {
        check_ajax_referer('donation-nonce', 'nonce');
        $frequency = isset($_POST['frequency']) ? sanitize_text_field($_POST['frequency']) : 'one-time';
        $methods = $this->get_available_payment_methods_array($frequency);
        wp_send_json_success($methods);
    }
    
    /**
     * Get available payment methods as array (for SSR and AJAX)
     * 
     * @param string $frequency Donation frequency (one-time, monthly, etc.)
     * @return array Array of payment methods with icons
     */
    public function get_available_payment_methods_array($frequency = 'one-time') {
        if (!class_exists('WooCommerce')) {
            return array();
        }

        // Check if Stripe Gateway is properly configured
        $has_stripe = function_exists('simple_donation_has_stripe') && simple_donation_has_stripe();

        // FREE version: Stripe (cards) and BACS (bank transfer) are available
        // PRO version adds: Stripe SEPA, SEPA Manual, Redsys, Bizum
        $is_free_version = !simple_donation_is_pro();

        $available_gateways = WC()->payment_gateways->get_available_payment_gateways();
        $methods = array();
        
        // Get recurring payment settings
        $is_recurring = ($frequency !== 'one-time');
        
        // FREE version: Recurring payments are not allowed
        if ($is_free_version && $is_recurring) {
            return array(); // No payment methods for recurring in FREE
        }
        $recurring_stripe = get_option('simple_donation_recurring_stripe', true);
        $recurring_sepa_manual = get_option('simple_donation_recurring_sepa_manual', true);
        $recurring_redsys = get_option('simple_donation_recurring_redsys', false);
        $recurring_bizum = get_option('simple_donation_recurring_bizum', false);
        
        // Fallback icons
        $fallback_icons = array(
            'stripe' => '💳',
            'stripe_sepa' => '🏦',
            'stripe_sepa_debit' => '🏦',
            'bacs' => '🏦',
            'redsys' => '💳',
            'bizum' => '📱',
            'bizumredsys' => '📱',
            'sepa_debit' => '🏦',
            'sepa' => '🏦'
        );
        
        $index = 0;
        foreach ($available_gateways as $gateway) {
            // Skip Stripe-based gateways if Stripe is not properly configured
            if (in_array($gateway->id, array('stripe', 'stripe_sepa', 'stripe_sepa_debit')) && !$has_stripe) {
                continue; // Skip Stripe gateways if not configured
            }

            // FREE version: Only allow Stripe (cards) and BACS (bank transfer)
            // PRO version: All payment methods
            if ($is_free_version && !in_array($gateway->id, array('stripe', 'bacs'))) {
                continue; // Skip non-allowed gateways in FREE version
            }
            
            // Filter recurring payments based on settings
            if ($is_recurring) {
                // Check if this gateway supports recurring based on settings
                $gateway_supports_recurring = false;
                
                if ($gateway->id === 'stripe' && $recurring_stripe) {
                    $gateway_supports_recurring = true;
                } elseif (in_array($gateway->id, array('redsys', 'insite')) && $recurring_redsys) {
                    $gateway_supports_recurring = true;
                } elseif (in_array($gateway->id, array('bizum', 'bizumredsys')) && $recurring_bizum) {
                    $gateway_supports_recurring = true;
                }
                
                // Skip if gateway doesn't support recurring
                if (!$gateway_supports_recurring) {
                    continue;
                }
            }
            
            // Extract icon URL from gateway icon HTML
            $icon_html = $gateway->get_icon();
            $icon_url = $this->extract_icon_url($icon_html);
            
            // Special handling for Stripe - get logo from settings if not found
            if (($gateway->id === 'stripe' || $gateway->id === 'stripe_sepa_debit' || $gateway->id === 'stripe_sepa') && empty($icon_url)) {
                $icon_url = $this->get_stripe_logo_url();
            }
            
            // Special handling for BACS - use custom SVG logo
            if ($gateway->id === 'bacs') {
                $icon_url = $this->get_bacs_logo_svg();
            }
            
            $methods[] = array(
                'id' => $gateway->id,
                'title' => $gateway->get_title(),
                'description' => $gateway->get_description(),
                'icon_url' => $icon_url,
                'icon_html' => $icon_html,
                'fallback_icon' => isset($fallback_icons[$gateway->id]) ? $fallback_icons[$gateway->id] : '💰',
                'is_default' => false // Will be set after sorting
            );
            
            $index++;
        }
        
        // Add manual SEPA Direct Debit method (if enabled for recurring or always for one-time)
        // FREE version: SEPA Manual is not available (PRO feature)
        if (!$is_free_version && (!$is_recurring || $recurring_sepa_manual)) {
            $methods[] = array(
                'id' => 'sepa-manual',
                'title' => __('Domiciliación Bancaria (SEPA)', 'simple-donation-system'),
                'description' => __('Authorize us to charge your bank account via SEPA Direct Debit', 'simple-donation-system'),
                'icon_url' => $this->get_sepa_manual_logo(),
                'icon_html' => '',
                'fallback_icon' => '🏦',
                'is_default' => false
            );
        }
        
        // Sort payment methods: prioritize SEPA over BACS, Stripe first
        usort($methods, function($a, $b) {
            $priority = array(
                'stripe' => 1,
                'stripe_sepa_debit' => 2,
                'stripe_sepa' => 2,
                'sepa-manual' => 3,
                'sepa' => 4,
                'sepa_debit' => 4,
                'redsys' => 5,
                'bizumredsys' => 6,
                'bizum' => 6,
                'bacs' => 7
            );
            
            $a_priority = isset($priority[$a['id']]) ? $priority[$a['id']] : 99;
            $b_priority = isset($priority[$b['id']]) ? $priority[$b['id']] : 99;
            
            return $a_priority - $b_priority;
        });
        
        // Set first method as default
        if (!empty($methods)) {
            $methods[0]['is_default'] = true;
        }
        
        return $methods;
    }
    
    /**
     * Get BACS (Bank Transfer) custom SVG logo URL
     * 
     * @return string SVG file URL
     */
    private function get_bacs_logo_svg() {
        return SIMPLE_DONATION_PLUGIN_URL . 'assets/images/bank-transfer.png';
    }
    
    /**
     * Get SEPA Manual logo URL
     * 
     * @return string Logo URL
     */
    private function get_sepa_manual_logo() {
        return SIMPLE_DONATION_PLUGIN_URL . 'assets/images/domiciliation.png';
    }
    
    /**
     * Get Stripe logo URL from gateway configuration
     * 
     * @return string|null Logo URL or null
     */
    private function get_stripe_logo_url() {
        // Use Stripe logo from plugin assets
        return SIMPLE_DONATION_PLUGIN_URL . 'assets/images/stripe.png';
    }
    
    /**
     * Extract icon URL from gateway icon HTML
     * 
     * @param string $icon_html Icon HTML from gateway
     * @return string|array|null Icon URL(s) or null
     */
    private function extract_icon_url($icon_html) {
        if (empty($icon_html)) {
            return null;
        }
        
        // Try to extract img src (including data URIs)
        preg_match_all('/<img[^>]+src=["\']([^"\']+)["\'][^>]*>/i', $icon_html, $matches);
        
            if (!empty($matches[1])) {
            return $matches[1][0];
        }
        
        // Try alternative formats (background-image in style)
        preg_match('/background-image:\s*url\(["\']?([^"\')\s]+)["\']?\)/i', $icon_html, $bg_matches);
        
        if (!empty($bg_matches[1])) {
            return $bg_matches[1];
        }
        
        // Try to find any data:image URI in the HTML
        preg_match('/(data:image\/[^;\s]+;base64,[^"\'\s<>]+)/i', $icon_html, $data_matches);
        
        if (!empty($data_matches[1])) {
            return $data_matches[1];
        }
        
        return null;
    }

    /**
     * Process donation (isolated from WooCommerce checkout)
     */
    public function ajax_process_donation_isolated() {
        try {
        check_ajax_referer('donation-nonce', 'nonce');
        
            // Get and sanitize form data
        $amount = isset($_POST['amount']) ? floatval($_POST['amount']) : 0;
            $frequency = isset($_POST['frequency']) ? sanitize_text_field($_POST['frequency']) : 'one-time';
        $payment_method = isset($_POST['payment_method']) ? sanitize_text_field($_POST['payment_method']) : '';
        
            $tax_deduction = isset($_POST['tax_deduction']) ? absint($_POST['tax_deduction']) : 0;
        
        // Personal data
            $name = isset($_POST['name']) ? sanitize_text_field($_POST['name']) : '';
            $surname = isset($_POST['surname']) ? sanitize_text_field($_POST['surname']) : '';
            $email = isset($_POST['email']) ? sanitize_email($_POST['email']) : '';
        $nif = isset($_POST['nif']) ? sanitize_text_field($_POST['nif']) : '';
        $phone = isset($_POST['phone']) ? sanitize_text_field($_POST['phone']) : '';
            
            // Address data
            $address_1 = isset($_POST['address_1']) ? sanitize_text_field($_POST['address_1']) : '';
            $address_2 = isset($_POST['address_2']) ? sanitize_text_field($_POST['address_2']) : '';
        $city = isset($_POST['city']) ? sanitize_text_field($_POST['city']) : '';
        $state = isset($_POST['state']) ? sanitize_text_field($_POST['state']) : '';
            $postcode = isset($_POST['postcode']) ? sanitize_text_field($_POST['postcode']) : '';
        $country = isset($_POST['country']) ? sanitize_text_field($_POST['country']) : 'ES';
        
        // SEPA Manual data
        $sepa_iban = isset($_POST['sepa_iban']) ? sanitize_text_field($_POST['sepa_iban']) : '';
        $sepa_account_holder = isset($_POST['sepa_account_holder']) ? sanitize_text_field($_POST['sepa_account_holder']) : '';
        
        // Accept communications
        $accept_communications = isset($_POST['accept_communications']) && $_POST['accept_communications'] === 'yes' ? 'yes' : 'no';
        
        // FREE version: Validate PRO features are not being used
        $is_free_version = !simple_donation_is_pro();
        
        // Validation
        if ($amount <= 0) {
            wp_send_json_error(array('message' => __('Invalid amount', 'simple-donation-system')));
        }
        
        if (empty($email) || !is_email($email)) {
            wp_send_json_error(array('message' => __('Invalid email', 'simple-donation-system')));
        }
        
        if (empty($payment_method)) {
            wp_send_json_error(array('message' => __('Please select a payment method', 'simple-donation-system')));
        }
        
        // FREE version: Only allow one-time donations
        if ($is_free_version && $frequency !== 'one-time') {
            wp_send_json_error(array('message' => __('Recurring donations are only available in the PRO version.', 'simple-donation-system')));
        }
        
        // FREE version: Only allow Stripe (cards) and BACS (bank transfer)
        // PRO version: All payment methods
        if ($is_free_version && !in_array($payment_method, array('stripe', 'bacs'))) {
            wp_send_json_error(array('message' => __('This payment method is only available in the PRO version. Please use Stripe (cards) or Bank Transfer (BACS).', 'simple-donation-system')));
        }
        
        // FREE version: Tax deduction is not available
        if ($is_free_version && isset($_POST['tax_deduction']) && $_POST['tax_deduction'] === 'on') {
            wp_send_json_error(array('message' => __('Tax deduction is only available in the PRO version.', 'simple-donation-system')));
        }
            
            // Validate NIF/DNI
            if (empty($nif)) {
                wp_send_json_error(array('message' => __('NIF/DNI is required', 'simple-donation-system')));
            }
            
            // Use the country selected by the user for validation
            // If no country selected, fallback to operating country setting
            $validation_country = !empty($country) ? $country : get_option('simple_donation_operating_country', 'ES');
            $nif_validation = $this->validate_nif($nif, $validation_country);
            if (!$nif_validation['valid']) {
                wp_send_json_error(array('message' => $nif_validation['message']));
            }
            
            // Validate phone (optional but must be valid if provided)
            if (!empty($phone)) {
                $phone_validation = $this->validate_phone($phone);
                if (!$phone_validation['valid']) {
                    wp_send_json_error(array('message' => $phone_validation['message']));
                }
            }
            
            // Create WooCommerce order
            $order = wc_create_order();
            $order->set_billing_first_name($name);
            $order->set_billing_last_name($surname);
            $order->set_billing_email($email);
            $order->set_billing_phone($phone);
            $order->set_billing_address_1($address_1);
            $order->set_billing_address_2($address_2);
            $order->set_billing_city($city);
            $order->set_billing_state($state);
            $order->set_billing_postcode($postcode);
            $order->set_billing_country($country);
            
            // Add donation product
            $product_id = $this->get_or_create_donation_product();
            $order->add_product(wc_get_product($product_id), 1, array(
                'subtotal' => $amount,
                'total' => $amount
            ));
            
            // Set order meta
            $order->update_meta_data('_is_donation', 'yes');
            $order->update_meta_data('_donation_frequency', $frequency);
            $order->update_meta_data('_donation_amount', $amount);
            $order->update_meta_data('_tax_deduction', $tax_deduction);
            $order->update_meta_data('_donor_nif', $nif);
            $order->update_meta_data('_accept_communications', $accept_communications);
            
            $order->set_payment_method($payment_method);
            $order->calculate_totals();
            $order->save();
            
            // Insert donation record
            $donation_data = array(
                'donor_name' => $name,
                'donor_surname' => $surname,
                'donor_email' => $email,
                'donor_nif' => $nif,
                'donor_phone' => $phone,
                'donor_address' => $address_1 . ($address_2 ? ', ' . $address_2 : ''),
                'donor_city' => $city,
                'donor_postcode' => $postcode,
                'donor_state' => $state,
                'donor_country' => $country,
                'amount' => $amount,
                'frequency' => $frequency,
                'payment_method' => $payment_method,
                'payment_status' => 'pending',
                'order_id' => $order->get_id(),
                'tax_deduction' => $tax_deduction,
                'donor_iban' => $sepa_iban,
                'donor_account_holder' => $sepa_account_holder
            );
            
            $donation_id = $this->registry->insert_donation($donation_data);
            
            if (!$donation_id) {
                throw new Exception(__('Failed to create donation record', 'simple-donation-system'));
            }
            
            // Save donation_id in order meta so we can update the donation later
            $order->update_meta_data('_donation_id', $donation_id);
            $order->save();
            
            // Add donation_id to $donation_data for payment processing
            $donation_data['donation_id'] = $donation_id;
            $donation_data['name'] = $name;
            $donation_data['email'] = $email;
            
            // Check if it's a recurring donation
            if ($frequency !== 'one-time') {
                // Validate that payment method supports recurring based on settings
                $recurring_methods = $this->get_recurring_enabled_methods();
                
                if (!in_array($payment_method, $recurring_methods)) {
                    throw new Exception(__('The selected payment method does not support recurring donations. Please choose a different payment method or select a one-time donation.', 'simple-donation-system'));
                }
                
                // Check if payment method supports recurring
                if ($payment_method === 'stripe') {
                    // Process as Stripe subscription
                    $result = $this->process_recurring_donation($donation_data, $order->get_id(), $donation_id);
                } elseif ($payment_method === 'sepa-manual') {
                    // Process as SEPA manual subscription
                    $result = $this->process_sepa_manual_subscription($donation_data, $order->get_id(), $donation_id);
                } else {
                    // Future: Add support for other recurring methods (Redsys, Bizum)
                    throw new Exception(sprintf(__('Recurring donations with %s are not yet implemented.', 'simple-donation-system'), $payment_method));
                }
            } else {
                // Process as one-time payment
                $result = $this->process_payment_by_method($payment_method, $order->get_id(), $donation_data, $donation_id);
            }
            
            // Handle different payment statuses
            if (isset($result['status'])) {
                if ($result['status'] === 'requires_confirmation') {
                    // Payment needs frontend confirmation (3DS, etc.)
                    $this->registry->update_donation($donation_id, array(
                        'payment_status' => 'pending',
                        'payment_intent_id' => $result['intent_id'] ?? ''
                    ));
                } elseif ($result['status'] === 'completed' && $payment_method === 'stripe') {
                    // Stripe payment succeeded immediately - update everything
                    $this->registry->update_donation($donation_id, array(
                        'payment_status' => 'completed',
                        'payment_intent_id' => $result['intent_id'] ?? ''
                    ));

                    // Update WooCommerce order - this triggers handle_order_completed which sends email
                    $order->payment_complete($result['intent_id'] ?? '');
                    $order->update_status('completed', __('Stripe payment completed', 'simple-donation-system'));

                    // Add redirect URL to result
                    $result['redirect_url'] = home_url('/' . get_option('simple_donation_page_slug', 'donation') . '/?donation_success=1');
                }
            }

            wp_send_json($result);
            
        } catch (Exception $e) {
            wp_send_json_error(array('message' => $e->getMessage()));
        }
    }
    
    /**
     * Finalize donation payment (after Stripe confirmation)
     */
    public function ajax_finalize_donation_payment() {
        try {
            check_ajax_referer('donation-nonce', 'nonce');
            
            $donation_id = isset($_POST['donation_id']) ? absint($_POST['donation_id']) : 0;
            $order_id = isset($_POST['order_id']) ? absint($_POST['order_id']) : 0;
            $payment_intent_id = isset($_POST['payment_intent_id']) ? sanitize_text_field($_POST['payment_intent_id']) : '';
            $payment_status = isset($_POST['payment_status']) ? sanitize_text_field($_POST['payment_status']) : 'completed';
            
            if (!$donation_id || !$order_id) {
                throw new Exception(__('Invalid donation or order ID', 'simple-donation-system'));
            }
            
            // Update donation status AND order_id
            $this->registry->update_donation($donation_id, array(
                'payment_status' => $payment_status,
                'payment_intent_id' => $payment_intent_id,
                'order_id' => $order_id
            ));
            
            // Update WooCommerce order
            $order = wc_get_order($order_id);
            if ($order) {
                // Temporarily disable ALL WooCommerce emails
                add_filter('woocommerce_email_enabled_new_order', '__return_false', 999);
                add_filter('woocommerce_email_enabled_customer_processing_order', '__return_false', 999);
                add_filter('woocommerce_email_enabled_customer_completed_order', '__return_false', 999);
                add_filter('woocommerce_email_enabled_customer_on_hold_order', '__return_false', 999);
                
                if ($payment_status === 'completed') {
                    $order->payment_complete($payment_intent_id);
                    $order->add_order_note(__('Donation payment completed', 'simple-donation-system'));
                } else {
                    $order->update_status('failed', __('Donation payment failed', 'simple-donation-system'));
                }
                
                // Re-enable WooCommerce emails
                remove_filter('woocommerce_email_enabled_new_order', '__return_false', 999);
                remove_filter('woocommerce_email_enabled_customer_processing_order', '__return_false', 999);
                remove_filter('woocommerce_email_enabled_customer_completed_order', '__return_false', 999);
                remove_filter('woocommerce_email_enabled_customer_on_hold_order', '__return_false', 999);
            }
            
            // Note: Completion email is sent automatically via handle_order_completed hook
            // when payment_complete() is called above (line 529)
            // DO NOT send email here to avoid duplicates
            
            wp_send_json_success(array(
                'message' => __('Payment confirmed successfully', 'simple-donation-system')
            ));
            
        } catch (Exception $e) {
            wp_send_json_error(array('message' => $e->getMessage()));
        }
    }
    
    /**
     * Process recurring donation (subscription)
     */
    private function process_recurring_donation($donation_data, $order_id, $donation_id) {
        try {
            // Check if Stripe is available
            if (!class_exists('WC_Stripe_API')) {
                throw new Exception(__('Stripe gateway not available', 'simple-donation-system'));
            }
            
            // Get Stripe API key
            $stripe_settings = get_option('woocommerce_stripe_settings', array());
            $test_mode = !empty($stripe_settings['testmode']) && $stripe_settings['testmode'] === 'yes';
            
            if ($test_mode) {
                $api_key = !empty($stripe_settings['test_secret_key']) ? $stripe_settings['test_secret_key'] : '';
            } else {
                $api_key = !empty($stripe_settings['secret_key']) ? $stripe_settings['secret_key'] : '';
            }
            
            if (empty($api_key)) {
                throw new Exception(__('Stripe API key not configured', 'simple-donation-system'));
            }
            
            // Set Stripe API key (loads Stripe classes)
            WC_Stripe_API::set_secret_key($api_key);
            
            // Get payment method ID from POST
            $payment_method_id = isset($_POST['stripe_payment_method']) ? sanitize_text_field($_POST['stripe_payment_method']) : '';
            
            if (empty($payment_method_id)) {
                throw new Exception(__('Payment method required', 'simple-donation-system'));
            }
            
            // Get interval data based on frequency
            $interval_data = $this->get_interval_data($donation_data['frequency']);
            
            // Get donor name (support both field naming conventions)
            $donor_full_name = trim(
                ($donation_data['donor_name'] ?? $donation_data['first_name'] ?? '') . ' ' .
                ($donation_data['donor_surname'] ?? $donation_data['last_name'] ?? '')
            );

            // Prepare data for Stripe Subscriptions
            $stripe_data = array(
                'email' => $donation_data['email'],
                'name' => $donor_full_name,
                'payment_method_id' => $payment_method_id,
                'amount' => $donation_data['amount'],
                'currency' => 'eur',
                'interval' => $interval_data['interval'],
                'interval_count' => $interval_data['interval_count'],
                'product_name' => sprintf(__('Recurring Donation - %s', 'simple-donation-system'), $this->get_frequency_label($donation_data['frequency'])),
                'metadata' => array(
                    'source' => 'donation_system',
                    'donation_id' => $donation_id,
                    'order_id' => $order_id,
                    'frequency' => $donation_data['frequency']
                )
            );
            
            // Create subscription
            $result = Stripe_Subscriptions::create($stripe_data, $api_key);
            
            if (is_wp_error($result)) {
                throw new Exception($result->get_error_message());
            }
            
            // Update donation record with subscription info
            // Status is 'completed' because Stripe charges the first payment immediately
            $this->registry->update_donation($donation_id, array(
                'payment_status' => 'completed',
                'payment_intent_id' => $result['subscription_id']
            ));

            // Create record in unified subscriptions table
            $subscription_manager = new Subscription_Manager();
            $unified_subscription_id = $subscription_manager->create_subscription(array(
                'subscription_type' => 'stripe',
                'status' => 'active',
                'donor_name' => $donation_data['donor_name'] ?? $donation_data['first_name'] ?? '',
                'donor_surname' => $donation_data['donor_surname'] ?? $donation_data['last_name'] ?? '',
                'donor_email' => $donation_data['email'],
                'donor_phone' => $donation_data['donor_phone'] ?? '',
                'donor_nif' => $donation_data['donor_nif'] ?? '',
                'amount' => $donation_data['amount'],
                'currency' => 'EUR',
                'frequency' => $donation_data['frequency'],
                'stripe_subscription_id' => $result['subscription_id'],
                'stripe_customer_id' => $result['customer_id'] ?? '',
                'start_date' => current_time('Y-m-d'),
                'initial_donation_id' => $donation_id
            ));

            // Update donation with unified subscription_id BEFORE completing the order
            // This is critical - handle_order_completed() checks subscription_id to avoid duplicate emails
            if ($unified_subscription_id) {
                $this->registry->update_donation($donation_id, array(
                    'subscription_id' => $unified_subscription_id
                ));
            }

            // Send subscription confirmation email
            // Use 'completed' event - StripeEmailHandler detects recurring based on frequency
            $email_data = array(
                'name' => trim(($donation_data['donor_name'] ?? $donation_data['first_name'] ?? '') . ' ' . ($donation_data['donor_surname'] ?? $donation_data['last_name'] ?? '')),
                'email' => $donation_data['email'],
                'amount' => $donation_data['amount'],
                'frequency' => $donation_data['frequency'],
                'order_id' => $order_id,
                'subscription_id' => $result['subscription_id'],
                'donation_id' => $donation_id
            );

            // Use 'completed' event - handler auto-detects recurring and sends 2 emails
            $email_result = DonationEmailManager::send('completed', 'stripe', $email_data);

            // Update WooCommerce order status to completed
            // This must happen AFTER updating subscription_id so handle_order_completed() 
            // can detect it's a subscription and skip sending duplicate emails
            $order = wc_get_order($order_id);
            if ($order) {
                $order->payment_complete($result['subscription_id']);
                // Force status to completed (payment_complete sets it to 'processing' by default)
                $order->update_status('completed', sprintf(
                    __('Stripe subscription created: %s. First payment completed.', 'simple-donation-system'),
                    $result['subscription_id']
                ));
            }

            return array(
                'status' => 'success',
                'success' => true,
                'message' => __('Subscription created successfully!', 'simple-donation-system'),
                'subscription_id' => $result['subscription_id'],
                'redirect_url' => home_url('/' . get_option('simple_donation_page_slug', 'donation') . '/?donation_success=1&subscription=1')
            );
            
        } catch (Exception $e) {
            return array(
                'status' => 'failed',
                'success' => false,
                'message' => $e->getMessage()
            );
        }
    }
    
    /**
     * Get interval data for frequency
     */
    private function get_interval_data($frequency) {
        $intervals = array(
            'monthly' => array('interval' => 'month', 'interval_count' => 1),
            'quarterly' => array('interval' => 'month', 'interval_count' => 3),
            'biannual' => array('interval' => 'month', 'interval_count' => 6),
            'annual' => array('interval' => 'year', 'interval_count' => 1)
        );
        
        return isset($intervals[$frequency]) ? $intervals[$frequency] : array('interval' => 'month', 'interval_count' => 1);
    }
    
    /**
     * Get frequency label
     */
    private function get_frequency_label($frequency) {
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
     * Process payment by method
     */
    private function process_payment_by_method($method, $order_id, $donation_data, $donation_id) {
        
        switch ($method) {
            case 'stripe':
                return $this->process_stripe_payment($order_id, $donation_data);
            
            case 'stripe_sepa':
            case 'stripe_sepa_debit':
                return $this->process_stripe_sepa_payment($order_id, $donation_data);
                
            case 'bacs':
                return $this->process_bacs_payment($order_id, $donation_data);
                
            case 'sepa':
            case 'sepa_debit':
                return $this->process_sepa_payment($order_id, $donation_data);
            
            case 'redsys':
                return $this->process_redsys_payment($order_id, $donation_data);
            
            case 'bizum':
            case 'bizumredsys':
                return $this->process_bizum_payment($order_id, $donation_data);
                
            default:
                return array(
                    'status' => 'pending',
                    'message' => __('Payment method processing...', 'simple-donation-system')
                );
        }
    }
    
    /**
     * Process Stripe payment
     */
    private function process_stripe_payment($order_id, $donation_data) {
        try {
            if (!class_exists('WC_Stripe_API')) {
                throw new Exception(__('Stripe gateway not available', 'simple-donation-system'));
            }
            
            // Get Stripe secret key (test or live)
            $stripe_settings = get_option('woocommerce_stripe_settings', array());
            $test_mode = !empty($stripe_settings['testmode']) && $stripe_settings['testmode'] === 'yes';
            
            if ($test_mode) {
                $secret_key = !empty($stripe_settings['test_secret_key']) ? $stripe_settings['test_secret_key'] : '';
            } else {
                $secret_key = !empty($stripe_settings['secret_key']) ? $stripe_settings['secret_key'] : '';
            }
            
            if (empty($secret_key)) {
                throw new Exception(__('Stripe not configured', 'simple-donation-system'));
            }
            
            WC_Stripe_API::set_secret_key($secret_key);
            
            $payment_method_id = isset($_POST['stripe_payment_method']) ? sanitize_text_field($_POST['stripe_payment_method']) : '';
            
            if (empty($payment_method_id)) {
                throw new Exception(__('Payment method required', 'simple-donation-system'));
            }
            
            // Create Payment Intent
            $return_url = home_url('/' . get_option('simple_donation_page_slug', 'donation') . '/?donation_success=1&order_id=' . $order_id);

            $intent_args = array(
                'payment_method' => $payment_method_id,
                'amount' => absint($donation_data['amount'] * 100), // Convert to cents
                'currency' => strtolower(get_woocommerce_currency()),
                'confirm' => 'true',
                'return_url' => $return_url,
                'description' => sprintf(__('Donation #%d - %s', 'simple-donation-system'), $order_id, $donation_data['name']),
                'metadata' => array(
                    'order_id' => $order_id,
                    'donation_id' => $donation_data['donation_id'],
                    'donor_email' => $donation_data['email'],
                    'frequency' => $donation_data['frequency']
                ),
                'receipt_email' => $donation_data['email']
            );
            
            $response = WC_Stripe_API::request($intent_args, 'payment_intents');
            
            if (is_wp_error($response)) {
                $error_message = method_exists($response, 'get_error_message') 
                    ? $response->get_error_message() 
                    : 'Stripe API error';
                throw new Exception($error_message);
            }
            
            if (!empty($response->error)) {
                throw new Exception($response->error->message);
            }


            if ($response->status === 'succeeded') {
                return array(
                    'status' => 'completed',
                    'success' => true,
                    'message' => __('Payment completed successfully', 'simple-donation-system'),
                    'intent_id' => $response->id
                );
            }
            
            // Return client_secret for frontend confirmation
            return array(
                'status' => 'requires_confirmation',
                'success' => true,
                'message' => __('Processing payment...', 'simple-donation-system'),
                'client_secret' => $response->client_secret,
                'intent_id' => $response->id,
                'donation_id' => $donation_data['donation_id'],
                'order_id' => $order_id
            );
            
        } catch (Exception $e) {
            return array(
                'status' => 'failed',
                'success' => false,
                'message' => $e->getMessage()
            );
        }
    }
    
    /**
     * Process bank transfer payment
     */
    private function process_bacs_payment($order_id, $donation_data) {
        
        // Update WooCommerce order status to pending
        $order = wc_get_order($order_id);
        if ($order) {
            $order->update_status('on-hold', __('Awaiting bank transfer', 'simple-donation-system'));
            $order->save();
        }
        
        // Add missing fields for email
        $donation_id = $order->get_meta('_donation_id');
        $donation_data['donation_id'] = $donation_id;
        $donation_data['email'] = $donation_data['donor_email'];
        $donation_data['name'] = $donation_data['donor_name'] . ' ' . $donation_data['donor_surname'];
        
        
        // Send bank transfer instructions using new email system
        $email_result = DonationEmailManager::send('pending', 'bacs', $donation_data);
        
        
        return array(
            'status' => 'pending',
            'success' => true,
            'message' => __('Bank transfer instructions sent to your email', 'simple-donation-system')
        );
    }
    
    /**
     * Process Stripe SEPA Direct Debit payment
     */
    private function process_stripe_sepa_payment($order_id, $donation_data) {
        try {
            if (!class_exists('WC_Stripe_API')) {
                throw new Exception(__('Stripe gateway not available', 'simple-donation-system'));
            }
            
            // Get Stripe secret key
            $stripe_settings = get_option('woocommerce_stripe_settings', array());
            $test_mode = !empty($stripe_settings['testmode']) && $stripe_settings['testmode'] === 'yes';
            
            if ($test_mode) {
                $secret_key = !empty($stripe_settings['test_secret_key']) ? $stripe_settings['test_secret_key'] : '';
            } else {
                $secret_key = !empty($stripe_settings['secret_key']) ? $stripe_settings['secret_key'] : '';
            }
            
            if (empty($secret_key)) {
                throw new Exception(__('Stripe API key not configured', 'simple-donation-system'));
            }
            
            WC_Stripe_API::set_secret_key($secret_key);
            
            // Get SEPA payment method from request
            $sepa_payment_method = isset($_POST['sepa_payment_method']) ? sanitize_text_field($_POST['sepa_payment_method']) : '';
            
            if (empty($sepa_payment_method)) {
                throw new Exception(__('SEPA payment method not provided', 'simple-donation-system'));
            }
            
            // Create Payment Intent for SEPA
            $intent_args = array(
                'payment_method' => $sepa_payment_method,
                'amount' => intval($donation_data['amount'] * 100), // Convert to cents
                'currency' => strtolower(get_woocommerce_currency()),
                'confirmation_method' => 'automatic',
                'payment_method_types' => array('sepa_debit'),
                'description' => sprintf(__('Donation #%d - %s', 'simple-donation-system'), $donation_data['donation_id'], $donation_data['name']),
                'metadata' => array(
                    'order_id' => $order_id,
                    'donation_id' => $donation_data['donation_id'],
                    'donor_email' => $donation_data['email'],
                    'frequency' => $donation_data['frequency']
                ),
                'receipt_email' => $donation_data['email']
            );
            
            $response = WC_Stripe_API::request($intent_args, 'payment_intents');
            
            if (is_wp_error($response)) {
                $error_message = method_exists($response, 'get_error_message') 
                    ? $response->get_error_message() 
                    : 'Stripe SEPA API error';
                throw new Exception($error_message);
            }
            
            if (!empty($response->error)) {
                throw new Exception($response->error->message);
            }
            
            // SEPA payments require confirmation
            if ($response->status === 'processing' || $response->status === 'requires_confirmation') {
            return array(
                    'status' => 'pending',
                'success' => true,
                    'message' => __('SEPA Direct Debit mandate created. Processing...', 'simple-donation-system'),
                'intent_id' => $response->id,
                    'donation_id' => $donation_data['donation_id'],
                    'order_id' => $order_id
                );
            }
            
            if ($response->status === 'succeeded') {
            return array(
                    'status' => 'completed',
                    'success' => true,
                    'message' => __('SEPA payment completed successfully', 'simple-donation-system'),
                    'intent_id' => $response->id
                );
            }
            
            // Return pending for other statuses
            return array(
                'status' => 'pending',
                'success' => true,
                'message' => __('SEPA payment is being processed', 'simple-donation-system'),
                'intent_id' => $response->id
            );
            
        } catch (Exception $e) {
            return array(
                'status' => 'failed',
                'success' => false,
                'message' => __('Error processing SEPA payment: ', 'simple-donation-system') . $e->getMessage()
            );
        }
    }
    
    /**
     * Process SEPA payment (generic, non-Stripe)
     */
    private function process_sepa_payment($order_id, $donation_data) {
        // Note: This method is for legacy SEPA payment methods (not sepa-manual)
        // Email will be sent via order status hooks if needed
        
        return array(
            'status' => 'pending',
            'success' => true,
            'message' => __('SEPA direct debit authorization confirmed', 'simple-donation-system')
        );
    }
    
    /**
     * Process Redsys payment
     */
    private function process_redsys_payment($order_id, $donation_data) {
        try {
            // Get Redsys gateway
            $available_gateways = WC()->payment_gateways->get_available_payment_gateways();
            $redsys_gateway = isset($available_gateways['redsys']) ? $available_gateways['redsys'] : null;
            
            if (!$redsys_gateway) {
                throw new Exception(__('Redsys gateway not available', 'simple-donation-system'));
            }
            
            // Process payment through Redsys (returns redirect URL)
            // The return URL will be handled by the global donation_return_url filter
            $result = $redsys_gateway->process_payment($order_id);
            
            if (isset($result['result']) && $result['result'] === 'success') {
            return array(
                    'status' => 'redirect',
                    'success' => true,
                    'redirect_url' => $result['redirect'],
                    'donation_id' => $donation_data['donation_id'],
                    'order_id' => $order_id,
                    'message' => __('Redirecting to Redsys...', 'simple-donation-system')
                );
            }
            
            throw new Exception(__('Failed to initialize Redsys payment', 'simple-donation-system'));
            
        } catch (Exception $e) {
            return array(
                'status' => 'failed',
                'success' => false,
                'message' => $e->getMessage()
            );
        }
    }
    
    /**
     * Process Bizum payment (via Redsys)
     */
    private function process_bizum_payment($order_id, $donation_data) {
        try {
            // Bizum is usually handled through Redsys gateway with Bizum option
            $available_gateways = WC()->payment_gateways->get_available_payment_gateways();
            
            $bizum_gateway = null;
            if (isset($available_gateways['bizumredsys'])) {
                $bizum_gateway = $available_gateways['bizumredsys'];
            } elseif (isset($available_gateways['bizum'])) {
                $bizum_gateway = $available_gateways['bizum'];
            }
            
            if (!$bizum_gateway) {
                throw new Exception(__('Bizum gateway not available', 'simple-donation-system'));
            }
            
            // Process payment through Bizum
            // The return URL will be handled by the global donation_return_url filter
            $result = $bizum_gateway->process_payment($order_id);
            
            if (isset($result['result']) && $result['result'] === 'success') {
            return array(
                    'status' => 'redirect',
                    'success' => true,
                    'redirect_url' => $result['redirect'],
                    'donation_id' => $donation_data['donation_id'],
                    'order_id' => $order_id,
                    'message' => __('Redirecting to Bizum...', 'simple-donation-system')
                );
            }
            
            throw new Exception(__('Failed to initialize Bizum payment', 'simple-donation-system'));
            
        } catch (Exception $e) {
            return array(
                'status' => 'failed',
                'success' => false,
                'message' => $e->getMessage()
            );
        }
    }
    
    /**
     * Get or create donation product
     */
    private function get_or_create_donation_product() {
        // Check if product exists
        $existing_products = get_posts(array(
            'post_type' => 'product',
            'posts_per_page' => 1,
            'meta_query' => array(
                array(
                    'key' => '_is_donation_product',
                    'value' => 'yes'
                )
            )
        ));
        
        if (!empty($existing_products)) {
            return $existing_products[0]->ID;
        }
        
        // Create new product
        $product = new WC_Product_Simple();
        $product->set_name(__('Donation', 'simple-donation-system'));
        $product->set_regular_price(0);
        $product->set_virtual(true);
        $product->set_sold_individually(true);
        $product->set_catalog_visibility('hidden');
        $product_id = $product->save();
        
        update_post_meta($product_id, '_is_donation_product', 'yes');
        
        return $product_id;
    }
    
    /**
     * Disable WooCommerce emails for donation orders
     */
    public function disable_wc_emails_for_donations($enabled, $order) {
        if (is_a($order, 'WC_Order') && $order->get_meta('_is_donation') === 'yes') {
            return false;
        }
        return $enabled;
    }
    
    /**
     * Custom return URL for donation orders
     */
    public function donation_return_url($return_url, $order) {
        if (!is_a($order, 'WC_Order')) {
            return $return_url;
        }
        
        // Check if this is a donation order
        if ($order->get_meta('_is_donation') === 'yes') {
            $donation_slug = get_option('simple_donation_page_slug', 'donation');
            $custom_url = home_url('/' . $donation_slug . '/?donation_success=1&order_id=' . $order->get_id());
            return $custom_url;
        }
        
        return $return_url;
    }
    
    /**
     * Custom cancel URL for donation orders
     * Redirects to donation page instead of cart when payment is cancelled
     * 
     * @param string $cancel_url The original cancel URL
     * @param WC_Order $order The WooCommerce order object
     * @return string The modified cancel URL
     */
    public function donation_cancel_url($cancel_url, $order = null) {
        // If no order object provided, try to get it from the URL
        if (!$order) {
            $order_id = isset($_GET['order_id']) ? absint($_GET['order_id']) : 0;
            if ($order_id) {
                $order = wc_get_order($order_id);
            }
        }
        
        if (!$order || !is_a($order, 'WC_Order')) {
            return $cancel_url;
        }
        
        // Check if this is a donation order
        if ($order->get_meta('_is_donation') === 'yes') {
            $donation_slug = get_option('simple_donation_page_slug', 'donation');
            $custom_url = home_url('/' . $donation_slug . '/?donation_cancelled=1&order_id=' . $order->get_id());
            return $custom_url;
        }
        
        return $cancel_url;
    }
    
    /**
     * Manual completion for local testing (simulates Redsys notification)
     * Only for development - in production Redsys sends automatic notifications
     */
    public function ajax_complete_donation_order() {
        check_ajax_referer('donation-nonce', 'nonce');
        
        $order_id = isset($_POST['order_id']) ? absint($_POST['order_id']) : 0;
        
        if (!$order_id) {
            wp_send_json_error(array('message' => 'Invalid order ID'));
        }
        
        $order = wc_get_order($order_id);
        
        if (!$order) {
            wp_send_json_error(array('message' => 'Order not found'));
        }
        
        if ($order->get_meta('_is_donation') !== 'yes') {
            wp_send_json_error(array('message' => 'Not a donation order'));
        }
        
        // Update order status (this will trigger our callbacks)
        $order->update_status('completed', __('Payment completed manually for local testing', 'simple-donation-system'));
        
        wp_send_json_success(array(
            'message' => 'Order completed successfully',
            'order_id' => $order_id
        ));
    }
    
    /**
     * Get privacy page content via AJAX
     */
    public function ajax_get_privacy_page_content() {
        check_ajax_referer('privacy_page_content', 'nonce');
        
        $page_id = isset($_POST['page_id']) ? absint($_POST['page_id']) : 0;
        
        if (!$page_id) {
            wp_send_json_error(array('message' => __('Invalid page ID', 'simple-donation-system')));
        }
        
        $page = get_post($page_id);
        
        if (!$page || $page->post_status !== 'publish') {
            wp_send_json_error(array('message' => __('Page not found', 'simple-donation-system')));
        }
        
        // Get page content (title is already in modal header)
        $content = apply_filters('the_content', $page->post_content);

        // Wrap in a container for styling (no title - modal header has it)
        $html = '<div class="privacy-page-content">';
        $html .= '<div class="privacy-page-body">' . $content . '</div>';
        $html .= '</div>';

        // wp_send_json_success puts content in response.data directly
        wp_send_json_success($html);
    }
    
    /**
     * Handle donation order completed callback
     * 
     * @param int $order_id WooCommerce order ID
     */
    public function handle_donation_order_completed($order_id) {
        $order = wc_get_order($order_id);
        if (!$order || $order->get_meta('_is_donation') !== 'yes') {
            return;
        }

        $donation_id = $order->get_meta('_donation_id');
        if (!$donation_id) {
            return;
        }

        // Get donation data
        $donation = $this->registry->get_donation($donation_id);

        if (!$donation) {
            return;
        }

        // For SEPA manual subscriptions, don't send email here
        // The subscription creation email is sent in process_sepa_manual_subscription()
        // The payment confirmation email is sent in Subscription_Admin::record_manual_payment()
        if ($donation->payment_method === 'sepa-manual' && !empty($donation->subscription_id)) {
            // Just update the donation status, don't send email
            $this->registry->update_donation($donation_id, array(
                'payment_status' => 'completed',
                'order_id' => $order_id
            ));
            return;
        }

        // Update donation status to completed
        $this->registry->update_donation($donation_id, array(
            'payment_status' => 'completed',
            'order_id' => $order_id
        ));

        // Send completion email for non-subscription payments
        $donation_data = array(
            'donation_id' => $donation_id,
            'order_id' => $order_id,
            'amount' => $donation->amount,
            'payment_method' => $donation->payment_method,
            'frequency' => $donation->frequency,
            'email' => $donation->donor_email,
            'name' => $donation->donor_name . ' ' . $donation->donor_surname,
            'tax_deduction' => $donation->tax_deduction ?? false,
            'email_type' => 'completed'  // IMPORTANT: Mark this as a completion email
        );

        // This is already handled in handle_order_completed method above
        // No need to send email here as it creates duplicates
    }
    
    /**
     * Handle donation order processing callback
     * 
     * @param int $order_id WooCommerce order ID
     */
    public function handle_donation_order_processing($order_id) {
        $order = wc_get_order($order_id);
        
        if (!$order || $order->get_meta('_is_donation') !== 'yes') {
            return;
        }
        
        $donation_id = $order->get_meta('_donation_id');
        
        if (!$donation_id) {
            return;
        }
        
        // Update donation status to pending (payment processing)
        $this->registry->update_donation($donation_id, array(
            'payment_status' => 'pending',
            'order_id' => $order_id
        ));
    }
    
    /**
     * Handle donation order failed callback
     * 
     * @param int $order_id WooCommerce order ID
     */
    public function handle_donation_order_failed($order_id) {
        $order = wc_get_order($order_id);
        
        if (!$order || $order->get_meta('_is_donation') !== 'yes') {
            return;
        }
        
        $donation_id = $order->get_meta('_donation_id');
        
        if (!$donation_id) {
            return;
        }
        
        // Update donation status to failed
        $this->registry->update_donation($donation_id, array(
            'payment_status' => 'failed',
            'order_id' => $order_id
        ));
    }
    
    /**
     * Get list of payment methods enabled for recurring donations
     * 
     * @return array List of payment method IDs enabled for recurring
     */
    private function get_recurring_enabled_methods() {
        $methods = array();
        
        if (get_option('simple_donation_recurring_stripe', true)) {
            $methods[] = 'stripe';
        }
        
        if (get_option('simple_donation_recurring_sepa_manual', true)) {
            $methods[] = 'sepa-manual';
        }
        
        if (get_option('simple_donation_recurring_redsys', false)) {
            $methods[] = 'redsys';
            $methods[] = 'insite';
        }
        
        if (get_option('simple_donation_recurring_bizum', false)) {
            $methods[] = 'bizum';
            $methods[] = 'bizumredsys';
        }
        
        return $methods;
    }
    
    /**
     * Process SEPA manual subscription
     * 
     * @param array $donation_data Donation data
     * @param int $order_id WooCommerce order ID
     * @param int $donation_id Donation ID
     * @return array Result with status and message
     */
    private function process_sepa_manual_subscription($donation_data, $order_id, $donation_id) {
        try {
            // Create subscription record
            $subscription_manager = new Subscription_Manager();
            
            $subscription_data = array(
                'subscription_type' => 'sepa-manual',
                'status' => 'active',
                'donor_name' => $donation_data['donor_name'],
                'donor_surname' => $donation_data['donor_surname'],
                'donor_email' => $donation_data['donor_email'],
                'donor_phone' => $donation_data['donor_phone'] ?? '',
                'donor_nif' => $donation_data['donor_nif'] ?? '',
                'amount' => $donation_data['amount'],
                'currency' => 'EUR',
                'frequency' => $donation_data['frequency'],
                'sepa_iban' => $donation_data['donor_iban'],
                'sepa_account_holder' => $donation_data['donor_account_holder'],
                'start_date' => current_time('Y-m-d'),
                'initial_donation_id' => $donation_id
            );
            
            $subscription_id = $subscription_manager->create_subscription($subscription_data);
            
            if (!$subscription_id) {
                throw new Exception(__('Failed to create subscription', 'simple-donation-system'));
            }
            
            // Update donation with subscription_id
            $this->registry->update_donation($donation_id, array(
                'subscription_id' => $subscription_id,
                'payment_status' => 'pending'
            ));
            
            // Update WooCommerce order
            $order = wc_get_order($order_id);
            if ($order) {
                $order->update_meta_data('_subscription_id', $subscription_id);
                $order->update_status('on-hold', __('Awaiting SEPA mandate signature', 'simple-donation-system'));
                $order->save();
            }
            
            // Send email with SEPA mandate information
            $this->send_sepa_mandate_email($donation_data, $subscription_id);
            
            return array(
                'success' => true,
                'status' => 'pending',
                'message' => __('Your SEPA Direct Debit subscription has been created. You will receive an email with the mandate form to sign.', 'simple-donation-system'),
                'subscription_id' => $subscription_id,
                'donation_id' => $donation_id,
                'order_id' => $order_id
            );
            
        } catch (Exception $e) {
            
            return array(
                'success' => false,
                'status' => 'failed',
                'message' => $e->getMessage()
            );
        }
    }
    
    /**
     * Handle order completion - Send completion email
     * 
     * When admin marks a donation order as completed (e.g., BACS transfer received),
     * this sends the appropriate completion email to the donor.
     * 
     * @param int $order_id Order ID
     * @param WC_Order $order Order object
     */
    public function handle_order_completed($order_id, $order = null) {
        if (!$order) {
            $order = wc_get_order($order_id);
        }
        
        if (!$order) {
            return;
        }
        
        // Check if this is a donation order
        $is_donation = $order->get_meta('_is_donation');
        if (!$is_donation) {
            return;
        }
        
        // Get payment method
        $payment_method = $order->get_payment_method();

        // Get donation data from order
        $donation_id = $order->get_meta('_donation_id');
        
        if (!$donation_id) {
            return;
        }
        
        // Get donation details
        $donation = $this->registry->get_donation($donation_id);
        
        if (!$donation) {
            return;
        }
        
        // Skip emails for SEPA manual subscriptions (handled separately)
        if ($donation->payment_method === 'sepa-manual' && !empty($donation->subscription_id)) {
            return;
        }
        
        // Skip emails for Stripe subscriptions (handled separately)
        if ($donation->payment_method === 'stripe' && $donation->frequency !== 'one-time' && !empty($donation->subscription_id)) {
            return;
        }
        
        // Prepare email data
        $email_data = array(
            'donation_id' => $donation_id,
            'order_id' => $order_id,
            'name' => $donation->donor_name . ' ' . $donation->donor_surname,
            'email' => $donation->donor_email,
            'amount' => $donation->amount,
            'payment_method' => $payment_method,
            'frequency' => $donation->frequency,
            'tax_deduction' => isset($donation->tax_deduction) ? $donation->tax_deduction : false
        );
        
        
        // Send completion email using new email system
        DonationEmailManager::send('completed', $payment_method, $email_data);
    }
    
    /**
     * Send SEPA mandate email
     * 
     * @param array $donation_data Donation data
     * @param int $subscription_id Subscription ID
     */
    private function send_sepa_mandate_email($donation_data, $subscription_id) {
        // Prepare email data for SEPA subscription created
        $email_data = array(
            'subscription_id' => $subscription_id,
            'order_id' => $donation_data['order_id'] ?? '',
            'name' => ($donation_data['donor_name'] ?? '') . ' ' . ($donation_data['donor_surname'] ?? ''),
            'email' => $donation_data['donor_email'] ?? $donation_data['email'] ?? '',
            'amount' => $donation_data['amount'] ?? 0,
            'frequency' => $donation_data['frequency'] ?? '',
            'donor_iban' => $donation_data['donor_iban'] ?? '',
            'donor_account_holder' => $donation_data['donor_account_holder'] ?? '',
            'tax_deduction' => $donation_data['tax_deduction'] ?? false
        );

        // Send subscription created email using new email system
        DonationEmailManager::send('subscription_created', 'sepa-manual', $email_data);
    }
    
    /**
     * Handle Stripe webhook for subscriptions
     * 
     * Endpoint: /wp-admin/admin-ajax.php?action=stripe_subscription_webhook
     */
    public function handle_stripe_webhook() {
        $payload = @file_get_contents('php://input');
        $sig_header = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';
        
        // Get webhook secret from Stripe settings
        $stripe_settings = get_option('woocommerce_stripe_settings', array());
        $webhook_secret = $stripe_settings['webhook_secret'] ?? '';
        
        if (empty($webhook_secret)) {
            http_response_code(400);
            exit('Webhook secret not configured');
        }
        
        // Process webhook
        $result = Stripe_Subscriptions::handle_webhook($payload, $sig_header, $webhook_secret);
        
        if ($result) {
            http_response_code(200);
            exit('Webhook processed');
        } else {
            http_response_code(400);
            exit('Webhook processing failed');
        }
    }
    
    /**
     * Validate document using hexagonal architecture
     * Uses DocumentValidatorRegistry to get appropriate validator based on operating country
     * 
     * @param string $document Document to validate
     * @param string $country Optional country code (if not provided, uses operating country setting)
     * @return array Array with 'valid' (bool) and 'message' (string)
     */
    private function validate_nif($document, $country = '') {
        // Get operating country from settings if not provided
        if (empty($country)) {
            $country = get_option('simple_donation_operating_country', 'ES');
        }
        
        // Get appropriate validator from registry
        $validator = DocumentValidatorRegistry::getValidator($country);
        
        // Validate document
        return $validator->validate($document, $country);
    }
    
    /**
     * Validate Spanish phone number
     * Supports: 9 digits (mobile), 9 digits with +34 prefix, with or without spaces/dashes
     * 
     * @param string $phone Phone number to validate
     * @return array Array with 'valid' (bool) and 'message' (string)
     */
    private function validate_phone($phone) {
        $phone = trim($phone);
        
        // Phone is optional, so if empty, it's valid
        if (empty($phone)) {
            return array('valid' => true, 'message' => '');
        }
        
        // Remove spaces, dashes, parentheses, and plus signs for validation
        $phone_clean = preg_replace('/[\s\-\(\)\+]/', '', $phone);
        
        // Check if it starts with 34 (country code) and remove it
        $phone_number = $phone_clean;
        if (strlen($phone_clean) === 11 && substr($phone_clean, 0, 2) === '34') {
            $phone_number = substr($phone_clean, 2);
        }
        
        // Spanish phone numbers should be 9 digits
        if (preg_match('/^\d{9}$/', $phone_number)) {
            // Check if it's a valid Spanish mobile (starts with 6, 7, 8, 9) or landline (starts with 8, 9)
            $first_digit = substr($phone_number, 0, 1);
            if (in_array($first_digit, array('6', '7', '8', '9'))) {
                return array('valid' => true, 'message' => '');
            } else {
                return array(
                    'valid' => false,
                    'message' => __('Phone number must start with 6, 7, 8 or 9', 'simple-donation-system')
                );
            }
        } else {
            return array(
                'valid' => false,
                'message' => __('Invalid phone format. Use 9 digits (e.g., 612345678 or +34 612345678)', 'simple-donation-system')
            );
        }
    }
    
    /**
     * Display accept_communications field in WooCommerce order admin
     * 
     * @param WC_Order $order
     */
    public function display_accept_communications_in_order($order) {
        // Only show for donation orders
        if ($order->get_meta('_is_donation') !== 'yes') {
            return;
        }
        
        $accept_communications = $order->get_meta('_accept_communications');
        
        if ($accept_communications !== '') {
            $label = __('Accept Communications', 'simple-donation-system');
            $value = $accept_communications === 'yes' ? __('Yes', 'simple-donation-system') : __('No', 'simple-donation-system');
            $icon = $accept_communications === 'yes' ? '✓' : '✗';
            $color = $accept_communications === 'yes' ? '#10B981' : '#6B7280';
            
            echo '<div class="address">';
            echo '<p><strong>' . esc_html($label) . ':</strong> ';
            echo '<span style="color: ' . esc_attr($color) . '; font-weight: 600;">' . esc_html($icon . ' ' . $value) . '</span>';
            echo '</p></div>';
        }
    }
}
