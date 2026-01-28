<?php
/**
 * Plugin Name: Simple Donation Checkout
 * Plugin URI: https://hblateral.com/simple-donation-page
 * Description: A complete donation checkout page for WordPress with WooCommerce integration. Supports multiple payment methods and custom donation registry.
 * Version: 1.0.0
 * Author: Hb Lateral
 * Author URI: https://hblateral.com
 * Text Domain: simple-donation-system
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * WC requires at least: 4.0
 * WC tested up to: 9.0
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('SIMPLE_DONATION_VERSION', '1.0.0');
define('SIMPLE_DONATION_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('SIMPLE_DONATION_PLUGIN_URL', plugin_dir_url(__FILE__));

// ==========================================
// WOOCOMMERCE DEPENDENCY CHECK
// ==========================================

/**
 * Admin notice when WooCommerce is not active
 */
function simple_donation_woocommerce_missing_notice() {
    ?>
    <div class="error">
        <p>
            <strong><?php esc_html_e('Simple Donation Checkout', 'simple-donation-system'); ?></strong>
            <?php esc_html_e('requires WooCommerce to be installed and active.', 'simple-donation-system'); ?>
            <a href="<?php echo esc_url(admin_url('plugin-install.php?s=woocommerce&tab=search&type=term')); ?>">
                <?php esc_html_e('Install WooCommerce', 'simple-donation-system'); ?>
            </a>
        </p>
    </div>
    <?php
}

/**
 * Bootstrap the plugin - check dependencies and load
 */
function simple_donation_bootstrap() {
    // Check if WooCommerce is active
    if (!class_exists('WooCommerce')) {
        add_action('admin_notices', 'simple_donation_woocommerce_missing_notice');
        return; // Stop loading if WooCommerce is not active
    }

    // WooCommerce is active, load the plugin
    simple_donation_load_plugin();
}
add_action('plugins_loaded', 'simple_donation_bootstrap', 1);

/**
 * Load all plugin files and initialize
 * Only called if WooCommerce is active
 */
