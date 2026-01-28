<?php
/**
 * Donation Registry Class
 * Handles custom donations database table and operations
 *
 * @package Simple_Donation_System
 * @since 2.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class Simple_Donation_Registry {
    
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
        $this->table_name = $wpdb->prefix . 'hb_lateral_simple_donations';
        
        // Lazy initialization - create table if it doesn't exist
        $this->ensure_table_exists();
    }
    
    /**
     * Ensure table exists (lazy initialization)
     * Creates table on first use if it doesn't exist
     * 
     * @return bool True if table exists or was created
     */
    private function ensure_table_exists() {
        // Check if table exists
        $table_exists = $this->wpdb->get_var(
            $this->wpdb->prepare(
                "SHOW TABLES LIKE %s",
                $this->table_name
            )
        );
        
        // If table doesn't exist, create it
        if (!$table_exists) {
            self::create_table();
            return true;
        }
        
        return true;
    }
    
    /**
     * Create donations table on plugin activation
     * 
     * @return bool True on success, false on failure
     */
    public static function create_table() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'hb_lateral_simple_donations';
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE IF NOT EXISTS $table_name (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            donation_uuid varchar(36) NOT NULL,
            donor_name varchar(100) NOT NULL,
            donor_surname varchar(100) NOT NULL,
            donor_email varchar(100) NOT NULL,
            donor_nif varchar(20) DEFAULT NULL,
            donor_phone varchar(20) DEFAULT NULL,
            donor_address text DEFAULT NULL,
            donor_city varchar(100) DEFAULT NULL,
            donor_postcode varchar(20) DEFAULT NULL,
            donor_state varchar(100) DEFAULT NULL,
            donor_country varchar(2) DEFAULT 'ES',
            amount decimal(10,2) NOT NULL,
            frequency varchar(20) NOT NULL DEFAULT 'one-time',
            payment_method varchar(50) DEFAULT NULL,
            payment_status varchar(20) NOT NULL DEFAULT 'pending',
            payment_intent_id varchar(100) DEFAULT NULL,
            order_id bigint(20) DEFAULT NULL,
            tax_deduction tinyint(1) DEFAULT 0,
            subscription_id bigint(20) DEFAULT NULL,
            donor_iban varchar(34) DEFAULT NULL,
            donor_account_holder varchar(200) DEFAULT NULL,
            created_at datetime NOT NULL,
            updated_at datetime DEFAULT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY donation_uuid (donation_uuid),
            KEY donor_email (donor_email),
            KEY payment_status (payment_status),
            KEY created_at (created_at),
            KEY order_id (order_id),
            KEY subscription_id (subscription_id)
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
     * Insert a new donation
     * 
     * @param array $data Donation data
     * @return int|false Donation ID on success, false on failure
     */
    public function insert_donation($data) {
        $defaults = array(
            'donation_uuid' => wp_generate_uuid4(),
            'frequency' => 'one-time',
            'payment_status' => 'pending',
            'tax_deduction' => 0,
            'created_at' => current_time('mysql'),
            'donor_country' => 'ES'
        );
        
        $data = wp_parse_args($data, $defaults);
        
        // Prepare data for insertion
        $insert_data = array(
            'donation_uuid' => $data['donation_uuid'],
            'donor_name' => sanitize_text_field($data['donor_name'] ?? ''),
            'donor_surname' => sanitize_text_field($data['donor_surname'] ?? ''),
            'donor_email' => sanitize_email($data['donor_email'] ?? ''),
            'donor_nif' => sanitize_text_field($data['donor_nif'] ?? ''),
            'donor_phone' => sanitize_text_field($data['donor_phone'] ?? ''),
            'donor_address' => sanitize_textarea_field($data['donor_address'] ?? ''),
            'donor_city' => sanitize_text_field($data['donor_city'] ?? ''),
            'donor_postcode' => sanitize_text_field($data['donor_postcode'] ?? ''),
            'donor_state' => sanitize_text_field($data['donor_state'] ?? ''),
            'donor_country' => sanitize_text_field($data['donor_country']),
            'amount' => floatval($data['amount']),
            'frequency' => sanitize_text_field($data['frequency']),
            'payment_method' => sanitize_text_field($data['payment_method'] ?? ''),
            'payment_status' => sanitize_text_field($data['payment_status']),
            'payment_intent_id' => sanitize_text_field($data['payment_intent_id'] ?? ''),
            'order_id' => absint($data['order_id'] ?? 0),
            'tax_deduction' => absint($data['tax_deduction']),
            'subscription_id' => !empty($data['subscription_id']) ? absint($data['subscription_id']) : null,
            'donor_iban' => sanitize_text_field($data['donor_iban'] ?? ''),
            'donor_account_holder' => sanitize_text_field($data['donor_account_holder'] ?? ''),
            'created_at' => $data['created_at']
        );
        
        $formats = array(
            '%s', // donation_uuid
            '%s', // donor_name
            '%s', // donor_surname
            '%s', // donor_email
            '%s', // donor_nif
            '%s', // donor_phone
            '%s', // donor_address
            '%s', // donor_city
            '%s', // donor_postcode
            '%s', // donor_state
            '%s', // donor_country
            '%f', // amount
            '%s', // frequency
            '%s', // payment_method
            '%s', // payment_status
            '%s', // payment_intent_id
            '%d', // order_id
            '%d', // tax_deduction
            '%d', // subscription_id
            '%s', // donor_iban
            '%s', // donor_account_holder
            '%s'  // created_at
        );
        
        $result = $this->wpdb->insert($this->table_name, $insert_data, $formats);
        
        if ($result === false) {
            return false;
        }
        
        return $this->wpdb->insert_id;
    }
    
    /**
     * Update a donation
     * 
     * @param int $donation_id Donation ID
     * @param array $data Data to update
     * @return bool True on success, false on failure
     */
    public function update_donation($donation_id, $data) {
        $update_data = array();
        $formats = array();
        
        // Add updated_at timestamp
        $data['updated_at'] = current_time('mysql');
        
        // Map fields to update
        $allowed_fields = array(
            'donor_name' => '%s',
            'donor_surname' => '%s',
            'donor_email' => '%s',
            'donor_nif' => '%s',
            'donor_phone' => '%s',
            'donor_address' => '%s',
            'donor_city' => '%s',
            'donor_postcode' => '%s',
            'donor_state' => '%s',
            'donor_country' => '%s',
            'amount' => '%f',
            'frequency' => '%s',
            'payment_method' => '%s',
            'payment_status' => '%s',
            'payment_intent_id' => '%s',
            'order_id' => '%d',
            'tax_deduction' => '%d',
            'subscription_id' => '%d',
            'donor_iban' => '%s',
            'donor_account_holder' => '%s',
            'updated_at' => '%s'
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
            array('id' => $donation_id),
            $formats,
            array('%d')
        );
        
        if ($result === false) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Get a donation by ID
     * 
     * @param int $donation_id Donation ID
     * @return object|null Donation object or null if not found
     */
    public function get_donation($donation_id) {
        $donation = $this->wpdb->get_row(
            $this->wpdb->prepare(
                "SELECT * FROM {$this->table_name} WHERE id = %d",
                $donation_id
            )
        );
        
        return $donation;
    }
    
    /**
     * Get a donation by UUID
     * 
     * @param string $uuid Donation UUID
     * @return object|null Donation object or null if not found
     */
    public function get_donation_by_uuid($uuid) {
        $donation = $this->wpdb->get_row(
            $this->wpdb->prepare(
                "SELECT * FROM {$this->table_name} WHERE donation_uuid = %s",
                $uuid
            )
        );
        
        return $donation;
    }
    
    /**
     * Get donations with filters
     * 
     * @param array $args Query arguments
     * @return array Array of donation objects
     */
    public function get_donations($args = array()) {
        $defaults = array(
            'status' => '',
            'email' => '',
            'subscription_id' => 0,
            'order_by' => 'created_at',
            'order' => 'DESC',
            'limit' => 100,
            'offset' => 0
        );
        
        $args = wp_parse_args($args, $defaults);
        
        $where = array('1=1');
        $where_values = array();
        
        if (!empty($args['status'])) {
            $where[] = 'payment_status = %s';
            $where_values[] = $args['status'];
        }
        
        if (!empty($args['email'])) {
            $where[] = 'donor_email = %s';
            $where_values[] = $args['email'];
        }
        
        if (!empty($args['subscription_id'])) {
            $where[] = 'subscription_id = %d';
            $where_values[] = absint($args['subscription_id']);
        }
        
        $where_sql = implode(' AND ', $where);
        
        $order_by = in_array($args['order_by'], array('id', 'created_at', 'amount'))
            ? $args['order_by']
            : 'created_at';
            
        $order = in_array(strtoupper($args['order']), array('ASC', 'DESC'))
            ? strtoupper($args['order'])
            : 'DESC';
        
        $sql = "SELECT * FROM {$this->table_name} WHERE {$where_sql} ORDER BY {$order_by} {$order} LIMIT %d OFFSET %d";
        $where_values[] = absint($args['limit']);
        $where_values[] = absint($args['offset']);
        
        $prepared_sql = $this->wpdb->prepare($sql, $where_values);
        $donations = $this->wpdb->get_results($prepared_sql);
        
        return $donations;
    }
    
    /**
     * Get total donations count
     * 
     * @param array $args Query arguments
     * @return int Total count
     */
    public function get_donations_count($args = array()) {
        $where = array('1=1');
        $where_values = array();
        
        if (!empty($args['status'])) {
            $where[] = 'payment_status = %s';
            $where_values[] = $args['status'];
        }
        
        if (!empty($args['email'])) {
            $where[] = 'donor_email = %s';
            $where_values[] = $args['email'];
        }
        
        if (!empty($args['subscription_id'])) {
            $where[] = 'subscription_id = %d';
            $where_values[] = absint($args['subscription_id']);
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
     * Delete a donation
     * 
     * @param int $donation_id Donation ID
     * @return bool True on success, false on failure
     */
    public function delete_donation($donation_id) {
        $result = $this->wpdb->delete(
            $this->table_name,
            array('id' => $donation_id),
            array('%d')
        );
        
        return $result !== false;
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

