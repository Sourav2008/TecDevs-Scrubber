<?php
/**
 * TecDevs Scrubber - Admin Interface
 * Handles all admin UI, AJAX, and file operations
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class TDCP_Admin {
    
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
     * Constructor
     */
    private function __construct() {
        add_action('admin_menu', array($this, 'add_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_assets'));
        
        // AJAX handlers
        add_action('wp_ajax_tdcp_run_scan', array($this, 'ajax_run_scan'));
        add_action('wp_ajax_tdcp_quarantine_media', array($this, 'ajax_quarantine_media'));
        add_action('wp_ajax_tdcp_restore_media', array($this, 'ajax_restore_media'));
    }
    
    /**
     * Add admin menu
     */
    public function add_menu() {
        add_menu_page(
            __('TecDevs Scrubber', 'tecdevs-scrubber'),
            __('TecDevs Scrubber', 'tecdevs-scrubber'),
            'manage_options',
            'tecdevs-scrubber',
            array($this, 'render_page'),
            'dashicons-images-alt2',
            65
        );
    }
    
    /**
     * Enqueue assets
     */
    public function enqueue_assets($hook) {
        if ($hook !== 'toplevel_page_tecdevs-scrubber') {
            return;
        }
        
        wp_enqueue_style(
            'tdcp-admin-css',
            TDCP_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            TDCP_VERSION
        );
        
        wp_enqueue_script(
            'tdcp-admin-js',
            TDCP_PLUGIN_URL . 'assets/js/admin.js',
            array('jquery'),
            TDCP_VERSION,
            true
        );
        
        wp_localize_script('tdcp-admin-js', 'tdcpAjax', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('tdcp_nonce'),
            'strings' => array(
                'scanning' => __('Scanning...', 'tecdevs-scrubber'),
                'complete' => __('Scan complete!', 'tecdevs-scrubber'),
                'error' => __('An error occurred. Please try again.', 'tecdevs-scrubber'),
                'confirm_quarantine' => __('Move selected media to quarantine?', 'tecdevs-scrubber'),
                'confirm_restore' => __('Restore this media file?', 'tecdevs-scrubber')
            )
        ));
    }
    
    /**
     * Render admin page
     */
    public function render_page() {
        $active_tab = isset($_GET['tab']) ? sanitize_key($_GET['tab']) : 'unused';
        ?>
        <div class="wrap tdcp-admin-wrap">
            <h1><?php _e('TecDevs Scrubber', 'tecdevs-scrubber'); ?></h1>
            
            <h2 class="nav-tab-wrapper">
                <a href="?page=tecdevs-scrubber&tab=unused" 
                   class="nav-tab <?php echo $active_tab === 'unused' ? 'nav-tab-active' : ''; ?>">
                    <?php _e('Unused Media', 'tecdevs-scrubber'); ?>
                </a>
                <a href="?page=tecdevs-scrubber&tab=quarantined" 
                   class="nav-tab <?php echo $active_tab === 'quarantined' ? 'nav-tab-active' : ''; ?>">
                    <?php _e('Quarantined', 'tecdevs-scrubber'); ?>
                </a>
            </h2>
            
            <div class="tdcp-tab-content">
                <?php
                if ($active_tab === 'unused') {
                    $this->render_unused_tab();
                } else {
                    $this->render_quarantined_tab();
                }
                ?>
            </div>
        </div>
        <?php
    }
    
    /**
     * Render unused tab
     */
    private function render_unused_tab() {
        ?>
        <div class="tdcp-scan-section">
            <h2><?php _e('Scan Media Library', 'tecdevs-scrubber'); ?></h2>
            <p><?php _e('Click the button below to scan your media library for unused files.', 'tecdevs-scrubber'); ?></p>
            
            <button type="button" id="tdcp-run-scan" class="button button-primary button-hero">
                <span class="dashicons dashicons-search"></span>
                <?php _e('Run Deep Scan', 'tecdevs-scrubber'); ?>
            </button>
            
            <div id="tdcp-scan-progress" style="display: none;">
                <div class="tdcp-progress-bar">
                    <div class="tdcp-progress-fill"></div>
                </div>
                <p class="tdcp-progress-text"></p>
            </div>
        </div>
        
        <div id="tdcp-results-section">
            <?php
            $unused_ids = get_transient('tdcp_scan_results');
            
            if ($unused_ids && is_array($unused_ids) && !empty($unused_ids)) {
                echo '<h2>' . __('Unused Media Files', 'tecdevs-scrubber') . '</h2>';
                echo '<p>' . sprintf(__('Found %d unused media files.', 'tecdevs-scrubber'), count($unused_ids)) . '</p>';
                
                $table = new TDCP_List_Table('unused');
                $table->prepare_items();
                $table->display();
            } else {
                echo '<p>' . __('No scan results yet. Click "Run Deep Scan" to start.', 'tecdevs-scrubber') . '</p>';
            }
            ?>
        </div>
        
        <div class="tdcp-pro-features">
            <h3><?php _e('Unlock Pro Features', 'tecdevs-scrubber'); ?></h3>
            <ul>
                <li><span class="dashicons dashicons-yes"></span> <?php _e('Permanent file deletion', 'tecdevs-scrubber'); ?></li>
                <li><span class="dashicons dashicons-yes"></span> <?php _e('Filesystem orphan scan', 'tecdevs-scrubber'); ?></li>
                <li><span class="dashicons dashicons-yes"></span> <?php _e('Divi Builder deep scanning', 'tecdevs-scrubber'); ?></li>
                <li><span class="dashicons dashicons-yes"></span> <?php _e('Beaver Builder support', 'tecdevs-scrubber'); ?></li>
                <li><span class="dashicons dashicons-yes"></span> <?php _e('Priority support', 'tecdevs-scrubber'); ?></li>
            </ul>
            <a href="https://tecdevs.com/scrubber-pro" target="_blank" class="button button-primary">
                <?php _e('Upgrade to Pro', 'tecdevs-scrubber'); ?>
            </a>
        </div>
        <?php
    }
    
    /**
     * Render quarantined tab
     */
    private function render_quarantined_tab() {
        ?>
        <h2><?php _e('Quarantined Media', 'tecdevs-scrubber'); ?></h2>
        <p><?php _e('Files moved to quarantine can be restored at any time.', 'tecdevs-scrubber'); ?></p>
        
        <?php
        $table = new TDCP_List_Table('quarantined');
        $table->prepare_items();
        $table->display();
        ?>
        <?php
    }
    
    /**
     * AJAX: Run scan
     */
    public function ajax_run_scan() {
        check_ajax_referer('tdcp_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Permission denied.', 'tecdevs-scrubber')));
        }
        
        $offset = isset($_POST['offset']) ? intval($_POST['offset']) : 0;
        
        // First batch - clear old results
        if ($offset === 0) {
            delete_transient('tdcp_scan_results');
        }
        
        $scanner = TDCP_Scanner::get_instance();
        $result = $scanner->scan_batch($offset);
        
        wp_send_json_success($result);
    }
    
    /**
     * AJAX: Quarantine media
     */
    public function ajax_quarantine_media() {
        check_ajax_referer('tdcp_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Permission denied.', 'tecdevs-scrubber')));
        }
        
        $media_ids = isset($_POST['media_ids']) ? array_map('intval', $_POST['media_ids']) : array();
        
        if (empty($media_ids)) {
            wp_send_json_error(array('message' => __('No media selected.', 'tecdevs-scrubber')));
        }
        
        $quarantined = 0;
        
        foreach ($media_ids as $media_id) {
            if ($this->quarantine_media($media_id)) {
                $quarantined++;
            }
        }
        
        // Clear scan results
        delete_transient('tdcp_scan_results');
        
        wp_send_json_success(array(
            'message' => sprintf(__('%d file(s) moved to quarantine.', 'tecdevs-scrubber'), $quarantined)
        ));
    }
    
    /**
     * Quarantine single media
     */
    private function quarantine_media($attachment_id) {
        $file_path = get_attached_file($attachment_id);
        
        if (!file_exists($file_path)) {
            return false;
        }
        
        // Get upload directory info
        $upload_dir = wp_upload_dir();
        $base_dir = $upload_dir['basedir'];
        
        // Calculate relative path
        $relative_path = str_replace($base_dir, '', $file_path);
        
        // Create quarantine path
        $quarantine_path = TDCP_QUARANTINE_DIR . ltrim($relative_path, '/');
        $quarantine_dir = dirname($quarantine_path);
        
        // Create directory
        if (!file_exists($quarantine_dir)) {
            wp_mkdir_p($quarantine_dir);
        }
        
        // Move main file
        if (!rename($file_path, $quarantine_path)) {
            return false;
        }
        
        // Move all thumbnails
        $metadata = wp_get_attachment_metadata($attachment_id);
        if (isset($metadata['sizes']) && is_array($metadata['sizes'])) {
            $file_dir = dirname($file_path);
            $quarantine_file_dir = dirname($quarantine_path);
            
            foreach ($metadata['sizes'] as $size) {
                $thumb_file = $file_dir . '/' . $size['file'];
                $quarantine_thumb = $quarantine_file_dir . '/' . $size['file'];
                
                if (file_exists($thumb_file)) {
                    @rename($thumb_file, $quarantine_thumb);
                }
            }
        }
        
        // Update database
        wp_update_post(array(
            'ID' => $attachment_id,
            'post_status' => 'tdcp_quarantine'
        ));
        
        // Store original path
        update_post_meta($attachment_id, '_tdcp_quarantine_path', $file_path);
        update_post_meta($attachment_id, '_tdcp_quarantine_date', current_time('mysql'));
        
        return true;
    }
    
    /**
     * AJAX: Restore media
     */
    public function ajax_restore_media() {
        check_ajax_referer('tdcp_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Permission denied.', 'tecdevs-scrubber')));
        }
        
        $media_id = isset($_POST['media_id']) ? intval($_POST['media_id']) : 0;
        
        if (!$media_id) {
            wp_send_json_error(array('message' => __('Invalid media ID.', 'tecdevs-scrubber')));
        }
        
        if ($this->restore_media($media_id)) {
            wp_send_json_success(array(
                'message' => __('Media restored successfully.', 'tecdevs-scrubber')
            ));
        } else {
            wp_send_json_error(array(
                'message' => __('Failed to restore media.', 'tecdevs-scrubber')
            ));
        }
    }
    
    /**
     * Restore single media
     */
    private function restore_media($attachment_id) {
        $original_path = get_post_meta($attachment_id, '_tdcp_quarantine_path', true);
        
        if (!$original_path) {
            return false;
        }
        
        // Get upload directory info
        $upload_dir = wp_upload_dir();
        $base_dir = $upload_dir['basedir'];
        
        // Calculate quarantine path
        $relative_path = str_replace($base_dir, '', $original_path);
        $quarantine_path = TDCP_QUARANTINE_DIR . ltrim($relative_path, '/');
        
        if (!file_exists($quarantine_path)) {
            return false;
        }
        
        // Create original directory if needed
        $original_dir = dirname($original_path);
        if (!file_exists($original_dir)) {
            wp_mkdir_p($original_dir);
        }
        
        // Move main file back
        if (!rename($quarantine_path, $original_path)) {
            return false;
        }
        
        // Move thumbnails back
        $metadata = wp_get_attachment_metadata($attachment_id);
        if (isset($metadata['sizes']) && is_array($metadata['sizes'])) {
            $quarantine_file_dir = dirname($quarantine_path);
            $original_file_dir = dirname($original_path);
            
            foreach ($metadata['sizes'] as $size) {
                $quarantine_thumb = $quarantine_file_dir . '/' . $size['file'];
                $original_thumb = $original_file_dir . '/' . $size['file'];
                
                if (file_exists($quarantine_thumb)) {
                    @rename($quarantine_thumb, $original_thumb);
                }
            }
        }
        
        // Update database
        wp_update_post(array(
            'ID' => $attachment_id,
            'post_status' => 'inherit'
        ));
        
        // Remove quarantine meta
        delete_post_meta($attachment_id, '_tdcp_quarantine_path');
        delete_post_meta($attachment_id, '_tdcp_quarantine_date');
        
        return true;
    }
}