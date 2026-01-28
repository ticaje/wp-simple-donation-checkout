<?php
/**
 * Subscription Admin Class
 * Handles admin interface for managing subscriptions
 *
 * @package Simple_Donation_System
 * @since 2.1.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class Subscription_Admin {
    
    /**
     * @var Subscription_Manager
     */
    private $manager;
    
    /**
     * @var Simple_Donation_Registry
     */
    private $donation_registry;
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->manager = new Subscription_Manager();
        $this->donation_registry = new Simple_Donation_Registry();
        
        // Add admin menu
        add_action('admin_menu', array($this, 'add_admin_menu'));
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        // FREE version: Subscriptions is a PRO feature
        $is_free_version = !simple_donation_is_pro();
        
        if (!$is_free_version) {
            add_submenu_page(
                'simple-donations',
                __('Subscriptions', 'simple-donation-system'),
                __('Subscriptions', 'simple-donation-system'),
                'manage_options',
                'simple-donations-subscriptions',
                array($this, 'render_subscriptions_page')
            );
        }
    }
    
    /**
     * Render subscriptions page
     */
    public function render_subscriptions_page() {
        // Handle actions
        if (isset($_GET['action']) && isset($_GET['subscription_id'])) {
            $this->handle_subscription_action();
            return;
        }
        
        // Get current page
        $paged = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
        $per_page = 20;
        $offset = ($paged - 1) * $per_page;
        
        // Get filter
        $status_filter = isset($_GET['status']) ? sanitize_text_field($_GET['status']) : '';
        $type_filter = isset($_GET['type']) ? sanitize_text_field($_GET['type']) : '';
        
        // Get subscriptions
        $args = array(
            'limit' => $per_page,
            'offset' => $offset
        );
        
        if ($status_filter) {
            $args['status'] = $status_filter;
        }
        
        if ($type_filter) {
            $args['type'] = $type_filter;
        }
        
        $subscriptions = $this->manager->get_subscriptions($args);
        $total_subscriptions = $this->manager->get_subscriptions_count($args);
        $total_pages = ceil($total_subscriptions / $per_page);
        
        // Render view
        ?>
        <div class="wrap">
            <h1 class="wp-heading-inline"><?php _e('Subscriptions', 'simple-donation-system'); ?></h1>
            <hr class="wp-header-end">
            
            <!-- Status Filter -->
            <ul class="subsubsub">
                <li class="all">
                    <a href="<?php echo esc_url(admin_url('admin.php?page=simple-donations-subscriptions')); ?>" <?php echo empty($status_filter) && empty($type_filter) ? 'class="current"' : ''; ?>>
                        <?php _e('All', 'simple-donation-system'); ?>
                        <span class="count">(<?php echo $this->manager->get_subscriptions_count(); ?>)</span>
                    </a> |
                </li>
                <li class="active">
                    <a href="<?php echo esc_url(admin_url('admin.php?page=simple-donations-subscriptions&status=active')); ?>" <?php echo $status_filter === 'active' ? 'class="current"' : ''; ?>>
                        <?php _e('Active', 'simple-donation-system'); ?>
                        <span class="count">(<?php echo $this->manager->get_subscriptions_count(array('status' => 'active')); ?>)</span>
                    </a> |
                </li>
                <li class="cancelled">
                    <a href="<?php echo esc_url(admin_url('admin.php?page=simple-donations-subscriptions&status=cancelled')); ?>" <?php echo $status_filter === 'cancelled' ? 'class="current"' : ''; ?>>
                        <?php _e('Cancelled', 'simple-donation-system'); ?>
                        <span class="count">(<?php echo $this->manager->get_subscriptions_count(array('status' => 'cancelled')); ?>)</span>
                    </a> |
                </li>
                <li class="sepa">
                    <a href="<?php echo esc_url(admin_url('admin.php?page=simple-donations-subscriptions&type=sepa-manual')); ?>" <?php echo $type_filter === 'sepa-manual' ? 'class="current"' : ''; ?>>
                        <?php _e('SEPA Manual', 'simple-donation-system'); ?>
                        <span class="count">(<?php echo $this->manager->get_subscriptions_count(array('type' => 'sepa-manual')); ?>)</span>
                    </a> |
                </li>
                <li class="stripe">
                    <a href="<?php echo esc_url(admin_url('admin.php?page=simple-donations-subscriptions&type=stripe')); ?>" <?php echo $type_filter === 'stripe' ? 'class="current"' : ''; ?>>
                        <?php _e('Stripe', 'simple-donation-system'); ?>
                        <span class="count">(<?php echo $this->manager->get_subscriptions_count(array('type' => 'stripe')); ?>)</span>
                    </a>
                </li>
            </ul>
            
            <!-- Subscriptions Table -->
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th scope="col" class="manage-column column-id"><?php _e('ID', 'simple-donation-system'); ?></th>
                        <th scope="col" class="manage-column column-donor"><?php _e('Donor', 'simple-donation-system'); ?></th>
                        <th scope="col" class="manage-column column-email"><?php _e('Email', 'simple-donation-system'); ?></th>
                        <th scope="col" class="manage-column column-amount"><?php _e('Amount/Charge', 'simple-donation-system'); ?></th>
                        <th scope="col" class="manage-column column-total"><?php _e('Total Received', 'simple-donation-system'); ?></th>
                        <th scope="col" class="manage-column column-frequency"><?php _e('Frequency', 'simple-donation-system'); ?></th>
                        <th scope="col" class="manage-column column-type"><?php _e('Type', 'simple-donation-system'); ?></th>
                        <th scope="col" class="manage-column column-status"><?php _e('Status', 'simple-donation-system'); ?></th>
                        <th scope="col" class="manage-column column-next-payment"><?php _e('Next Payment', 'simple-donation-system'); ?></th>
                        <th scope="col" class="manage-column column-actions"><?php _e('Actions', 'simple-donation-system'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($subscriptions)): ?>
                        <?php foreach ($subscriptions as $subscription): ?>
                            <tr>
                                <td><?php echo esc_html($subscription->id); ?></td>
                                <td><?php echo esc_html($subscription->donor_name . ' ' . $subscription->donor_surname); ?></td>
                                <td><?php echo esc_html($subscription->donor_email); ?></td>
                                <td><?php echo wc_price($subscription->amount); ?></td>
                                <td><?php echo wc_price($this->get_subscription_total_received($subscription->id)); ?></td>
                                <td><?php echo esc_html($this->get_frequency_label($subscription->frequency)); ?></td>
                                <td><?php echo esc_html($this->get_type_label($subscription->subscription_type)); ?></td>
                                <td>
                                    <span class="subscription-status status-<?php echo esc_attr($subscription->status); ?>">
                                        <?php echo esc_html(ucfirst($subscription->status)); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php 
                                    if ($subscription->next_payment_date && $subscription->status === 'active') {
                                        echo esc_html(date_i18n(get_option('date_format'), strtotime($subscription->next_payment_date))); 
                                    } else {
                                        echo '—';
                                    }
                                    ?>
                                </td>
                                <td>
                                    <a href="<?php echo esc_url(admin_url('admin.php?page=simple-donations-subscriptions&action=view&subscription_id=' . $subscription->id)); ?>" class="button button-small">
                                        <?php _e('View', 'simple-donation-system'); ?>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="10" style="text-align: center; padding: 20px;">
                                <?php _e('No subscriptions found.', 'simple-donation-system'); ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="tablenav bottom">
                    <div class="tablenav-pages">
                        <span class="displaying-num"><?php echo sprintf(_n('%s item', '%s items', $total_subscriptions, 'simple-donation-system'), number_format_i18n($total_subscriptions)); ?></span>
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
            .subscription-status {
                display: inline-block;
                padding: 4px 12px;
                border-radius: 3px;
                font-size: 12px;
                font-weight: 600;
            }
            .status-active {
                background: #c8e6c9;
                color: #2e7d32;
            }
            .status-cancelled {
                background: #ffcdd2;
                color: #c62828;
            }
            .status-past_due {
                background: #ffecb3;
                color: #f57c00;
            }
            .status-paused {
                background: #e0e0e0;
                color: #616161;
            }
        </style>
        <?php
    }
    
    /**
     * Handle subscription action (view, cancel)
     */
    private function handle_subscription_action() {
        $action = sanitize_text_field($_GET['action']);
        $subscription_id = intval($_GET['subscription_id']);
        
        if ($action === 'view') {
            $this->render_subscription_details($subscription_id);
        } elseif ($action === 'cancel' && check_admin_referer('cancel_subscription_' . $subscription_id)) {
            $this->cancel_subscription($subscription_id);
        } elseif ($action === 'record_payment' && check_admin_referer('record_payment_' . $subscription_id)) {
            $this->record_manual_payment($subscription_id);
        }
    }
    
    /**
     * Render subscription details
     */
    private function render_subscription_details($subscription_id) {
        $subscription = $this->manager->get_subscription($subscription_id);
        
        if (!$subscription) {
            wp_die(__('Subscription not found.', 'simple-donation-system'));
        }
        
        // Get donations for this subscription
        $donations = $this->manager->get_subscription_donations($subscription_id);
        
        ?>
        <div class="wrap">
            <h1><?php echo sprintf(__('Subscription #%d', 'simple-donation-system'), $subscription->id); ?></h1>
            <a href="<?php echo esc_url(admin_url('admin.php?page=simple-donations-subscriptions')); ?>" class="page-title-action">
                <?php _e('← Back to Subscriptions', 'simple-donation-system'); ?>
            </a>
            <hr class="wp-header-end">
            
            <div style="background: #fff; padding: 20px; margin-top: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                <h2><?php _e('Subscription Information', 'simple-donation-system'); ?></h2>
                
                <table class="form-table">
                    <tr>
                        <th><?php _e('Subscription ID:', 'simple-donation-system'); ?></th>
                        <td><?php echo esc_html($subscription->id); ?></td>
                    </tr>
                    <tr>
                        <th><?php _e('UUID:', 'simple-donation-system'); ?></th>
                        <td><code><?php echo esc_html($subscription->subscription_uuid); ?></code></td>
                    </tr>
                    <tr>
                        <th><?php _e('Type:', 'simple-donation-system'); ?></th>
                        <td><?php echo esc_html($this->get_type_label($subscription->subscription_type)); ?></td>
                    </tr>
                    <tr>
                        <th><?php _e('Status:', 'simple-donation-system'); ?></th>
                        <td>
                            <span class="subscription-status status-<?php echo esc_attr($subscription->status); ?>">
                                <?php echo esc_html(ucfirst($subscription->status)); ?>
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <th><?php _e('Amount:', 'simple-donation-system'); ?></th>
                        <td><strong><?php echo wc_price($subscription->amount); ?></strong></td>
                    </tr>
                    <tr>
                        <th><?php _e('Frequency:', 'simple-donation-system'); ?></th>
                        <td><?php echo esc_html($this->get_frequency_label($subscription->frequency)); ?></td>
                    </tr>
                    <tr>
                        <th><?php _e('Start Date:', 'simple-donation-system'); ?></th>
                        <td><?php echo esc_html(date_i18n(get_option('date_format'), strtotime($subscription->start_date))); ?></td>
                    </tr>
                    <?php if ($subscription->next_payment_date): ?>
                    <tr>
                        <th><?php _e('Next Payment:', 'simple-donation-system'); ?></th>
                        <td><?php echo esc_html(date_i18n(get_option('date_format'), strtotime($subscription->next_payment_date))); ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($subscription->cancelled_at): ?>
                    <tr>
                        <th><?php _e('Cancelled:', 'simple-donation-system'); ?></th>
                        <td><?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($subscription->cancelled_at))); ?></td>
                    </tr>
                    <?php endif; ?>
                </table>
                
                <h2><?php _e('Donor Information', 'simple-donation-system'); ?></h2>
                
                <table class="form-table">
                    <tr>
                        <th><?php _e('Name:', 'simple-donation-system'); ?></th>
                        <td><?php echo esc_html($subscription->donor_name . ' ' . $subscription->donor_surname); ?></td>
                    </tr>
                    <tr>
                        <th><?php _e('Email:', 'simple-donation-system'); ?></th>
                        <td><a href="mailto:<?php echo esc_attr($subscription->donor_email); ?>"><?php echo esc_html($subscription->donor_email); ?></a></td>
                    </tr>
                    <?php if ($subscription->donor_nif): ?>
                    <tr>
                        <th><?php _e('NIF/Tax ID:', 'simple-donation-system'); ?></th>
                        <td><?php echo esc_html($subscription->donor_nif); ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($subscription->donor_phone): ?>
                    <tr>
                        <th><?php _e('Phone:', 'simple-donation-system'); ?></th>
                        <td><?php echo esc_html($subscription->donor_phone); ?></td>
                    </tr>
                    <?php endif; ?>
                </table>
                
                <?php if ($subscription->subscription_type === 'sepa-manual'): ?>
                    <h2><?php _e('SEPA Direct Debit Information', 'simple-donation-system'); ?></h2>
                    
                    <table class="form-table">
                        <tr>
                            <th><?php _e('IBAN:', 'simple-donation-system'); ?></th>
                            <td><code><?php echo esc_html($subscription->sepa_iban); ?></code></td>
                        </tr>
                        <tr>
                            <th><?php _e('Account Holder:', 'simple-donation-system'); ?></th>
                            <td><?php echo esc_html($subscription->sepa_account_holder); ?></td>
                        </tr>
                        <?php if ($subscription->sepa_bic): ?>
                        <tr>
                            <th><?php _e('BIC/SWIFT:', 'simple-donation-system'); ?></th>
                            <td><?php echo esc_html($subscription->sepa_bic); ?></td>
                        </tr>
                        <?php endif; ?>
                    </table>
                <?php elseif ($subscription->subscription_type === 'stripe'): ?>
                    <h2><?php _e('Stripe Information', 'simple-donation-system'); ?></h2>
                    
                    <table class="form-table">
                        <?php if ($subscription->stripe_subscription_id): ?>
                        <tr>
                            <th><?php _e('Stripe Subscription ID:', 'simple-donation-system'); ?></th>
                            <td><code><?php echo esc_html($subscription->stripe_subscription_id); ?></code></td>
                        </tr>
                        <?php endif; ?>
                        <?php if ($subscription->stripe_customer_id): ?>
                        <tr>
                            <th><?php _e('Stripe Customer ID:', 'simple-donation-system'); ?></th>
                            <td><code><?php echo esc_html($subscription->stripe_customer_id); ?></code></td>
                        </tr>
                        <?php endif; ?>
                    </table>
                <?php endif; ?>
                
                <h2><?php _e('Payment History', 'simple-donation-system'); ?></h2>
                <p>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=simple-donations&subscription_id=' . $subscription->id)); ?>" class="button button-secondary">
                        📋 <?php _e('View All Donations', 'simple-donation-system'); ?>
                    </a>
                </p>
                
                <?php if (!empty($donations)): ?>
                    <table class="wp-list-table widefat fixed striped">
                        <thead>
                            <tr>
                                <th><?php _e('Donation ID', 'simple-donation-system'); ?></th>
                                <th><?php _e('Date', 'simple-donation-system'); ?></th>
                                <th><?php _e('Amount', 'simple-donation-system'); ?></th>
                                <th><?php _e('Status', 'simple-donation-system'); ?></th>
                                <th><?php _e('Actions', 'simple-donation-system'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $total_received = 0;
                            foreach ($donations as $donation): 
                                if ($donation->payment_status === 'completed') {
                                    $total_received += $donation->amount;
                                }
                            ?>
                                <tr>
                                    <td>#<?php echo esc_html($donation->id); ?></td>
                                    <td><?php echo esc_html(date_i18n(get_option('date_format'), strtotime($donation->created_at))); ?></td>
                                    <td><?php echo wc_price($donation->amount); ?></td>
                                    <td>
                                        <span class="donation-status status-<?php echo esc_attr($donation->payment_status); ?>">
                                            <?php echo esc_html(ucfirst($donation->payment_status)); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="<?php echo esc_url(admin_url('admin.php?page=simple-donations&action=view&donation_id=' . $donation->id)); ?>" class="button button-small">
                                            <?php _e('View', 'simple-donation-system'); ?>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="2"><strong><?php _e('Total Received:', 'simple-donation-system'); ?></strong></th>
                                <th colspan="3"><strong><?php echo wc_price($total_received); ?></strong></th>
                            </tr>
                        </tfoot>
                    </table>
                <?php else: ?>
                    <p><?php _e('No payments recorded yet.', 'simple-donation-system'); ?></p>
                <?php endif; ?>
                
                <div style="margin-top: 20px;">
                    <?php if ($subscription->subscription_type === 'sepa-manual' && $subscription->status === 'active'): ?>
                        <a href="<?php echo wp_nonce_url(admin_url('admin.php?page=simple-donations-subscriptions&action=record_payment&subscription_id=' . $subscription->id), 'record_payment_' . $subscription->id); ?>" 
                           class="button button-primary">
                            <?php _e('Record Manual Payment', 'simple-donation-system'); ?>
                        </a>
                    <?php endif; ?>
                    
                    <?php if ($subscription->status === 'active'): ?>
                        <a href="<?php echo wp_nonce_url(admin_url('admin.php?page=simple-donations-subscriptions&action=cancel&subscription_id=' . $subscription->id), 'cancel_subscription_' . $subscription->id); ?>" 
                           class="button button-secondary"
                           onclick="return confirm('<?php esc_attr_e('Are you sure you want to cancel this subscription?', 'simple-donation-system'); ?>');">
                            <?php _e('Cancel Subscription', 'simple-donation-system'); ?>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
    }
    
    /**
     * Cancel subscription
     */
    private function cancel_subscription($subscription_id) {
        $this->manager->cancel_subscription($subscription_id);
        
        wp_redirect(admin_url('admin.php?page=simple-donations-subscriptions&message=cancelled'));
        exit;
    }
    
    /**
     * Record manual payment for SEPA subscription
     */
    private function record_manual_payment($subscription_id) {
        $subscription = $this->manager->get_subscription($subscription_id);
        
        if (!$subscription || $subscription->subscription_type !== 'sepa-manual') {
            wp_die(__('Invalid subscription.', 'simple-donation-system'));
        }
        
        // Check if there's an initial pending donation
        if ($subscription->initial_donation_id) {
            $initial_donation = $this->donation_registry->get_donation($subscription->initial_donation_id);
            
            // If the initial donation exists and is still pending, update it to completed
            if ($initial_donation && $initial_donation->payment_status === 'pending') {
                $this->donation_registry->update_donation($subscription->initial_donation_id, array(
                    'payment_status' => 'completed'
                ));
                
                // Update the associated WooCommerce order status
                if ($initial_donation->order_id) {
                    $order = wc_get_order($initial_donation->order_id);
                    if ($order) {
                        $order->update_status('completed', __('SEPA mandate signed and payment confirmed', 'simple-donation-system'));
                        $order->save();
                    }
                }
                
                $donation_id = $subscription->initial_donation_id;
            } else {
                // Initial donation already completed, create a new one for this recurring payment
                $donation_id = $this->create_recurring_donation($subscription, $subscription_id);
            }
        } else {
            // No initial donation found, create a new one
            $donation_id = $this->create_recurring_donation($subscription, $subscription_id);
        }
        
        if ($donation_id) {
            // Update subscription's next payment date and last payment date
            $next_payment_date = $this->manager->calculate_next_payment_date(
                current_time('Y-m-d'),
                $subscription->frequency
            );
            
            $this->manager->update_subscription($subscription_id, array(
                'last_payment_date' => current_time('Y-m-d'),
                'next_payment_date' => $next_payment_date
            ));
            
            // Send payment confirmation email EVERY time a payment is recorded
            $this->send_payment_confirmation_email($subscription, $next_payment_date);
            
            wp_redirect(admin_url('admin.php?page=simple-donations-subscriptions&action=view&subscription_id=' . $subscription_id . '&message=payment_recorded'));
        } else {
            wp_redirect(admin_url('admin.php?page=simple-donations-subscriptions&action=view&subscription_id=' . $subscription_id . '&message=payment_error'));
        }
        exit;
    }
    
    /**
     * Create a recurring donation for a subscription
     */
    private function create_recurring_donation($subscription, $subscription_id) {
        $donation_data = array(
            'donor_name' => $subscription->donor_name,
            'donor_surname' => $subscription->donor_surname,
            'donor_email' => $subscription->donor_email,
            'donor_phone' => $subscription->donor_phone,
            'donor_nif' => $subscription->donor_nif,
            'amount' => $subscription->amount,
            'frequency' => $subscription->frequency,
            'payment_method' => 'sepa-manual',
            'payment_status' => 'completed',
            'subscription_id' => $subscription_id,
            'donor_iban' => $subscription->sepa_iban,
            'donor_account_holder' => $subscription->sepa_account_holder
        );
        
        return $this->donation_registry->insert_donation($donation_data);
    }
    
    /**
     * Send payment confirmation email for recurring payment
     */
    private function send_payment_confirmation_email($subscription, $next_payment_date) {
        $payment_data = array(
            'name' => $subscription->donor_name . ' ' . $subscription->donor_surname,
            'email' => $subscription->donor_email,
            'amount' => $subscription->amount,
            'frequency' => $subscription->frequency,
            'donor_iban' => $subscription->sepa_iban,
            'subscription_id' => $subscription->id,
            'next_charge_date' => $next_payment_date
        );

        // Send recurring payment email using new email system
        DonationEmailManager::send('recurring_payment', 'sepa-manual', $payment_data);
    }
    
    /**
     * Get total received for a subscription (sum of completed donations)
     *
     * @param int $subscription_id
     * @return float
     */
    private function get_subscription_total_received($subscription_id) {
        $donations = $this->manager->get_subscription_donations($subscription_id);
        $total = 0;

        foreach ($donations as $donation) {
            if ($donation->payment_status === 'completed') {
                $total += floatval($donation->amount);
            }
        }

        return $total;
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
     * Get subscription type label
     */
    private function get_type_label($type) {
        $labels = array(
            'sepa-manual' => __('Domiciliación Bancaria (SEPA)', 'simple-donation-system'),
            'stripe' => __('Stripe (Automatic)', 'simple-donation-system')
        );
        
        return isset($labels[$type]) ? $labels[$type] : $type;
    }
}

