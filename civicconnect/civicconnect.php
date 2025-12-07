<?php
/**
 * Plugin Name: CivicConnect Pro
 * Plugin URI: https://civicconnect.com
 * Description: Complete community management system for civic engagement, service requests, events, and public services coordination.
 * Version: 2.0.0
 * Author: CivicConnect Team
 * Author URI: https://civicconnect.com
 * Text Domain: civicconnect
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('CIVIC_VERSION', '2.0.0');
define('CIVIC_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('CIVIC_PLUGIN_URL', plugin_dir_url(__FILE__));
define('CIVIC_PLUGIN_FILE', __FILE__);

/**
 * Main CivicConnect Class
 */
class CivicConnect {

    private static $instance = null;

    /**
     * Get singleton instance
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
        $this->register_hooks();
    }

    /**
     * Load required files
     */
    private function load_dependencies() {
        // Core classes
        require_once CIVIC_PLUGIN_DIR . 'includes/class-civic-roles.php';
        require_once CIVIC_PLUGIN_DIR . 'includes/class-civic-emails.php';
        require_once CIVIC_PLUGIN_DIR . 'includes/class-civic-uploads.php';
        require_once CIVIC_PLUGIN_DIR . 'includes/class-civic-analytics.php';
        require_once CIVIC_PLUGIN_DIR . 'includes/class-civic-sms.php';
        require_once CIVIC_PLUGIN_DIR . 'includes/class-civic-payments.php';
        require_once CIVIC_PLUGIN_DIR . 'includes/class-civic-api.php';
    }

