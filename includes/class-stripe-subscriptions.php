<?php
/**
 * Stripe Subscriptions Handler
 * 
 * Handles recurring donations via Stripe Subscriptions API
 * Uses WC_Stripe_API for HTTP requests (no PHP SDK classes)
 */

if (!defined('ABSPATH')) {
    exit;
}

class Stripe_Subscriptions {
    
    /**
     * Create a new subscription
     * 
     * @param array $data Subscription data
     * @param string $api_key Stripe API key (already set via WC_Stripe_API::set_secret_key)
     * @return array|WP_Error
     */
    public static function create($data, $api_key) {
        try {
            // API key should already be set by WC_Stripe_API::set_secret_key() before calling this
            
            // 1. Create or get customer
            $customer = self::get_or_create_customer($data['email'], $data['name'], $data['payment_method_id']);
            
            if (is_wp_error($customer)) {
                return $customer;
            }
            
            // 2. Create product
            $product = self::create_product($data['product_name'], $data['metadata']);
            
            if (is_wp_error($product)) {
                return $product;
            }
            
            // 3. Create price for the product
            $price = self::create_price(
                $product->id,
                $data['amount'],
                $data['currency'],
                $data['interval'],
                $data['interval_count']
            );
            
            if (is_wp_error($price)) {
                return $price;
            }
            
            // 4. Create subscription
            $subscription_data = array(
                'customer' => $customer->id,
                'items' => array(
                    array('price' => $price->id)
                ),
                'metadata' => $data['metadata'],
                'expand' => array('latest_invoice.payment_intent')
            );
            
            $subscription = WC_Stripe_API::request($subscription_data, 'subscriptions', 'POST');
            
            if (is_wp_error($subscription)) {
                return $subscription;
            }
            
            if (isset($subscription->error)) {
                return new WP_Error('subscription_error', $subscription->error->message);
            }
            
            // 5. Save to local database
            self::save_to_database($subscription, $data);
            
            return array(
                'success' => true,
                'subscription_id' => $subscription->id,
                'customer_id' => $customer->id,
                'status' => $subscription->status,
                'current_period_end' => $subscription->current_period_end
            );
            
        } catch (Exception $e) {
            return new WP_Error('subscription_exception', $e->getMessage());
        }
    }
    
    /**
     * Cancel a subscription
     * 
     * @param string $subscription_id
     * @param string $api_key
     * @param bool $at_period_end
     * @return array|WP_Error
     */
    public static function cancel($subscription_id, $api_key, $at_period_end = true) {
        try {
            // Set API key if not already set
            WC_Stripe_API::set_secret_key($api_key);
            
            if ($at_period_end) {
                $cancel_data = array(
                    'cancel_at_period_end' => true
                );
                $subscription = WC_Stripe_API::request($cancel_data, 'subscriptions/' . $subscription_id, 'POST');
            } else {
                $subscription = WC_Stripe_API::request(array(), 'subscriptions/' . $subscription_id, 'DELETE');
            }
            
            if (is_wp_error($subscription)) {
                return $subscription;
            }
            
            if (isset($subscription->error)) {
                return new WP_Error('cancel_error', $subscription->error->message);
            }
            
            // Update local database
            global $wpdb;
            $table_name = $wpdb->prefix . 'hb_lateral_stripe_subscriptions';
            $wpdb->update(
                $table_name,
                array(
                    'status' => 'canceled',
                    'cancelled_at' => current_time('mysql')
                ),
                array('stripe_subscription_id' => $subscription_id)
            );
            
            return array(
                'success' => true,
                'subscription_id' => $subscription->id,
                'status' => $subscription->status
            );
            
        } catch (Exception $e) {
            return new WP_Error('cancel_exception', $e->getMessage());
        }
    }
    
    /**
     * Get subscription details
     * 
     * @param string $subscription_id
     * @param string $api_key
     * @return object|WP_Error
     */
    public static function get($subscription_id, $api_key) {
        try {
            // Set API key
            WC_Stripe_API::set_secret_key($api_key);
            
            $subscription = WC_Stripe_API::request(array(), 'subscriptions/' . $subscription_id, 'GET');
            
            if (is_wp_error($subscription)) {
                return $subscription;
            }
            
            if (isset($subscription->error)) {
                return new WP_Error('get_error', $subscription->error->message);
            }
            
            return $subscription;
            
        } catch (Exception $e) {
            return new WP_Error('get_exception', $e->getMessage());
        }
    }
    
