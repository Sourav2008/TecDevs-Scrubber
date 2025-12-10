<?php
/**
 * Plugin Name: TecDevs Scrubber
 * Plugin URI: https://tecdevs.com
 * Description: Safely detect, report, and quarantine unused WordPress media attachments with specialized Elementor scanning.
 * Version: 1.0.0
 * Author: Sourav Chowdhury - TecDevs
 * Author URI: https://tecdevs.com
 * Text Domain: tecdevs-scrubber
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('TDCP_VERSION', '1.0.0');
define('TDCP_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('TDCP_PLUGIN_URL', plugin_dir_url(__FILE__));
define('TDCP_PLUGIN_BASENAME', plugin_basename(__FILE__));
define('TDCP_QUARANTINE_DIR', WP_CONTENT_DIR . '/uploads/tdcp-quarantine/');

/**
 * Main Plugin Class - TecDevs Scrubber
 */
class TecDevs_Scrubber {
    
    /**
     * Single instance of the class
     */
    private static $instance = null;
    
    /**
     * Get single instance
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
        $this->load_dependencies();
        $this->init_hooks();
    }
    
    /**
     * Load required files
     */
    private function load_dependencies() {
        require_once TDCP_PLUGIN_DIR . 'includes/class-tdcp-scanner.php';
        require_once TDCP_PLUGIN_DIR . 'includes/class-tdcp-list-table.php';
        require_once TDCP_PLUGIN_DIR . 'includes/class-tdcp-admin.php';
    }
    
    /**
     * Initialize hooks
     */
    private function init_hooks() {
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        
        add_action('plugins_loaded', array($this, 'init'));
        add_action('init', array($this, 'register_post_status'));
    }
    
    /**
     * Register custom post status for quarantined media
     */
    public function register_post_status() {
        register_post_status('tdcp_quarantine', array(
            'label'                     => _x('Quarantined', 'post status', 'tecdevs-scrubber'),
            'public'                    => false,
            'exclude_from_search'       => true,
            'show_in_admin_all_list'    => false,
            'show_in_admin_status_list' => true,
            'label_count'               => _n_noop('Quarantined <span class="count">(%s)</span>', 'Quarantined <span class="count">(%s)</span>', 'tecdevs-scrubber')
        ));
    }
    
    /**
     * Initialize plugin
     */
    public function init() {
        // Load text domain
        load_plugin_textdomain('tecdevs-scrubber', false, dirname(TDCP_PLUGIN_BASENAME) . '/languages');
        
        // Initialize admin interface
        if (is_admin()) {
            TDCP_Admin::get_instance();
        }
    }
    
    /**
     * Plugin activation
     */
    public function activate() {
        // Create quarantine directory
        if (!file_exists(TDCP_QUARANTINE_DIR)) {
            wp_mkdir_p(TDCP_QUARANTINE_DIR);
            
            // Create .htaccess to protect directory
            $htaccess_content = "Order deny,allow\nDeny from all";
            @file_put_contents(TDCP_QUARANTINE_DIR . '.htaccess', $htaccess_content);
            
            // Create index.php
            @file_put_contents(TDCP_QUARANTINE_DIR . 'index.php', '<?php // Silence is golden');
        }
        
        // Set default options
        add_option('tdcp_version', TDCP_VERSION);
        add_option('tdcp_activation_date', current_time('mysql'));
    }
    
    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Clean up transients
        delete_transient('tdcp_scan_results');
        delete_transient('tdcp_scan_progress');
    }
}

/**
 * Initialize the plugin
 */
function tdcp_init() {
    return TecDevs_Scrubber::get_instance();
}

// Start the plugin
tdcp_init();