<?php
/**
 * Templates List View
 * 
 * @package Cost Calculator
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Get all templates from database with calculator information
global $wpdb;
$templates_table = $wpdb->prefix . 'rgcc_templates';
$calculators_table = $wpdb->prefix . 'rgcc_calculators';

$templates = $wpdb->get_results("
    SELECT t.*, c.name AS calculator_name 
    FROM $templates_table AS t
    LEFT JOIN $calculators_table AS c ON t.calculator_id = c.id
    ORDER BY t.name ASC
");

// Check if any action is requested
$action = isset($_GET['action']) ? sanitize_text_field($_GET['action']) : '';
$template_id = isset($_GET['template_id']) ? intval($_GET['template_id']) : 0;

// Handle template deletion
if ($action === 'delete' && $template_id > 0 && isset($_GET['_wpnonce']) && wp_verify_nonce($_GET['_wpnonce'], 'delete_template_' . $template_id)) {
    $deleted = $wpdb->delete(
        $templates_table,
        array('id' => $template_id),
        array('%d')
    );
    
    if ($deleted) {
        echo '<div class="notice notice-success"><p>' . __('Template deleted successfully.', 'recruitgo-calculator') . '</p></div>';
    } else {
        echo '<div class="notice notice-error"><p>' . __('Failed to delete template.', 'recruitgo-calculator') . '</p></div>';
    }
    
    // Refresh the templates list
    $templates = $wpdb->get_results("SELECT * FROM $templates_table ORDER BY name ASC");
}
?>

<div class="wrap">
    <h1 class="wp-heading-inline"><?php _e('Templates', 'recruitgo-calculator'); ?></h1>
    <a href="<?php echo admin_url('admin.php?page=cost-calculator-template-editor'); ?>" class="page-title-action"><?php _e('Add New', 'recruitgo-calculator'); ?></a>
    
    <hr class="wp-header-end">
    
    <div class="tablenav top">
        <!-- <div class="alignleft actions">
            <select id="template-filter">
                <option value=""><?php _e('All Templates', 'recruitgo-calculator'); ?></option>
                <option value="custom"><?php _e('Custom Templates', 'recruitgo-calculator'); ?></option>
                <option value="default"><?php _e('Default Templates', 'recruitgo-calculator'); ?></option>
            </select>
            <button class="button" id="filter-button"><?php _e('Filter', 'recruitgo-calculator'); ?></button>
        </div> -->
        <div class="tablenav-pages">
            <span class="displaying-num"><?php printf(_n('%s item', '%s items', count($templates), 'recruitgo-calculator'), number_format_i18n(count($templates))); ?></span>
        </div>
        <br class="clear">
    </div>
    
    <!-- Template Grid Layout -->
    <div class="rgcc-templates-grid">
        <?php if (empty($templates)) : ?>
            <div class="rgcc-empty-templates">
                <p><?php _e('No templates found.', 'recruitgo-calculator'); ?></p>
            </div>
        <?php else : ?>
            <?php foreach ($templates as $template) : 
                $template_settings = json_decode($template->settings, true);
                $bg_color = isset($template_settings['main_bg_color']) ? $template_settings['main_bg_color'] : '#ffffff';
                $button_color = isset($template_settings['button_bg_color']) ? $template_settings['button_bg_color'] : '#0073aa';
                $header_color = isset($template_settings['header_bg_color']) ? $template_settings['header_bg_color'] : '#f5f5f5';
                $layout_style = isset($template_settings['layout_style']) ? $template_settings['layout_style'] : 'columns';
                $has_preview = isset($template_settings['preview_html']) && !empty($template_settings['preview_html']);
            ?>
                <div class="rgcc-template-card" data-category="<?php echo esc_attr($template->category); ?>" data-default="<?php echo esc_attr($template->is_default); ?>">
                    <div class="rgcc-template-preview" style="background-color: <?php echo esc_attr($bg_color); ?>;">
                        <?php if ($has_preview) : ?>
                            <!-- Actual template preview HTML from saved data -->
                            <div class="rgcc-actual-preview">
                                <?php 
                                // Render a scaled-down version of the preview
                                echo '<div class="rgcc-preview-scaled">' . $template_settings['preview_html'] . '</div>';
                                ?>
                            </div>
                        <?php else : ?>
                            <!-- Generic template thumbnail preview -->
                            <div class="rgcc-template-thumbnail">
                                <div class="rgcc-thumbnail-header" style="background-color: <?php echo esc_attr($header_color); ?>;">
                                    <div class="rgcc-thumbnail-title"></div>
                                </div>
                                
                                <?php if ($layout_style === 'columns') : ?>
                                <div class="rgcc-thumbnail-columns">
                                    <div class="rgcc-thumbnail-column rgcc-thumbnail-fields">
                                        <div class="rgcc-thumbnail-field"></div>
                                        <div class="rgcc-thumbnail-field"></div>
                                    </div>
                                    <div class="rgcc-thumbnail-column rgcc-thumbnail-results">
                                        <div class="rgcc-thumbnail-result"></div>
                                        <div class="rgcc-thumbnail-result"></div>
                                        <div class="rgcc-thumbnail-button" style="background-color: <?php echo esc_attr($button_color); ?>;"></div>
                                    </div>
                                </div>
                                <?php else : ?>
                                <div class="rgcc-thumbnail-stacked">
                                    <div class="rgcc-thumbnail-fields">
                                        <div class="rgcc-thumbnail-field"></div>
                                        <div class="rgcc-thumbnail-field"></div>
                                    </div>
                                    <div class="rgcc-thumbnail-results">
                                        <div class="rgcc-thumbnail-result"></div>
                                        <div class="rgcc-thumbnail-result"></div>
                                        <div class="rgcc-thumbnail-button" style="background-color: <?php echo esc_attr($button_color); ?>;"></div>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="rgcc-template-info">
                        <h3 class="rgcc-template-name">
                            <?php echo esc_html($template->name); ?>
                            <?php if ($template->is_default) : ?>
                            <span class="rgcc-template-default"><?php _e('Default', 'recruitgo-calculator'); ?></span>
                            <?php endif; ?>
                        </h3>
                        
                        <?php if (!empty($template->calculator_name) || isset($template_settings['calculator_id'])) : ?>
                        <div class="rgcc-template-calculator">
                            <?php 
                            $calculator_name = !empty($template->calculator_name) 
                                ? $template->calculator_name 
                                : (isset($template_settings['calculator_id']) 
                                    ? $wpdb->get_var($wpdb->prepare("SELECT name FROM $calculators_table WHERE id = %d", $template_settings['calculator_id'])) 
                                    : __('Any Calculator', 'recruitgo-calculator'));
                            
                            if (!empty($calculator_name)) {
                                printf(__('For: %s', 'recruitgo-calculator'), '<strong>' . esc_html($calculator_name) . '</strong>');
                            } else {
                                _e('For: Any Calculator', 'recruitgo-calculator');
                            }
                            ?>
                        </div>
                        <?php endif; ?>
                        
                        <div class="rgcc-template-description">
                            <?php 
                            if (!empty($template->description)) {
                                echo wp_kses_post(wpautop($template->description));
                            } else {
                                _e('No description available.', 'recruitgo-calculator');
                            }
                            ?>
                        </div>
                        
                        <div class="rgcc-template-actions">
                            <a href="<?php echo admin_url('admin.php?page=cost-calculator-template-editor&template_id=' . $template->id); ?>" class="button"><?php _e('Edit', 'recruitgo-calculator'); ?></a>
                            
                            <?php if (!$template->is_default) : ?>
                            <a href="<?php echo wp_nonce_url(admin_url('admin.php?page=cost-calculator-templates&action=delete&template_id=' . $template->id), 'delete_template_' . $template->id); ?>" class="button button-link-delete" onclick="return confirm('<?php esc_attr_e('Are you sure you want to delete this template?', 'recruitgo-calculator'); ?>');"><?php _e('Delete', 'recruitgo-calculator'); ?></a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<style>
/* Grid Layout for Templates */
.rgcc-templates-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 20px;
    margin-top: 20px;
}