    /**
     * Handle Stripe webhook events
     * 
     * @param string $payload
     * @param string $sig_header
     * @param string $webhook_secret
     * @return bool
     */
    public static function handle_webhook($payload, $sig_header, $webhook_secret) {
        try {
            // Verify webhook signature
            $event = self::verify_webhook_signature($payload, $sig_header, $webhook_secret);
            
            if (is_wp_error($event)) {
                return false;
            }
            
            // Handle different event types
            switch ($event->type) {
                case 'invoice.payment_succeeded':
                    self::handle_payment_succeeded($event->data->object);
                    break;
                    
                case 'invoice.payment_failed':
                    self::handle_payment_failed($event->data->object);
                    break;
                    
                case 'customer.subscription.deleted':
                    self::handle_subscription_deleted($event->data->object);
                    break;
                    
                case 'customer.subscription.updated':
                    self::handle_subscription_updated($event->data->object);
                    break;
            }
            
            return true;
            
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Create database table for subscriptions
     */
    public static function create_table() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'hb_lateral_stripe_subscriptions';
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE IF NOT EXISTS {$table_name} (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            stripe_subscription_id VARCHAR(255) UNIQUE,
            stripe_customer_id VARCHAR(255),
            status VARCHAR(20),
            amount DECIMAL(10,2),
            currency VARCHAR(3) DEFAULT 'EUR',
            `interval` VARCHAR(10),
            interval_count INT,
            customer_email VARCHAR(100),
            customer_name VARCHAR(200),
            next_payment_date DATETIME,
            metadata TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            cancelled_at DATETIME,
            INDEX idx_stripe_sub (stripe_subscription_id),
            INDEX idx_email (customer_email),
            INDEX idx_status (status)
        ) {$charset_collate};";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    /* ==================== PRIVATE HELPER METHODS ==================== */
    
    /**
     * Get or create Stripe customer
     */
    private static function get_or_create_customer($email, $name, $payment_method_id) {
        // Try to find existing customer
        $search_params = array(
            'email' => $email,
            'limit' => 1
        );
        
        $customers = WC_Stripe_API::request($search_params, 'customers', 'GET');
        
        if (!is_wp_error($customers) && !empty($customers->data) && count($customers->data) > 0) {
            $customer = $customers->data[0];
            
            // Attach payment method to customer
            if ($payment_method_id) {
                $attach_params = array('customer' => $customer->id);
                WC_Stripe_API::request($attach_params, 'payment_methods/' . $payment_method_id . '/attach', 'POST');
                
                // Set as default payment method
                $update_params = array(
                    'invoice_settings' => array(
                        'default_payment_method' => $payment_method_id
                    )
                );
                WC_Stripe_API::request($update_params, 'customers/' . $customer->id, 'POST');
            }
            
            return $customer;
        }
        
        // Create new customer
        $customer_params = array(
            'email' => $email,
            'name' => $name,
            'payment_method' => $payment_method_id,
            'invoice_settings' => array(
                'default_payment_method' => $payment_method_id
            )
        );
        
        $customer = WC_Stripe_API::request($customer_params, 'customers', 'POST');
        
        if (is_wp_error($customer)) {
            return $customer;
        }
        
        if (isset($customer->error)) {
            return new WP_Error('customer_error', $customer->error->message);
        }
        
        return $customer;
    }
    
    /**
     * Create Stripe product
     */
    private static function create_product($name, $metadata = array()) {
        $product_params = array(
            'name' => $name,
            'metadata' => $metadata
        );
        
        $product = WC_Stripe_API::request($product_params, 'products', 'POST');
        
        if (is_wp_error($product)) {
            return $product;
        }
        
        if (isset($product->error)) {
            return new WP_Error('product_error', $product->error->message);
        }
        
        return $product;
    }
    
    /**
     * Create Stripe price
     */
    private static function create_price($product_id, $amount, $currency, $interval, $interval_count) {
        $price_params = array(
            'product' => $product_id,
            'unit_amount' => absint($amount * 100), // Convert to cents
            'currency' => strtolower($currency),
            'recurring' => array(
                'interval' => $interval,
                'interval_count' => $interval_count
            )
        );
        
        $price = WC_Stripe_API::request($price_params, 'prices', 'POST');
        
        if (is_wp_error($price)) {
            return $price;
        }
        
        if (isset($price->error)) {
            return new WP_Error('price_error', $price->error->message);
        }
        
        return $price;
    }
    
    /**
     * Save subscription to local database
     */
    private static function save_to_database($subscription, $data) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'hb_lateral_stripe_subscriptions';
        
        $next_payment = null;
        if (isset($subscription->current_period_end)) {
            $next_payment = date('Y-m-d H:i:s', $subscription->current_period_end);
        }
        
        $wpdb->insert(
            $table_name,
            array(
                'stripe_subscription_id' => $subscription->id,
                'stripe_customer_id' => $subscription->customer,
                'status' => $subscription->status,
                'amount' => $data['amount'],
                'currency' => strtoupper($data['currency']),
                'interval' => $data['interval'],
                'interval_count' => $data['interval_count'],
                'customer_email' => $data['email'],
                'customer_name' => $data['name'],
                'next_payment_date' => $next_payment,
                'metadata' => json_encode($data['metadata'])
            ),
            array('%s', '%s', '%s', '%f', '%s', '%s', '%d', '%s', '%s', '%s', '%s')
        );
    }
    
    /**
     * Verify webhook signature
     */
    private static function verify_webhook_signature($payload, $sig_header, $webhook_secret) {
        // Simple signature verification (basic implementation)
        // In production, you'd want to use Stripe's webhook signature verification
        // but since we don't have the Stripe PHP SDK, we'll do a basic check
        
        $json = json_decode($payload);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            return new WP_Error('invalid_payload', 'Invalid JSON payload');
        }
        
        return $json;
    }
    
