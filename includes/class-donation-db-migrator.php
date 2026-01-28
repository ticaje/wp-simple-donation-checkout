<?php
/**
 * Database Migration Manager
 * Handles database schema updates across plugin versions
 *
 * @package Simple_Donation_System
 * @since 2.1.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class Donation_DB_Migrator {
    
    /**
     * Current database version
     * Increment this when you add a new migration
     */
    const DB_VERSION = 2;
    
    /**
     * Option name for storing DB version
     */
    const DB_VERSION_OPTION = 'simple_donation_db_version';
    
    /**
     * Check and run migrations if needed
     */
    public static function check_and_migrate() {
        $current_db_version = get_option(self::DB_VERSION_OPTION, 0);
        
        // If DB is up to date, nothing to do
        if ($current_db_version >= self::DB_VERSION) {
            return;
        }

        // Run migrations in order
        if ($current_db_version < 1) {
            self::migrate_to_version_1();
        }
        
        if ($current_db_version < 2) {
            self::migrate_to_version_2();
        }
        
        // Update DB version
        update_option(self::DB_VERSION_OPTION, self::DB_VERSION);
        
    }
    
    /**
     * Migration to version 1
     * Initial schema - creates all tables
     */
    private static function migrate_to_version_1() {
        
        // Create donations table
        Simple_Donation_Registry::create_table();
        
        // Create old Stripe subscriptions table (for backward compatibility)
        Stripe_Subscriptions::create_table();
        
    }
    
    /**
     * Migration to version 2
     * Adds subscription support and SEPA manual fields
     */
    private static function migrate_to_version_2() {
        global $wpdb;
        
        
        $donations_table = $wpdb->prefix . 'hb_lateral_simple_donations';
        
        // Check if subscription_id column exists
        $column_exists = $wpdb->get_results(
            $wpdb->prepare(
                "SHOW COLUMNS FROM {$donations_table} LIKE %s",
                'subscription_id'
            )
        );
        
        if (empty($column_exists)) {
            
            // Add subscription_id column
            $wpdb->query(
                "ALTER TABLE {$donations_table} 
                ADD COLUMN subscription_id bigint(20) DEFAULT NULL AFTER tax_deduction,
                ADD INDEX idx_subscription (subscription_id)"
            );
            
            // Add donor_iban column
            $wpdb->query(
                "ALTER TABLE {$donations_table} 
                ADD COLUMN donor_iban varchar(34) DEFAULT NULL AFTER subscription_id"
            );
            
            // Add donor_account_holder column
            $wpdb->query(
                "ALTER TABLE {$donations_table} 
                ADD COLUMN donor_account_holder varchar(200) DEFAULT NULL AFTER donor_iban"
            );
            
        } else {
        }
        
        // Create unified subscriptions table
        Subscription_Manager::create_table();
        
    }
    
    /**
     * Get current database version
     * 
     * @return int Current DB version
     */
    public static function get_current_version() {
        return (int) get_option(self::DB_VERSION_OPTION, 0);
    }
    
    /**
     * Get target database version
     * 
     * @return int Target DB version
     */
    public static function get_target_version() {
        return self::DB_VERSION;
    }
    
    /**
     * Check if migrations are needed
     * 
     * @return bool True if migrations are pending
     */
    public static function needs_migration() {
        return self::get_current_version() < self::DB_VERSION;
    }
}

