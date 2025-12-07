<?php
/**
 * CivicConnect Payment Processing via Stripe
 */

class Civic_Payments {

    private $stripe_secret_key;
    private $stripe_publishable_key;
    private $webhook_secret;

    public function __construct() {
        $this->stripe_secret_key = get_option('civic_stripe_secret_key');
        $this->stripe_publishable_key = get_option('civic_stripe_publishable_key');
        $this->webhook_secret = get_option('civic_stripe_webhook_secret');

        add_action('rest_api_init', array($this, 'register_payment_routes'));
        add_action('wp_ajax_civic_create_payment_intent', array($this, 'create_payment_intent'));
        add_action('wp_ajax_nopriv_civic_create_payment_intent', array($this, 'create_payment_intent'));
    }

    /**
     * Register payment REST routes
     */
    public function register_payment_routes() {
        register_rest_route('civicconnect/v1', '/webhook/stripe', array(
            'methods' => 'POST',
            'callback' => array($this, 'handle_stripe_webhook'),
            'permission_callback' => '__return_true'
        ));
    }

    /**
     * Create payment intent
     */
    public function create_payment_intent() {
        check_ajax_referer('civic_nonce', 'nonce');

        if (get_option('civic_enable_payments') != 'yes' || !$this->is_configured()) {
            wp_send_json_error(array('message' => 'Payments not configured'));
        }

        $amount = isset($_POST['amount']) ? floatval($_POST['amount']) : 0;
        $type = isset($_POST['type']) ? sanitize_text_field($_POST['type']) : 'general';
        $description = isset($_POST['description']) ? sanitize_text_field($_POST['description']) : '';
        $email = isset($_POST['email']) ? sanitize_email($_POST['email']) : '';
        $name = isset($_POST['name']) ? sanitize_text_field($_POST['name']) : '';

        if ($amount <= 0) {
            wp_send_json_error(array('message' => 'Invalid amount'));
        }

        // Convert to cents
        $amount_cents = $amount * 100;

        $payment_intent = $this->create_stripe_payment_intent($amount_cents, $type, $description, $email, $name);

        if ($payment_intent['success']) {
            wp_send_json_success(array(
                'clientSecret' => $payment_intent['client_secret'],
                'paymentIntentId' => $payment_intent['id']
            ));
        } else {
            wp_send_json_error(array('message' => $payment_intent['message']));
        }
    }