.rgcc-template-card {
    border: 1px solid #ddd;
    border-radius: 5px;
    overflow: hidden;
    background-color: #fff;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    transition: box-shadow 0.3s ease, transform 0.3s ease;
}

.rgcc-template-card:hover {
    box-shadow: 0 3px 8px rgba(0,0,0,0.15);
    transform: translateY(-2px);
}

.rgcc-template-preview {
    padding: 15px;
    min-height: 180px;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
}

.rgcc-template-thumbnail {
    width: 100%;
    height: 150px;
    position: relative;
}

.rgcc-thumbnail-header {
    padding: 10px;
    margin-bottom: 10px;
    border-radius: 3px;
}

.rgcc-thumbnail-title {
    height: 10px;
    width: 70%;
    background-color: rgba(0,0,0,0.1);
    border-radius: 2px;
}

.rgcc-thumbnail-columns {
    display: flex;
    gap: 10px;
    height: calc(100% - 30px);
}

.rgcc-thumbnail-column {
    flex: 1;
    display: flex;
    flex-direction: column;
}

.rgcc-thumbnail-field,
.rgcc-thumbnail-result {
    background-color: rgba(0,0,0,0.05);
    height: 20px;
    margin-bottom: 10px;
    border-radius: 2px;
}

.rgcc-thumbnail-button {
    height: 25px;
    border-radius: 3px;
    margin-top: auto;
}

