<?php
/**
 * Subscription Manager Class
 * Handles unified subscription management for both Stripe and SEPA Direct Debit
 *
 * @package Simple_Donation_System
 * @since 2.1.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class Subscription_Manager {
    
    /**
     * @var wpdb
     */
    private $wpdb;
    
    /**
     * @var string
     */
    private $table_name;
    
    /**
     * Constructor
     */
    public function __construct() {
        global $wpdb;
        $this->wpdb = $wpdb;
        $this->table_name = $wpdb->prefix . 'hb_lateral_subscriptions';
        
        // Lazy initialization - create table if it doesn't exist
        $this->ensure_table_exists();
    }
    
    /**
     * Ensure table exists (lazy initialization)
     * 
     * @return bool
     */
    private function ensure_table_exists() {
        $table_exists = $this->wpdb->get_var(
            $this->wpdb->prepare(
                "SHOW TABLES LIKE %s",
                $this->table_name
            )
        );
        
        if (!$table_exists) {
            self::create_table();
            
            // Verify table was created
            $table_created = $this->wpdb->get_var(
                $this->wpdb->prepare(
                    "SHOW TABLES LIKE %s",
                    $this->table_name
                )
            );
            
            if ($table_created) {
                return true;
            } else {
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * Create subscriptions table
     * 
     * @return bool
     */
    public static function create_table() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'hb_lateral_subscriptions';
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE IF NOT EXISTS $table_name (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            subscription_uuid varchar(36) NOT NULL,
            subscription_type varchar(20) NOT NULL DEFAULT 'sepa-manual',
            status varchar(20) NOT NULL DEFAULT 'active',
            
            -- Donor information
            donor_name varchar(100) NOT NULL,
            donor_surname varchar(100) NOT NULL,
            donor_email varchar(100) NOT NULL,
            donor_phone varchar(20) DEFAULT NULL,
            donor_nif varchar(20) DEFAULT NULL,
            
            -- Subscription details
            amount decimal(10,2) NOT NULL,
            currency varchar(3) DEFAULT 'EUR',
            frequency varchar(20) NOT NULL,
            
            -- Stripe specific fields
            stripe_subscription_id varchar(255) DEFAULT NULL,
            stripe_customer_id varchar(255) DEFAULT NULL,
            
            -- SEPA manual specific fields
            sepa_iban varchar(34) DEFAULT NULL,
            sepa_account_holder varchar(200) DEFAULT NULL,
            sepa_bic varchar(11) DEFAULT NULL,
            
            -- Dates
            start_date date NOT NULL,
            next_payment_date date DEFAULT NULL,
            last_payment_date date DEFAULT NULL,
            cancelled_at datetime DEFAULT NULL,
            created_at datetime NOT NULL,
            updated_at datetime DEFAULT NULL,
            
            -- Reference to initial donation
            initial_donation_id bigint(20) DEFAULT NULL,
            
            -- Metadata
            notes text DEFAULT NULL,
            
            PRIMARY KEY (id),
            UNIQUE KEY subscription_uuid (subscription_uuid),
            KEY donor_email (donor_email),
            KEY status (status),
            KEY subscription_type (subscription_type),
            KEY stripe_subscription_id (stripe_subscription_id),
            KEY next_payment_date (next_payment_date)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
        
        // Check if table was created
        $table_exists = $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $table_name));
        
        if ($table_exists) {
            return true;
        } else {
            return false;
        }
    }
    
    /**
     * Create a new subscription
     * 
     * @param array $data Subscription data
     * @return int|false Subscription ID on success, false on failure
     */
    public function create_subscription($data) {
        $defaults = array(
            'subscription_uuid' => wp_generate_uuid4(),
            'subscription_type' => 'sepa-manual',
            'status' => 'active',
            'currency' => 'EUR',
            'start_date' => current_time('Y-m-d'),
            'created_at' => current_time('mysql')
        );
        
        $data = wp_parse_args($data, $defaults);
        
        // Calculate next payment date based on frequency
        if (empty($data['next_payment_date'])) {
            $data['next_payment_date'] = $this->calculate_next_payment_date(
                $data['start_date'],
                $data['frequency']
            );
        }
        
        // Prepare data for insertion
        $insert_data = array(
            'subscription_uuid' => $data['subscription_uuid'],
            'subscription_type' => sanitize_text_field($data['subscription_type']),
            'status' => sanitize_text_field($data['status']),
            'donor_name' => sanitize_text_field($data['donor_name'] ?? ''),
            'donor_surname' => sanitize_text_field($data['donor_surname'] ?? ''),
            'donor_email' => sanitize_email($data['donor_email'] ?? ''),
            'donor_phone' => sanitize_text_field($data['donor_phone'] ?? ''),
            'donor_nif' => sanitize_text_field($data['donor_nif'] ?? ''),
            'amount' => floatval($data['amount']),
            'currency' => sanitize_text_field($data['currency']),
            'frequency' => sanitize_text_field($data['frequency']),
            'stripe_subscription_id' => sanitize_text_field($data['stripe_subscription_id'] ?? ''),
            'stripe_customer_id' => sanitize_text_field($data['stripe_customer_id'] ?? ''),
            'sepa_iban' => sanitize_text_field($data['sepa_iban'] ?? ''),
            'sepa_account_holder' => sanitize_text_field($data['sepa_account_holder'] ?? ''),
            'sepa_bic' => sanitize_text_field($data['sepa_bic'] ?? ''),
            'start_date' => $data['start_date'],
            'next_payment_date' => $data['next_payment_date'],
            'last_payment_date' => $data['last_payment_date'] ?? null,
            'created_at' => $data['created_at'],
            'initial_donation_id' => absint($data['initial_donation_id'] ?? 0),
            'notes' => sanitize_textarea_field($data['notes'] ?? '')
        );
        
        $formats = array(
            '%s', // subscription_uuid
            '%s', // subscription_type
            '%s', // status
            '%s', // donor_name
            '%s', // donor_surname
            '%s', // donor_email
            '%s', // donor_phone
            '%s', // donor_nif
            '%f', // amount
            '%s', // currency
            '%s', // frequency
            '%s', // stripe_subscription_id
            '%s', // stripe_customer_id
            '%s', // sepa_iban
            '%s', // sepa_account_holder
            '%s', // sepa_bic
            '%s', // start_date
            '%s', // next_payment_date
            '%s', // last_payment_date
            '%s', // created_at
            '%d', // initial_donation_id
            '%s'  // notes
        );
        
        $result = $this->wpdb->insert($this->table_name, $insert_data, $formats);
        
        if ($result === false) {
            return false;
        }
        
        return $this->wpdb->insert_id;
    }
    
    /**
     * Update a subscription
     * 
     * @param int $subscription_id
     * @param array $data
     * @return bool
     */
    public function update_subscription($subscription_id, $data) {
        $update_data = array();
        $formats = array();
        
        // Add updated_at timestamp
        $data['updated_at'] = current_time('mysql');
        
        // Map fields to update
        $allowed_fields = array(
            'status' => '%s',
            'donor_name' => '%s',
            'donor_surname' => '%s',
            'donor_email' => '%s',
            'donor_phone' => '%s',
            'donor_nif' => '%s',
            'amount' => '%f',
            'currency' => '%s',
            'frequency' => '%s',
            'stripe_subscription_id' => '%s',
            'stripe_customer_id' => '%s',
            'sepa_iban' => '%s',
            'sepa_account_holder' => '%s',
            'sepa_bic' => '%s',
            'next_payment_date' => '%s',
            'last_payment_date' => '%s',
            'cancelled_at' => '%s',
            'updated_at' => '%s',
            'notes' => '%s'
        );
        
        foreach ($data as $key => $value) {
            if (isset($allowed_fields[$key])) {
                $update_data[$key] = $value;
                $formats[] = $allowed_fields[$key];
            }
        }
        
        if (empty($update_data)) {
            return false;
        }
        
        $result = $this->wpdb->update(
            $this->table_name,
            $update_data,
            array('id' => $subscription_id),
            $formats,
            array('%d')
        );
        
        return $result !== false;
    }
    
    /**
     * Get subscription by ID
     * 
     * @param int $subscription_id
     * @return object|null
     */
    public function get_subscription($subscription_id) {
        return $this->wpdb->get_row(
            $this->wpdb->prepare(
                "SELECT * FROM {$this->table_name} WHERE id = %d",
                $subscription_id
            )
        );
    }
    
    /**
     * Get subscription by UUID
     * 
     * @param string $uuid
     * @return object|null
     */
    public function get_subscription_by_uuid($uuid) {
        return $this->wpdb->get_row(
            $this->wpdb->prepare(
                "SELECT * FROM {$this->table_name} WHERE subscription_uuid = %s",
                $uuid
            )
        );
    }
    
    /**
     * Get subscriptions with filters
     * 
     * @param array $args
     * @return array
     */
    public function get_subscriptions($args = array()) {
        $defaults = array(
            'status' => '',
            'type' => '',
            'email' => '',
            'order_by' => 'created_at',
            'order' => 'DESC',
            'limit' => 100,
            'offset' => 0
        );
        
        $args = wp_parse_args($args, $defaults);
        
        $where = array('1=1');
        $where_values = array();
        
        if (!empty($args['status'])) {
            $where[] = 'status = %s';
            $where_values[] = $args['status'];
        }
        
        if (!empty($args['type'])) {
            $where[] = 'subscription_type = %s';
            $where_values[] = $args['type'];
        }
        
        if (!empty($args['email'])) {
            $where[] = 'donor_email = %s';
            $where_values[] = $args['email'];
        }
        
        $where_sql = implode(' AND ', $where);
        
        $order_by = in_array($args['order_by'], array('id', 'created_at', 'amount', 'next_payment_date'))
            ? $args['order_by']
            : 'created_at';
            
        $order = in_array(strtoupper($args['order']), array('ASC', 'DESC'))
            ? strtoupper($args['order'])
            : 'DESC';
        
        $sql = "SELECT * FROM {$this->table_name} WHERE {$where_sql} ORDER BY {$order_by} {$order} LIMIT %d OFFSET %d";
        $where_values[] = absint($args['limit']);
        $where_values[] = absint($args['offset']);
        
        $prepared_sql = $this->wpdb->prepare($sql, $where_values);
        return $this->wpdb->get_results($prepared_sql);
    }
    
    /**
     * Get subscriptions count
     * 
     * @param array $args
     * @return int
     */
    public function get_subscriptions_count($args = array()) {
        $where = array('1=1');
        $where_values = array();
        
        if (!empty($args['status'])) {
            $where[] = 'status = %s';
            $where_values[] = $args['status'];
        }
        
        if (!empty($args['type'])) {
            $where[] = 'subscription_type = %s';
            $where_values[] = $args['type'];
        }
        
        if (!empty($args['email'])) {
            $where[] = 'donor_email = %s';
            $where_values[] = $args['email'];
        }
        
        $where_sql = implode(' AND ', $where);
        
        if (empty($where_values)) {
            $count = $this->wpdb->get_var("SELECT COUNT(*) FROM {$this->table_name} WHERE {$where_sql}");
        } else {
            $sql = "SELECT COUNT(*) FROM {$this->table_name} WHERE {$where_sql}";
            $count = $this->wpdb->get_var($this->wpdb->prepare($sql, $where_values));
        }
        
        return absint($count);
    }
    
    /**
     * Cancel a subscription
     * 
     * @param int $subscription_id
     * @return bool
     */
    public function cancel_subscription($subscription_id) {
        return $this->update_subscription($subscription_id, array(
            'status' => 'cancelled',
            'cancelled_at' => current_time('mysql')
        ));
    }
    
    /**
     * Calculate next payment date based on frequency
     * 
     * @param string $start_date Date in Y-m-d format
     * @param string $frequency 'monthly', 'quarterly', 'biannual', 'annual'
     * @return string Next payment date in Y-m-d format
     */
    public function calculate_next_payment_date($start_date, $frequency) {
        $date = new DateTime($start_date);
        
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
            case 'annual':
                $date->modify('+1 year');
                break;
            default:
                $date->modify('+1 month');
        }
        
        return $date->format('Y-m-d');
    }
    
    /**
     * Get donations for a subscription
     * 
     * @param int $subscription_id
     * @return array
     */
    public function get_subscription_donations($subscription_id) {
        $registry = new Simple_Donation_Registry();
        
        $donations = $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT * FROM {$registry->get_table_name()} 
                WHERE subscription_id = %d 
                ORDER BY created_at DESC",
                $subscription_id
            )
        );
        
        return $donations;
    }
    
    /**
     * Get table name (for external access)
     * 
     * @return string
     */
    public function get_table_name() {
        return $this->table_name;
    }
}

