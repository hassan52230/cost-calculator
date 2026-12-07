<?php
/**
 * Temporary file to update the formulas table structure
 * Upload to the root of your WordPress installation, run it once, then delete it
 */

// Load WordPress
require_once('wp-load.php');

// Check if formulas table exists and if it has the settings column
global $wpdb;
$table_formulas = $wpdb->prefix . 'rgcc_formulas';

echo "<h1>Formulas Table Update</h1>";

// First check if the table exists
$table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table_formulas'") === $table_formulas;

if (!$table_exists) {
    echo "<p style='color:red;'>Error: Formulas table does not exist. Please run the check-tables.php script first.</p>";
    exit;
}

// Check if settings column exists
$settings_exists = false;
$columns = $wpdb->get_results("DESCRIBE {$table_formulas}");
foreach ($columns as $column) {
    if ($column->Field === 'settings') {
        $settings_exists = true;
        break;
    }
}

if ($settings_exists) {
    echo "<p style='color:green;'>Settings column already exists in the formulas table.</p>";
} else {
    // Add settings column to the table
    $result = $wpdb->query("ALTER TABLE {$table_formulas} ADD COLUMN settings longtext NOT NULL AFTER description");
    
    if ($result !== false) {
        echo "<p style='color:green;'>Successfully added settings column to the formulas table.</p>";
    } else {
        echo "<p style='color:red;'>Error adding settings column to the formulas table: " . $wpdb->last_error . "</p>";
    }
}

// Now update the ajax_save_calculator method in the admin class
echo "<h2>Updating PHP Code</h2>";
echo "<p>To complete the fix, you need to modify the ajax_save_calculator method in the class-recruitgo-calculator-admin.php file to handle formula settings correctly.</p>";

echo "<h3>Instructions:</h3>";
echo "<ol>";
echo "<li>Open the file: <code>includes/class-recruitgo-calculator-admin.php</code></li>";
echo "<li>Locate the ajax_save_calculator method (around line 400)</li>";
echo "<li>Find the code that inserts new formulas (around line 510)</li>";
echo "<li>Make sure the array includes the settings field like this:";
echo "<pre style='background:#f5f5f5; padding:10px;'>
\$result = \$wpdb->insert(
    \$wpdb->prefix . 'rgcc_formulas',
    array(
        'calculator_id' => \$calculator_id,
        'name' => sanitize_text_field(\$formula['name']),
        'formula' => \$formula['formula'],
        'description' => isset(\$formula['description']) ? sanitize_textarea_field(\$formula['description']) : '',
        'settings' => isset(\$formula['settings']) ? json_encode(\$formula['settings']) : '{}'
    )
);
</pre>";
echo "</li>";
echo "</ol>";

echo "<p style='color:blue;'>After making these changes, deactivate and reactivate the plugin to ensure all database tables are created correctly.</p>"; 