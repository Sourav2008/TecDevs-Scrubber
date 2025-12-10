<?php
/**
 * TecDevs Scrubber - List Table Class
 * Extends WP_List_Table for displaying results
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('WP_List_Table')) {
    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class TDCP_List_Table extends WP_List_Table {
    
    /**
     * Table type (unused or quarantined)
     */
    private $table_type;
    
    /**
     * Constructor
     */
    public function __construct($type = 'unused') {
        $this->table_type = $type;
        
        parent::__construct(array(
            'singular' => 'media',
            'plural' => 'media',
            'ajax' => true
        ));
    }
    
    /**
     * Get columns
     */
    public function get_columns() {
        $columns = array(
            'cb' => '<input type="checkbox" />',
            'thumbnail' => __('Preview', 'tecdevs-scrubber'),
            'title' => __('File Name', 'tecdevs-scrubber'),
            'size' => __('File Size', 'tecdevs-scrubber'),
            'date' => __('Date', 'tecdevs-scrubber')
        );
        
        if ($this->table_type === 'quarantined') {
            $columns['actions'] = __('Actions', 'tecdevs-scrubber');
        }
        
        return $columns;
    }
    
    /**
     * Get bulk actions
     */
    public function get_bulk_actions() {
        $actions = array();
        
        if ($this->table_type === 'unused') {
            $actions['quarantine'] = __('Move to Quarantine', 'tecdevs-scrubber');
        }
        
        return $actions;
    }
    
    /**
     * Prepare items
     */
    public function prepare_items() {
        $columns = $this->get_columns();
        $hidden = array();
        $sortable = array();
        
        $this->_column_headers = array($columns, $hidden, $sortable);
        
        $per_page = 20;
        $current_page = $this->get_pagenum();
        
        if ($this->table_type === 'unused') {
            $items = $this->get_unused_media();
        } else {
            $items = $this->get_quarantined_media();
        }
        
        $total_items = count($items);
        
        $this->items = array_slice($items, ($current_page - 1) * $per_page, $per_page);
        
        $this->set_pagination_args(array(
            'total_items' => $total_items,
            'per_page' => $per_page,
            'total_pages' => ceil($total_items / $per_page)
        ));
    }
    
    /**
     * Get unused media
     */
    private function get_unused_media() {
        $unused_ids = get_transient('tdcp_scan_results');
        
        if (!$unused_ids || !is_array($unused_ids)) {
            return array();
        }
        
        $items = array();
        
        foreach ($unused_ids as $attachment_id) {
            $post = get_post($attachment_id);
            
            if (!$post) {
                continue;
            }
            
            $file_path = get_attached_file($attachment_id);
            $file_size = ($file_path && file_exists($file_path)) ? filesize($file_path) : 0;
            
            $items[] = array(
                'ID' => $attachment_id,
                'title' => get_the_title($attachment_id),
                'filename' => basename($file_path ? $file_path : ''),
                'size' => $file_size,
                'date' => get_the_date('Y-m-d H:i', $attachment_id),
                'url' => wp_get_attachment_url($attachment_id)
            );
        }
        
        return $items;
    }
    
    /**
     * Get quarantined media
     */
    private function get_quarantined_media() {
        global $wpdb;
        
        $query = "SELECT ID FROM {$wpdb->posts} 
                  WHERE post_type = 'attachment' 
                  AND post_status = 'tdcp_quarantine' 
                  ORDER BY post_date DESC";
        
        $results = $wpdb->get_col($query);
        
        if (empty($results)) {
            return array();
        }
        
        $items = array();
        
        foreach ($results as $attachment_id) {
            $original_path = get_post_meta($attachment_id, '_tdcp_quarantine_path', true);
            $quarantine_date = get_post_meta($attachment_id, '_tdcp_quarantine_date', true);
            
            $file_size = 0;
            if ($original_path && file_exists($original_path)) {
                $file_size = filesize($original_path);
            }
            
            $items[] = array(
                'ID' => $attachment_id,
                'title' => get_the_title($attachment_id),
                'filename' => basename($original_path ? $original_path : ''),
                'size' => $file_size,
                'date' => $quarantine_date ? $quarantine_date : get_the_date('Y-m-d H:i', $attachment_id),
                'url' => ''
            );
        }
        
        return $items;
    }
    
    /**
     * Column: Checkbox
     */
    public function column_cb($item) {
        if ($this->table_type === 'unused') {
            return sprintf('<input type="checkbox" name="media[]" value="%d" />', $item['ID']);
        }
        return '';
    }
    
    /**
     * Column: Thumbnail
     */
    public function column_thumbnail($item) {
        if ($this->table_type === 'unused' && $item['url']) {
            $thumb = wp_get_attachment_image($item['ID'], 'thumbnail');
            return $thumb ? $thumb : '<span class="dashicons dashicons-format-image"></span>';
        }
        return '<span class="dashicons dashicons-format-image" style="font-size: 50px; color: #ccc;"></span>';
    }
    
    /**
     * Column: Title
     */
    public function column_title($item) {
        $output = '<strong>' . esc_html($item['title']) . '</strong><br>';
        $output .= '<small>' . esc_html($item['filename']) . '</small>';
        return $output;
    }
    
    /**
     * Column: Size
     */
    public function column_size($item) {
        return size_format($item['size'], 2);
    }
    
    /**
     * Column: Date
     */
    public function column_date($item) {
        if ($this->table_type === 'quarantined') {
            return __('Quarantined:', 'tecdevs-scrubber') . '<br>' . esc_html($item['date']);
        }
        return esc_html($item['date']);
    }
    
    /**
     * Column: Actions
     */
    public function column_actions($item) {
        $output = '<button type="button" class="button tdcp-restore-btn" data-id="' . $item['ID'] . '">';
        $output .= __('Restore', 'tecdevs-scrubber');
        $output .= '</button> ';
        
        $output .= '<a href="https://tecdevs.com/scrubber-pro" target="_blank" class="button button-secondary tdcp-pro-btn" title="' . __('Pro Feature', 'tecdevs-scrubber') . '">';
        $output .= '<span class="dashicons dashicons-lock"></span> ';
        $output .= '<span>' . __('Delete Permanently', 'tecdevs-scrubber') . '</span>';
        $output .= '</a>';
        
        return $output;
    }
    
    /**
     * Display no items message
     */
    public function no_items() {
        if ($this->table_type === 'unused') {
            _e('No unused media found. Run a scan to check your media library.', 'tecdevs-scrubber');
        } else {
            _e('No quarantined media. Media moved to quarantine will appear here.', 'tecdevs-scrubber');
        }
    }
    
    /**
     * Extra tablenav
     */
    protected function extra_tablenav($which) {
        if ($which === 'top' && $this->table_type === 'unused' && $this->has_items()) {
            echo '<div class="alignleft actions">';
            echo '<button type="button" id="tdcp-quarantine-selected" class="button button-primary">';
            _e('Move Selected to Quarantine', 'tecdevs-scrubber');
            echo '</button>';
            echo '</div>';
        }
    }
}