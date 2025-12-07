<?php
/**
 * CivicConnect SMS Notifications via Twilio
 */

class Civic_SMS {
    
    private $twilio_sid;
    private $twilio_token;
    private $twilio_phone;
    
    public function __construct() {
        $this->twilio_sid = get_option('civic_twilio_sid');
        $this->twilio_token = get_option('civic_twilio_token');
        $this->twilio_phone = get_option('civic_twilio_phone');
        
        add_action('civic_request_submitted', array($this, 'send_request_sms'), 10, 1);
        add_action('civic_status_updated', array($this, 'send_status_sms'), 10, 2);
        add_action('civic_urgent_notification', array($this, 'send_urgent_sms'), 10, 2);
    }

    public function send_request_sms($post_id) {
        if (get_option('civic_enable_sms') != 'yes' || !$this->is_configured()) {
            return;
        }

        $post = get_post($post_id);
        $phone = get_post_meta($post_id, 'request_phone', true);
        
        if (!$phone) return;

        $request_id = str_pad($post_id, 6, '0', STR_PAD_LEFT);
        $message = "CivicConnect: Your service request #{$request_id} has been received. " .
                   "We'll update you on its progress. Track at: " . get_permalink($post_id);
        
        $this->send_sms($phone, $message);
        
        // Notify admin
        $admin_phone = get_option('civic_admin_phone');
        if ($admin_phone) {
            $admin_message = "New service request #{$request_id}: {$post->post_title}. " .
                           "View at: " . admin_url('post.php?post=' . $post_id . '&action=edit');
            $this->send_sms($admin_phone, $admin_message);
        }
    }

    public function send_status_sms($post_id, $status) {
        if (get_option('civic_enable_sms') != 'yes' || !$this->is_configured()) {
            return;
        }

        $phone = get_post_meta($post_id, 'request_phone', true);
        if (!$phone) return;

        $post = get_post($post_id);
        $request_id = str_pad($post_id, 6, '0', STR_PAD_LEFT);
        $status_name = ucwords(str_replace('-', ' ', $status));
        
        $message = "CivicConnect: Request #{$request_id} status updated to {$status_name}. " .
                   "View details: " . get_permalink($post_id);
        
        $this->send_sms($phone, $message);
    }

    public function send_urgent_sms($phone, $message) {
        if (!$this->is_configured()) return;
        
        $message = "URGENT - CivicConnect: " . $message;
        $this->send_sms($phone, $message);
    }

