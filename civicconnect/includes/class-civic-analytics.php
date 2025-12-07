<?php
/**
 * CivicConnect Analytics and Reporting
 */

class Civic_Analytics {

    public function __construct() {
        add_action('wp_ajax_civic_get_analytics_data', array($this, 'get_analytics_data'));
    }

    /**
     * Get analytics data via AJAX
     */
    public function get_analytics_data() {
        check_ajax_referer('civic_nonce', 'nonce');

        if (!current_user_can('view_civic_analytics')) {
            wp_send_json_error(array('message' => 'Permission denied'));
        }

        $range = isset($_POST['range']) ? sanitize_text_field($_POST['range']) : '30';
        $data = $this->get_dashboard_stats($range);

        wp_send_json_success($data);
    }

    /**
     * Get dashboard statistics
     */
    public function get_dashboard_stats($days = 30) {
        return array(
            'overview' => $this->get_overview_stats(),
            'requests_by_status' => $this->get_requests_by_status(),
            'requests_by_category' => $this->get_requests_by_category(),
            'requests_over_time' => $this->get_requests_over_time($days),
            'completion_rate' => $this->get_completion_rate(),
            'average_response_time' => $this->get_average_response_time(),
            'top_categories' => $this->get_top_categories(),
        );
    }

    /**
     * Get overview statistics
     */
    private function get_overview_stats() {
        return array(
            'total_events' => wp_count_posts('civic_event')->publish,
            'upcoming_events' => $this->count_upcoming_events(),
            'total_requests' => wp_count_posts('civic_request')->publish,
            'pending_requests' => $this->count_requests_by_status('pending'),
            'in_progress_requests' => $this->count_requests_by_status('in-progress'),
            'completed_requests' => $this->count_requests_by_status('completed'),
            'total_announcements' => wp_count_posts('civic_announcement')->publish,
            'total_services' => wp_count_posts('civic_service')->publish,
        );
    }

    /**
     * Count upcoming events
     */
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

    /**
     * Count requests by status
     */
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

    /**
     * Get requests by status for chart
     */
    private function get_requests_by_status() {
        $statuses = array('pending', 'in-progress', 'completed', 'closed');
        $data = array();

        foreach ($statuses as $status) {
            $data[$status] = $this->count_requests_by_status($status);
        }

        return $data;
    }

    /**
     * Get requests by category
     */
    private function get_requests_by_category() {
        $categories = get_terms(array(
            'taxonomy' => 'request_category',
            'hide_empty' => true,
        ));

        $data = array();

        foreach ($categories as $category) {
            $count = get_posts(array(
                'post_type' => 'civic_request',
                'post_status' => 'publish',
                'tax_query' => array(
                    array(
                        'taxonomy' => 'request_category',
                        'field' => 'term_id',
                        'terms' => $category->term_id
                    )
                ),
                'fields' => 'ids'
            ));

            $data[$category->name] = count($count);
        }

        return $data;
    }

    /**
     * Get requests over time
     */
    private function get_requests_over_time($days = 30) {
        global $wpdb;

        $date_from = date('Y-m-d', strtotime("-{$days} days"));
        $date_to = date('Y-m-d');

        $results = $wpdb->get_results($wpdb->prepare(
            "SELECT DATE(post_date) as date, COUNT(*) as count
            FROM {$wpdb->posts}
            WHERE post_type = 'civic_request'
            AND post_status = 'publish'
            AND post_date >= %s
            AND post_date <= %s
            GROUP BY DATE(post_date)
            ORDER BY post_date ASC",
            $date_from,
            $date_to
        ));

        $data = array();
        foreach ($results as $row) {
            $data[$row->date] = (int) $row->count;
        }

        return $data;
    }

    /**
     * Get completion rate
     */
    private function get_completion_rate() {
        $total = wp_count_posts('civic_request')->publish;
        $completed = $this->count_requests_by_status('completed');

        if ($total == 0) {
            return 0;
        }

        return round(($completed / $total) * 100, 2);
    }

    /**
     * Get average response time
     */
    private function get_average_response_time() {
        global $wpdb;

        // Get requests that were completed
        $requests = get_posts(array(
            'post_type' => 'civic_request',
            'post_status' => 'publish',
            'tax_query' => array(
                array(
                    'taxonomy' => 'request_status',
                    'field' => 'slug',
                    'terms' => 'completed'
                )
            ),
            'posts_per_page' => -1
        ));

        if (empty($requests)) {
            return 0;
        }

        $total_hours = 0;
        $count = 0;

        foreach ($requests as $request) {
            $completed_date = get_post_meta($request->ID, 'completed_date', true);
            if ($completed_date) {
                $start = strtotime($request->post_date);
                $end = strtotime($completed_date);
                $hours = ($end - $start) / 3600;
                $total_hours += $hours;
                $count++;
            }
        }

        if ($count == 0) {
            return 0;
        }

        return round($total_hours / $count, 2);
    }

    /**
     * Get top categories
     */
    private function get_top_categories($limit = 5) {
        $categories = $this->get_requests_by_category();
        arsort($categories);

        return array_slice($categories, 0, $limit, true);
    }

    /**
     * Export data to CSV
     */
    public static function export_requests_csv() {
        if (!current_user_can('view_civic_analytics')) {
            wp_die('Permission denied');
        }

        $filename = 'civic-requests-' . date('Y-m-d') . '.csv';

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $output = fopen('php://output', 'w');

        // Header row
        fputcsv($output, array('ID', 'Title', 'Category', 'Status', 'Priority', 'Location', 'Submitted', 'Completed'));

        // Get all requests
        $requests = get_posts(array(
            'post_type' => 'civic_request',
            'posts_per_page' => -1,
            'post_status' => 'publish'
        ));

        foreach ($requests as $request) {
            $status_terms = get_the_terms($request->ID, 'request_status');
            $priority_terms = get_the_terms($request->ID, 'request_priority');

            $row = array(
                $request->ID,
                $request->post_title,
                get_post_meta($request->ID, 'request_category', true),
                $status_terms ? $status_terms[0]->name : '',
                $priority_terms ? $priority_terms[0]->name : '',
                get_post_meta($request->ID, 'request_location', true),
                $request->post_date,
                get_post_meta($request->ID, 'completed_date', true)
            );

            fputcsv($output, $row);
        }

        fclose($output);
        exit;
    }
}

// Export CSV action
add_action('admin_init', function() {
    if (isset($_GET['civic_export']) && $_GET['civic_export'] === 'requests') {
        Civic_Analytics::export_requests_csv();
    }
});