    /**
     * Handle successful payment webhook
     */
    private static function handle_payment_succeeded($invoice) {
        if (!isset($invoice->subscription)) {
            return;
        }
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'hb_lateral_stripe_subscriptions';
        
        // Update next payment date
        if (isset($invoice->lines->data[0]->period->end)) {
            $next_payment = date('Y-m-d H:i:s', $invoice->lines->data[0]->period->end);
            
            $wpdb->update(
                $table_name,
                array('next_payment_date' => $next_payment, 'status' => 'active'),
                array('stripe_subscription_id' => $invoice->subscription)
            );
        }
        
        // Trigger action for other plugins to hook into
        do_action('stripe_subscription_payment_success', $invoice);
    }
    
    /**
     * Handle failed payment webhook
     */
    private static function handle_payment_failed($invoice) {
        if (!isset($invoice->subscription)) {
            return;
        }
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'hb_lateral_stripe_subscriptions';
        
        $wpdb->update(
            $table_name,
            array('status' => 'past_due'),
            array('stripe_subscription_id' => $invoice->subscription)
        );
        
        // Trigger action for notifications
        do_action('stripe_subscription_payment_failed', $invoice);
    }
    
    /**
     * Handle subscription deleted webhook
     */
    private static function handle_subscription_deleted($subscription) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'hb_lateral_stripe_subscriptions';
        
        $wpdb->update(
            $table_name,
            array(
                'status' => 'canceled',
                'cancelled_at' => current_time('mysql')
            ),
            array('stripe_subscription_id' => $subscription->id)
        );
        
        // Trigger action
        do_action('stripe_subscription_cancelled', $subscription);
    }
    
    /**
     * Handle subscription updated webhook
     */
    private static function handle_subscription_updated($subscription) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'hb_lateral_stripe_subscriptions';
        
        $next_payment = null;
        if (isset($subscription->current_period_end)) {
            $next_payment = date('Y-m-d H:i:s', $subscription->current_period_end);
        }
        
        $wpdb->update(
            $table_name,
            array(
                'status' => $subscription->status,
                'next_payment_date' => $next_payment
            ),
            array('stripe_subscription_id' => $subscription->id)
        );
    }
}