    private function send_sms($to, $message) {
        // Validate phone number
        $to = $this->format_phone_number($to);
        if (!$to) {
            error_log('CivicConnect SMS: Invalid phone number');
            return false;
        }

        // Twilio API endpoint
        $url = "https://api.twilio.com/2010-04-01/Accounts/{$this->twilio_sid}/Messages.json";
        
        $data = array(
            'From' => $this->twilio_phone,
            'To' => $to,
            'Body' => $message
        );

        $response = wp_remote_post($url, array(
            'headers' => array(
                'Authorization' => 'Basic ' . base64_encode("{$this->twilio_sid}:{$this->twilio_token}")
            ),
            'body' => $data,
            'timeout' => 15
        ));

        if (is_wp_error($response)) {
            error_log('CivicConnect SMS Error: ' . $response->get_error_message());
            return false;
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        
        if (isset($body['sid'])) {
            // Log successful SMS
            $this->log_sms($to, $message, $body['sid']);
            return true;
        } else {
            error_log('CivicConnect SMS Error: ' . print_r($body, true));
            return false;
        }
    }

    private function format_phone_number($phone) {
        // Remove all non-numeric characters
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        // Add +1 for US numbers if not present
        if (strlen($phone) == 10) {
            $phone = '+1' . $phone;
        } elseif (strlen($phone) == 11 && substr($phone, 0, 1) == '1') {
            $phone = '+' . $phone;
        } elseif (substr($phone, 0, 1) != '+') {
            $phone = '+' . $phone;
        }
        
        // Validate length
        if (strlen($phone) < 10 || strlen($phone) > 15) {
            return false;
        }
        
        return $phone;
    }

    private function log_sms($to, $message, $sid) {
        global $wpdb;
        $table = $wpdb->prefix . 'civic_sms_log';
        
        $wpdb->insert($table, array(
            'phone_number' => $to,
            'message' => $message,
            'twilio_sid' => $sid,
            'sent_at' => current_time('mysql')
        ));
    }

    private function is_configured() {
        return !empty($this->twilio_sid) && 
               !empty($this->twilio_token) && 
               !empty($this->twilio_phone);
    }

    public static function create_sms_log_table() {
        global $wpdb;
        $table = $wpdb->prefix . 'civic_sms_log';
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS $table (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            phone_number varchar(20) NOT NULL,
            message text NOT NULL,
            twilio_sid varchar(50),
            sent_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY phone_number (phone_number),
            KEY sent_at (sent_at)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    // Bulk SMS functionality
    public function send_bulk_sms($phone_numbers, $message) {
        if (!$this->is_configured()) {
            return array('success' => false, 'message' => 'SMS not configured');
        }

        $sent = 0;
        $failed = 0;

        foreach ($phone_numbers as $phone) {
            if ($this->send_sms($phone, $message)) {
                $sent++;
            } else {
                $failed++;
            }
            
            // Rate limiting - Twilio allows 1 message per second
            usleep(1100000); // 1.1 seconds
        }

        return array(
            'success' => true,
            'sent' => $sent,
            'failed' => $failed
        );
    }
}

// SMS Settings in Admin
add_action('admin_init', 'civic_register_sms_settings');
function civic_register_sms_settings() {
    register_setting('civic_sms_settings', 'civic_enable_sms');
    register_setting('civic_sms_settings', 'civic_twilio_sid');
    register_setting('civic_sms_settings', 'civic_twilio_token');
    register_setting('civic_sms_settings', 'civic_twilio_phone');
    register_setting('civic_sms_settings', 'civic_admin_phone');
}

// Add SMS tab to settings page
add_action('civic_settings_tabs', 'civic_sms_settings_tab');
function civic_sms_settings_tab() {
    ?>
    <div id="sms-settings" class="civic-settings-tab">
        <h2>SMS Notifications</h2>
        <p>Configure Twilio integration for SMS notifications. <a href="https://www.twilio.com/console" target="_blank">Get Twilio credentials</a></p>
        
        <form method="post" action="options.php">
            <?php settings_fields('civic_sms_settings'); ?>
            
            <table class="form-table">
                <tr>
                    <th scope="row">Enable SMS Notifications</th>
                    <td>
                        <label>
                            <input type="radio" name="civic_enable_sms" value="yes" <?php checked(get_option('civic_enable_sms'), 'yes'); ?>> Yes
                        </label>
                        <label style="margin-left: 20px;">
                            <input type="radio" name="civic_enable_sms" value="no" <?php checked(get_option('civic_enable_sms'), 'no'); ?>> No
                        </label>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="civic_twilio_sid">Twilio Account SID</label></th>
                    <td>
                        <input type="text" name="civic_twilio_sid" id="civic_twilio_sid" 
                               value="<?php echo esc_attr(get_option('civic_twilio_sid')); ?>" 
                               class="regular-text" placeholder="ACxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx">
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="civic_twilio_token">Twilio Auth Token</label></th>
                    <td>
                        <input type="password" name="civic_twilio_token" id="civic_twilio_token" 
                               value="<?php echo esc_attr(get_option('civic_twilio_token')); ?>" 
                               class="regular-text">
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="civic_twilio_phone">Twilio Phone Number</label></th>
                    <td>
                        <input type="text" name="civic_twilio_phone" id="civic_twilio_phone" 
                               value="<?php echo esc_attr(get_option('civic_twilio_phone')); ?>" 
                               class="regular-text" placeholder="+1234567890">
                        <p class="description">Include country code (e.g., +1 for US)</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="civic_admin_phone">Admin Phone Number</label></th>
                    <td>
                        <input type="text" name="civic_admin_phone" id="civic_admin_phone" 
                               value="<?php echo esc_attr(get_option('civic_admin_phone')); ?>" 
                               class="regular-text" placeholder="+1234567890">
                        <p class="description">Receive SMS notifications for new requests</p>
                    </td>
                </tr>
            </table>
            
            <?php submit_button('Save SMS Settings'); ?>
        </form>
        
        <hr>
        
        <h3>Test SMS</h3>
        <div id="sms-test-form">
            <p>
                <label>Phone Number:</label><br>
                <input type="text" id="test_phone" class="regular-text" placeholder="+1234567890">
            </p>
            <p>
                <label>Message:</label><br>
                <textarea id="test_message" rows="3" class="large-text">This is a test message from CivicConnect</textarea>
            </p>
            <button type="button" class="button button-secondary" onclick="civicTestSMS()">Send Test SMS</button>
            <div id="sms-test-result"></div>
        </div>
    </div>
    
    <script>
    function civicTestSMS() {
        var phone = jQuery('#test_phone').val();
        var message = jQuery('#test_message').val();
        var resultDiv = jQuery('#sms-test-result');
        
        if (!phone || !message) {
            resultDiv.html('<p class="error">Please fill in all fields</p>');
            return;
        }
        
        jQuery.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'civic_test_sms',
                nonce: '<?php echo wp_create_nonce('civic_test_sms'); ?>',
                phone: phone,
                message: message
            },
            success: function(response) {
                if (response.success) {
                    resultDiv.html('<p class="success">✓ SMS sent successfully!</p>');
                } else {
                    resultDiv.html('<p class="error">✗ Error: ' + response.data.message + '</p>');
                }
            },
            error: function() {
                resultDiv.html('<p class="error">✗ Request failed</p>');
            }
        });
    }
    </script>
    
    <style>
    .success { color: #28a745; font-weight: bold; }
    .error { color: #dc3545; font-weight: bold; }
    #sms-test-result { margin-top: 15px; }
    </style>
    <?php
}

// Test SMS AJAX handler
add_action('wp_ajax_civic_test_sms', 'civic_handle_test_sms');
function civic_handle_test_sms() {
    check_ajax_referer('civic_test_sms', 'nonce');
    
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => 'Permission denied'));
    }
    
    $sms = new Civic_SMS();
    $phone = sanitize_text_field($_POST['phone']);
    $message = sanitize_text_field($_POST['message']);
    
    if ($sms->send_sms($phone, $message)) {
        wp_send_json_success(array('message' => 'SMS sent successfully'));
    } else {
        wp_send_json_error(array('message' => 'Failed to send SMS. Check your Twilio credentials.'));
    }
}

// Create SMS log table on activation
register_activation_hook(__FILE__, array('Civic_SMS', 'create_sms_log_table'));