.rgcc-thumbnail-stacked {
    height: calc(100% - 30px);
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.rgcc-thumbnail-fields,
.rgcc-thumbnail-results {
    flex: 1;
}

.rgcc-template-info {
    padding: 15px;
    border-top: 1px solid #ddd;
}

.rgcc-template-name {
    margin: 0 0 10px 0;
    font-size: 16px;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.rgcc-template-default {
    font-size: 11px;
    background-color: #0073aa;
    color: #fff;
    padding: 2px 6px;
    border-radius: 3px;
    font-weight: normal;
    margin-left: 5px;
}

.rgcc-template-calculator {
    margin-bottom: 8px;
    font-size: 13px;
    color: #555;
    padding: 4px 8px;
    background-color: #f0f7fc;
    border-radius: 3px;
    display: inline-block;
}

.rgcc-template-description {
    color: #555;
    font-size: 13px;
    margin-bottom: 15px;
    max-height: 100px;
    overflow-y: auto;
}

.rgcc-template-actions {
    display: flex;
    gap: 10px;
}

.rgcc-actual-preview {
    width: 100%;
    height: 180px;
    overflow: hidden;
    position: relative;
}

.rgcc-preview-scaled {
    transform: scale(0.4);
    transform-origin: top left;
    width: 250%;
    height: 250%;
    overflow: hidden;
}

.rgcc-preview-scaled .rgcc-preview-calculator {
    max-width: none !important;
}

.rgcc-template-calculator strong {
    color: #0073aa;
}

.rgcc-empty-templates {
    grid-column: 1 / -1;
    padding: 20px;
    text-align: center;
    background-color: #f9f9f9;
    border: 1px solid #ddd;
    border-radius: 5px;
}
</style>

<script type="text/javascript">
jQuery(document).ready(function($) {
    $('#filter-button').on('click', function() {
        var filterValue = $('#template-filter').val();
        
        if (filterValue === '') {
            // Show all templates
            $('.rgcc-template-card').show();
        } else if (filterValue === 'custom') {
            // Show only custom templates
            $('.rgcc-template-card[data-default="0"]').show();
            $('.rgcc-template-card[data-default="1"]').hide();
        } else if (filterValue === 'default') {
            // Show only default templates
            $('.rgcc-template-card[data-default="1"]').show();
            $('.rgcc-template-card[data-default="0"]').hide();
        }
    });
});
</script>