    /**
     * Create Stripe payment intent
     */
    private function create_stripe_payment_intent($amount, $type, $description, $email, $name) {
        $url = 'https://api.stripe.com/v1/payment_intents';

        $data = array(
            'amount' => $amount,
            'currency' => 'usd',
            'description' => $description,
            'receipt_email' => $email,
            'metadata' => array(
                'type' => $type,
                'customer_name' => $name
            )
        );

        $response = wp_remote_post($url, array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $this->stripe_secret_key,
                'Content-Type' => 'application/x-www-form-urlencoded'
            ),
            'body' => http_build_query($data),
            'timeout' => 30
        ));

        if (is_wp_error($response)) {
            return array('success' => false, 'message' => $response->get_error_message());
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);

        if (isset($body['client_secret'])) {
            // Save payment record
            $this->save_payment_record($body['id'], $amount / 100, $type, $description, $email, $name, 'pending');

            return array(
                'success' => true,
                'client_secret' => $body['client_secret'],
                'id' => $body['id']
            );
        } else {
            $error_message = isset($body['error']['message']) ? $body['error']['message'] : 'Payment failed';
            return array('success' => false, 'message' => $error_message);
        }
    }

    /**
     * Handle Stripe webhook
     */
    public function handle_stripe_webhook($request) {
        $payload = $request->get_body();
        $sig_header = $request->get_header('stripe-signature');

        // Verify webhook signature
        if (!$this->verify_webhook_signature($payload, $sig_header)) {
            return new WP_REST_Response(array('error' => 'Invalid signature'), 400);
        }

        $event = json_decode($payload, true);

        switch ($event['type']) {
            case 'payment_intent.succeeded':
                $this->handle_payment_succeeded($event['data']['object']);
                break;

            case 'payment_intent.payment_failed':
                $this->handle_payment_failed($event['data']['object']);
                break;
        }

        return new WP_REST_Response(array('received' => true), 200);
    }

    /**
     * Verify webhook signature
     */
    private function verify_webhook_signature($payload, $sig_header) {
        if (empty($this->webhook_secret)) {
            return true; // Skip verification if no secret is set
        }

        $timestamp = 0;
        $signature = '';

        // Parse signature header
        $parts = explode(',', $sig_header);
        foreach ($parts as $part) {
            list($key, $value) = explode('=', $part, 2);
            if ($key === 't') {
                $timestamp = $value;
            } elseif ($key === 'v1') {
                $signature = $value;
            }
        }

        // Compute expected signature
        $signed_payload = $timestamp . '.' . $payload;
        $expected_signature = hash_hmac('sha256', $signed_payload, $this->webhook_secret);

        return hash_equals($expected_signature, $signature);
    }

    /**
     * Handle successful payment
     */
    private function handle_payment_succeeded($payment_intent) {
        // Update payment record
        $this->update_payment_status($payment_intent['id'], 'completed', current_time('mysql'));

        // Trigger action for other plugins
        do_action('civic_webhook_payment_succeeded', $payment_intent);

        // Log the payment
        error_log('CivicConnect: Payment succeeded - ' . $payment_intent['id']);
    }

    /**
     * Handle failed payment
     */
    private function handle_payment_failed($payment_intent) {
        // Update payment record
        $this->update_payment_status($payment_intent['id'], 'failed', null);

        // Trigger action
        do_action('civic_webhook_payment_failed', $payment_intent);

        // Log the failure
        error_log('CivicConnect: Payment failed - ' . $payment_intent['id']);
    }

    /**
     * Save payment record to database
     */
    private function save_payment_record($stripe_id, $amount, $type, $description, $email, $name, $status) {
        global $wpdb;
        $table = $wpdb->prefix . 'civic_payments';

        $wpdb->insert($table, array(
            'stripe_payment_id' => $stripe_id,
            'amount' => $amount,
            'currency' => 'usd',
            'payment_type' => $type,
            'description' => $description,
            'customer_email' => $email,
            'customer_name' => $name,
            'status' => $status,
            'created_at' => current_time('mysql')
        ));

        return $wpdb->insert_id;
    }

    /**
     * Update payment status
     */
    private function update_payment_status($stripe_id, $status, $paid_at) {
        global $wpdb;
        $table = $wpdb->prefix . 'civic_payments';

        $data = array('status' => $status);
        if ($paid_at) {
            $data['paid_at'] = $paid_at;
        }

        $wpdb->update($table, $data, array('stripe_payment_id' => $stripe_id));
    }

    /**
     * Check if Stripe is configured
     */
    private function is_configured() {
        return !empty($this->stripe_secret_key) && !empty($this->stripe_publishable_key);
    }

    /**
     * Get payment statistics
     */
    public static function get_payment_stats() {
        global $wpdb;
        $table = $wpdb->prefix . 'civic_payments';

        $stats = array(
            'total_revenue' => 0,
            'total_payments' => 0,
            'successful_payments' => 0,
            'failed_payments' => 0
        );

        $results = $wpdb->get_results(
            "SELECT status, COUNT(*) as count, SUM(amount) as total
            FROM $table
            GROUP BY status"
        );

        foreach ($results as $row) {
            $stats['total_payments'] += $row->count;

            if ($row->status === 'completed') {
                $stats['successful_payments'] = $row->count;
                $stats['total_revenue'] = $row->total;
            } elseif ($row->status === 'failed') {
                $stats['failed_payments'] = $row->count;
            }
        }

        return $stats;
    }
}

// Payment settings
add_action('admin_init', 'civic_register_payment_settings');
function civic_register_payment_settings() {
    register_setting('civic_payment_settings', 'civic_enable_payments');
    register_setting('civic_payment_settings', 'civic_stripe_publishable_key');
    register_setting('civic_payment_settings', 'civic_stripe_secret_key');
    register_setting('civic_payment_settings', 'civic_stripe_webhook_secret');
}