    /**
     * Register WordPress hooks
     */
    private function register_hooks() {
        // Activation and deactivation
        register_activation_hook(CIVIC_PLUGIN_FILE, array($this, 'activate'));
        register_deactivation_hook(CIVIC_PLUGIN_FILE, array($this, 'deactivate'));

        // Initialize plugin
        add_action('init', array($this, 'init'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_public_assets'));

        // Register shortcodes
        add_action('init', array($this, 'register_shortcodes'));
    }

    /**
     * Plugin activation
     */
    public function activate() {
        // Create custom post types and taxonomies
        $this->register_post_types();
        $this->register_taxonomies();
        flush_rewrite_rules();

        // Create database tables
        $this->create_database_tables();

        // Create custom roles
        Civic_Roles::create_roles();

        // Create upload directories
        $this->create_upload_directories();

        // Set default options
        $this->set_default_options();
    }

    /**
     * Plugin deactivation
     */
    public function deactivate() {
        flush_rewrite_rules();
    }

    /**
     * Initialize plugin
     */
    public function init() {
        $this->register_post_types();
        $this->register_taxonomies();

        // Initialize classes
        new Civic_Roles();
        new Civic_Emails();
        new Civic_Uploads();
        new Civic_Analytics();
        new Civic_SMS();
        new Civic_Payments();
        new Civic_API();
    }

    /**
     * Register custom post types
     */
    private function register_post_types() {
        // Events
        register_post_type('civic_event', array(
            'labels' => array(
                'name' => 'Events',
                'singular_name' => 'Event',
                'add_new' => 'Add New Event',
                'add_new_item' => 'Add New Event',
                'edit_item' => 'Edit Event',
                'view_item' => 'View Event',
                'search_items' => 'Search Events',
            ),
            'public' => true,
            'has_archive' => true,
            'menu_icon' => 'dashicons-calendar-alt',
            'supports' => array('title', 'editor', 'excerpt', 'thumbnail', 'custom-fields'),
            'show_in_rest' => true,
            'rewrite' => array('slug' => 'events'),
        ));

        // Service Requests
        register_post_type('civic_request', array(
            'labels' => array(
                'name' => 'Service Requests',
                'singular_name' => 'Request',
                'add_new' => 'Add New Request',
                'edit_item' => 'Edit Request',
                'view_item' => 'View Request',
                'search_items' => 'Search Requests',
            ),
            'public' => true,
            'has_archive' => true,
            'menu_icon' => 'dashicons-megaphone',
            'supports' => array('title', 'editor', 'thumbnail', 'custom-fields'),
            'show_in_rest' => true,
            'rewrite' => array('slug' => 'requests'),
        ));

        // Announcements
        register_post_type('civic_announcement', array(
            'labels' => array(
                'name' => 'Announcements',
                'singular_name' => 'Announcement',
                'add_new' => 'Add New Announcement',
                'edit_item' => 'Edit Announcement',
            ),
            'public' => true,
            'has_archive' => true,
            'menu_icon' => 'dashicons-megaphone',
            'supports' => array('title', 'editor', 'excerpt', 'thumbnail'),
            'show_in_rest' => true,
            'rewrite' => array('slug' => 'announcements'),
        ));

        // Public Services
        register_post_type('civic_service', array(
            'labels' => array(
                'name' => 'Public Services',
                'singular_name' => 'Service',
                'add_new' => 'Add New Service',
                'edit_item' => 'Edit Service',
            ),
            'public' => true,
            'has_archive' => true,
            'menu_icon' => 'dashicons-archive',
            'supports' => array('title', 'editor', 'thumbnail'),
            'show_in_rest' => true,
            'rewrite' => array('slug' => 'services'),
        ));
    }

    /**
     * Register taxonomies
     */
    private function register_taxonomies() {
        // Event Categories
        register_taxonomy('event_category', 'civic_event', array(
            'labels' => array(
                'name' => 'Event Categories',
                'singular_name' => 'Category',
            ),
            'hierarchical' => true,
            'show_in_rest' => true,
        ));

        // Request Categories
        register_taxonomy('request_category', 'civic_request', array(
            'labels' => array(
                'name' => 'Request Categories',
                'singular_name' => 'Category',
            ),
            'hierarchical' => true,
            'show_in_rest' => true,
        ));

        // Request Status
        register_taxonomy('request_status', 'civic_request', array(
            'labels' => array(
                'name' => 'Status',
                'singular_name' => 'Status',
            ),
            'hierarchical' => false,
            'show_in_rest' => true,
        ));

        // Request Priority
        register_taxonomy('request_priority', 'civic_request', array(
            'labels' => array(
                'name' => 'Priority',
                'singular_name' => 'Priority',
            ),
            'hierarchical' => false,
            'show_in_rest' => true,
        ));

        // Service Categories
        register_taxonomy('service_category', 'civic_service', array(
            'labels' => array(
                'name' => 'Service Categories',
                'singular_name' => 'Category',
            ),
            'hierarchical' => true,
            'show_in_rest' => true,
        ));
    }

    /**
     * Create database tables
     */
    private function create_database_tables() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();

        // SMS Log table
        $sql_sms = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}civic_sms_log (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            phone_number varchar(20) NOT NULL,
            message text NOT NULL,
            twilio_sid varchar(50),
            sent_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY phone_number (phone_number),
            KEY sent_at (sent_at)
        ) $charset_collate;";

        // API Keys table
        $sql_api_keys = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}civic_api_keys (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            api_key varchar(64) NOT NULL,
            name varchar(200),
            permission_level varchar(20) DEFAULT 'read',
            status varchar(20) DEFAULT 'active',
            last_used datetime,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY api_key (api_key)
        ) $charset_collate;";

