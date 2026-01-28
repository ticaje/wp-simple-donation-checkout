<?php
/**
 * Donation Admin Class
 * Handles admin interface for managing donations
 *
 * @package Simple_Donation_System
 * @since 2.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class Simple_Donation_Admin {
    
    /**
     * @var Simple_Donation_Registry
     */
    private $registry;
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->registry = new Simple_Donation_Registry();
        
        // Add admin menu
        add_action('admin_menu', array($this, 'add_admin_menu'));
        
        // Add admin styles
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_styles'));
        
        // Register settings
        add_action('admin_init', array($this, 'register_settings'));
        
        // Enable SVG uploads
        add_filter('upload_mimes', array($this, 'enable_svg_upload'));
        add_filter('wp_check_filetype_and_ext', array($this, 'fix_svg_mime_type'), 10, 4);
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_menu_page(
            __('HB Donations', 'simple-donation-system'),
            __('HB Donations', 'simple-donation-system'),
            'manage_options',
            'simple-donations',
            array($this, 'render_donations_page'),
            'dashicons-heart',
            56
        );
        
        add_submenu_page(
            'simple-donations',
            __('Settings', 'simple-donation-system'),
            __('Settings', 'simple-donation-system'),
            'manage_options',
            'simple-donations-settings',
            array($this, 'render_settings_page')
        );

        add_submenu_page(
            'simple-donations',
            __('Getting Started', 'simple-donation-system'),
            __('Getting Started', 'simple-donation-system'),
            'manage_options',
            'simple-donations-guide',
            array($this, 'render_guide_page')
        );
    }
    
    /**
     * Enable SVG uploads
     */
    public function enable_svg_upload($mimes) {
        $mimes['svg'] = 'image/svg+xml';
        $mimes['svgz'] = 'image/svg+xml';
        return $mimes;
    }
    
    /**
     * Fix SVG mime type detection
     */
    public function fix_svg_mime_type($data, $file, $filename, $mimes) {
        $ext = isset($data['ext']) ? $data['ext'] : '';
        
        if (strlen($ext) < 1) {
            $exploded = explode('.', $filename);
            $ext = strtolower(end($exploded));
        }
        
        if ($ext === 'svg') {
            $data['type'] = 'image/svg+xml';
            $data['ext'] = 'svg';
        } elseif ($ext === 'svgz') {
            $data['type'] = 'image/svg+xml';
            $data['ext'] = 'svgz';
        }
        
        return $data;
    }
    
    /**
     * Enqueue admin styles
     */
    public function enqueue_admin_styles($hook) {
        // Debug: Show current hook
        
        if ($hook !== 'toplevel_page_simple-donations' && $hook !== 'donations_page_simple-donations-settings') {
            return;
        }
        
        // Always enqueue media for admin pages
        wp_enqueue_script('jquery');
        wp_enqueue_media();
        
        wp_enqueue_style('simple-donation-admin', SIMPLE_DONATION_PLUGIN_URL . 'assets/css/admin.css', array(), SIMPLE_DONATION_VERSION);
    }
    
    /**
     * Render donations page
     */
    public function render_donations_page() {
        // Handle actions
        if (isset($_GET['action']) && isset($_GET['donation_id'])) {
            $this->handle_donation_action();
        }
        
        // Get current page
        $paged = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
        $per_page = 20;
        $offset = ($paged - 1) * $per_page;
        
        // Get filters
        $status_filter = isset($_GET['status']) ? sanitize_text_field($_GET['status']) : '';
        $subscription_filter = isset($_GET['subscription_id']) ? absint($_GET['subscription_id']) : 0;
        
        // Get donations
        $args = array(
            'limit' => $per_page,
            'offset' => $offset
        );
        
        if ($status_filter) {
            $args['status'] = $status_filter;
        }
        
        if ($subscription_filter) {
            $args['subscription_id'] = $subscription_filter;
        }
        
        $donations = $this->registry->get_donations($args);
        $total_donations = $this->registry->get_donations_count($args);
        $total_pages = ceil($total_donations / $per_page);
        
        // Get subscription info if filtering
        $subscription_info = null;
        if ($subscription_filter) {
            $subscription_manager = new Subscription_Manager();
            $subscription_info = $subscription_manager->get_subscription($subscription_filter);
        }
        
        // Render view
        ?>
        <div class="wrap">
            <h1 class="wp-heading-inline"><?php _e('Donations', 'simple-donation-system'); ?></h1>
            <?php if ($subscription_info): ?>
                <span class="subtitle">
                    <?php echo sprintf(__('Filtering by Subscription #%d', 'simple-donation-system'), $subscription_filter); ?>
                    (<a href="<?php echo esc_url(admin_url('admin.php?page=simple-donations-subscriptions&action=view&subscription_id=' . $subscription_filter)); ?>">
                        <?php _e('View Subscription', 'simple-donation-system'); ?>
                    </a>)
                    <a href="<?php echo esc_url(admin_url('admin.php?page=simple-donations')); ?>" class="button button-small" style="margin-left: 10px;">
                        <?php _e('Clear Filter', 'simple-donation-system'); ?>
                    </a>
                </span>
            <?php endif; ?>
            <hr class="wp-header-end">
            
            <!-- Status Filter -->
            <ul class="subsubsub">
                <li class="all">
                    <a href="<?php echo esc_url(admin_url('admin.php?page=simple-donations')); ?>" <?php echo empty($status_filter) ? 'class="current"' : ''; ?>>
                        <?php _e('All', 'simple-donation-system'); ?>
                        <span class="count">(<?php echo $this->registry->get_donations_count(); ?>)</span>
                    </a> |
                </li>
                <li class="pending">
                    <a href="<?php echo esc_url(admin_url('admin.php?page=simple-donations&status=pending')); ?>" <?php echo $status_filter === 'pending' ? 'class="current"' : ''; ?>>
                        <?php _e('Pending', 'simple-donation-system'); ?>
                        <span class="count">(<?php echo $this->registry->get_donations_count(array('status' => 'pending')); ?>)</span>
                    </a> |
                </li>
                <li class="completed">
                    <a href="<?php echo esc_url(admin_url('admin.php?page=simple-donations&status=completed')); ?>" <?php echo $status_filter === 'completed' ? 'class="current"' : ''; ?>>
                        <?php _e('Completed', 'simple-donation-system'); ?>
                        <span class="count">(<?php echo $this->registry->get_donations_count(array('status' => 'completed')); ?>)</span>
                    </a> |
                </li>
                <li class="failed">
                    <a href="<?php echo esc_url(admin_url('admin.php?page=simple-donations&status=failed')); ?>" <?php echo $status_filter === 'failed' ? 'class="current"' : ''; ?>>
                        <?php _e('Failed', 'simple-donation-system'); ?>
                        <span class="count">(<?php echo $this->registry->get_donations_count(array('status' => 'failed')); ?>)</span>
                    </a>
                </li>
            </ul>
            
            <!-- Donations Table -->
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th scope="col" class="manage-column column-id"><?php _e('ID', 'simple-donation-system'); ?></th>
                        <th scope="col" class="manage-column column-donor"><?php _e('Donor', 'simple-donation-system'); ?></th>
                        <th scope="col" class="manage-column column-email"><?php _e('Email', 'simple-donation-system'); ?></th>
                        <th scope="col" class="manage-column column-amount"><?php _e('Amount', 'simple-donation-system'); ?></th>
                        <th scope="col" class="manage-column column-frequency"><?php _e('Frequency', 'simple-donation-system'); ?></th>
                        <th scope="col" class="manage-column column-payment"><?php _e('Payment Method', 'simple-donation-system'); ?></th>
                        <th scope="col" class="manage-column column-status"><?php _e('Status', 'simple-donation-system'); ?></th>
                        <th scope="col" class="manage-column column-date"><?php _e('Date', 'simple-donation-system'); ?></th>
                        <th scope="col" class="manage-column column-actions"><?php _e('Actions', 'simple-donation-system'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($donations)): ?>
                        <?php foreach ($donations as $donation): ?>
                            <tr>
                                <td><?php echo esc_html($donation->id); ?></td>
                                <td><?php echo esc_html($donation->donor_name . ' ' . $donation->donor_surname); ?></td>
                                <td><?php echo esc_html($donation->donor_email); ?></td>
                                <td><?php echo wc_price($donation->amount); ?></td>
                                <td>
                                    <?php 
                                    $freq_label = $this->get_frequency_label($donation->frequency);
                                    if (!empty($donation->subscription_id) && $donation->frequency !== 'one-time') {
                                        // Recurring donation with subscription link
                                        echo '<a href="' . esc_url(admin_url('admin.php?page=simple-donations-subscriptions&action=view&subscription_id=' . $donation->subscription_id)) . '" style="color: #2271b1; text-decoration: none;" title="' . esc_attr__('View Subscription', 'simple-donation-system') . '">';
                                        echo '♻️ ' . esc_html($freq_label);
                                        echo '</a>';
                                    } else {
                                        echo esc_html($freq_label);
                                    }
                                    ?>
                                </td>
                                <td><?php echo esc_html($this->get_payment_method_name($donation->payment_method)); ?></td>
                                <td>
                                    <span class="donation-status status-<?php echo esc_attr($donation->payment_status); ?>">
                                        <?php echo esc_html(ucfirst($donation->payment_status)); ?>
                                    </span>
                                </td>
                                <td><?php echo esc_html(date_i18n(get_option('date_format'), strtotime($donation->created_at))); ?></td>
                                <td>
                                    <a href="<?php echo esc_url(admin_url('admin.php?page=simple-donations&action=view&donation_id=' . $donation->id)); ?>" class="button button-small">
                                        <?php _e('View', 'simple-donation-system'); ?>
                                    </a>
                                    <?php if (!empty($donation->subscription_id)): ?>
                                        <a href="<?php echo esc_url(admin_url('admin.php?page=simple-donations-subscriptions&action=view&subscription_id=' . $donation->subscription_id)); ?>" class="button button-small button-primary" title="<?php _e('View Subscription', 'simple-donation-system'); ?>">
                                            ♻️ <?php _e('Subscription', 'simple-donation-system'); ?>
                                        </a>
                                    <?php endif; ?>
                                    <?php if (!empty($donation->order_id)): ?>
                                        <a href="<?php echo esc_url(admin_url('post.php?post=' . absint($donation->order_id) . '&action=edit')); ?>" class="button button-small" target="_blank" title="<?php _e('View WooCommerce Order', 'simple-donation-system'); ?>">
                                            🛒 <?php echo sprintf(__('Order #%d', 'simple-donation-system'), $donation->order_id); ?>
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" style="text-align: center; padding: 20px;">
                                <?php _e('No donations found.', 'simple-donation-system'); ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="tablenav bottom">
                    <div class="tablenav-pages">
                        <span class="displaying-num"><?php echo sprintf(_n('%s item', '%s items', $total_donations, 'simple-donation-system'), number_format_i18n($total_donations)); ?></span>
                        <span class="pagination-links">
                            <?php
                            $page_links = paginate_links(array(
                                'base' => add_query_arg('paged', '%#%'),
                                'format' => '',
                                'prev_text' => __('&laquo;'),
                                'next_text' => __('&raquo;'),
                                'total' => $total_pages,
                                'current' => $paged,
                                'type' => 'array'
                            ));
                            
                            if ($page_links) {
                                echo implode('', $page_links);
                            }
                            ?>
                        </span>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
        <style>
            .donation-status {
                display: inline-block;
                padding: 4px 12px;
                border-radius: 3px;
                font-size: 12px;
                font-weight: 600;
            }
            .status-pending {
                background: #ffecb3;
                color: #f57c00;
            }
            .status-completed {
                background: #c8e6c9;
                color: #2e7d32;
            }
            .status-failed {
                background: #ffcdd2;
                color: #c62828;
            }
        </style>
        <?php
    }
    
    /**
     * Handle donation action (view, delete)
     */
    private function handle_donation_action() {
        $action = sanitize_text_field($_GET['action']);
        $donation_id = intval($_GET['donation_id']);
        
        if ($action === 'view') {
            $this->render_donation_details($donation_id);
            exit;
        }
    }
    
    /**
     * Render donation details
     */
    private function render_donation_details($donation_id) {
        $donation = $this->registry->get_donation($donation_id);
        
        if (!$donation) {
            wp_die(__('Donation not found.', 'simple-donation-system'));
        }
        
        ?>
        <div class="wrap">
            <h1><?php echo sprintf(__('Donation #%d', 'simple-donation-system'), $donation->id); ?></h1>
            <a href="<?php echo esc_url(admin_url('admin.php?page=simple-donations')); ?>" class="page-title-action">
                <?php _e('← Back to Donations', 'simple-donation-system'); ?>
            </a>
            <hr class="wp-header-end">
            
            <div style="background: #fff; padding: 20px; margin-top: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                <h2><?php _e('Donation Information', 'simple-donation-system'); ?></h2>
                
                <table class="form-table">
                    <tr>
                        <th><?php _e('Donation ID:', 'simple-donation-system'); ?></th>
                        <td><?php echo esc_html($donation->id); ?></td>
                    </tr>
                    <tr>
                        <th><?php _e('UUID:', 'simple-donation-system'); ?></th>
                        <td><code><?php echo esc_html($donation->donation_uuid); ?></code></td>
                    </tr>
                    <tr>
                        <th><?php _e('Status:', 'simple-donation-system'); ?></th>
                        <td>
                            <span class="donation-status status-<?php echo esc_attr($donation->payment_status); ?>">
                                <?php echo esc_html(ucfirst($donation->payment_status)); ?>
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <th><?php _e('Amount:', 'simple-donation-system'); ?></th>
                        <td><strong><?php echo wc_price($donation->amount); ?></strong></td>
                    </tr>
                    <tr>
                        <th><?php _e('Frequency:', 'simple-donation-system'); ?></th>
                        <td><?php echo esc_html($this->get_frequency_label($donation->frequency)); ?></td>
                    </tr>
                    <tr>
                        <th><?php _e('Payment Method:', 'simple-donation-system'); ?></th>
                        <td><?php echo esc_html($this->get_payment_method_name($donation->payment_method)); ?></td>
                    </tr>
                    <?php if ($donation->payment_intent_id): ?>
                    <tr>
                        <th><?php _e('Payment Intent ID:', 'simple-donation-system'); ?></th>
                        <td><code><?php echo esc_html($donation->payment_intent_id); ?></code></td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($donation->order_id): ?>
                    <tr>
                        <th><?php _e('WooCommerce Order:', 'simple-donation-system'); ?></th>
                        <td>
                            <a href="<?php echo esc_url(admin_url('post.php?post=' . $donation->order_id . '&action=edit')); ?>" target="_blank">
                                #<?php echo esc_html($donation->order_id); ?> →
                            </a>
                        </td>
                    </tr>
                    <?php endif; ?>
                    <tr>
                        <th><?php _e('Tax Deduction:', 'simple-donation-system'); ?></th>
                        <td><?php echo $donation->tax_deduction ? __('Yes', 'simple-donation-system') : __('No', 'simple-donation-system'); ?></td>
                    </tr>
                    <?php if ($donation->subscription_id): ?>
                    <tr>
                        <th><?php _e('Subscription:', 'simple-donation-system'); ?></th>
                        <td>
                            <a href="<?php echo esc_url(admin_url('admin.php?page=simple-donations-subscriptions&action=view&subscription_id=' . $donation->subscription_id)); ?>" class="button button-primary">
                                ♻️ <?php echo sprintf(__('View Subscription #%d', 'simple-donation-system'), $donation->subscription_id); ?>
                            </a>
                            <p class="description"><?php _e('This donation is part of a recurring subscription.', 'simple-donation-system'); ?></p>
                        </td>
                    </tr>
                    <?php endif; ?>
                    <tr>
                        <th><?php _e('Created:', 'simple-donation-system'); ?></th>
                        <td><?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($donation->created_at))); ?></td>
                            </tr>
                    <?php if ($donation->updated_at): ?>
                                    <tr>
                        <th><?php _e('Updated:', 'simple-donation-system'); ?></th>
                        <td><?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($donation->updated_at))); ?></td>
                                    </tr>
                            <?php endif; ?>
                    </table>
                
                <h2><?php _e('Donor Information', 'simple-donation-system'); ?></h2>
                
                <table class="form-table">
                    <tr>
                        <th><?php _e('Name:', 'simple-donation-system'); ?></th>
                        <td><?php echo esc_html($donation->donor_name . ' ' . $donation->donor_surname); ?></td>
                    </tr>
                    <tr>
                        <th><?php _e('Email:', 'simple-donation-system'); ?></th>
                        <td><a href="mailto:<?php echo esc_attr($donation->donor_email); ?>"><?php echo esc_html($donation->donor_email); ?></a></td>
                            </tr>
                    <?php if ($donation->donor_nif): ?>
                                    <tr>
                        <th><?php _e('NIF/Tax ID:', 'simple-donation-system'); ?></th>
                        <td><?php echo esc_html($donation->donor_nif); ?></td>
                                    </tr>
                            <?php endif; ?>
                    <?php if ($donation->donor_phone): ?>
                    <tr>
                        <th><?php _e('Phone:', 'simple-donation-system'); ?></th>
                        <td><?php echo esc_html($donation->donor_phone); ?></td>
                            </tr>
                    <?php endif; ?>
                    <?php if ($donation->donor_address): ?>
                    <tr>
                        <th><?php _e('Address:', 'simple-donation-system'); ?></th>
                        <td>
                            <?php echo esc_html($donation->donor_address); ?><br>
                            <?php echo esc_html($donation->donor_city); ?>, <?php echo esc_html($donation->donor_state); ?> <?php echo esc_html($donation->donor_postcode); ?><br>
                            <?php echo esc_html($donation->donor_country); ?>
                        </td>
                                    </tr>
                            <?php endif; ?>
                    </table>
                
                <?php if ($donation->donor_iban): ?>
                    <h2><?php _e('SEPA Direct Debit Information', 'simple-donation-system'); ?></h2>
                    
                    <table class="form-table">
                        <tr>
                            <th><?php _e('IBAN:', 'simple-donation-system'); ?></th>
                            <td><code><?php echo esc_html($donation->donor_iban); ?></code></td>
                        </tr>
                        <?php if ($donation->donor_account_holder): ?>
                        <tr>
                            <th><?php _e('Account Holder:', 'simple-donation-system'); ?></th>
                            <td><?php echo esc_html($donation->donor_account_holder); ?></td>
                        </tr>
                        <?php endif; ?>
                    </table>
                <?php endif; ?>
            </div>
        </div>
        <?php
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
     * Get payment method name
     */
    private function get_payment_method_name($method) {
        $names = array(
            'stripe' => __('Credit/Debit Card', 'simple-donation-system'),
            'bacs' => __('Bank Transfer', 'simple-donation-system'),
            'sepa' => __('SEPA Direct Debit', 'simple-donation-system'),
            'sepa_debit' => __('SEPA Direct Debit', 'simple-donation-system'),
            'sepa-manual' => __('Domiciliación Bancaria (SEPA)', 'simple-donation-system'),
            'bizum' => __('Bizum', 'simple-donation-system'),
            'bizumredsys' => __('Bizum', 'simple-donation-system')
        );
        
        return isset($names[$method]) ? $names[$method] : ucfirst($method);
    }
    
    /**
     * Register plugin settings
     */
    public function register_settings() {
        // General settings
        register_setting('simple_donation_settings', 'simple_donation_test_mode', array(
            'type' => 'boolean',
            'default' => false,
            'sanitize_callback' => 'rest_sanitize_boolean'
        ));
        
        // Operating country setting (for document validation)
        register_setting('simple_donation_settings', 'simple_donation_operating_country', array(
            'type' => 'string',
            'default' => 'ES',
            'sanitize_callback' => function($value) {
                // Ensure it's a valid 2-letter country code
                $value = strtoupper(sanitize_text_field($value));
                if (strlen($value) === 2 && preg_match('/^[A-Z]{2}$/', $value)) {
                    return $value;
                }
                return 'ES'; // Default to Spain
            }
        ));
        
        // Bank account settings
        register_setting('simple_donation_settings', 'simple_donation_bank_account_name', array(
            'type' => 'string',
            'default' => '',
            'sanitize_callback' => 'sanitize_text_field'
        ));
        
        register_setting('simple_donation_settings', 'simple_donation_bank_name', array(
            'type' => 'string',
            'default' => '',
            'sanitize_callback' => 'sanitize_text_field'
        ));
        
        register_setting('simple_donation_settings', 'simple_donation_iban', array(
            'type' => 'string',
            'default' => '',
            'sanitize_callback' => 'sanitize_text_field'
        ));
        
        register_setting('simple_donation_settings', 'simple_donation_bic', array(
            'type' => 'string',
            'default' => '',
            'sanitize_callback' => 'sanitize_text_field'
        ));
        
        register_setting('simple_donation_settings', 'simple_donation_account_number', array(
            'type' => 'string',
            'default' => '',
            'sanitize_callback' => 'sanitize_text_field'
        ));
        
        // Content settings
        register_setting('simple_donation_settings', 'simple_donation_hero_image', array(
            'type' => 'string',
            'default' => '',
            'sanitize_callback' => 'esc_url_raw'
        ));
        
        register_setting('simple_donation_settings', 'simple_donation_hero_title', array(
            'type' => 'string',
            'default' => 'Ayúdanos a seguir ayudando',
            'sanitize_callback' => 'sanitize_text_field'
        ));
        
        register_setting('simple_donation_settings', 'simple_donation_intro_text', array(
            'type' => 'string',
            'default' => 'Tu apoyo marca la diferencia. Con tu donación, podemos seguir impulsando proyectos que transforman vidas.',
            'sanitize_callback' => 'wp_kses_post'
        ));
        
        register_setting('simple_donation_settings', 'simple_donation_thanks_heading', array(
            'type' => 'string',
            'default' => 'Gracias por tu donación',
            'sanitize_callback' => 'sanitize_text_field'
        ));
        
        // Donation amounts
        register_setting('simple_donation_settings', 'simple_donation_amounts', array(
            'type' => 'string',
            'default' => '10,20,50',
            'sanitize_callback' => 'sanitize_text_field'
        ));
        
        register_setting('simple_donation_settings', 'simple_donation_enable_custom_amount', array(
            'type' => 'boolean',
            'default' => true,
            'sanitize_callback' => 'rest_sanitize_boolean'
        ));
        
        // Frequencies
        register_setting('simple_donation_settings', 'simple_donation_frequencies', array(
            'type' => 'string',
            'default' => 'one-time,monthly,quarterly,biannual,annual',
            'sanitize_callback' => 'sanitize_text_field'
        ));
        
        // Recurring payment methods settings
        register_setting('simple_donation_settings', 'simple_donation_recurring_stripe', array(
            'type' => 'boolean',
            'default' => true,
            'sanitize_callback' => 'rest_sanitize_boolean'
        ));
        
        register_setting('simple_donation_settings', 'simple_donation_recurring_sepa_manual', array(
            'type' => 'boolean',
            'default' => true,
            'sanitize_callback' => 'rest_sanitize_boolean'
        ));
        
        register_setting('simple_donation_settings', 'simple_donation_recurring_redsys', array(
            'type' => 'boolean',
            'default' => false,
            'sanitize_callback' => 'rest_sanitize_boolean'
        ));
        
        register_setting('simple_donation_settings', 'simple_donation_recurring_bizum', array(
            'type' => 'boolean',
            'default' => false,
            'sanitize_callback' => 'rest_sanitize_boolean'
        ));
    }
    
    /**
     * Render settings page
     */
    public function render_settings_page() {
        // Enqueue media uploader
        wp_enqueue_media();
        
        // Get active tab
        $active_tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : 'general';
        
        // Handle form submission
        if (isset($_POST['submit']) && check_admin_referer('simple_donation_settings', 'simple_donation_settings_nonce')) {
            // Only update settings relevant to the current tab
            if ($active_tab === 'general') {
                // General settings
                $test_mode = isset($_POST['simple_donation_test_mode']) ? 1 : 0;
                update_option('simple_donation_test_mode', $test_mode);
                
                // Operating country
                if (isset($_POST['simple_donation_operating_country'])) {
                    $country = strtoupper(sanitize_text_field($_POST['simple_donation_operating_country']));
                    if (strlen($country) === 2 && preg_match('/^[A-Z]{2}$/', $country)) {
                        update_option('simple_donation_operating_country', $country);
                    }
                }
            } elseif ($active_tab === 'bank') {
                // Bank account settings
                update_option('simple_donation_bank_account_name', sanitize_text_field($_POST['simple_donation_bank_account_name'] ?? ''));
                update_option('simple_donation_bank_name', sanitize_text_field($_POST['simple_donation_bank_name'] ?? ''));
                update_option('simple_donation_iban', sanitize_text_field($_POST['simple_donation_iban'] ?? ''));
                update_option('simple_donation_bic', sanitize_text_field($_POST['simple_donation_bic'] ?? ''));
                update_option('simple_donation_account_number', sanitize_text_field($_POST['simple_donation_account_number'] ?? ''));
                update_option('simple_donation_org_cif', sanitize_text_field($_POST['simple_donation_org_cif'] ?? ''));
            } elseif ($active_tab === 'content') {
                // Content settings
                update_option('simple_donation_hero_image', esc_url_raw($_POST['simple_donation_hero_image'] ?? ''));
                update_option('simple_donation_hero_title', sanitize_text_field($_POST['simple_donation_hero_title'] ?? 'Ayúdanos a seguir ayudando'));
                update_option('simple_donation_intro_text', wp_kses_post(wp_unslash($_POST['simple_donation_intro_text'] ?? '')));
                update_option('simple_donation_thanks_heading', sanitize_text_field($_POST['simple_donation_thanks_heading'] ?? ''));
                
                // Info section settings
                update_option('simple_donation_info_section_image', esc_url_raw($_POST['simple_donation_info_section_image'] ?? ''));
                update_option('simple_donation_info_section_title', sanitize_text_field($_POST['simple_donation_info_section_title'] ?? ''));
                update_option('simple_donation_info_section_subtitle', sanitize_text_field($_POST['simple_donation_info_section_subtitle'] ?? ''));
                
                // Form background image
                update_option('simple_donation_form_background', esc_url_raw($_POST['simple_donation_form_background'] ?? ''));
                
                // Privacy settings
                update_option('simple_donation_privacy_text', wp_kses_post(wp_unslash($_POST['simple_donation_privacy_text'] ?? '')));
                update_option('simple_donation_privacy_page', absint($_POST['simple_donation_privacy_page'] ?? 0));
                $privacy_new_tab = isset($_POST['simple_donation_privacy_new_tab']) ? 1 : 0;
                update_option('simple_donation_privacy_new_tab', $privacy_new_tab);
            } elseif ($active_tab === 'amounts') {
                // Donation amounts settings
                update_option('simple_donation_amounts', sanitize_text_field($_POST['simple_donation_amounts'] ?? '10,20,50'));
                $enable_custom = isset($_POST['simple_donation_enable_custom_amount']) ? 1 : 0;
                update_option('simple_donation_enable_custom_amount', $enable_custom);
            } elseif ($active_tab === 'frequencies') {
                // Frequencies settings
                update_option('simple_donation_frequencies', sanitize_text_field($_POST['simple_donation_frequencies'] ?? 'one-time,monthly,quarterly,biannual,annual'));
            } elseif ($active_tab === 'recurring') {
                // Recurring payment methods settings
                $recurring_stripe = isset($_POST['simple_donation_recurring_stripe']) ? 1 : 0;
                update_option('simple_donation_recurring_stripe', $recurring_stripe);
                
                $recurring_sepa_manual = isset($_POST['simple_donation_recurring_sepa_manual']) ? 1 : 0;
                update_option('simple_donation_recurring_sepa_manual', $recurring_sepa_manual);
                
                $recurring_redsys = isset($_POST['simple_donation_recurring_redsys']) ? 1 : 0;
                update_option('simple_donation_recurring_redsys', $recurring_redsys);
                
                $recurring_bizum = isset($_POST['simple_donation_recurring_bizum']) ? 1 : 0;
                update_option('simple_donation_recurring_bizum', $recurring_bizum);
            }
            
            echo '<div class="notice notice-success is-dismissible"><p>' . __('Settings saved.', 'simple-donation-system') . '</p></div>';
        }

        // Show Stripe Gateway status notice
        if (function_exists('simple_donation_get_stripe_status')) {
            $stripe_status = simple_donation_get_stripe_status();
            if (!$stripe_status['available']) {
                echo '<div class="notice notice-warning">';
                echo '<p><strong>' . esc_html__('Credit/Debit Card Payments:', 'simple-donation-system') . '</strong> ';
                echo esc_html($stripe_status['message']);
                if (!empty($stripe_status['action'])) {
                    echo ' <a href="' . esc_url($stripe_status['action']) . '" class="button button-small">' . esc_html($stripe_status['action_text']) . '</a>';
                }
                echo '</p></div>';
            }
        }
        
        // Get current settings
        $test_mode = get_option('simple_donation_test_mode', false);
        $operating_country = get_option('simple_donation_operating_country', 'ES');
        $bank_account_name = get_option('simple_donation_bank_account_name', '');
        $bank_name = get_option('simple_donation_bank_name', '');
        $iban = get_option('simple_donation_iban', '');
        $bic = get_option('simple_donation_bic', '');
        $account_number = get_option('simple_donation_account_number', '');
        $org_cif = get_option('simple_donation_org_cif', '');

        // Content settings
        $hero_image = get_option('simple_donation_hero_image', '');
        $hero_title = get_option('simple_donation_hero_title', 'Ayúdanos a seguir ayudando');
        $intro_text = get_option('simple_donation_intro_text', 'En <strong>' . get_bloginfo('name') . '</strong>, creemos en la fuerza de la comunidad y en la capacidad de cada individuo para marcar una diferencia. Con tu donación, podemos seguir impulsando proyectos que transforman vidas.');
        $thanks_heading = get_option('simple_donation_thanks_heading', 'Gracias por tu donación');
        
        // Info section settings
        $info_section_image = get_option('simple_donation_info_section_image', '');
        $info_section_title = get_option('simple_donation_info_section_title', __('HOW MUCH WOULD YOU LIKE TO CONTRIBUTE?', 'simple-donation-system'));
        $info_section_subtitle = get_option('simple_donation_info_section_subtitle', __('Select the amount and frequency of your donation.', 'simple-donation-system'));
        
        // Form background
        $form_background = get_option('simple_donation_form_background', '');
        
        // Privacy settings
        $privacy_text = get_option('simple_donation_privacy_text', '');
        $privacy_page = get_option('simple_donation_privacy_page', 0);
        $privacy_new_tab = get_option('simple_donation_privacy_new_tab', true);
        
        // Amounts settings
        $amounts = get_option('simple_donation_amounts', '10,20,50');
        $enable_custom_amount = get_option('simple_donation_enable_custom_amount', true);
        
        // Frequencies settings
        $frequencies = get_option('simple_donation_frequencies', 'one-time,monthly,quarterly,biannual,annual');
        
        // Recurring payment methods settings
        $recurring_stripe = get_option('simple_donation_recurring_stripe', true);
        $recurring_sepa_manual = get_option('simple_donation_recurring_sepa_manual', true);
        $recurring_redsys = get_option('simple_donation_recurring_redsys', false);
        $recurring_bizum = get_option('simple_donation_recurring_bizum', false);
        ?>
        <div class="wrap">
            <h1><?php _e('Donation System Settings', 'simple-donation-system'); ?></h1>
            
            <?php
            // FREE version: Show upgrade notice
            $is_free_version = !simple_donation_is_pro();
            if ($is_free_version) :
                $fs = function_exists('simple_donation_fs') ? simple_donation_fs() : null;
                $upgrade_url = $fs ? $fs->get_upgrade_url() : admin_url('admin.php?page=simple-donations-pricing');
            ?>
            <div class="notice notice-info" style="margin: 20px 0;">
                <p>
                    <strong><?php _e('FREE Version', 'simple-donation-system'); ?></strong> - 
                    <?php _e('You are using the FREE version. Upgrade to PRO for recurring donations, multiple payment methods, tax deduction, custom styles, and more.', 'simple-donation-system'); ?>
                    <a href="<?php echo esc_url($upgrade_url); ?>" class="button button-primary" style="margin-left: 10px;"><?php _e('Upgrade to PRO', 'simple-donation-system'); ?></a>
                </p>
            </div>
            <?php endif; ?>
            
            <!-- Tabs -->
            <h2 class="nav-tab-wrapper">
                <a href="?page=simple-donations-settings&tab=general" 
                   class="nav-tab <?php echo $active_tab === 'general' ? 'nav-tab-active' : ''; ?>">
                    <?php _e('General', 'simple-donation-system'); ?>
                </a>
                <a href="?page=simple-donations-settings&tab=content" 
                   class="nav-tab <?php echo $active_tab === 'content' ? 'nav-tab-active' : ''; ?>">
                    <?php _e('Content', 'simple-donation-system'); ?>
                </a>
                <a href="?page=simple-donations-settings&tab=amounts" 
                   class="nav-tab <?php echo $active_tab === 'amounts' ? 'nav-tab-active' : ''; ?>">
                    <?php _e('Donation Amounts', 'simple-donation-system'); ?>
                </a>
                <?php
                // FREE version: Frequencies and Recurring Payments are PRO features
                $is_free_version = !simple_donation_is_pro();
                if (!$is_free_version) :
                ?>
                <a href="?page=simple-donations-settings&tab=frequencies" 
                   class="nav-tab <?php echo $active_tab === 'frequencies' ? 'nav-tab-active' : ''; ?>">
                    <?php _e('Frequencies', 'simple-donation-system'); ?>
                </a>
                <a href="?page=simple-donations-settings&tab=recurring" 
                   class="nav-tab <?php echo $active_tab === 'recurring' ? 'nav-tab-active' : ''; ?>">
                    <?php _e('Recurring Payments', 'simple-donation-system'); ?>
                </a>
                <?php endif; ?>
                <a href="?page=simple-donations-settings&tab=bank" 
                   class="nav-tab <?php echo $active_tab === 'bank' ? 'nav-tab-active' : ''; ?>">
                    <?php _e('Bank Account', 'simple-donation-system'); ?>
                </a>
                <a href="?page=simple-donations-settings&tab=info" 
                   class="nav-tab <?php echo $active_tab === 'info' ? 'nav-tab-active' : ''; ?>">
                    <?php _e('System Info', 'simple-donation-system'); ?>
                </a>
            </h2>
            
            <form method="post" action="?page=simple-donations-settings&tab=<?php echo esc_attr($active_tab); ?>">
                <?php wp_nonce_field('simple_donation_settings', 'simple_donation_settings_nonce'); ?>
                
                <?php if ($active_tab === 'general') : ?>
                    <!-- General Tab -->
                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="simple_donation_test_mode"><?php _e('Test/Development Mode', 'simple-donation-system'); ?></label>
                            </th>
                            <td>
                                <label>
                                    <input type="checkbox" 
                                           name="simple_donation_test_mode" 
                                           id="simple_donation_test_mode" 
                                           value="1" 
                                           <?php checked($test_mode, true); ?>>
                                    <?php _e('Enable test mode (shows manual completion button for pending orders)', 'simple-donation-system'); ?>
                                </label>
                                <p class="description">
                                    <?php _e('Enable this in local/development environments where payment gateways cannot send webhooks. In production, keep this disabled.', 'simple-donation-system'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="simple_donation_operating_country"><?php _e('Operating Country', 'simple-donation-system'); ?></label>
                            </th>
                            <td>
                                <?php
                                // FREE version: Only Spain is available
                                // In PRO version, this could show multiple countries with validators
                                $available_countries = array('ES' => 'Spain');
                                
                                // Get country name from WooCommerce if available
                                if (class_exists('WooCommerce') && function_exists('WC')) {
                                    $all_countries = WC()->countries->get_countries();
                                    if (isset($all_countries['ES'])) {
                                        $available_countries['ES'] = $all_countries['ES'];
                                    }
                                }
                                    
                                // Ensure operating country is valid (fallback to ES if not)
                                if (!isset($available_countries[$operating_country])) {
                                    $operating_country = 'ES';
                                }
                                ?>
                                <select name="simple_donation_operating_country" id="simple_donation_operating_country">
                                    <?php foreach ($available_countries as $code => $name) : ?>
                                        <option value="<?php echo esc_attr($code); ?>" <?php selected($operating_country, $code); ?>>
                                            <?php echo esc_html($name . ' (' . $code . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <p class="description">
                                    <?php _e('The country where your organization operates. This determines which document validation rules are applied (e.g., DNI/NIF for Spain).', 'simple-donation-system'); ?>
                                    <br>
                                    <strong><?php _e('FREE version:', 'simple-donation-system'); ?></strong> <?php _e('Only Spain is available. Upgrade to PRO for multi-country support.', 'simple-donation-system'); ?>
                                </p>
                            </td>
                        </tr>
                    </table>
                    
                <?php elseif ($active_tab === 'content') : ?>
                    <!-- Content Tab -->
                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="simple_donation_hero_image"><?php _e('Hero Background Image', 'simple-donation-system'); ?></label>
                            </th>
                            <td>
                                <input type="url" 
                                       name="simple_donation_hero_image" 
                                       id="simple_donation_hero_image" 
                                       value="<?php echo esc_attr($hero_image); ?>" 
                                       class="regular-text"
                                       placeholder="https://example.com/image.jpg">
                                <button type="button" class="button" id="upload_hero_image_button">
                                    <?php _e('Upload Image', 'simple-donation-system'); ?>
                                </button>
                                <p class="description"><?php _e('Background image for the hero section "Ayúdanos a seguir ayudando". Leave empty for default gradient.', 'simple-donation-system'); ?></p>
                                <?php if ($hero_image): ?>
                                <div style="margin-top: 10px;">
                                    <img src="<?php echo esc_url($hero_image); ?>" style="max-width: 300px; height: auto; border: 1px solid #ddd; border-radius: 4px;">
                                </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="simple_donation_hero_title"><?php _e('Hero Title', 'simple-donation-system'); ?></label>
                            </th>
                            <td>
                                <input type="text" 
                                       name="simple_donation_hero_title" 
                                       id="simple_donation_hero_title" 
                                       value="<?php echo esc_attr($hero_title); ?>" 
                                       class="regular-text">
                                <p class="description"><?php _e('Main title displayed in the hero section', 'simple-donation-system'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="simple_donation_intro_text"><?php _e('Introduction Text', 'simple-donation-system'); ?></label>
                            </th>
                            <td>
                                <textarea name="simple_donation_intro_text" 
                                          id="simple_donation_intro_text" 
                                          rows="4" 
                                          class="large-text"><?php echo wp_kses_post($intro_text); ?></textarea>
                                <p class="description"><?php _e('Introductory paragraph below the hero. HTML allowed (strong, em, a).', 'simple-donation-system'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="simple_donation_thanks_heading"><?php _e('Thank You Heading', 'simple-donation-system'); ?></label>
                            </th>
                            <td>
                                <input type="text" 
                                       name="simple_donation_thanks_heading" 
                                       id="simple_donation_thanks_heading" 
                                       value="<?php echo esc_attr($thanks_heading); ?>" 
                                       class="regular-text"
                                       placeholder="<?php _e('Gracias por tu donación', 'simple-donation-system'); ?>">
                                <p class="description"><?php _e('Heading displayed below introduction. Leave empty to hide this heading.', 'simple-donation-system'); ?></p>
                            </td>
                        </tr>
                        
                        <!-- Info Section Settings -->
                        <tr>
                            <th colspan="2" style="padding-top: 30px;">
                                <h2><?php _e('Amount Info Section', 'simple-donation-system'); ?></h2>
                                <p class="description"><?php _e('Configure the information section displayed next to the donation amount selector.', 'simple-donation-system'); ?></p>
                            </th>
                        </tr>
                        
                        <tr>
                            <th scope="row">
                                <label for="simple_donation_info_section_image"><?php _e('Info Section Image', 'simple-donation-system'); ?></label>
                            </th>
                            <td>
                                <input type="text" 
                                       name="simple_donation_info_section_image" 
                                       id="simple_donation_info_section_image" 
                                       value="<?php echo esc_attr($info_section_image); ?>" 
                                       class="regular-text">
                                <button type="button" class="button" id="upload_info_image_button">
                                    <?php _e('Upload Image', 'simple-donation-system'); ?>
                                </button>
                                <p class="description"><?php _e('Upload an image or SVG icon for the info section. Leave empty to use default icon.', 'simple-donation-system'); ?></p>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">
                                <label for="simple_donation_info_section_title"><?php _e('Info Section Title', 'simple-donation-system'); ?></label>
                            </th>
                            <td>
                                <input type="text" 
                                       name="simple_donation_info_section_title" 
                                       id="simple_donation_info_section_title" 
                                       value="<?php echo esc_attr($info_section_title); ?>" 
                                       class="regular-text"
                                       placeholder="<?php esc_attr_e('HOW MUCH WOULD YOU LIKE TO CONTRIBUTE?', 'simple-donation-system'); ?>">
                                <p class="description"><?php _e('Main title displayed in the amount info section.', 'simple-donation-system'); ?></p>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">
                                <label for="simple_donation_info_section_subtitle"><?php _e('Info Section Subtitle', 'simple-donation-system'); ?></label>
                            </th>
                            <td>
                                <input type="text" 
                                       name="simple_donation_info_section_subtitle" 
                                       id="simple_donation_info_section_subtitle" 
                                       value="<?php echo esc_attr($info_section_subtitle); ?>" 
                                       class="regular-text"
                                       placeholder="<?php esc_attr_e('Select the amount and frequency of your donation.', 'simple-donation-system'); ?>">
                                <p class="description"><?php _e('Subtitle text displayed below the title.', 'simple-donation-system'); ?></p>
                            </td>
                        </tr>
                        
                        <!-- Form Background Settings -->
                        <tr>
                            <th colspan="2" style="padding-top: 30px;">
                                <h2><?php _e('Form Background', 'simple-donation-system'); ?></h2>
                                <p class="description"><?php _e('Optional background image for the donation form container.', 'simple-donation-system'); ?></p>
                            </th>
                        </tr>
                        
                        <tr>
                            <th scope="row">
                                <label for="simple_donation_form_background"><?php _e('Background Image', 'simple-donation-system'); ?></label>
                            </th>
                            <td>
                                <input type="text" 
                                       name="simple_donation_form_background" 
                                       id="simple_donation_form_background" 
                                       value="<?php echo esc_attr($form_background); ?>" 
                                       class="regular-text">
                                <button type="button" class="button" id="upload_form_bg_button">
                                    <?php _e('Upload Image', 'simple-donation-system'); ?>
                                </button>
                                <p class="description"><?php _e('Upload a background image for the donation form container (optional). Recommended: PNG with transparency. Leave empty for no background.', 'simple-donation-system'); ?></p>
                                <?php if ($form_background) : ?>
                                    <img src="<?php echo esc_url($form_background); ?>" style="max-width: 200px; height: auto; display: block; margin-top: 10px; border: 1px solid #ddd; padding: 5px; background: #f5f5f5;">
                                <?php endif; ?>
                            </td>
                        </tr>
                        
                        <!-- Privacy Settings -->
                        <tr>
                            <th colspan="2" style="padding-top: 30px;">
                                <h2><?php _e('Privacy & Legal', 'simple-donation-system'); ?></h2>
                                <p class="description"><?php _e('Configure the privacy notice text and policy page link.', 'simple-donation-system'); ?></p>
                            </th>
                        </tr>
                        
                        <tr>
                            <th scope="row">
                                <label for="simple_donation_privacy_text"><?php _e('Privacy Notice Text', 'simple-donation-system'); ?></label>
                            </th>
                            <td>
                                <?php 
                                $default_privacy_text = sprintf(
                                    __('<strong>%s</strong> will process your personal data to manage and process your request and send you information - including by electronic means - about activities, campaigns and similar initiatives. In "Privacy Policy" you can learn how to exercise your rights of access, rectification, deletion, limitation, portability and opposition.', 'simple-donation-system'),
                                    get_bloginfo('name')
                                );
                                ?>
                                <textarea name="simple_donation_privacy_text" 
                                          id="simple_donation_privacy_text" 
                                          rows="5" 
                                          class="large-text"
                                          placeholder="<?php echo esc_attr(wp_strip_all_tags($default_privacy_text)); ?>"><?php echo wp_kses_post($privacy_text); ?></textarea>
                                <p class="description">
                                    <?php _e('Privacy notice displayed above the checkbox. You can use HTML tags like &lt;strong&gt;, &lt;em&gt;, &lt;a&gt;. Use placeholder {privacy_link} where you want the privacy policy link to appear. Leave empty to use default text.', 'simple-donation-system'); ?>
                                </p>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">
                                <label for="simple_donation_privacy_page"><?php _e('Privacy Policy Page', 'simple-donation-system'); ?></label>
                            </th>
                            <td>
                                <select name="simple_donation_privacy_page" id="simple_donation_privacy_page" class="regular-text">
                                    <option value="0"><?php _e('-- Select a page --', 'simple-donation-system'); ?></option>
                                    <?php
                                    $pages = get_pages(array('sort_column' => 'post_title'));
                                    foreach ($pages as $page) {
                                        $selected = ($privacy_page == $page->ID) ? 'selected="selected"' : '';
                                        echo '<option value="' . esc_attr($page->ID) . '" ' . $selected . '>' . esc_html($page->post_title) . '</option>';
                                    }
                                    ?>
                                </select>
                                <p class="description">
                                    <?php _e('Select the WordPress page that contains your Privacy Policy. This will be linked in the privacy notice.', 'simple-donation-system'); ?>
                                </p>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">
                                <?php _e('Link Behavior', 'simple-donation-system'); ?>
                            </th>
                            <td>
                                <label>
                                    <input type="checkbox" 
                                           name="simple_donation_privacy_new_tab" 
                                           id="simple_donation_privacy_new_tab" 
                                           value="1" 
                                           <?php checked($privacy_new_tab, 1); ?>>
                                    <?php _e('Open privacy policy in a new tab', 'simple-donation-system'); ?>
                                </label>
                                <p class="description">
                                    <?php _e('When enabled, the privacy policy link will open in a new browser tab/window.', 'simple-donation-system'); ?>
                                </p>
                            </td>
                        </tr>
                    </table>
                    
                <?php elseif ($active_tab === 'amounts') : ?>
                    <!-- Donation Amounts Tab -->
                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="simple_donation_amounts"><?php _e('Preset Amounts (€)', 'simple-donation-system'); ?></label>
                            </th>
                            <td>
                                <input type="text" 
                                       name="simple_donation_amounts" 
                                       id="simple_donation_amounts" 
                                       value="<?php echo esc_attr($amounts); ?>" 
                                       class="regular-text"
                                       placeholder="10,20,50">
                                <p class="description">
                                    <?php _e('Comma-separated list of preset donation amounts. Example: 10,20,50,100', 'simple-donation-system'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="simple_donation_enable_custom_amount"><?php _e('Custom Amount Option', 'simple-donation-system'); ?></label>
                            </th>
                            <td>
                                <label>
                                    <input type="checkbox" 
                                           name="simple_donation_enable_custom_amount" 
                                           id="simple_donation_enable_custom_amount" 
                                           value="1" 
                                           <?php checked($enable_custom_amount, true); ?>>
                                    <?php _e('Enable "Otra cantidad" (custom amount) input field', 'simple-donation-system'); ?>
                                </label>
                                <p class="description">
                                    <?php _e('Allow users to enter their own donation amount', 'simple-donation-system'); ?>
                                </p>
                            </td>
                        </tr>
                    </table>
                    
                    <div class="notice notice-info inline" style="padding: 12px; margin: 20px 0;">
                        <p><strong><?php _e('Preview:', 'simple-donation-system'); ?></strong></p>
                        <div style="display: flex; gap: 10px; margin-top: 10px;">
                            <?php 
                            $preview_amounts = explode(',', $amounts);
                            foreach ($preview_amounts as $amount) {
                                $amount = trim($amount);
                                if (!empty($amount) && is_numeric($amount)) {
                                    echo '<button type="button" style="padding: 10px 20px; border: 2px solid #1d2327; background: white; color: #1d2327; border-radius: 8px; font-weight: 600; cursor: default;">' . esc_html($amount) . ' €</button>';
                                }
                            }
                            if ($enable_custom_amount) {
                                echo '<input type="text" placeholder="Otra cantidad" style="padding: 10px 20px; border: 2px solid #E5E7EB; border-radius: 8px; max-width: 150px;" disabled>';
                            }
                            ?>
                        </div>
                    </div>
                    
                <?php elseif ($active_tab === 'frequencies') : ?>
                    <?php
                    // FREE version: Frequencies is a PRO feature
                    $is_free_version = !simple_donation_is_pro();
                    if ($is_free_version) :
                        $fs = function_exists('simple_donation_fs') ? simple_donation_fs() : null;
                        $upgrade_url = $fs ? $fs->get_upgrade_url() : admin_url('admin.php?page=simple-donations-pricing');
                    ?>
                    <div class="notice notice-info">
                        <p><strong><?php _e('PRO Feature', 'simple-donation-system'); ?></strong></p>
                        <p><?php _e('Recurring donation frequencies (monthly, quarterly, biannual, annual) are available in the PRO version.', 'simple-donation-system'); ?></p>
                        <p><a href="<?php echo esc_url($upgrade_url); ?>" class="button button-primary"><?php _e('Upgrade to PRO', 'simple-donation-system'); ?></a></p>
                    </div>
                    <?php else : ?>
                    <!-- Frequencies Tab (PRO) -->
                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="simple_donation_frequencies"><?php _e('Available Frequencies', 'simple-donation-system'); ?></label>
                            </th>
                            <td>
                                <div style="margin-bottom: 15px;">
                                    <?php
                                    $all_frequencies = array(
                                        'one-time' => __('PUNTUAL (One-time)', 'simple-donation-system'),
                                        'monthly' => __('MENSUAL (Monthly)', 'simple-donation-system'),
                                        'quarterly' => __('TRIMESTRAL (Quarterly)', 'simple-donation-system'),
                                        'biannual' => __('SEMESTRAL (Biannual)', 'simple-donation-system'),
                                        'annual' => __('ANUAL (Annual)', 'simple-donation-system')
                                    );
                                    $selected_frequencies = explode(',', $frequencies);
                                    
                                    foreach ($all_frequencies as $key => $label) {
                                        $checked = in_array($key, $selected_frequencies) ? 'checked' : '';
                                        echo '<label style="display: block; margin: 8px 0;">';
                                        echo '<input type="checkbox" name="frequency_' . esc_attr($key) . '" value="' . esc_attr($key) . '" ' . $checked . ' class="frequency-checkbox"> ';
                                        echo esc_html($label);
                                        echo '</label>';
                                    }
                                    ?>
                                </div>
                                <input type="hidden" 
                                       name="simple_donation_frequencies" 
                                       id="simple_donation_frequencies" 
                                       value="<?php echo esc_attr($frequencies); ?>">
                                <p class="description">
                                    <?php _e('Select which frequency options to display on the donation page. At least one must be selected.', 'simple-donation-system'); ?>
                                </p>
                            </td>
                        </tr>
                    </table>
                    
                    <div class="notice notice-info inline" style="padding: 12px; margin: 20px 0;">
                        <p><strong><?php _e('Preview:', 'simple-donation-system'); ?></strong></p>
                        <div style="display: flex; gap: 10px; margin-top: 10px; flex-wrap: wrap;">
                            <?php 
                            $frequency_labels = array(
                                'one-time' => 'PUNTUAL',
                                'monthly' => 'MENSUAL',
                                'quarterly' => 'TRIMESTRAL',
                                'biannual' => 'SEMESTRAL',
                                'annual' => 'ANUAL'
                            );
                            $selected_freqs = explode(',', $frequencies);
                            foreach ($selected_freqs as $freq) {
                                $freq = trim($freq);
                                if (isset($frequency_labels[$freq])) {
                                    echo '<button type="button" style="padding: 10px 20px; border: 2px solid #E5E7EB; background: white; color: #6B7280; border-radius: 8px; font-weight: 600; cursor: default;">' . esc_html($frequency_labels[$freq]) . '</button>';
                                }
                            }
                            ?>
                        </div>
                    </div>
                    
                    <script type="text/javascript">
                    jQuery(document).ready(function($){
                        $('.frequency-checkbox').on('change', function() {
                            var selected = [];
                            $('.frequency-checkbox:checked').each(function() {
                                selected.push($(this).val());
                            });
                            if (selected.length === 0) {
                                alert('<?php _e('At least one frequency must be selected', 'simple-donation-system'); ?>');
                                $(this).prop('checked', true);
                                return;
                            }
                            $('#simple_donation_frequencies').val(selected.join(','));
                        });
                    });
                    </script>
                    <?php endif; // End frequencies PRO feature ?>
                    
                <?php elseif ($active_tab === 'bank') : ?>
                    <!-- Bank Account Tab -->
                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="simple_donation_bank_account_name"><?php _e('Account Holder Name', 'simple-donation-system'); ?></label>
                            </th>
                            <td>
                                <input type="text" 
                                       name="simple_donation_bank_account_name" 
                                       id="simple_donation_bank_account_name" 
                                       value="<?php echo esc_attr($bank_account_name); ?>" 
                                       class="regular-text">
                                <p class="description"><?php _e('The name of the account holder (person or organization)', 'simple-donation-system'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="simple_donation_bank_name"><?php _e('Bank Name', 'simple-donation-system'); ?></label>
                            </th>
                            <td>
                                <input type="text" 
                                       name="simple_donation_bank_name" 
                                       id="simple_donation_bank_name" 
                                       value="<?php echo esc_attr($bank_name); ?>" 
                                       class="regular-text">
                                <p class="description"><?php _e('The name of your bank', 'simple-donation-system'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="simple_donation_iban"><?php _e('IBAN', 'simple-donation-system'); ?> <span style="color: red;">*</span></label>
                            </th>
                            <td>
                                <input type="text" 
                                       name="simple_donation_iban" 
                                       id="simple_donation_iban" 
                                       value="<?php echo esc_attr($iban); ?>" 
                                       class="regular-text" 
                                       placeholder="ES00 0000 0000 0000 0000 0000">
                                <p class="description"><?php _e('International Bank Account Number (most important for transfers)', 'simple-donation-system'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="simple_donation_bic"><?php _e('BIC/SWIFT', 'simple-donation-system'); ?></label>
                            </th>
                            <td>
                                <input type="text" 
                                       name="simple_donation_bic" 
                                       id="simple_donation_bic" 
                                       value="<?php echo esc_attr($bic); ?>" 
                                       class="regular-text" 
                                       placeholder="ABCDESMMXXX">
                                <p class="description"><?php _e('Bank Identifier Code (required for international transfers)', 'simple-donation-system'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="simple_donation_account_number"><?php _e('Account Number', 'simple-donation-system'); ?></label>
                            </th>
                            <td>
                                <input type="text"
                                       name="simple_donation_account_number"
                                       id="simple_donation_account_number"
                                       value="<?php echo esc_attr($account_number); ?>"
                                       class="regular-text">
                                <p class="description"><?php _e('Local account number (optional, IBAN is preferred)', 'simple-donation-system'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="simple_donation_org_cif"><?php _e('CIF/NIF', 'simple-donation-system'); ?></label>
                            </th>
                            <td>
                                <input type="text"
                                       name="simple_donation_org_cif"
                                       id="simple_donation_org_cif"
                                       value="<?php echo esc_attr($org_cif); ?>"
                                       class="regular-text"
                                       placeholder="B12345678">
                                <p class="description"><?php _e('Organization tax ID (CIF/NIF) - displayed in bank transfer instructions', 'simple-donation-system'); ?></p>
                            </td>
                        </tr>
                    </table>

                    <div class="notice notice-info inline" style="padding: 12px; margin: 20px 0;">
                        <p><strong><?php _e('Note:', 'simple-donation-system'); ?></strong> <?php _e('These bank details will be shown to users who select bank transfer as their payment method. Make sure all information is correct.', 'simple-donation-system'); ?></p>
                    </div>
                    
                <?php elseif ($active_tab === 'recurring') : ?>
                    <?php
                    // FREE version: Recurring payments is a PRO feature
                    $is_free_version = !simple_donation_is_pro();
                    if ($is_free_version) :
                        $fs = function_exists('simple_donation_fs') ? simple_donation_fs() : null;
                        $upgrade_url = $fs ? $fs->get_upgrade_url() : admin_url('admin.php?page=simple-donations-pricing');
                    ?>
                    <div class="notice notice-info">
                        <p><strong><?php _e('PRO Feature', 'simple-donation-system'); ?></strong></p>
                        <p><?php _e('Recurring payment methods configuration is available in the PRO version.', 'simple-donation-system'); ?></p>
                        <p><a href="<?php echo esc_url($upgrade_url); ?>" class="button button-primary"><?php _e('Upgrade to PRO', 'simple-donation-system'); ?></a></p>
                    </div>
                    <?php else : ?>
                    <!-- Recurring Payments Tab (PRO) -->
                    <h2><?php _e('Recurring Payment Methods', 'simple-donation-system'); ?></h2>
                    <p><?php _e('Configure which payment methods can be used for recurring donations (monthly, quarterly, biannual, annual).', 'simple-donation-system'); ?></p>
                    
                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="simple_donation_recurring_stripe"><?php _e('Stripe (Credit/Debit Card)', 'simple-donation-system'); ?></label>
                            </th>
                            <td>
                                <label>
                                    <input type="checkbox" 
                                           name="simple_donation_recurring_stripe" 
                                           id="simple_donation_recurring_stripe" 
                                           value="1" 
                                           <?php checked($recurring_stripe, true); ?>>
                                    <?php _e('Enable recurring donations with Stripe', 'simple-donation-system'); ?>
                                </label>
                                <p class="description">
                                    <?php _e('Stripe will automatically charge the customer\'s card at the selected frequency.', 'simple-donation-system'); ?>
                                </p>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">
                                <label for="simple_donation_recurring_sepa_manual"><?php _e('Domiciliación Bancaria (SEPA)', 'simple-donation-system'); ?></label>
                            </th>
                            <td>
                                <label>
                                    <input type="checkbox" 
                                           name="simple_donation_recurring_sepa_manual" 
                                           id="simple_donation_recurring_sepa_manual" 
                                           value="1" 
                                           <?php checked($recurring_sepa_manual, true); ?>>
                                    <?php _e('Enable recurring donations with SEPA Direct Debit (Manual)', 'simple-donation-system'); ?>
                                </label>
                                <p class="description">
                                    <?php _e('You will manually process SEPA direct debits through your bank. The donor must sign a SEPA mandate.', 'simple-donation-system'); ?>
                                </p>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">
                                <label for="simple_donation_recurring_redsys"><?php _e('Redsys (TPV Virtual)', 'simple-donation-system'); ?></label>
                            </th>
                            <td>
                                <label>
                                    <input type="checkbox" 
                                           name="simple_donation_recurring_redsys" 
                                           id="simple_donation_recurring_redsys" 
                                           value="1" 
                                           <?php checked($recurring_redsys, true); ?>>
                                    <?php _e('Enable recurring donations with Redsys', 'simple-donation-system'); ?>
                                </label>
                                <p class="description">
                                    <?php _e('Redsys must be configured for recurring payments (tokenization). Contact your bank to enable this feature.', 'simple-donation-system'); ?>
                                </p>
                                <p class="description" style="color: #d63638;">
                                    <strong>⚠️ <?php _e('Warning:', 'simple-donation-system'); ?></strong> 
                                    <?php _e('This feature requires additional development and Redsys recurring payment setup.', 'simple-donation-system'); ?>
                                </p>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">
                                <label for="simple_donation_recurring_bizum"><?php _e('Bizum', 'simple-donation-system'); ?></label>
                            </th>
                            <td>
                                <label>
                                    <input type="checkbox" 
                                           name="simple_donation_recurring_bizum" 
                                           id="simple_donation_recurring_bizum" 
                                           value="1" 
                                           <?php checked($recurring_bizum, true); ?>>
                                    <?php _e('Enable recurring donations with Bizum', 'simple-donation-system'); ?>
                                </label>
                                <p class="description">
                                    <?php _e('Bizum must support recurring payments. Check with your payment provider.', 'simple-donation-system'); ?>
                                </p>
                                <p class="description" style="color: #d63638;">
                                    <strong>⚠️ <?php _e('Warning:', 'simple-donation-system'); ?></strong> 
                                    <?php _e('This feature requires additional development and Bizum recurring payment support.', 'simple-donation-system'); ?>
                                </p>
                            </td>
                        </tr>
                    </table>
                    <?php endif; // End recurring PRO feature ?>
                    
                    <div class="notice notice-info inline" style="padding: 12px; margin: 20px 0;">
                        <p><strong>ℹ️ <?php _e('How it works:', 'simple-donation-system'); ?></strong></p>
                        <ul style="margin: 10px 0 0 20px;">
                            <li><?php _e('When a user selects a recurring frequency (monthly, quarterly, etc.), only the enabled payment methods will be available.', 'simple-donation-system'); ?></li>
                            <li><?php _e('For one-time donations, all configured WooCommerce payment methods will be available.', 'simple-donation-system'); ?></li>
                            <li><?php _e('Stripe and SEPA Manual are fully supported. Redsys and Bizum require additional development.', 'simple-donation-system'); ?></li>
                        </ul>
                    </div>
                    
                <?php elseif ($active_tab === 'info') : ?>
                    <!-- System Info Tab -->
                    <table class="widefat" style="margin-top: 20px;">
                        <tbody>
                            <tr>
                                <td style="width: 30%;"><strong><?php _e('Plugin Version:', 'simple-donation-system'); ?></strong></td>
                                <td><?php echo SIMPLE_DONATION_VERSION; ?></td>
                            </tr>
                            <tr>
                                <td><strong><?php _e('Database Version:', 'simple-donation-system'); ?></strong></td>
                                <td>
                                    <?php 
                                    $current_db = Donation_DB_Migrator::get_current_version();
                                    $target_db = Donation_DB_Migrator::get_target_version();
                                    $needs_migration = Donation_DB_Migrator::needs_migration();
                                    
                                    echo sprintf(__('v%d', 'simple-donation-system'), $current_db);
                                    
                                    if ($needs_migration) {
                                        echo ' <span style="color: #d63638;">' . sprintf(__('(Update to v%d required)', 'simple-donation-system'), $target_db) . '</span>';
                                    } else {
                                        echo ' <span style="color: #00a32a;">✓ ' . __('Up to date', 'simple-donation-system') . '</span>';
                                    }
                                    ?>
                                </td>
                            </tr>
                            <tr>
                                <td><strong><?php _e('Donation Page Slug:', 'simple-donation-system'); ?></strong></td>
                                <td><code>/<?php echo get_option('simple_donation_page_slug', 'donation'); ?>/</code></td>
                            </tr>
                            <tr>
                                <td><strong><?php _e('Donation Page URL:', 'simple-donation-system'); ?></strong></td>
                                <td><a href="<?php echo home_url('/' . get_option('simple_donation_page_slug', 'donation') . '/'); ?>" target="_blank">
                                    <?php echo home_url('/' . get_option('simple_donation_page_slug', 'donation') . '/'); ?>
                                </a></td>
                            </tr>
                            <tr>
                                <td><strong><?php _e('Current Environment:', 'simple-donation-system'); ?></strong></td>
                                <td>
                                    <?php if ($test_mode): ?>
                                        <span style="color: #d63638;">⚠️ <?php _e('Test/Development', 'simple-donation-system'); ?></span>
                                    <?php else: ?>
                                        <span style="color: #00a32a;">✓ <?php _e('Production', 'simple-donation-system'); ?></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <td><strong><?php _e('Bank Account Configured:', 'simple-donation-system'); ?></strong></td>
                                <td>
                                    <?php if (!empty($iban)): ?>
                                        <span style="color: #00a32a;">✓ <?php _e('Yes', 'simple-donation-system'); ?></span>
                                        <p style="margin: 5px 0 0 0; font-size: 12px; color: #6B7280;">
                                            IBAN: <?php echo esc_html(substr($iban, 0, 10)) . '...'; ?>
                                        </p>
                                    <?php else: ?>
                                        <span style="color: #d63638;">❌ <?php _e('No', 'simple-donation-system'); ?></span>
                                        <p style="margin: 5px 0 0 0; font-size: 12px; color: #6B7280;">
                                            <a href="?page=simple-donations-settings&tab=bank"><?php _e('Configure in Bank Account tab', 'simple-donation-system'); ?></a>
                                            <?php if ($test_mode): ?>
                                                <br><?php _e('(You can use test bank details in test mode)', 'simple-donation-system'); ?>
                                            <?php endif; ?>
                                        </p>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                <?php endif; ?>
                
                <?php if ($active_tab !== 'info') : ?>
                    <?php submit_button(); ?>
                <?php endif; ?>
            </form>
            
            <!-- Media Uploader Script - Available for all tabs -->
            <script type="text/javascript">
            jQuery(document).ready(function($){
                // Function to create media uploader
                function createMediaUploader(targetInputId, title) {
                    // Check if wp.media is available
                    if (typeof wp === 'undefined' || typeof wp.media === 'undefined' || typeof wp.media !== 'function') {
                        alert('<?php _e('Media library not loaded. Please refresh the page.', 'simple-donation-system'); ?>');
                        return null;
                    }
                    
                    return wp.media({
                        title: title,
                        button: {
                            text: '<?php _e('Use this image', 'simple-donation-system'); ?>'
                        },
                        multiple: false
                    });
                }
                
                // Hero image upload
                $('#upload_hero_image_button').on('click', function(e) {
                    e.preventDefault();
                    var uploader = createMediaUploader('#simple_donation_hero_image', '<?php _e('Upload Hero Image', 'simple-donation-system'); ?>');
                    
                    if (!uploader) return;
                    
                    uploader.on('select', function(){
                        var attachment = uploader.state().get('selection').first().toJSON();
                        $('#simple_donation_hero_image').val(attachment.url);
                    });
                    
                    uploader.open();
                });
                
                // Info section image upload
                $('#upload_info_image_button').on('click', function(e) {
                    e.preventDefault();
                    var uploader = createMediaUploader('#simple_donation_info_section_image', '<?php _e('Upload Info Section Image', 'simple-donation-system'); ?>');
                    
                    if (!uploader) return;
                    
                    uploader.on('select', function(){
                        var attachment = uploader.state().get('selection').first().toJSON();
                        $('#simple_donation_info_section_image').val(attachment.url);
                    });
                    
                    uploader.open();
                });
                
                // Form background image upload
                $('#upload_form_bg_button').on('click', function(e) {
                    e.preventDefault();
                    var uploader = createMediaUploader('#simple_donation_form_background', '<?php _e('Upload Form Background Image', 'simple-donation-system'); ?>');
                    
                    if (!uploader) return;
                    
                    uploader.on('select', function(){
                        var attachment = uploader.state().get('selection').first().toJSON();
                        $('#simple_donation_form_background').val(attachment.url);
                    });
                    
                    uploader.open();
                });
            });
            </script>
        </div>
        <?php
    }

    /**
     * Render getting started guide page
     */
    public function render_guide_page() {
        $is_pro = simple_donation_is_pro();
        $fs = function_exists('simple_donation_fs') ? simple_donation_fs() : null;
        $upgrade_url = $fs ? $fs->get_upgrade_url() : '#';
        $account_url = $fs ? $fs->get_account_url() : admin_url('admin.php?page=simple-donations-account');
        ?>
        <div class="wrap">
            <h1><?php _e('Getting Started Guide', 'simple-donation-system'); ?></h1>

            <div style="max-width: 900px; margin-top: 20px;">
                
                <!-- Current Version Status -->
                <div style="background: linear-gradient(135deg, <?php echo $is_pro ? '#00a32a 0%, #007017 100%' : '#667eea 0%, #764ba2 100%'; ?>); color: #fff; padding: 30px; border-radius: 8px; margin-bottom: 30px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                    <h2 style="color: #fff; margin-top: 0; display: flex; align-items: center; gap: 10px;">
                        <?php if ($is_pro) : ?>
                            <span style="font-size: 28px;">&#10003;</span>
                            <?php _e('PRO Version Active', 'simple-donation-system'); ?>
                        <?php else : ?>
                            <span style="font-size: 28px;">&#9733;</span>
                            <?php _e('FREE Version', 'simple-donation-system'); ?>
                        <?php endif; ?>
                    </h2>
                    <p style="font-size: 16px; margin-bottom: 0; opacity: 0.95;">
                        <?php if ($is_pro) : ?>
                            <?php _e('Thank you for using the PRO version! You have access to all premium features including recurring donations, multiple payment methods, tax deduction certificates, subscription management, and custom page styles.', 'simple-donation-system'); ?>
                        <?php else : ?>
                            <?php _e('You are using the FREE version with one-time donations via Stripe and bank transfer. Upgrade to PRO to unlock recurring donations, additional payment methods, custom page styles, and advanced features.', 'simple-donation-system'); ?>
                        <?php endif; ?>
                    </p>
                </div>

                <!-- License & Upgrade Section -->
                <div style="background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin-bottom: 30px; border: 2px solid <?php echo $is_pro ? '#00a32a' : '#764ba2'; ?>;">
                    <h2 style="margin-top: 0; color: #1d2327; display: flex; align-items: center; gap: 10px;">
                        <span style="font-size: 24px;"><?php echo $is_pro ? '&#128273;' : '&#128640;'; ?></span>
                        <?php echo $is_pro ? __('Your License', 'simple-donation-system') : __('Upgrade to PRO', 'simple-donation-system'); ?>
                    </h2>
                    
                    <?php if ($is_pro) : ?>
                        <p><?php _e('Your PRO license is active. You can manage your license, view your subscription details, and download updates from your account.', 'simple-donation-system'); ?></p>
                        <p>
                            <a href="<?php echo esc_url($account_url); ?>" class="button button-primary" style="margin-right: 10px;">
                                <?php _e('Manage License', 'simple-donation-system'); ?>
                            </a>
                            <a href="https://users.freemius.com" target="_blank" class="button button-secondary">
                                <?php _e('Freemius Dashboard', 'simple-donation-system'); ?> &rarr;
                            </a>
                        </p>
                    <?php else : ?>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                            <div>
                                <h4 style="margin-top: 0; color: #1d2327;"><?php _e('How Upgrade Works', 'simple-donation-system'); ?></h4>
                                <ol style="margin: 0; padding-left: 20px; line-height: 1.8; color: #50575e;">
                                    <li><?php _e('Click "Upgrade to PRO" button', 'simple-donation-system'); ?></li>
                                    <li><?php _e('Create your Freemius account (or log in)', 'simple-donation-system'); ?></li>
                                    <li><?php _e('Complete secure payment via Freemius', 'simple-donation-system'); ?></li>
                                    <li><?php _e('Download and install the PRO version', 'simple-donation-system'); ?></li>
                                    <li><?php _e('All PRO features unlock automatically!', 'simple-donation-system'); ?></li>
                                </ol>
                            </div>
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 6px;">
                                <h4 style="margin-top: 0; color: #1d2327;"><?php _e('PRO Benefits', 'simple-donation-system'); ?></h4>
                                <ul style="margin: 0; padding-left: 18px; line-height: 1.8; color: #50575e;">
                                    <li><?php _e('Recurring donations (monthly, quarterly, annual)', 'simple-donation-system'); ?></li>
                                    <li><?php _e('SEPA Direct Debit, Redsys, Bizum', 'simple-donation-system'); ?></li>
                                    <li><?php _e('Tax deduction certificates', 'simple-donation-system'); ?></li>
                                    <li><?php _e('Custom page styles (colors, fonts)', 'simple-donation-system'); ?></li>
                                    <li><?php _e('Full subscription management', 'simple-donation-system'); ?></li>
                                    <li><?php _e('Priority email support', 'simple-donation-system'); ?></li>
                                </ul>
                            </div>
                        </div>
                        
                        <div style="background: linear-gradient(135deg, #764ba2 0%, #667eea 100%); padding: 20px; border-radius: 6px; text-align: center;">
                            <p style="color: #fff; margin: 0 0 15px 0; font-size: 15px;">
                                <?php _e('Unlock all PRO features and take your donation system to the next level.', 'simple-donation-system'); ?>
                            </p>
                            <a href="<?php echo esc_url($upgrade_url); ?>" class="button button-primary" style="background: #fff; color: #764ba2; border: none; font-size: 16px; padding: 10px 30px; height: auto;">
                                <?php _e('Upgrade to PRO Now', 'simple-donation-system'); ?> &rarr;
                            </a>
                        </div>
                        
                        <div style="margin-top: 20px; padding: 15px; background: #f0f6fc; border-radius: 4px;">
                            <p style="margin: 0; font-size: 13px; color: #50575e;">
                                <strong><?php _e('Secure Payment:', 'simple-donation-system'); ?></strong>
                                <?php _e('All transactions are processed securely through Freemius, a trusted platform used by thousands of WordPress plugins. Your payment information is never stored on this site.', 'simple-donation-system'); ?>
                            </p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Feature Comparison -->
                <div style="background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin-bottom: 30px;">
                    <h2 style="margin-top: 0; color: #1d2327;"><?php _e('Features Comparison', 'simple-donation-system'); ?></h2>
                    <table class="widefat" style="margin-top: 15px;">
                        <thead>
                            <tr>
                                <th style="width: 50%;"><?php _e('Feature', 'simple-donation-system'); ?></th>
                                <th style="text-align: center; width: 25%;"><?php _e('FREE', 'simple-donation-system'); ?></th>
                                <th style="text-align: center; width: 25%; background: <?php echo $is_pro ? '#e7f5e7' : '#f3f0ff'; ?>;"><?php _e('PRO', 'simple-donation-system'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong><?php _e('One-time Donations', 'simple-donation-system'); ?></strong></td>
                                <td style="text-align: center; color: #00a32a; font-size: 20px;">&#10003;</td>
                                <td style="text-align: center; color: #00a32a; font-size: 20px; background: <?php echo $is_pro ? '#e7f5e7' : '#f3f0ff'; ?>;">&#10003;</td>
                            </tr>
                            <tr>
                                <td><strong><?php _e('Stripe (Credit/Debit Cards)', 'simple-donation-system'); ?></strong></td>
                                <td style="text-align: center; color: #00a32a; font-size: 20px;">&#10003;</td>
                                <td style="text-align: center; color: #00a32a; font-size: 20px; background: <?php echo $is_pro ? '#e7f5e7' : '#f3f0ff'; ?>;">&#10003;</td>
                            </tr>
                            <tr>
                                <td><strong><?php _e('Bank Transfer (BACS)', 'simple-donation-system'); ?></strong></td>
                                <td style="text-align: center; color: #00a32a; font-size: 20px;">&#10003;</td>
                                <td style="text-align: center; color: #00a32a; font-size: 20px; background: <?php echo $is_pro ? '#e7f5e7' : '#f3f0ff'; ?>;">&#10003;</td>
                            </tr>
                            <tr>
                                <td><strong><?php _e('Email Notifications', 'simple-donation-system'); ?></strong></td>
                                <td style="text-align: center; color: #00a32a; font-size: 20px;">&#10003;</td>
                                <td style="text-align: center; color: #00a32a; font-size: 20px; background: <?php echo $is_pro ? '#e7f5e7' : '#f3f0ff'; ?>;">&#10003;</td>
                            </tr>
                            <tr>
                                <td><strong><?php _e('Donation Management', 'simple-donation-system'); ?></strong></td>
                                <td style="text-align: center; color: #00a32a; font-size: 20px;">&#10003;</td>
                                <td style="text-align: center; color: #00a32a; font-size: 20px; background: <?php echo $is_pro ? '#e7f5e7' : '#f3f0ff'; ?>;">&#10003;</td>
                            </tr>
                            <tr style="background: #fafafa;">
                                <td><strong><?php _e('Recurring Donations', 'simple-donation-system'); ?></strong><br>
                                    <small style="color: #646970;"><?php _e('Monthly, quarterly, biannual, annual', 'simple-donation-system'); ?></small></td>
                                <td style="text-align: center; color: #d63638; font-size: 20px;">&#10007;</td>
                                <td style="text-align: center; color: #00a32a; font-size: 20px; background: <?php echo $is_pro ? '#e7f5e7' : '#f3f0ff'; ?>;">&#10003;</td>
                            </tr>
                            <tr style="background: #fafafa;">
                                <td><strong><?php _e('SEPA Direct Debit', 'simple-donation-system'); ?></strong><br>
                                    <small style="color: #646970;"><?php _e('European bank accounts', 'simple-donation-system'); ?></small></td>
                                <td style="text-align: center; color: #d63638; font-size: 20px;">&#10007;</td>
                                <td style="text-align: center; color: #00a32a; font-size: 20px; background: <?php echo $is_pro ? '#e7f5e7' : '#f3f0ff'; ?>;">&#10003;</td>
                            </tr>
                            <tr style="background: #fafafa;">
                                <td><strong><?php _e('Redsys / Bizum', 'simple-donation-system'); ?></strong><br>
                                    <small style="color: #646970;"><?php _e('Spanish payment methods', 'simple-donation-system'); ?></small></td>
                                <td style="text-align: center; color: #d63638; font-size: 20px;">&#10007;</td>
                                <td style="text-align: center; color: #00a32a; font-size: 20px; background: <?php echo $is_pro ? '#e7f5e7' : '#f3f0ff'; ?>;">&#10003;</td>
                            </tr>
                            <tr style="background: #fafafa;">
                                <td><strong><?php _e('Tax Deduction Certificates', 'simple-donation-system'); ?></strong><br>
                                    <small style="color: #646970;"><?php _e('Collect donor address for tax receipts', 'simple-donation-system'); ?></small></td>
                                <td style="text-align: center; color: #d63638; font-size: 20px;">&#10007;</td>
                                <td style="text-align: center; color: #00a32a; font-size: 20px; background: <?php echo $is_pro ? '#e7f5e7' : '#f3f0ff'; ?>;">&#10003;</td>
                            </tr>
                            <tr style="background: #fafafa;">
                                <td><strong><?php _e('Subscription Management', 'simple-donation-system'); ?></strong><br>
                                    <small style="color: #646970;"><?php _e('Admin panel for recurring subscriptions', 'simple-donation-system'); ?></small></td>
                                <td style="text-align: center; color: #d63638; font-size: 20px;">&#10007;</td>
                                <td style="text-align: center; color: #00a32a; font-size: 20px; background: <?php echo $is_pro ? '#e7f5e7' : '#f3f0ff'; ?>;">&#10003;</td>
                            </tr>
                            <tr style="background: #fafafa;">
                                <td><strong><?php _e('Multiple Countries Support', 'simple-donation-system'); ?></strong><br>
                                    <small style="color: #646970;"><?php _e('Configure for different countries', 'simple-donation-system'); ?></small></td>
                                <td style="text-align: center; color: #d63638; font-size: 20px;">&#10007;</td>
                                <td style="text-align: center; color: #00a32a; font-size: 20px; background: <?php echo $is_pro ? '#e7f5e7' : '#f3f0ff'; ?>;">&#10003;</td>
                            </tr>
                            <tr style="background: #fafafa;">
                                <td><strong><?php _e('Custom Page Styles', 'simple-donation-system'); ?></strong><br>
                                    <small style="color: #646970;"><?php _e('Customize colors, fonts, and button styles', 'simple-donation-system'); ?></small></td>
                                <td style="text-align: center; color: #d63638; font-size: 20px;">&#10007;</td>
                                <td style="text-align: center; color: #00a32a; font-size: 20px; background: <?php echo $is_pro ? '#e7f5e7' : '#f3f0ff'; ?>;">&#10003;</td>
                            </tr>
                        </tbody>
                    </table>
                    
                    <?php if (!$is_pro) : ?>
                    <div style="text-align: center; margin-top: 20px;">
                        <a href="<?php echo esc_url($upgrade_url); ?>" class="button button-primary" style="font-size: 14px;">
                            <?php _e('Get PRO Version', 'simple-donation-system'); ?> &rarr;
                        </a>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Configuration Guide -->
                <div style="background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin-bottom: 30px;">
                    <h2 style="margin-top: 0; color: #1d2327; display: flex; align-items: center; gap: 10px;">
                        <span style="background: #2271b1; color: #fff; width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 16px;">1</span>
                        <?php _e('Initial Configuration', 'simple-donation-system'); ?>
                    </h2>
                    <p><?php _e('Go to <strong>Donations &rarr; Settings</strong> and configure the following:', 'simple-donation-system'); ?></p>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 20px;">
                        <div style="background: #f8f9fa; padding: 20px; border-radius: 6px;">
                            <h4 style="margin-top: 0; color: #2271b1;"><?php _e('General Settings', 'simple-donation-system'); ?></h4>
                            <ul style="margin: 0; padding-left: 18px; line-height: 1.8;">
                                <li><?php _e('Operating country', 'simple-donation-system'); ?> 
                                    <?php if (!$is_pro) : ?><small style="color: #764ba2;">(<?php _e('Spain only in FREE', 'simple-donation-system'); ?>)</small><?php endif; ?>
                                </li>
                                <li><?php _e('Currency configuration', 'simple-donation-system'); ?></li>
                                <li><?php _e('Organization details', 'simple-donation-system'); ?></li>
                            </ul>
                        </div>
                        <div style="background: #f8f9fa; padding: 20px; border-radius: 6px;">
                            <h4 style="margin-top: 0; color: #2271b1;"><?php _e('Content Settings', 'simple-donation-system'); ?></h4>
                            <ul style="margin: 0; padding-left: 18px; line-height: 1.8;">
                                <li><?php _e('Hero image for donation page', 'simple-donation-system'); ?></li>
                                <li><?php _e('Introduction text', 'simple-donation-system'); ?></li>
                                <li><?php _e('Privacy policy link', 'simple-donation-system'); ?></li>
                            </ul>
                        </div>
                        <div style="background: #f8f9fa; padding: 20px; border-radius: 6px;">
                            <h4 style="margin-top: 0; color: #2271b1;"><?php _e('Donation Amounts', 'simple-donation-system'); ?></h4>
                            <ul style="margin: 0; padding-left: 18px; line-height: 1.8;">
                                <li><?php _e('Predefined amounts (e.g., 10, 20, 50)', 'simple-donation-system'); ?></li>
                                <li><?php _e('Enable/disable custom amounts', 'simple-donation-system'); ?></li>
                                <li><?php _e('Minimum donation amount', 'simple-donation-system'); ?></li>
                            </ul>
                        </div>
                        <div style="background: #f8f9fa; padding: 20px; border-radius: 6px;">
                            <h4 style="margin-top: 0; color: #2271b1;"><?php _e('Bank Account', 'simple-donation-system'); ?></h4>
                            <ul style="margin: 0; padding-left: 18px; line-height: 1.8;">
                                <li><?php _e('Account holder name', 'simple-donation-system'); ?></li>
                                <li><?php _e('IBAN / Account number', 'simple-donation-system'); ?></li>
                                <li><?php _e('BIC/SWIFT code', 'simple-donation-system'); ?></li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Payment Methods -->
                <div style="background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin-bottom: 30px;">
                    <h2 style="margin-top: 0; color: #1d2327; display: flex; align-items: center; gap: 10px;">
                        <span style="background: #2271b1; color: #fff; width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 16px;">2</span>
                        <?php _e('Configure Payment Methods', 'simple-donation-system'); ?>
                    </h2>

                    <h3 style="margin-top: 25px; color: #2271b1; display: flex; align-items: center; gap: 10px;">
                        <?php _e('Stripe (Credit/Debit Card)', 'simple-donation-system'); ?>
                        <span style="background: #00a32a; color: #fff; padding: 2px 8px; border-radius: 3px; font-size: 11px;"><?php _e('FREE & PRO', 'simple-donation-system'); ?></span>
                    </h3>
                    <ol style="margin-left: 20px; line-height: 1.8;">
                        <li><?php _e('Install <strong>WooCommerce Stripe Gateway</strong> from <strong>Plugins &rarr; Add New</strong>', 'simple-donation-system'); ?></li>
                        <li><?php _e('Go to <strong>WooCommerce &rarr; Settings &rarr; Payments &rarr; Stripe</strong>', 'simple-donation-system'); ?></li>
                        <li><?php _e('Enable the gateway and add your API keys', 'simple-donation-system'); ?></li>
                    </ol>

                    <h3 style="margin-top: 30px; color: #2271b1; display: flex; align-items: center; gap: 10px;">
                        <?php _e('Bank Transfer (BACS)', 'simple-donation-system'); ?>
                        <span style="background: #00a32a; color: #fff; padding: 2px 8px; border-radius: 3px; font-size: 11px;"><?php _e('FREE & PRO', 'simple-donation-system'); ?></span>
                    </h3>
                    <ol style="margin-left: 20px; line-height: 1.8;">
                        <li><?php _e('Go to <strong>WooCommerce &rarr; Settings &rarr; Payments &rarr; Direct bank transfer</strong>', 'simple-donation-system'); ?></li>
                        <li><?php _e('Enable the method and add your bank details', 'simple-donation-system'); ?></li>
                        <li><?php _e('Or configure in <strong>Donations &rarr; Settings &rarr; Bank Account</strong>', 'simple-donation-system'); ?></li>
                    </ol>

                    <?php if ($is_pro) : ?>
                    <h3 style="margin-top: 30px; color: #764ba2; display: flex; align-items: center; gap: 10px;">
                        <?php _e('SEPA / Redsys / Bizum', 'simple-donation-system'); ?>
                        <span style="background: #764ba2; color: #fff; padding: 2px 8px; border-radius: 3px; font-size: 11px;"><?php _e('PRO', 'simple-donation-system'); ?></span>
                    </h3>
                    <p><?php _e('Configure these additional payment methods in <strong>Donations &rarr; Settings &rarr; Recurring Payments</strong>.', 'simple-donation-system'); ?></p>
                    <?php else : ?>
                    <div style="background: #f3f0ff; border-left: 4px solid #764ba2; padding: 15px; margin: 20px 0; border-radius: 4px;">
                        <strong><?php _e('PRO Payment Methods:', 'simple-donation-system'); ?></strong>
                        <?php _e('SEPA Direct Debit, Redsys, and Bizum are available in the PRO version.', 'simple-donation-system'); ?>
                        <a href="<?php echo esc_url($upgrade_url); ?>" style="margin-left: 10px;"><?php _e('Upgrade Now', 'simple-donation-system'); ?> &rarr;</a>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Donation Page -->
                <div style="background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin-bottom: 30px;">
                    <h2 style="margin-top: 0; color: #1d2327; display: flex; align-items: center; gap: 10px;">
                        <span style="background: #2271b1; color: #fff; width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 16px;">3</span>
                        <?php _e('Donation Page', 'simple-donation-system'); ?>
                    </h2>
                    <p><?php _e('The donation page was created automatically when you activated the plugin:', 'simple-donation-system'); ?></p>
                    <?php
                    $donation_page_id = get_option('simple_donation_page_id', 0);
                    $donation_page = $donation_page_id ? get_post($donation_page_id) : null;
                    
                    if ($donation_page && $donation_page->post_status === 'publish') {
                        $donation_url = get_permalink($donation_page_id);
                        $page_exists = true;
                    } else {
                        $donation_page = get_page_by_path('donation');
                        if ($donation_page && $donation_page->post_status === 'publish') {
                            $donation_page_id = $donation_page->ID;
                            update_option('simple_donation_page_id', $donation_page_id);
                            $donation_url = get_permalink($donation_page_id);
                            $page_exists = true;
                        } else {
                            $donation_url = home_url('/donation/');
                            $page_exists = false;
                        }
                    }
                    ?>
                    <?php if ($page_exists) : ?>
                    <p style="background: #f0f0f1; padding: 12px 16px; border-radius: 4px; font-family: monospace; margin: 15px 0; display: flex; align-items: center; justify-content: space-between;">
                        <a href="<?php echo esc_url($donation_url); ?>" target="_blank" style="text-decoration: none; color: #2271b1;"><?php echo esc_html($donation_url); ?></a>
                        <a href="<?php echo esc_url($donation_url); ?>" target="_blank" class="button button-small"><?php _e('View Page', 'simple-donation-system'); ?> &rarr;</a>
                    </p>
                    <?php else : ?>
                    <div style="background: #fff3cd; border-left: 4px solid #ffb900; padding: 15px; margin: 15px 0; border-radius: 4px;">
                        <p style="margin: 0;"><strong><?php _e('Page not found.', 'simple-donation-system'); ?></strong> <?php _e('Go to <strong>Donations &rarr; Settings</strong> to recreate it.', 'simple-donation-system'); ?></p>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Managing Donations -->
                <div style="background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin-bottom: 30px;">
                    <h2 style="margin-top: 0; color: #1d2327; display: flex; align-items: center; gap: 10px;">
                        <span style="background: #2271b1; color: #fff; width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 16px;">4</span>
                        <?php _e('Managing Donations', 'simple-donation-system'); ?>
                    </h2>
                    <ul style="list-style: disc; margin-left: 20px; line-height: 2;">
                        <li><strong><?php _e('Donations &rarr; All Donations:', 'simple-donation-system'); ?></strong> <?php _e('View, filter, and search all received donations', 'simple-donation-system'); ?></li>
                        <?php if ($is_pro) : ?>
                        <li><strong><?php _e('Donations &rarr; Subscriptions:', 'simple-donation-system'); ?></strong> <?php _e('Manage recurring subscriptions, view payment history, cancel/pause subscriptions', 'simple-donation-system'); ?></li>
                        <?php else : ?>
                        <li style="color: #646970;"><strong><?php _e('Donations &rarr; Subscriptions:', 'simple-donation-system'); ?></strong> <?php _e('Available in PRO version', 'simple-donation-system'); ?></li>
                        <?php endif; ?>
                    </ul>
                </div>

                <!-- Launch Checklist -->
                <div style="background: #f0f6fc; border: 2px solid #2271b1; border-radius: 8px; padding: 25px;">
                    <h3 style="margin-top: 0; color: #1d2327;"><?php _e('Launch Checklist', 'simple-donation-system'); ?></h3>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                        <label style="display: flex; align-items: center; gap: 8px; padding: 8px; background: #fff; border-radius: 4px; cursor: pointer;">
                            <input type="checkbox" style="width: 18px; height: 18px;">
                            <?php _e('Plugin installed and activated', 'simple-donation-system'); ?>
                        </label>
                        <label style="display: flex; align-items: center; gap: 8px; padding: 8px; background: #fff; border-radius: 4px; cursor: pointer;">
                            <input type="checkbox" style="width: 18px; height: 18px;">
                            <?php _e('Settings configured', 'simple-donation-system'); ?>
                        </label>
                        <label style="display: flex; align-items: center; gap: 8px; padding: 8px; background: #fff; border-radius: 4px; cursor: pointer;">
                            <input type="checkbox" style="width: 18px; height: 18px;">
                            <?php _e('At least one payment method active', 'simple-donation-system'); ?>
                        </label>
                        <label style="display: flex; align-items: center; gap: 8px; padding: 8px; background: #fff; border-radius: 4px; cursor: pointer;">
                            <input type="checkbox" style="width: 18px; height: 18px;">
                            <?php _e('Donation page accessible', 'simple-donation-system'); ?>
                        </label>
                        <label style="display: flex; align-items: center; gap: 8px; padding: 8px; background: #fff; border-radius: 4px; cursor: pointer;">
                            <input type="checkbox" style="width: 18px; height: 18px;">
                            <?php _e('Test donation completed', 'simple-donation-system'); ?>
                        </label>
                        <label style="display: flex; align-items: center; gap: 8px; padding: 8px; background: #fff; border-radius: 4px; cursor: pointer;">
                            <input type="checkbox" style="width: 18px; height: 18px;">
                            <?php _e('Confirmation email received', 'simple-donation-system'); ?>
                        </label>
                    </div>
                </div>

                <!-- Support Section -->
                <div style="background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin-top: 30px; text-align: center;">
                    <h3 style="margin-top: 0; color: #1d2327;"><?php _e('Need Help?', 'simple-donation-system'); ?></h3>
                    <p style="color: #646970; margin-bottom: 20px;">
                        <?php _e('If you have questions or need assistance, we are here to help.', 'simple-donation-system'); ?>
                    </p>
                    <div style="display: flex; gap: 15px; justify-content: center; flex-wrap: wrap;">
                        <?php if ($fs) : ?>
                        <a href="<?php echo esc_url($fs->contact_url()); ?>" class="button button-secondary">
                            <?php _e('Contact Support', 'simple-donation-system'); ?>
                        </a>
                        <?php endif; ?>
                        <a href="https://wordpress.org/support/plugin/simple-donation-system/" target="_blank" class="button button-secondary">
                            <?php _e('Support Forum', 'simple-donation-system'); ?>
                        </a>
                        <?php if (!$is_pro) : ?>
                        <a href="<?php echo esc_url($upgrade_url); ?>" class="button button-primary">
                            <?php _e('Upgrade to PRO', 'simple-donation-system'); ?>
                        </a>
                        <?php endif; ?>
                    </div>
                </div>

            </div>
        </div>
        <?php
    }
}

