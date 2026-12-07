<?php
/**
 * Temporary file to check database tables
 * Upload to the root of your WordPress installation, run it once, then delete it
 */

// Load WordPress
require_once('wp-load.php');

// Check if tables exist
global $wpdb;

$tables = [
    $wpdb->prefix . 'rgcc_calculators',
    $wpdb->prefix . 'rgcc_fields',
    $wpdb->prefix . 'rgcc_formulas',
    $wpdb->prefix . 'rgcc_templates',
    $wpdb->prefix . 'rgcc_tax_data'
];

echo "<h1>Database Table Check</h1>";

foreach ($tables as $table) {
    $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table'") === $table;
    
    echo "<p>Table <strong>{$table}</strong>: ";
    if ($table_exists) {
        echo "<span style='color:green'>EXISTS</span>";
        
        // Check table structure
        echo "<br>Structure:<br>";
        $columns = $wpdb->get_results("DESCRIBE {$table}");
        echo "<ul>";
        foreach ($columns as $column) {
            echo "<li>{$column->Field} ({$column->Type})</li>";
        }
        echo "</ul>";
    } else {
        echo "<span style='color:red'>MISSING</span>";
    }
    echo "</p>";
}

// Add button to manually create tables
echo "<hr><h2>Manual Installation</h2>";
echo "<p>If tables are missing, click the button below to manually create them:</p>";
echo "<form method='post'>";
echo "<input type='hidden' name='create_tables' value='1'>";
echo "<button type='submit' style='padding: 10px; background: #0073aa; color: white; border: none; cursor: pointer;'>Create Tables</button>";
echo "</form>";

// Handle table creation
if (isset($_POST['create_tables'])) {
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    
    $charset_collate = $wpdb->get_charset_collate();
    
    // Create Calculators table
    $table_calculators = $wpdb->prefix . 'rgcc_calculators';
    $sql_calculators = "CREATE TABLE $table_calculators (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        name varchar(255) NOT NULL,
        settings longtext NOT NULL,
        created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY  (id)
    ) $charset_collate;";
    
    // Create Fields table
    $table_fields = $wpdb->prefix . 'rgcc_fields';
    $sql_fields = "CREATE TABLE $table_fields (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        calculator_id bigint(20) unsigned NOT NULL,
        type varchar(50) NOT NULL,
        label varchar(255) NOT NULL,
        name varchar(255) NOT NULL,
        description text NOT NULL,
        settings longtext NOT NULL,
        position int(11) NOT NULL DEFAULT '0',
        created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        KEY calculator_id (calculator_id)
    ) $charset_collate;";
    
    // Create Templates table
    $table_templates = $wpdb->prefix . 'rgcc_templates';
    $sql_templates = "CREATE TABLE $table_templates (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        name varchar(255) NOT NULL,
        category varchar(50) NOT NULL,
        description text NOT NULL,
        settings longtext NOT NULL,
        is_default tinyint(1) NOT NULL DEFAULT '0',
        created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY  (id)
    ) $charset_collate;";
    
    // Create Formulas table
    $table_formulas = $wpdb->prefix . 'rgcc_formulas';
    $sql_formulas = "CREATE TABLE $table_formulas (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        calculator_id bigint(20) unsigned NOT NULL,
        name varchar(255) NOT NULL,
        formula text NOT NULL,
        description text NOT NULL,
        settings longtext NOT NULL,
        created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        KEY calculator_id (calculator_id)
    ) $charset_collate;";
    
    // Create Tax Data table
    $table_tax_data = $wpdb->prefix . 'rgcc_tax_data';
    $sql_tax_data = "CREATE TABLE $table_tax_data (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        country varchar(100) NOT NULL,
        region varchar(100) NOT NULL,
        tax_type varchar(100) NOT NULL,
        rate decimal(10,4) NOT NULL,
        description text NOT NULL,
        effective_date date NOT NULL,
        created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        KEY country (country),
        KEY tax_type (tax_type)
    ) $charset_collate;";
    
    // Create tables
    $result1 = dbDelta($sql_calculators);
    $result2 = dbDelta($sql_fields);
    $result3 = dbDelta($sql_templates);
    $result4 = dbDelta($sql_formulas);
    $result5 = dbDelta($sql_tax_data);
    
    echo "<p style='color:green; font-weight:bold;'>Tables created/updated!</p>";
    echo "<p>Please refresh the page to see the new status.</p>";
} 