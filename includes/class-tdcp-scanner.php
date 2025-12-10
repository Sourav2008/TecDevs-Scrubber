<?php
/**
 * TecDevs Scrubber - Scanner Engine
 * Handles deep scanning of media library
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class TDCP_Scanner {
    
    /**
     * Single instance
     */
    private static $instance = null;
    
    /**
     * Get instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Scan batch of attachments
     */
    public function scan_batch($offset = 0, $limit = 50) {
        global $wpdb;
        
        // Get total count
        $total = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'attachment'");
        
        // Get batch of attachments
        $attachments = $wpdb->get_results($wpdb->prepare(
            "SELECT ID FROM {$wpdb->posts} 
             WHERE post_type = 'attachment' 
             ORDER BY ID ASC 
             LIMIT %d OFFSET %d",
            $limit,
            $offset
        ));
        
        $unused = array();
        
        foreach ($attachments as $attachment) {
            if (!$this->is_media_used($attachment->ID)) {
                $unused[] = $attachment->ID;
            }
        }
        
        // Get existing results
        $existing = get_transient('tdcp_scan_results');
        if (!is_array($existing)) {
            $existing = array();
        }
        
        // Merge results
        $all_unused = array_merge($existing, $unused);
        
        // Save to transient
        set_transient('tdcp_scan_results', $all_unused, HOUR_IN_SECONDS);
        
        $scanned = $offset + count($attachments);
        $complete = ($scanned >= $total);
        
        return array(
            'complete' => $complete,
            'total' => intval($total),
            'scanned' => intval($scanned),
            'unused_count' => count($all_unused),
            'offset' => $offset + $limit,
            'progress' => ($total > 0) ? round(($scanned / $total) * 100) : 100
        );
    }
    
    /**
     * Check if media is used
     */
    private function is_media_used($attachment_id) {
        // Check exclusions first
        if ($this->is_excluded($attachment_id)) {
            return true;
        }
        
        // Check featured images
        if ($this->is_featured_image($attachment_id)) {
            return true;
        }
        
        // Check post content
        if ($this->is_in_post_content($attachment_id)) {
            return true;
        }
        
        // Check post meta
        if ($this->is_in_post_meta($attachment_id)) {
            return true;
        }
        
        // Check Elementor data
        if ($this->is_in_elementor($attachment_id)) {
            return true;
        }
        
        // Check theme options
        if ($this->is_in_theme_options($attachment_id)) {
            return true;
        }
        
        return false;
    }
    
    /**
     * Check if attachment is excluded
     */
    private function is_excluded($attachment_id) {
        $url = wp_get_attachment_url($attachment_id);
        
        // Site icon/favicon
        if (get_option('site_icon') == $attachment_id) {
            return true;
        }
        
        // Custom logo
        $custom_logo = get_theme_mod('custom_logo');
        if ($custom_logo == $attachment_id) {
            return true;
        }
        
        // Theme directory files
        $theme_uri = get_template_directory_uri();
        if (strpos($url, $theme_uri) !== false) {
            return true;
        }
        
        return false;
    }
    
    /**
     * Check if used as featured image
     */
    private function is_featured_image($attachment_id) {
        global $wpdb;
        
        $count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->postmeta} 
             WHERE meta_key = '_thumbnail_id' 
             AND meta_value = %d",
            $attachment_id
        ));
        
        return ($count > 0);
    }
    
    /**
     * Check if used in post content
     */
    private function is_in_post_content($attachment_id) {
        global $wpdb;
        
        $url = wp_get_attachment_url($attachment_id);
        $guid = get_post_field('guid', $attachment_id);
        
        $count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->posts} 
             WHERE post_status = 'publish' 
             AND (post_content LIKE %s OR post_content LIKE %s)",
            '%' . $wpdb->esc_like($url) . '%',
            '%' . $wpdb->esc_like($guid) . '%'
        ));
        
        return ($count > 0);
    }
    
    /**
     * Check if used in post meta
     */
    private function is_in_post_meta($attachment_id) {
        global $wpdb;
        
        $url = wp_get_attachment_url($attachment_id);
        
        $count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->postmeta} 
             WHERE meta_key NOT LIKE '_%%' 
             AND (meta_value LIKE %s OR meta_value = %d)",
            '%' . $wpdb->esc_like($url) . '%',
            $attachment_id
        ));
        
        return ($count > 0);
    }
    
    /**
     * Check if used in Elementor
     */
    private function is_in_elementor($attachment_id) {
        global $wpdb;
        
        $url = wp_get_attachment_url($attachment_id);
        
        // Get all Elementor data
        $elementor_data = $wpdb->get_results(
            "SELECT meta_value FROM {$wpdb->postmeta} 
             WHERE meta_key = '_elementor_data'"
        );
        
        foreach ($elementor_data as $data) {
            if (empty($data->meta_value)) {
                continue;
            }
            
            // Decode JSON
            $decoded = json_decode($data->meta_value, true);
            
            if (!$decoded) {
                continue;
            }
            
            // Recursive search
            if ($this->search_elementor_data($decoded, $attachment_id, $url)) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Recursively search Elementor data
     */
    private function search_elementor_data($data, $attachment_id, $url) {
        if (is_array($data)) {
            foreach ($data as $key => $value) {
                // Check for direct matches
                if ($key === 'id' && $value == $attachment_id) {
                    return true;
                }
                
                if ($key === 'url' && strpos($value, $url) !== false) {
                    return true;
                }
                
                // Recursive check
                if (is_array($value) || is_object($value)) {
                    if ($this->search_elementor_data($value, $attachment_id, $url)) {
                        return true;
                    }
                }
            }
        }
        
        return false;
    }
    
    /**
     * Check if used in theme options
     */
    private function is_in_theme_options($attachment_id) {
        global $wpdb;
        
        $url = wp_get_attachment_url($attachment_id);
        
        $count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->options} 
             WHERE (option_name LIKE 'theme_mods_%%' OR option_name LIKE 'widget_%%') 
             AND option_value LIKE %s",
            '%' . $wpdb->esc_like($url) . '%'
        ));
        
        return ($count > 0);
    }
}