        // Webhooks table
        $sql_webhooks = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}civic_webhooks (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            url varchar(500) NOT NULL,
            event varchar(50) NOT NULL,
            secret varchar(64) NOT NULL,
            status varchar(20) DEFAULT 'active',
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY event (event)
        ) $charset_collate;";

        // Payments table
        $sql_payments = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}civic_payments (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            stripe_payment_id varchar(100) NOT NULL,
            amount decimal(10,2) NOT NULL,
            currency varchar(3) DEFAULT 'usd',
            payment_type varchar(50),
            description text,
            customer_email varchar(200),
            customer_name varchar(200),
            status varchar(20) DEFAULT 'pending',
            paid_at datetime,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY stripe_payment_id (stripe_payment_id),
            KEY status (status)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql_sms);
        dbDelta($sql_api_keys);
        dbDelta($sql_webhooks);
        dbDelta($sql_payments);
    }

    /**
     * Create upload directories
     */
    private function create_upload_directories() {
        $upload_dir = wp_upload_dir();
        $civic_dir = $upload_dir['basedir'] . '/civicconnect';

        if (!file_exists($civic_dir)) {
            wp_mkdir_p($civic_dir);
            wp_mkdir_p($civic_dir . '/attachments');
            wp_mkdir_p($civic_dir . '/temp');
        }
    }

    /**
     * Set default options
     */
    private function set_default_options() {
        $defaults = array(
            'civic_enable_sms' => 'no',
            'civic_enable_payments' => 'no',
            'civic_enable_maps' => 'no',
            'civic_enable_calendar' => 'yes',
            'civic_enable_email' => 'yes',
            'civic_contact_email' => get_option('admin_email'),
            'civic_city' => '',
            'civic_phone' => '',
        );

        foreach ($defaults as $key => $value) {
            if (get_option($key) === false) {
                add_option($key, $value);
            }
        }
    }

    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_menu_page(
            'CivicConnect',
            'CivicConnect',
            'manage_options',
            'civicconnect',
            array($this, 'admin_dashboard_page'),
            'dashicons-groups',
            30
        );

        add_submenu_page(
            'civicconnect',
            'Dashboard',
            'Dashboard',
            'manage_options',
            'civicconnect',
            array($this, 'admin_dashboard_page')
        );

        add_submenu_page(
            'civicconnect',
            'Analytics',
            'Analytics',
            'manage_options',
            'civic-analytics',
            array($this, 'admin_analytics_page')
        );

        add_submenu_page(
            'civicconnect',
            'Settings',
            'Settings',
            'manage_options',
            'civic-settings',
            array($this, 'admin_settings_page')
        );
    }

    /**
     * Admin dashboard page
     */
    public function admin_dashboard_page() {
        include CIVIC_PLUGIN_DIR . 'templates/admin-dashboard.php';
    }

    /**
     * Admin analytics page
     */
    public function admin_analytics_page() {
        include CIVIC_PLUGIN_DIR . 'templates/admin-analytics.php';
    }

    /**
     * Admin settings page
     */
    public function admin_settings_page() {
        include CIVIC_PLUGIN_DIR . 'templates/admin-settings.php';
    }

    /**
     * Enqueue admin assets
     */
    public function enqueue_admin_assets($hook) {
        if (strpos($hook, 'civic') === false) {
            return;
        }

        wp_enqueue_style('civic-admin-css', CIVIC_PLUGIN_URL . 'assets/css/civic-admin.css', array(), CIVIC_VERSION);
        wp_enqueue_script('civic-admin-js', CIVIC_PLUGIN_URL . 'assets/js/civic-admin.js', array('jquery'), CIVIC_VERSION, true);

        // Chart.js for analytics
        wp_enqueue_script('chart-js', 'https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js', array(), '4.4.0', true);
    }

    /**
     * Enqueue public assets
     */
    public function enqueue_public_assets() {
        wp_enqueue_style('civic-public-css', CIVIC_PLUGIN_URL . 'assets/css/civic-styles.css', array(), CIVIC_VERSION);
        wp_enqueue_script('civic-public-js', CIVIC_PLUGIN_URL . 'assets/js/civic-scripts.js', array('jquery'), CIVIC_VERSION, true);

        // FullCalendar if enabled
        if (get_option('civic_enable_calendar') === 'yes') {
            wp_enqueue_style('fullcalendar-css', 'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.9/index.global.min.css', array(), '6.1.9');
            wp_enqueue_script('fullcalendar-js', 'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.9/index.global.min.js', array(), '6.1.9', true);
        }

        // Google Maps if enabled
        if (get_option('civic_enable_maps') === 'yes' && get_option('civic_google_maps_key')) {
            $api_key = get_option('civic_google_maps_key');
            wp_enqueue_script('google-maps', "https://maps.googleapis.com/maps/api/js?key={$api_key}&libraries=places", array(), null, true);
        }

        // Stripe if enabled
        if (get_option('civic_enable_payments') === 'yes') {
            wp_enqueue_script('stripe-js', 'https://js.stripe.com/v3/', array(), null, true);
        }

        // Localize script
        wp_localize_script('civic-public-js', 'civicData', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('civic_nonce'),
            'stripePublishableKey' => get_option('civic_stripe_publishable_key'),
        ));
    }

    /**
     * Register shortcodes
     */
    public function register_shortcodes() {
        add_shortcode('civic_dashboard', array($this, 'shortcode_dashboard'));
        add_shortcode('civic_calendar', array($this, 'shortcode_calendar'));
        add_shortcode('civic_events', array($this, 'shortcode_events'));
        add_shortcode('civic_requests', array($this, 'shortcode_requests'));
        add_shortcode('civic_search', array($this, 'shortcode_search'));
        add_shortcode('civic_map', array($this, 'shortcode_map'));
        add_shortcode('civic_payment_form', array($this, 'shortcode_payment_form'));
        add_shortcode('civic_document_upload', array($this, 'shortcode_document_upload'));
    }

    /**
     * Dashboard shortcode
     */
    public function shortcode_dashboard($atts) {
        ob_start();
        include CIVIC_PLUGIN_DIR . 'templates/public-dashboard.php';
        return ob_get_clean();
    }

    /**
     * Calendar shortcode
     */
    public function shortcode_calendar($atts) {
        ob_start();
        echo '<div id="civic-calendar"></div>';
        echo '<script>
        document.addEventListener("DOMContentLoaded", function() {
            if (typeof FullCalendar !== "undefined") {
                var calendarEl = document.getElementById("civic-calendar");
                var calendar = new FullCalendar.Calendar(calendarEl, {
                    initialView: "dayGridMonth",
                    events: "' . rest_url('civicconnect/v1/events') . '"
                });
                calendar.render();
            }
        });
        </script>';
        return ob_get_clean();
    }

    /**
     * Events shortcode
     */
    public function shortcode_events($atts) {
        $atts = shortcode_atts(array(
            'limit' => 10,
            'category' => '',
        ), $atts);

        ob_start();
        include CIVIC_PLUGIN_DIR . 'templates/events-list.php';
        return ob_get_clean();
    }

    /**
     * Requests shortcode
     */
    public function shortcode_requests($atts) {
        ob_start();
        include CIVIC_PLUGIN_DIR . 'templates/request-form.php';
        return ob_get_clean();
    }

    /**
     * Search shortcode
     */
    public function shortcode_search($atts) {
        ob_start();
        include CIVIC_PLUGIN_DIR . 'templates/search-form.php';
        return ob_get_clean();
    }

    /**
     * Map shortcode
     */
    public function shortcode_map($atts) {
        $atts = shortcode_atts(array(
            'height' => '400px',
            'zoom' => 12,
        ), $atts);

        ob_start();
        echo '<div id="civic-map" style="height: ' . esc_attr($atts['height']) . ';"></div>';
        return ob_get_clean();
    }

    /**
     * Payment form shortcode
     */
    public function shortcode_payment_form($atts) {
        $atts = shortcode_atts(array(
            'type' => 'general',
            'amount' => '',
            'description' => '',
        ), $atts);

        ob_start();
        ?>
        <div class="civic-payment-form">
            <h3><?php echo esc_html($atts['description'] ?: 'Make a Payment'); ?></h3>
            <form id="civic-payment-form" data-type="<?php echo esc_attr($atts['type']); ?>">
                <?php if (empty($atts['amount'])): ?>
                <div class="form-group">
                    <label>Amount ($)</label>
                    <input type="number" name="amount" min="1" step="0.01" required>
                </div>
                <?php else: ?>
                <input type="hidden" name="amount" value="<?php echo esc_attr($atts['amount']); ?>">
                <p><strong>Amount: $<?php echo esc_html($atts['amount']); ?></strong></p>
                <?php endif; ?>

                <div class="form-group">
                    <label>Name</label>
                    <input type="text" name="name" required>
                </div>

                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" required>
                </div>

                <div class="form-group">
                    <label>Card Details</label>
                    <div id="card-element"></div>
                </div>

                <button type="submit" class="civic-button">Pay Now</button>
                <div id="payment-result"></div>
            </form>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Document upload shortcode
     */
    public function shortcode_document_upload($atts) {
        $atts = shortcode_atts(array(
            'request_id' => 0,
        ), $atts);

        ob_start();
        ?>
        <div class="civic-upload-form">
            <h3>Upload Documents</h3>
            <form id="civic-upload-form" enctype="multipart/form-data">
                <input type="hidden" name="request_id" value="<?php echo esc_attr($atts['request_id']); ?>">
                <div class="form-group">
                    <label>Choose Files</label>
                    <input type="file" name="files[]" multiple accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                </div>
                <button type="submit" class="civic-button">Upload</button>
            </form>
        </div>
        <?php
        return ob_get_clean();
    }
}

// Initialize plugin
function civic_connect_init() {
    return CivicConnect::get_instance();
}

// Start the plugin
add_action('plugins_loaded', 'civic_connect_init');
