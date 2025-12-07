<?php
/**
 * CivicConnect Email Notifications
 */

class Civic_Emails {

    public function __construct() {
        add_action('civic_request_submitted', array($this, 'send_request_confirmation'), 10, 1);
        add_action('civic_status_updated', array($this, 'send_status_update'), 10, 2);
        add_action('civic_webhook_payment_succeeded', array($this, 'send_payment_confirmation'), 10, 1);
    }

    /**
     * Send request confirmation email
     */
    public function send_request_confirmation($post_id) {
        if (get_option('civic_enable_email') != 'yes') {
            return;
        }

        $post = get_post($post_id);
        $email = get_post_meta($post_id, 'request_email', true);

        if (!$email) {
            return;
        }

        $subject = 'Service Request Confirmation - #' . str_pad($post_id, 6, '0', STR_PAD_LEFT);
        $message = $this->get_request_confirmation_template($post);

        $this->send_html_email($email, $subject, $message);

        // Send notification to admin
        $admin_email = get_option('civic_contact_email');
        if ($admin_email) {
            $admin_subject = 'New Service Request - #' . str_pad($post_id, 6, '0', STR_PAD_LEFT);
            $admin_message = $this->get_admin_notification_template($post);
            $this->send_html_email($admin_email, $admin_subject, $admin_message);
        }
    }

    /**
     * Send status update email
     */
    public function send_status_update($post_id, $status) {
        if (get_option('civic_enable_email') != 'yes') {
            return;
        }

        $post = get_post($post_id);
        $email = get_post_meta($post_id, 'request_email', true);

        if (!$email) {
            return;
        }

        $status_name = ucwords(str_replace('-', ' ', $status));
        $subject = 'Service Request Update - #' . str_pad($post_id, 6, '0', STR_PAD_LEFT);
        $message = $this->get_status_update_template($post, $status_name);

        $this->send_html_email($email, $subject, $message);
    }

    /**
     * Send payment confirmation email
     */
    public function send_payment_confirmation($payment_intent) {
        if (get_option('civic_enable_email') != 'yes') {
            return;
        }

        $email = $payment_intent['receipt_email'];
        if (!$email) {
            return;
        }

        $amount = number_format($payment_intent['amount'] / 100, 2);
        $subject = 'Payment Confirmation - CivicConnect';
        $message = $this->get_payment_confirmation_template($payment_intent, $amount);

        $this->send_html_email($email, $subject, $message);
    }

    /**
     * Send HTML email
     */
    private function send_html_email($to, $subject, $message) {
        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . get_option('civic_city', get_bloginfo('name')) . ' <' . get_option('civic_contact_email', get_option('admin_email')) . '>'
        );

        $template = $this->get_email_wrapper($subject, $message);