function simple_donation_load_plugin() {
    // ==========================================
    // FREEMIUS SDK INTEGRATION
    // ==========================================
    if (!function_exists('simple_donation_fs')) {
        function simple_donation_fs() {
            global $simple_donation_fs;

            if (!isset($simple_donation_fs)) {
                // Include Freemius SDK
                require_once SIMPLE_DONATION_PLUGIN_DIR . 'includes/freemius/freemius-sdk/start.php';

                $simple_donation_fs = fs_dynamic_init(array(
                    'id'                  => '23238',
                    'slug'                => 'simple-donation-system',
                    'type'                => 'plugin',
                    'public_key'          => 'pk_3f158280497beab8a4a76cbd0f605',
                    'is_premium'          => false,  // FREE version
                    'has_premium_version' => true,
                    'has_paid_plans'      => true,
                    'has_addons'          => false,
                    'menu'                => array(
                        'slug'    => 'simple-donations',
                        'account' => true,
                        'support' => false,
                    ),
                ));
            }

            return $simple_donation_fs;
        }

        // Init Freemius
        simple_donation_fs();

        // Signal that SDK was initiated
        do_action('simple_donation_fs_loaded');
    }

    // Helper function to check if PRO version is active
    if (!function_exists('simple_donation_is_pro')) {
        function simple_donation_is_pro() {
            return false; // FREE version always returns false
        }
    }

    // Helper function to check if Stripe Gateway is available
    if (!function_exists('simple_donation_has_stripe')) {
        /**
         * Check if WooCommerce Stripe Gateway is installed and active
         * Required for credit/debit card payments
         *
         * @return bool True if Stripe Gateway is available
         */
        function simple_donation_has_stripe() {
            // Check for WooCommerce Stripe Gateway plugin
            if (!class_exists('WC_Stripe') && !class_exists('WC_Gateway_Stripe')) {
                return false;
            }

            // Check if Stripe gateway is enabled in WooCommerce
            $stripe_settings = get_option('woocommerce_stripe_settings', array());
            if (empty($stripe_settings) || (isset($stripe_settings['enabled']) && $stripe_settings['enabled'] !== 'yes')) {
                return false;
            }

            // Check if API keys are configured
            $test_mode = !empty($stripe_settings['testmode']) && $stripe_settings['testmode'] === 'yes';
            if ($test_mode) {
                $has_keys = !empty($stripe_settings['test_publishable_key']) && !empty($stripe_settings['test_secret_key']);
            } else {
                $has_keys = !empty($stripe_settings['publishable_key']) && !empty($stripe_settings['secret_key']);
            }

            return $has_keys;
        }
    }

    // Helper function to get Stripe availability status message
    if (!function_exists('simple_donation_get_stripe_status')) {
        /**
         * Get detailed status of Stripe Gateway availability
         *
         * @return array Status with 'available', 'message', and 'action' keys
         */
        function simple_donation_get_stripe_status() {
            // Check if plugin is installed
            if (!class_exists('WC_Stripe') && !class_exists('WC_Gateway_Stripe')) {
                return array(
                    'available' => false,
                    'message' => __('WooCommerce Stripe Gateway is not installed.', 'simple-donation-system'),
                    'action' => admin_url('plugin-install.php?s=woocommerce+stripe+gateway&tab=search&type=term'),
                    'action_text' => __('Install Stripe Gateway', 'simple-donation-system')
                );
            }

            // Check if enabled
            $stripe_settings = get_option('woocommerce_stripe_settings', array());
            if (empty($stripe_settings) || (isset($stripe_settings['enabled']) && $stripe_settings['enabled'] !== 'yes')) {
                return array(
                    'available' => false,
                    'message' => __('WooCommerce Stripe Gateway is installed but not enabled.', 'simple-donation-system'),
                    'action' => admin_url('admin.php?page=wc-settings&tab=checkout&section=stripe'),
                    'action_text' => __('Enable Stripe', 'simple-donation-system')
                );
            }

            // Check API keys
            $test_mode = !empty($stripe_settings['testmode']) && $stripe_settings['testmode'] === 'yes';
            if ($test_mode) {
                $has_keys = !empty($stripe_settings['test_publishable_key']) && !empty($stripe_settings['test_secret_key']);
            } else {
                $has_keys = !empty($stripe_settings['publishable_key']) && !empty($stripe_settings['secret_key']);
            }

            if (!$has_keys) {
                return array(
                    'available' => false,
                    'message' => __('Stripe API keys are not configured.', 'simple-donation-system'),
                    'action' => admin_url('admin.php?page=wc-settings&tab=checkout&section=stripe'),
                    'action_text' => __('Configure Stripe', 'simple-donation-system')
                );
            }

            return array(
                'available' => true,
                'message' => __('Stripe is configured and ready.', 'simple-donation-system'),
                'action' => '',
                'action_text' => ''
            );
        }
    }

    // ==========================================
    // INCLUDE REQUIRED FILES
    // ==========================================
    require_once SIMPLE_DONATION_PLUGIN_DIR . 'includes/class-donation-system.php';
    require_once SIMPLE_DONATION_PLUGIN_DIR . 'includes/class-donation-registry.php';

    // Document Validators (Hexagonal Architecture)
    require_once SIMPLE_DONATION_PLUGIN_DIR . 'includes/validators/interface-document-validator.php';
    require_once SIMPLE_DONATION_PLUGIN_DIR . 'includes/validators/class-spanish-document-validator.php';
    require_once SIMPLE_DONATION_PLUGIN_DIR . 'includes/validators/class-generic-document-validator.php';
    require_once SIMPLE_DONATION_PLUGIN_DIR . 'includes/validators/class-document-validator-registry.php';

    // Email System
    require_once SIMPLE_DONATION_PLUGIN_DIR . 'includes/emails/handlers/BaseEmailHandler.php';
    require_once SIMPLE_DONATION_PLUGIN_DIR . 'includes/emails/handlers/BACSEmailHandler.php';
    require_once SIMPLE_DONATION_PLUGIN_DIR . 'includes/emails/handlers/SEPAEmailHandler.php';
    require_once SIMPLE_DONATION_PLUGIN_DIR . 'includes/emails/handlers/StripeEmailHandler.php';
    require_once SIMPLE_DONATION_PLUGIN_DIR . 'includes/emails/DonationEmailManager.php';

    require_once SIMPLE_DONATION_PLUGIN_DIR . 'includes/class-stripe-subscriptions.php';
    require_once SIMPLE_DONATION_PLUGIN_DIR . 'includes/class-subscription-manager.php';
    require_once SIMPLE_DONATION_PLUGIN_DIR . 'includes/class-donation-db-migrator.php';

    // Declare WooCommerce compatibility
    add_action('before_woocommerce_init', function() {
        if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
            \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
            \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('cart_checkout_blocks', __FILE__, false);
        }
    });

    // Load textdomain
    load_plugin_textdomain('simple-donation-system', false, dirname(plugin_basename(__FILE__)) . '/languages');

    // Initialize main class
    new Simple_Donation_System();

    // Initialize admin interface
    if (is_admin()) {
        require_once SIMPLE_DONATION_PLUGIN_DIR . 'includes/class-donation-admin.php';
        require_once SIMPLE_DONATION_PLUGIN_DIR . 'includes/class-subscription-admin.php';
        new Simple_Donation_Admin();
        new Subscription_Admin();

        // Check for DB updates
        if (Donation_DB_Migrator::needs_migration()) {
            Donation_DB_Migrator::check_and_migrate();
        }
    }
}

