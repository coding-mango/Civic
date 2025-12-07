<?php
/**
 * CivicConnect REST API Endpoints
 * Provides public API for third-party integrations
 */

class Civic_API {
    
    private $namespace = 'civicconnect/v1';
    
    public function __construct() {
        add_action('rest_api_init', array($this, 'register_routes'));
        add_filter('rest_pre_dispatch', array($this, 'check_api_key'), 10, 3);
    }

    public function register_routes() {
        // Events Endpoints
        register_rest_route($this->namespace, '/events', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_events'),
            'permission_callback' => array($this, 'check_api_permission'),
            'args' => array(
                'per_page' => array('default' => 10),
                'page' => array('default' => 1),
                'category' => array('default' => ''),
                'from_date' => array('default' => ''),
                'to_date' => array('default' => '')
            )
        ));

        register_rest_route($this->namespace, '/events/(?P<id>\d+)', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_event'),
            'permission_callback' => array($this, 'check_api_permission')
        ));

        // Service Requests Endpoints
        register_rest_route($this->namespace, '/requests', array(
            array(
                'methods' => 'GET',
                'callback' => array($this, 'get_requests'),
                'permission_callback' => array($this, 'check_api_permission'),
                'args' => array(
                    'per_page' => array('default' => 10),
                    'page' => array('default' => 1),
                    'status' => array('default' => ''),
                    'category' => array('default' => '')
                )
            ),
            array(
                'methods' => 'POST',
                'callback' => array($this, 'create_request'),
                'permission_callback' => array($this, 'check_api_permission')
            )
        ));

        register_rest_route($this->namespace, '/requests/(?P<id>\d+)', array(
            array(
                'methods' => 'GET',
                'callback' => array($this, 'get_request'),
                'permission_callback' => array($this, 'check_api_permission')
            ),
            array(
                'methods' => 'PUT',
                'callback' => array($this, 'update_request'),
                'permission_callback' => array($this, 'check_write_permission')
            ),
            array(
                'methods' => 'DELETE',
                'callback' => array($this, 'delete_request'),
                'permission_callback' => array($this, 'check_write_permission')
            )
        ));

        // Announcements Endpoints
        register_rest_route($this->namespace, '/announcements', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_announcements'),
            'permission_callback' => array($this, 'check_api_permission'),
            'args' => array(
                'per_page' => array('default' => 10),
                'page' => array('default' => 1)
            )
        ));

        // Services Endpoints
        register_rest_route($this->namespace, '/services', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_services'),
            'permission_callback' => array($this, 'check_api_permission')
        ));

        // Statistics Endpoint
        register_rest_route($this->namespace, '/statistics', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_statistics'),
            'permission_callback' => array($this, 'check_api_permission')
        ));

        // Search Endpoint
        register_rest_route($this->namespace, '/search', array(
            'methods' => 'GET',
            'callback' => array($this, 'search'),
            'permission_callback' => array($this, 'check_api_permission'),
            'args' => array(
                'q' => array('required' => true),
                'type' => array('default' => 'all')
            )
        ));

        // Webhook Registration
        register_rest_route($this->namespace, '/webhooks', array(
            array(
                'methods' => 'POST',
                'callback' => array($this, 'register_webhook'),
                'permission_callback' => array($this, 'check_write_permission')
            ),
            array(
                'methods' => 'GET',
                'callback' => array($this, 'list_webhooks'),
                'permission_callback' => array($this, 'check_write_permission')
            )
        ));

        register_rest_route($this->namespace, '/webhooks/(?P<id>\d+)', array(
            'methods' => 'DELETE',
            'callback' => array($this, 'delete_webhook'),
            'permission_callback' => array($this, 'check_write_permission')
        ));
    }

    // Permission Callbacks
    public function check_api_permission($request) {
        $api_key = $request->get_header('X-API-Key');
        
        if (empty($api_key)) {
            $api_key = $request->get_param('api_key');
        }
        
        return $this->validate_api_key($api_key, 'read');
    }

    public function check_write_permission($request) {
        $api_key = $request->get_header('X-API-Key');
        
        if (empty($api_key)) {
            $api_key = $request->get_param('api_key');
        }
        
        return $this->validate_api_key($api_key, 'write');
    }

    private function validate_api_key($api_key, $permission = 'read') {
        if (empty($api_key)) {
            return false;
        }

        global $wpdb;
        $table = $wpdb->prefix . 'civic_api_keys';
        
        $key = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE api_key = %s AND status = 'active'",
            $api_key
        ));

        if (!$key) {
            return false;
        }

        // Check permission level
        if ($permission === 'write' && $key->permission_level !== 'write') {
            return false;
        }

        // Update last used
        $wpdb->update($table, 
            array('last_used' => current_time('mysql')),
            array('id' => $key->id)
        );

        return true;
    }

    // Events Endpoints
    public function get_events($request) {
        $args = array(
            'post_type' => 'civic_event',
            'posts_per_page' => $request['per_page'],
            'paged' => $request['page'],
            'post_status' => 'publish'
        );

        if (!empty($request['category'])) {
            $args['tax_query'] = array(
                array(
                    'taxonomy' => 'event_category',
                    'field' => 'slug',
                    'terms' => $request['category']
                )
            );
        }

        if (!empty($request['from_date'])) {
            $args['meta_query'][] = array(
                'key' => 'event_date',
                'value' => $request['from_date'],
                'compare' => '>=',
                'type' => 'DATE'
            );
        }

        $query = new WP_Query($args);
        $events = array();

        foreach ($query->posts as $post) {
            $events[] = $this->format_event($post);
        }

        return new WP_REST_Response(array(
            'data' => $events,
            'total' => $query->found_posts,
            'pages' => $query->max_num_pages
        ), 200);
    }

    public function get_event($request) {
        $post = get_post($request['id']);
        
        if (!$post || $post->post_type !== 'civic_event') {
            return new WP_Error('not_found', 'Event not found', array('status' => 404));
        }

        return new WP_REST_Response($this->format_event($post), 200);
    }

    private function format_event($post) {
        return array(
            'id' => $post->ID,
            'title' => $post->post_title,
            'description' => $post->post_content,
            'excerpt' => $post->post_excerpt,
            'date' => get_post_meta($post->ID, 'event_date', true),
            'time' => get_post_meta($post->ID, 'event_time', true),
            'location' => get_post_meta($post->ID, 'event_location', true),
            'latitude' => get_post_meta($post->ID, 'event_lat', true),
            'longitude' => get_post_meta($post->ID, 'event_lng', true),
            'categories' => wp_get_post_terms($post->ID, 'event_category', array('fields' => 'names')),
            'image' => get_the_post_thumbnail_url($post->ID, 'large'),
            'url' => get_permalink($post->ID),
            'created_at' => $post->post_date,
            'updated_at' => $post->post_modified
        );
    }

    // Service Requests Endpoints
    public function get_requests($request) {
        $args = array(
            'post_type' => 'civic_request',
            'posts_per_page' => $request['per_page'],
            'paged' => $request['page'],
            'post_status' => 'publish'
        );

        $tax_query = array();

        if (!empty($request['status'])) {
            $tax_query[] = array(
                'taxonomy' => 'request_status',
                'field' => 'slug',
                'terms' => $request['status']
            );
        }

        if (!empty($request['category'])) {
            $tax_query[] = array(
                'taxonomy' => 'request_category',
                'field' => 'slug',
                'terms' => $request['category']
            );
        }

        if (!empty($tax_query)) {
            $args['tax_query'] = $tax_query;
        }

        $query = new WP_Query($args);
        $requests = array();

        foreach ($query->posts as $post) {
            $requests[] = $this->format_request($post);
        }

        return new WP_REST_Response(array(
            'data' => $requests,
            'total' => $query->found_posts,
            'pages' => $query->max_num_pages
        ), 200);
    }

    public function get_request($request) {
        $post = get_post($request['id']);
        
        if (!$post || $post->post_type !== 'civic_request') {
            return new WP_Error('not_found', 'Request not found', array('status' => 404));
        }

        return new WP_REST_Response($this->format_request($post), 200);
    }

    public function create_request($request) {
        $params = $request->get_json_params();

        if (empty($params['title']) || empty($params['description'])) {
            return new WP_Error('missing_fields', 'Title and description are required', array('status' => 400));
        }

        $post_id = wp_insert_post(array(
            'post_title' => sanitize_text_field($params['title']),
            'post_content' => sanitize_textarea_field($params['description']),
            'post_type' => 'civic_request',
            'post_status' => 'publish'
        ));

        if (is_wp_error($post_id)) {
            return new WP_Error('create_failed', 'Failed to create request', array('status' => 500));
        }

        // Set metadata
        if (!empty($params['category'])) {
            update_post_meta($post_id, 'request_category', sanitize_text_field($params['category']));
        }
        if (!empty($params['location'])) {
            update_post_meta($post_id, 'request_location', sanitize_text_field($params['location']));
        }
        if (!empty($params['email'])) {
            update_post_meta($post_id, 'request_email', sanitize_email($params['email']));
        }
        if (!empty($params['phone'])) {
            update_post_meta($post_id, 'request_phone', sanitize_text_field($params['phone']));
        }
        if (isset($params['latitude']) && isset($params['longitude'])) {
            update_post_meta($post_id, 'request_lat', floatval($params['latitude']));
            update_post_meta($post_id, 'request_lng', floatval($params['longitude']));
        }

        // Set status
        wp_set_object_terms($post_id, 'pending', 'request_status');

        // Trigger notification
        do_action('civic_request_submitted', $post_id);

        // Trigger webhook
        $this->trigger_webhook('request.created', $this->format_request(get_post($post_id)));

        return new WP_REST_Response($this->format_request(get_post($post_id)), 201);
    }

    public function update_request($request) {
        $post_id = $request['id'];
        $params = $request->get_json_params();

        $post = get_post($post_id);
        if (!$post || $post->post_type !== 'civic_request') {
            return new WP_Error('not_found', 'Request not found', array('status' => 404));
        }

        // Update post
        $update_data = array('ID' => $post_id);
        
        if (isset($params['title'])) {
            $update_data['post_title'] = sanitize_text_field($params['title']);
        }
        if (isset($params['description'])) {
            $update_data['post_content'] = sanitize_textarea_field($params['description']);
        }

        wp_update_post($update_data);

        // Update metadata
        if (isset($params['status'])) {
            wp_set_object_terms($post_id, sanitize_text_field($params['status']), 'request_status');
            do_action('civic_status_updated', $post_id, $params['status']);
        }

        // Trigger webhook
        $this->trigger_webhook('request.updated', $this->format_request(get_post($post_id)));

        return new WP_REST_Response($this->format_request(get_post($post_id)), 200);
    }

    public function delete_request($request) {
        $post_id = $request['id'];
        $post = get_post($post_id);

        if (!$post || $post->post_type !== 'civic_request') {
            return new WP_Error('not_found', 'Request not found', array('status' => 404));
        }

        $deleted = wp_delete_post($post_id, true);

        if (!$deleted) {
            return new WP_Error('delete_failed', 'Failed to delete request', array('status' => 500));
        }

        // Trigger webhook
        $this->trigger_webhook('request.deleted', array('id' => $post_id));

        return new WP_REST_Response(array('message' => 'Request deleted successfully'), 200);
    }

    private function format_request($post) {
        $status_terms = get_the_terms($post->ID, 'request_status');
        $priority_terms = get_the_terms($post->ID, 'request_priority');

        return array(
            'id' => $post->ID,
            'title' => $post->post_title,
            'description' => $post->post_content,
            'category' => get_post_meta($post->ID, 'request_category', true),
            'location' => get_post_meta($post->ID, 'request_location', true),
            'latitude' => get_post_meta($post->ID, 'request_lat', true),
            'longitude' => get_post_meta($post->ID, 'request_lng', true),
            'email' => get_post_meta($post->ID, 'request_email', true),
            'phone' => get_post_meta($post->ID, 'request_phone', true),
            'status' => $status_terms ? $status_terms[0]->slug : 'pending',
            'priority' => $priority_terms ? $priority_terms[0]->slug : 'medium',
            'image' => get_the_post_thumbnail_url($post->ID, 'large'),
            'attachments' => $this->get_request_attachments($post->ID),
            'created_at' => $post->post_date,
            'updated_at' => $post->post_modified
        );
    }

    private function get_request_attachments($post_id) {
        $attachment_ids = get_post_meta($post_id, 'civic_attachments', true);
        if (!$attachment_ids) return array();

        $attachments = array();
        foreach ($attachment_ids as $attachment_id) {
            $attachments[] = array(
                'id' => $attachment_id,
                'url' => get_post_meta($attachment_id, 'file_url', true),
                'type' => get_post_meta($attachment_id, 'file_type', true),
                'size' => get_post_meta($attachment_id, 'file_size', true)
            );
        }

        return $attachments;
    }

    // Other Endpoints
    public function get_announcements($request) {
        $args = array(
            'post_type' => 'civic_announcement',
            'posts_per_page' => $request['per_page'],
            'paged' => $request['page'],
            'post_status' => 'publish'
        );

        $query = new WP_Query($args);
        $announcements = array();

        foreach ($query->posts as $post) {
            $announcements[] = array(
                'id' => $post->ID,
                'title' => $post->post_title,
                'content' => $post->post_content,
                'excerpt' => $post->post_excerpt,
                'image' => get_the_post_thumbnail_url($post->ID, 'large'),
                'url' => get_permalink($post->ID),
                'created_at' => $post->post_date
            );
        }

        return new WP_REST_Response(array(
            'data' => $announcements,
            'total' => $query->found_posts
        ), 200);
    }

    public function get_services($request) {
        $args = array(
            'post_type' => 'civic_service',
            'posts_per_page' => -1,
            'post_status' => 'publish'
        );

        $query = new WP_Query($args);
        $services = array();

        foreach ($query->posts as $post) {
            $services[] = array(
                'id' => $post->ID,
                'title' => $post->post_title,
                'description' => $post->post_content,
                'categories' => wp_get_post_terms($post->ID, 'service_category', array('fields' => 'names')),
                'url' => get_permalink($post->ID)
            );
        }

        return new WP_REST_Response($services, 200);
    }

    public function get_statistics($request) {
        $stats = array(
            'events' => array(
                'total' => wp_count_posts('civic_event')->publish,
                'upcoming' => $this->count_upcoming_events()
            ),
            'requests' => array(
                'total' => wp_count_posts('civic_request')->publish,
                'pending' => $this->count_requests_by_status('pending'),
                'in_progress' => $this->count_requests_by_status('in-progress'),
                'completed' => $this->count_requests_by_status('completed')
            ),
            'announcements' => wp_count_posts('civic_announcement')->publish,
            'services' => wp_count_posts('civic_service')->publish
        );

        return new WP_REST_Response($stats, 200);
    }

    private function count_upcoming_events() {
        $count = get_posts(array(
            'post_type' => 'civic_event',
            'post_status' => 'publish',
            'meta_query' => array(
                array(
                    'key' => 'event_date',
                    'value' => current_time('Y-m-d'),
                    'compare' => '>=',
                    'type' => 'DATE'
                )
            ),
            'fields' => 'ids'
        ));

        return count($count);
    }

    private function count_requests_by_status($status) {
        $count = get_posts(array(
            'post_type' => 'civic_request',
            'post_status' => 'publish',
            'tax_query' => array(
                array(
                    'taxonomy' => 'request_status',
                    'field' => 'slug',
                    'terms' => $status
                )
            ),
            'fields' => 'ids'
        ));

        return count($count);
    }

    public function search($request) {
        $search_term = sanitize_text_field($request['q']);
        $type = sanitize_text_field($request['type']);

        $post_types = $type === 'all' ? 
            array('civic_event', 'civic_announcement', 'civic_request', 'civic_service') :
            array('civic_' . $type);

        $args = array(
            's' => $search_term,
            'post_type' => $post_types,
            'posts_per_page' => 50
        );

        $query = new WP_Query($args);
        $results = array();

        foreach ($query->posts as $post) {
            $results[] = array(
                'id' => $post->ID,
                'type' => str_replace('civic_', '', $post->post_type),
                'title' => $post->post_title,
                'excerpt' => wp_trim_words($post->post_content, 30),
                'url' => get_permalink($post->ID)
            );
        }

        return new WP_REST_Response($results, 200);
    }

    // Webhook Management
    public function register_webhook($request) {
        $params = $request->get_json_params();

        if (empty($params['url']) || empty($params['event'])) {
            return new WP_Error('missing_fields', 'URL and event are required', array('status' => 400));
        }

        global $wpdb;
        $table = $wpdb->prefix . 'civic_webhooks';

        $wpdb->insert($table, array(
            'url' => esc_url_raw($params['url']),
            'event' => sanitize_text_field($params['event']),
            'secret' => wp_generate_password(32, false),
            'status' => 'active',
            'created_at' => current_time('mysql')
        ));

        $webhook_id = $wpdb->insert_id;
        $webhook = $wpdb->get_row("SELECT * FROM $table WHERE id = $webhook_id");

        return new WP_REST_Response($webhook, 201);
    }

    public function list_webhooks($request) {
        global $wpdb;
        $table = $wpdb->prefix . 'civic_webhooks';
        $webhooks = $wpdb->get_results("SELECT * FROM $table WHERE status = 'active'");

        return new WP_REST_Response($webhooks, 200);
    }

    public function delete_webhook($request) {
        global $wpdb;
        $table = $wpdb->prefix . 'civic_webhooks';
        
        $deleted = $wpdb->delete($table, array('id' => $request['id']));

        if ($deleted) {
            return new WP_REST_Response(array('message' => 'Webhook deleted'), 200);
        }

        return new WP_Error('not_found', 'Webhook not found', array('status' => 404));
    }

    private function trigger_webhook($event, $data) {
        global $wpdb;
        $table = $wpdb->prefix . 'civic_webhooks';
        
        $webhooks = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table WHERE event = %s AND status = 'active'",
            $event
        ));

        foreach ($webhooks as $webhook) {
            $payload = json_encode(array(
                'event' => $event,
                'data' => $data,
                'timestamp' => current_time('mysql')
            ));

            $signature = hash_hmac('sha256', $payload, $webhook->secret);

            wp_remote_post($webhook->url, array(
                'headers' => array(
                    'Content-Type' => 'application/json',
                    'X-Civic-Signature' => $signature
                ),
                'body' => $payload,
                'timeout' => 15
            ));
        }
    }

    // Database tables
    public static function create_api_tables() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();

        // API Keys table
        $sql1 = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}civic_api_keys (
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
        $sql2 = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}civic_webhooks (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            url varchar(500) NOT NULL,
            event varchar(50) NOT NULL,
            secret varchar(64) NOT NULL,
            status varchar(20) DEFAULT 'active',
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY event (event)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql1);
        dbDelta($sql2);
    }
}

register_activation_hook(__FILE__, array('Civic_API', 'create_api_tables'));