        wp_mail($to, $subject, $template, $headers);
    }

    /**
     * Get email wrapper template
     */
    private function get_email_wrapper($subject, $content) {
        $site_name = get_option('civic_city', get_bloginfo('name'));

        $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>' . esc_html($subject) . '</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; background-color: #f4f4f4; }
        .container { max-width: 600px; margin: 20px auto; background: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: #ffffff; padding: 30px; text-align: center; }
        .header h1 { margin: 0; font-size: 24px; }
        .content { padding: 30px; }
        .footer { background: #f8f9fa; padding: 20px; text-align: center; font-size: 12px; color: #666; }
        .button { display: inline-block; padding: 12px 30px; background: #667eea; color: #ffffff; text-decoration: none; border-radius: 5px; margin: 20px 0; }
        .info-box { background: #f8f9fa; padding: 15px; border-left: 4px solid #667eea; margin: 20px 0; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>' . esc_html($site_name) . '</h1>
        </div>
        <div class="content">
            ' . $content . '
        </div>
        <div class="footer">
            <p>&copy; ' . date('Y') . ' ' . esc_html($site_name) . '. All rights reserved.</p>
            <p>Contact us: ' . esc_html(get_option('civic_contact_email', get_option('admin_email'))) . '</p>
        </div>
    </div>
</body>
</html>';

        return $html;
    }

    /**
     * Get request confirmation template
     */
    private function get_request_confirmation_template($post) {
        $request_id = str_pad($post->ID, 6, '0', STR_PAD_LEFT);
        $view_url = get_permalink($post->ID);

        return '<h2>Service Request Received</h2>
<p>Thank you for submitting your service request. We have received it and will begin processing shortly.</p>

<div class="info-box">
    <p><strong>Request ID:</strong> #' . esc_html($request_id) . '</p>
    <p><strong>Title:</strong> ' . esc_html($post->post_title) . '</p>
    <p><strong>Description:</strong> ' . esc_html(wp_trim_words($post->post_content, 50)) . '</p>
    <p><strong>Status:</strong> Pending</p>
    <p><strong>Submitted:</strong> ' . esc_html(date('F j, Y g:i a', strtotime($post->post_date))) . '</p>
</div>

<p>You will receive updates via email and SMS (if provided) as your request is processed.</p>

<a href="' . esc_url($view_url) . '" class="button">View Request Details</a>

<p>If you have any questions, please contact us.</p>';
    }

    /**
     * Get admin notification template
     */
    private function get_admin_notification_template($post) {
        $request_id = str_pad($post->ID, 6, '0', STR_PAD_LEFT);
        $edit_url = admin_url('post.php?post=' . $post->ID . '&action=edit');
        $location = get_post_meta($post->ID, 'request_location', true);
        $category = get_post_meta($post->ID, 'request_category', true);

        return '<h2>New Service Request</h2>
<p>A new service request has been submitted and requires attention.</p>

<div class="info-box">
    <p><strong>Request ID:</strong> #' . esc_html($request_id) . '</p>
    <p><strong>Title:</strong> ' . esc_html($post->post_title) . '</p>
    <p><strong>Category:</strong> ' . esc_html($category) . '</p>
    <p><strong>Location:</strong> ' . esc_html($location) . '</p>
    <p><strong>Description:</strong> ' . esc_html(wp_trim_words($post->post_content, 50)) . '</p>
    <p><strong>Submitted:</strong> ' . esc_html(date('F j, Y g:i a', strtotime($post->post_date))) . '</p>
</div>

<a href="' . esc_url($edit_url) . '" class="button">Review Request</a>';
    }

    /**
     * Get status update template
     */
    private function get_status_update_template($post, $status_name) {
        $request_id = str_pad($post->ID, 6, '0', STR_PAD_LEFT);
        $view_url = get_permalink($post->ID);

        return '<h2>Service Request Update</h2>
<p>Your service request has been updated.</p>

<div class="info-box">
    <p><strong>Request ID:</strong> #' . esc_html($request_id) . '</p>
    <p><strong>Title:</strong> ' . esc_html($post->post_title) . '</p>
    <p><strong>New Status:</strong> <span style="color: #667eea; font-weight: bold;">' . esc_html($status_name) . '</span></p>
    <p><strong>Updated:</strong> ' . esc_html(date('F j, Y g:i a')) . '</p>
</div>

<a href="' . esc_url($view_url) . '" class="button">View Request Details</a>

<p>Thank you for your patience as we work to resolve your request.</p>';
    }

    /**
     * Get payment confirmation template
     */
    private function get_payment_confirmation_template($payment_intent, $amount) {
        return '<h2>Payment Confirmed</h2>
<p>Thank you for your payment. Your transaction has been processed successfully.</p>

<div class="info-box">
    <p><strong>Amount Paid:</strong> $' . esc_html($amount) . '</p>
    <p><strong>Transaction ID:</strong> ' . esc_html($payment_intent['id']) . '</p>
    <p><strong>Date:</strong> ' . esc_html(date('F j, Y g:i a')) . '</p>
    <p><strong>Payment Method:</strong> ' . esc_html($payment_intent['payment_method_types'][0]) . '</p>
</div>

<p>A receipt has been sent to your email address.</p>
<p>If you have any questions about this payment, please contact us.</p>';
    }
}
