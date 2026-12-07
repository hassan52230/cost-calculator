<?php
/**
 * Formula Hide Installer
 * 
 * Installs the hidden column in the formulas table
 */

class RGCC_Formula_Hide_Installer {
    
    /**
     * Initialize the class and add hooks
     */
    public function __construct() {
        add_action('admin_init', array($this, 'check_and_install'));
    }
    
    /**
     * Check if the hidden column exists and install it if it doesn't
     */
    public function check_and_install() {
        // Only run this check once
        if (get_option('rgcc_formula_hide_installed')) {
            return;
        }
        
        global $wpdb;
        
        // Check if the formulas table exists
        $table_name = $wpdb->prefix . 'rgcc_formulas';
        if ($wpdb->get_var("SHOW TABLES LIKE '$table_name'") !== $table_name) {
            // Table doesn't exist, so we don't need to add the column
            update_option('rgcc_formula_hide_installed', true);
            return;
        }
        
        // Check if the hidden column exists
        $column_exists = $wpdb->get_results("SHOW COLUMNS FROM $table_name LIKE 'hidden'");
        if (!empty($column_exists)) {
            // Column already exists, so we don't need to add it
            update_option('rgcc_formula_hide_installed', true);
            return;
        }
        
        // Add the hidden column
        $sql = "ALTER TABLE $table_name ADD COLUMN hidden tinyint(1) NOT NULL DEFAULT '0'";
        $wpdb->query($sql);
        
        // Update existing formulas to be visible by default
        $wpdb->query("UPDATE $table_name SET hidden = 0 WHERE hidden IS NULL");
        
        // Mark as installed
        update_option('rgcc_formula_hide_installed', true);
    }
}

// Initialize the class
$rgcc_formula_hide_installer = new RGCC_Formula_Hide_Installer(); 