/**
 * Add Settings link to plugin actions
 */
function simple_donation_add_settings_link($links) {
    $settings_link = '<a href="' . admin_url('admin.php?page=simple-donations-settings') . '">' . __('Settings', 'simple-donation-system') . '</a>';
    array_unshift($links, $settings_link);
    return $links;
}
add_filter('plugin_action_links_' . plugin_basename(__FILE__), 'simple_donation_add_settings_link');

/**
 * Plugin activation hook
 */
function simple_donation_system_activate() {
    // Check WooCommerce dependency on activation
    if (!class_exists('WooCommerce')) {
        deactivate_plugins(plugin_basename(__FILE__));
        wp_die(
            __('Simple Donation Checkout requires WooCommerce to be installed and active.', 'simple-donation-system'),
            __('Plugin Activation Error', 'simple-donation-system'),
            array('back_link' => true)
        );
    }

    // Load required files for activation
    require_once SIMPLE_DONATION_PLUGIN_DIR . 'includes/class-donation-registry.php';
    require_once SIMPLE_DONATION_PLUGIN_DIR . 'includes/class-stripe-subscriptions.php';
    require_once SIMPLE_DONATION_PLUGIN_DIR . 'includes/class-subscription-manager.php';
    require_once SIMPLE_DONATION_PLUGIN_DIR . 'includes/class-donation-db-migrator.php';

    Donation_DB_Migrator::check_and_migrate();

    // Configure donation page slug (anti-collision)
    $preferred_slug = 'donation';
    $final_slug = $preferred_slug;

    $existing_page = get_page_by_path($preferred_slug);

    if ($existing_page) {
        $alternatives = array('donation-page', 'donations', 'donate', 'give');

        foreach ($alternatives as $alt_slug) {
            if (!get_page_by_path($alt_slug)) {
                $final_slug = $alt_slug;
                break;
            }
        }

        if ($final_slug === $preferred_slug) {
            $counter = 1;
            while (get_page_by_path($preferred_slug . '-' . $counter)) {
                $counter++;
            }
            $final_slug = $preferred_slug . '-' . $counter;
        }
    }

    // Create the donation page if it doesn't exist
    $page = get_page_by_path($final_slug);
    if (!$page) {
        $page_id = wp_insert_post(array(
            'post_title'    => __('Donation', 'simple-donation-system'),
            'post_name'     => $final_slug,
            'post_status'   => 'publish',
            'post_type'     => 'page',
            'post_content'  => '[simple_donation_form]',
            'comment_status' => 'closed',
            'ping_status'   => 'closed'
        ));
    } else {
        $page_id = $page->ID;
    }

    // Save configuration
    add_option('simple_donation_page_slug', $final_slug);
    add_option('simple_donation_page_id', $page_id);
    add_option('simple_donation_version', SIMPLE_DONATION_VERSION);
    add_option('simple_donation_installed', current_time('mysql'));

    // Show admin notice if slug changed
    if ($final_slug !== $preferred_slug) {
        set_transient('simple_donation_slug_notice', $final_slug, 60);
    }

    flush_rewrite_rules();
}
register_activation_hook(__FILE__, 'simple_donation_system_activate');

/**
 * Plugin deactivation hook
 */
function simple_donation_system_deactivate() {
    flush_rewrite_rules();
}
register_deactivation_hook(__FILE__, 'simple_donation_system_deactivate');

/**
 * Display admin notice for alternative slug usage
 */
function simple_donation_slug_notice() {
    $alt_slug = get_transient('simple_donation_slug_notice');
    if ($alt_slug) {
        ?>
        <div class="notice notice-warning is-dismissible">
            <p>
                <strong>Simple Donation System:</strong>
                <?php
                printf(
                    __('The slug "/donation/" was already in use. Your donation page has been created at "/%s/" instead.', 'simple-donation-system'),
                    esc_html($alt_slug)
                );
                ?>
            </p>
        </div>
        <?php
        delete_transient('simple_donation_slug_notice');
    }
}
add_action('admin_notices', 'simple_donation_slug_notice');
