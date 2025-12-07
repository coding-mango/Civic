<?php
/**
 * CivicConnect File Upload Handler
 */

class Civic_Uploads {

    private $upload_dir;
    private $allowed_types;
    private $max_file_size;

    public function __construct() {
        $upload = wp_upload_dir();
        $this->upload_dir = $upload['basedir'] . '/civicconnect/attachments';
        $this->allowed_types = array('jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx', 'xls', 'xlsx');
        $this->max_file_size = 10 * 1024 * 1024; // 10MB

        add_action('wp_ajax_civic_upload_file', array($this, 'handle_upload'));
        add_action('wp_ajax_nopriv_civic_upload_file', array($this, 'handle_upload'));
    }

    /**
     * Handle file upload via AJAX
     */
    public function handle_upload() {
        check_ajax_referer('civic_nonce', 'nonce');

        if (!isset($_FILES['files'])) {
            wp_send_json_error(array('message' => 'No files uploaded'));
        }

        $request_id = isset($_POST['request_id']) ? intval($_POST['request_id']) : 0;

        $uploaded_files = array();
        $files = $_FILES['files'];

        // Handle multiple files
        if (is_array($files['name'])) {
            $file_count = count($files['name']);

            for ($i = 0; $i < $file_count; $i++) {
                $file = array(
                    'name' => $files['name'][$i],
                    'type' => $files['type'][$i],
                    'tmp_name' => $files['tmp_name'][$i],
                    'error' => $files['error'][$i],
                    'size' => $files['size'][$i]
                );

                $result = $this->process_file($file, $request_id);

                if ($result['success']) {
                    $uploaded_files[] = $result['file'];
                } else {
                    wp_send_json_error(array('message' => $result['message']));
                }
            }
        } else {
            $result = $this->process_file($files, $request_id);

            if ($result['success']) {
                $uploaded_files[] = $result['file'];
            } else {
                wp_send_json_error(array('message' => $result['message']));
            }
        }

        wp_send_json_success(array(
            'message' => 'Files uploaded successfully',
            'files' => $uploaded_files
        ));
    }

    /**
     * Process single file upload
     */
    private function process_file($file, $request_id = 0) {
        // Check for upload errors
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return array('success' => false, 'message' => 'Upload error: ' . $file['error']);
        }

        // Check file size
        if ($file['size'] > $this->max_file_size) {
            return array('success' => false, 'message' => 'File too large. Maximum size is 10MB');
        }

        // Check file type
        $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($file_ext, $this->allowed_types)) {
            return array('success' => false, 'message' => 'File type not allowed');
        }

        // Sanitize filename
        $filename = sanitize_file_name($file['name']);
        $filename = time() . '_' . $filename;

        // Create upload directory if it doesn't exist
        if (!file_exists($this->upload_dir)) {
            wp_mkdir_p($this->upload_dir);
        }

        // Move uploaded file
        $file_path = $this->upload_dir . '/' . $filename;
        if (!move_uploaded_file($file['tmp_name'], $file_path)) {
            return array('success' => false, 'message' => 'Failed to save file');
        }

        // Create database record
        $file_id = $this->save_file_record($filename, $file['type'], $file['size'], $request_id);

        $upload = wp_upload_dir();
        $file_url = $upload['baseurl'] . '/civicconnect/attachments/' . $filename;

        return array(
            'success' => true,
            'file' => array(
                'id' => $file_id,
                'filename' => $filename,
                'url' => $file_url,
                'type' => $file['type'],
                'size' => $file['size']
            )
        );
    }

    /**
     * Save file record to database
     */
    private function save_file_record($filename, $type, $size, $request_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'civic_uploads';

        $wpdb->insert($table, array(
            'filename' => $filename,
            'file_type' => $type,
            'file_size' => $size,
            'request_id' => $request_id,
            'uploaded_by' => get_current_user_id(),
            'uploaded_at' => current_time('mysql')
        ));

        $file_id = $wpdb->insert_id;

        // Update request meta with attachment
        if ($request_id > 0) {
            $attachments = get_post_meta($request_id, 'civic_attachments', true);
            if (!is_array($attachments)) {
                $attachments = array();
            }
            $attachments[] = $file_id;
            update_post_meta($request_id, 'civic_attachments', $attachments);
        }

        return $file_id;
    }

    /**
     * Get file by ID
     */
    public static function get_file($file_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'civic_uploads';

        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE id = %d",
            $file_id
        ));
    }

    /**
     * Delete file
     */
    public static function delete_file($file_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'civic_uploads';

        $file = self::get_file($file_id);
        if (!$file) {
            return false;
        }

        // Delete physical file
        $upload = wp_upload_dir();
        $file_path = $upload['basedir'] . '/civicconnect/attachments/' . $file->filename;
        if (file_exists($file_path)) {
            unlink($file_path);
        }

        // Delete database record
        $wpdb->delete($table, array('id' => $file_id));

        return true;
    }

    /**
     * Create uploads table
     */
    public static function create_uploads_table() {
        global $wpdb;
        $table = $wpdb->prefix . 'civic_uploads';
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS $table (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            filename varchar(255) NOT NULL,
            file_type varchar(100),
            file_size bigint(20),
            request_id bigint(20) DEFAULT 0,
            uploaded_by bigint(20),
            uploaded_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY request_id (request_id),
            KEY uploaded_by (uploaded_by)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
}

// Create uploads table on activation
register_activation_hook(CIVIC_PLUGIN_FILE, array('Civic_Uploads', 'create_uploads_table'));
