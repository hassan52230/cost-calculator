<?php
/**
 * Leads admin page
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap cost-calculator-admin">
    <h1><?php _e('Calculator Leads', 'cost-calculator'); ?></h1>
    
    <?php if (isset($message)) : ?>
        <div class="notice notice-success is-dismissible">
            <p><?php echo esc_html($message); ?></p>
        </div>
    <?php endif; ?>
    
    <?php if (empty($leads)) : ?>
        <div class="notice notice-info">
            <p><?php _e('No leads have been collected yet.', 'cost-calculator'); ?></p>
        </div>
    <?php else : ?>
        <div class="tablenav top">
            <div class="alignleft actions">
                <a href="<?php echo esc_url(admin_url('admin.php?page=cost-calculator-leads&action=export-csv')); ?>" class="button">
                    <?php _e('Export to CSV', 'cost-calculator'); ?>
                </a>
            </div>
            
            <?php if ($total_pages > 1) : ?>
                <div class="tablenav-pages">
                    <span class="displaying-num">
                        <?php printf(_n('%s lead', '%s leads', $total_leads, 'cost-calculator'), number_format_i18n($total_leads)); ?>
                    </span>
                    
                    <span class="pagination-links">
                        <?php
                        // First page
                        if ($current_page > 1) {
                            echo '<a class="first-page button" href="' . esc_url(add_query_arg('paged', 1)) . '"><span class="screen-reader-text">' . __('First page', 'cost-calculator') . '</span><span aria-hidden="true">&laquo;</span></a>';
                        } else {
                            echo '<span class="tablenav-pages-navspan button disabled" aria-hidden="true">&laquo;</span>';
                        }
                        
                        // Previous page
                        if ($current_page > 1) {
                            echo '<a class="prev-page button" href="' . esc_url(add_query_arg('paged', $current_page - 1)) . '"><span class="screen-reader-text">' . __('Previous page', 'cost-calculator') . '</span><span aria-hidden="true">&lsaquo;</span></a>';
                        } else {
                            echo '<span class="tablenav-pages-navspan button disabled" aria-hidden="true">&lsaquo;</span>';
                        }
                        ?>
                        
                        <span class="paging-input">
                            <label for="current-page-selector" class="screen-reader-text"><?php _e('Current Page', 'cost-calculator'); ?></label>
                            <input class="current-page" id="current-page-selector" type="text" name="paged" value="<?php echo esc_attr($current_page); ?>" size="1" aria-describedby="table-paging">
                            <span class="tablenav-paging-text"> <?php _e('of', 'cost-calculator'); ?> <span class="total-pages"><?php echo number_format_i18n($total_pages); ?></span></span>
                        </span>
                        
                        <?php
                        // Next page
                        if ($current_page < $total_pages) {
                            echo '<a class="next-page button" href="' . esc_url(add_query_arg('paged', $current_page + 1)) . '"><span class="screen-reader-text">' . __('Next page', 'cost-calculator') . '</span><span aria-hidden="true">&rsaquo;</span></a>';
                        } else {
                            echo '<span class="tablenav-pages-navspan button disabled" aria-hidden="true">&rsaquo;</span>';
                        }
                        
                        // Last page
                        if ($current_page < $total_pages) {
                            echo '<a class="last-page button" href="' . esc_url(add_query_arg('paged', $total_pages)) . '"><span class="screen-reader-text">' . __('Last page', 'cost-calculator') . '</span><span aria-hidden="true">&raquo;</span></a>';
                        } else {
                            echo '<span class="tablenav-pages-navspan button disabled" aria-hidden="true">&raquo;</span>';
                        }
                        ?>
                    </span>
                </div>
            <?php endif; ?>
            
            <br class="clear">
        </div>
        
        <table class="wp-list-table widefat fixed striped leads-table">
            <thead>
                <tr>
                    <th class="id-column"><?php _e('ID', 'cost-calculator'); ?></th>
                    <th class="email-column"><?php _e('Email', 'cost-calculator'); ?></th>
                    <th class="calculator-column"><?php _e('Calculator', 'cost-calculator'); ?></th>
                    <th class="date-column"><?php _e('Date', 'cost-calculator'); ?></th>
                    <th class="status-column"><?php _e('Status', 'cost-calculator'); ?></th>
                    <th class="summary-column"><?php _e('Summary', 'cost-calculator'); ?></th>
                    <th class="actions-column"><?php _e('Actions', 'cost-calculator'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($leads as $lead) : ?>
                    <tr>
                        <td class="id-column"><?php echo esc_html($lead['id']); ?></td>
                        <td class="email-column"><?php echo esc_html($lead['email']); ?></td>
                        <td class="calculator-column">
                            <?php 
                            if (isset($calculator_names[$lead['calculator_id']])) {
                                echo esc_html($calculator_names[$lead['calculator_id']]);
                            } else {
                                echo esc_html($lead['calculator_id']) . ' ' . __('(deleted)', 'cost-calculator');
                            }
                            ?>
                        </td>
                        <td class="date-column"><?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($lead['date_created']))); ?></td>
                        <td class="status-column">
                            <?php 
                            $status = $lead['status'] ?: 'new';
                            $status_label = '';
                            
                            switch ($status) {
                                case 'new':
                                    $status_label = '<span class="status-new">' . __('New', 'cost-calculator') . '</span>';
                                    break;
                                case 'contacted':
                                    $status_label = '<span class="status-contacted">' . __('Contacted', 'cost-calculator') . '</span>';
                                    break;
                                default:
                                    $status_label = '<span class="status-other">' . esc_html($status) . '</span>';
                            }
                            
                            echo $status_label;
                            ?>
                        </td>
                        <td class="summary-column">
                            <button type="button" class="button button-small toggle-summary" data-id="<?php echo esc_attr($lead['id']); ?>">
                                <?php _e('Show/Hide', 'cost-calculator'); ?>
                            </button>
                            
                            <div id="summary-<?php echo esc_attr($lead['id']); ?>" class="lead-summary" style="display:none;">
                                <?php 
                                $summary = json_decode($lead['summary'], true);
                                
                                if (!empty($summary) && is_array($summary)) {
                                    echo '<table class="summary-table">';
                                    echo '<thead><tr><th>' . __('Field', 'cost-calculator') . '</th><th>' . __('Value', 'cost-calculator') . '</th></tr></thead>';
                                    echo '<tbody>';
                                    
                                    foreach ($summary as $key => $value) {
                                        // Skip some technical fields
                                        if (in_array($key, ['action', 'nonce', 'calculator_id'])) {
                                            continue;
                                        }
                                        
                                        // Format key name
                                        $field_name = ucwords(str_replace(['_', '-'], ' ', $key));
                                        
                                        echo '<tr>';
                                        echo '<td>' . esc_html($field_name) . '</td>';
                                        echo '<td>' . esc_html($value) . '</td>';
                                        echo '</tr>';
                                    }
                                    
                                    echo '</tbody>';
                                    echo '</table>';
                                } else {
                                    echo '<p>' . __('No summary data available', 'cost-calculator') . '</p>';
                                }
                                ?>
                            </div>
                        </td>
                        <td class="actions-column">
                            <?php if ($lead['status'] !== 'contacted') : ?>
                                <a href="<?php echo esc_url(add_query_arg(['action' => 'contacted', 'lead_id' => $lead['id'], 'paged' => $current_page])); ?>" class="button button-small action-mark-contacted">
                                    <?php _e('Mark Contacted', 'cost-calculator'); ?>
                                </a>
                            <?php endif; ?>
                            
                            <a href="<?php echo esc_url(add_query_arg(['action' => 'delete', 'lead_id' => $lead['id'], 'paged' => $current_page])); ?>" class="button button-small action-delete" onclick="return confirm('<?php esc_attr_e('Are you sure you want to delete this lead?', 'cost-calculator'); ?>');">
                                <?php _e('Delete', 'cost-calculator'); ?>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <?php if ($total_pages > 1) : ?>
            <div class="tablenav bottom">
                <div class="tablenav-pages">
                    <span class="displaying-num">
                        <?php printf(_n('%s lead', '%s leads', $total_leads, 'cost-calculator'), number_format_i18n($total_leads)); ?>
                    </span>
                    
                    <span class="pagination-links">
                        <?php
                        // First page
                        if ($current_page > 1) {
                            echo '<a class="first-page button" href="' . esc_url(add_query_arg('paged', 1)) . '"><span class="screen-reader-text">' . __('First page', 'cost-calculator') . '</span><span aria-hidden="true">&laquo;</span></a>';
                        } else {
                            echo '<span class="tablenav-pages-navspan button disabled" aria-hidden="true">&laquo;</span>';
                        }
                        
                        // Previous page
                        if ($current_page > 1) {
                            echo '<a class="prev-page button" href="' . esc_url(add_query_arg('paged', $current_page - 1)) . '"><span class="screen-reader-text">' . __('Previous page', 'cost-calculator') . '</span><span aria-hidden="true">&lsaquo;</span></a>';
                        } else {
                            echo '<span class="tablenav-pages-navspan button disabled" aria-hidden="true">&lsaquo;</span>';
                        }
                        ?>
                        
                        <span class="paging-input">
                            <span class="tablenav-paging-text"><?php echo esc_html($current_page); ?> <?php _e('of', 'cost-calculator'); ?> <span class="total-pages"><?php echo number_format_i18n($total_pages); ?></span></span>
                        </span>
                        
                        <?php
                        // Next page
                        if ($current_page < $total_pages) {
                            echo '<a class="next-page button" href="' . esc_url(add_query_arg('paged', $current_page + 1)) . '"><span class="screen-reader-text">' . __('Next page', 'cost-calculator') . '</span><span aria-hidden="true">&rsaquo;</span></a>';
                        } else {
                            echo '<span class="tablenav-pages-navspan button disabled" aria-hidden="true">&rsaquo;</span>';
                        }
                        
                        // Last page
                        if ($current_page < $total_pages) {
                            echo '<a class="last-page button" href="' . esc_url(add_query_arg('paged', $total_pages)) . '"><span class="screen-reader-text">' . __('Last page', 'cost-calculator') . '</span><span aria-hidden="true">&raquo;</span></a>';
                        } else {
                            echo '<span class="tablenav-pages-navspan button disabled" aria-hidden="true">&raquo;</span>';
                        }
                        ?>
                    </span>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<style>
    .leads-table {
        margin-top: 15px;
    }
    .id-column {
        width: 50px;
    }
    .email-column {
        width: 20%;
    }
    .calculator-column {
        width: 15%;
    }
    .date-column {
        width: 15%;
    }
    .status-column {
        width: 100px;
    }
    .actions-column {
        width: 150px;
    }
    .lead-summary {
        margin-top: 10px;
        padding: 10px;
        background: #f9f9f9;
        border: 1px solid #e5e5e5;
        max-width: 500px;
    }
    .summary-table {
        width: 100%;
        border-collapse: collapse;
    }
    .summary-table th, .summary-table td {
        padding: 8px;
        text-align: left;
        border-bottom: 1px solid #e5e5e5;
    }
    .summary-table th {
        font-weight: 600;
        background-color: #f2f2f2;
    }
    .status-new {
        color: #0073aa;
        font-weight: 600;
    }
    .status-contacted {
        color: #46b450;
        font-weight: 600;
    }
    .action-delete {
        color: #a00;
    }
    .action-delete:hover {
        color: #dc3232;
        border-color: #dc3232;
    }
</style>

<script>
jQuery(document).ready(function($) {
    $('.toggle-summary').on('click', function() {
        var id = $(this).data('id');
        $('#summary-' + id).slideToggle();
    });
    
    // Handle enter key on paging input
    $('.current-page').keydown(function(e) {
        if (e.which === 13) {
            e.preventDefault();
            var page = parseInt($(this).val()) || 1;
            var maxPage = parseInt($('.total-pages').text());
            page = Math.min(Math.max(1, page), maxPage);
            window.location.href = '<?php echo esc_url(remove_query_arg('paged')); ?>&paged=' + page;
        }
    });
});
</script> 