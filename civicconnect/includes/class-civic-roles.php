<?php
/**
 * CivicConnect User Roles Management
 */

class Civic_Roles {

    public function __construct() {
        add_action('admin_init', array($this, 'maybe_add_roles'));
    }

    /**
     * Create custom user roles
     */
    public static function create_roles() {
        // Citizen role
        add_role('civic_citizen', 'Citizen', array(
            'read' => true,
            'submit_civic_request' => true,
            'upload_civic_files' => true,
        ));

        // Community Manager role
        add_role('civic_manager', 'Community Manager', array(
            'read' => true,
            'edit_posts' => true,
            'delete_posts' => true,
            'publish_posts' => true,
            'upload_files' => true,
            'manage_civic_events' => true,
            'manage_civic_requests' => true,
            'manage_civic_announcements' => true,
            'view_civic_analytics' => true,
        ));

        // Department Head role
        add_role('civic_department_head', 'Department Head', array(
            'read' => true,
            'edit_posts' => true,
            'delete_posts' => true,
            'publish_posts' => true,
            'upload_files' => true,
            'manage_civic_events' => true,
            'manage_civic_requests' => true,
            'manage_civic_announcements' => true,
            'manage_civic_services' => true,
            'view_civic_analytics' => true,
            'assign_civic_requests' => true,
            'manage_civic_team' => true,
        ));

        // Add capabilities to administrator
        $admin = get_role('administrator');
        if ($admin) {
            $admin->add_cap('manage_civic_events');
            $admin->add_cap('manage_civic_requests');
            $admin->add_cap('manage_civic_announcements');
            $admin->add_cap('manage_civic_services');
            $admin->add_cap('view_civic_analytics');
            $admin->add_cap('manage_civic_settings');
            $admin->add_cap('manage_civic_api');
        }
    }

    /**
     * Maybe add roles if they don't exist
     */
    public function maybe_add_roles() {
        if (!get_role('civic_citizen')) {
            self::create_roles();
        }
    }

    /**
     * Check if user can edit request
     */
    public static function can_user_edit_request($user_id, $request_id) {
        if (!$user_id || !$request_id) {
            return false;
        }

        $user = get_user_by('id', $user_id);
        if (!$user) {
            return false;
        }

        // Administrators can edit all requests
        if (in_array('administrator', $user->roles)) {
            return true;
        }

        // Department heads and managers can edit requests
        if (in_array('civic_department_head', $user->roles) || in_array('civic_manager', $user->roles)) {
            return true;
        }

        // Citizens can only edit their own requests
        $post = get_post($request_id);
        if ($post && $post->post_author == $user_id) {
            return true;
        }

        return false;
    }

    /**
     * Get user department
     */
    public static function get_user_department($user_id) {
        return get_user_meta($user_id, 'civic_department', true);
    }

    /**
     * Set user department
     */
    public static function set_user_department($user_id, $department) {
        return update_user_meta($user_id, 'civic_department', sanitize_text_field($department));
    }

    /**
     * Get department requests
     */
    public static function get_department_requests($department, $status = '') {
        $args = array(
            'post_type' => 'civic_request',
            'posts_per_page' => -1,
            'meta_query' => array(
                array(
                    'key' => 'assigned_department',
                    'value' => $department,
                )
            )
        );

        if (!empty($status)) {
            $args['tax_query'] = array(
                array(
                    'taxonomy' => 'request_status',
                    'field' => 'slug',
                    'terms' => $status,
                )
            );
        }

        return get_posts($args);
    }

    /**
     * Remove custom roles on deactivation
     */
    public static function remove_roles() {
        remove_role('civic_citizen');
        remove_role('civic_manager');
        remove_role('civic_department_head');

        // Remove capabilities from administrator
        $admin = get_role('administrator');
        if ($admin) {
            $admin->remove_cap('manage_civic_events');
            $admin->remove_cap('manage_civic_requests');
            $admin->remove_cap('manage_civic_announcements');
            $admin->remove_cap('manage_civic_services');
            $admin->remove_cap('view_civic_analytics');
            $admin->remove_cap('manage_civic_settings');
            $admin->remove_cap('manage_civic_api');
        }
    }
}
