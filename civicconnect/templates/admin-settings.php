<?php
/**
 * Admin Settings Template
 */

if (!defined('ABSPATH')) exit;

// Save settings
if (isset($_POST['civic_save_settings'])) {
    check_admin_referer('civic_settings_nonce');

    $settings = array(
        'civic_contact_email', 'civic_city', 'civic_phone',
        'civic_enable_sms', 'civic_enable_payments', 'civic_enable_maps',
        'civic_enable_calendar', 'civic_enable_email',
        'civic_twilio_sid', 'civic_twilio_token', 'civic_twilio_phone', 'civic_admin_phone',
        'civic_stripe_publishable_key', 'civic_stripe_secret_key', 'civic_stripe_webhook_secret',
        'civic_google_maps_key'
    );

    foreach ($settings as $setting) {
        if (isset($_POST[$setting])) {
            update_option($setting, sanitize_text_field($_POST[$setting]));
        }
    }

    echo '<div class="notice notice-success"><p>Settings saved successfully!</p></div>';
}
?>

<div class="wrap civic-settings-page">
    <h1>CivicConnect Settings</h1>

    <h2 class="nav-tab-wrapper">
        <a href="#general" class="nav-tab nav-tab-active">General</a>
        <a href="#sms" class="nav-tab">SMS</a>
        <a href="#payments" class="nav-tab">Payments</a>
        <a href="#maps" class="nav-tab">Maps</a>
        <a href="#api" class="nav-tab">API</a>
    </h2>

    <form method="post" action="">
        <?php wp_nonce_field('civic_settings_nonce'); ?>

        <!-- General Settings -->
        <div id="general" class="civic-settings-tab active">
            <h2>General Settings</h2>
            <table class="form-table">
                <tr>
                    <th><label for="civic_city">City/Location</label></th>
                    <td><input type="text" name="civic_city" id="civic_city" value="<?php echo esc_attr(get_option('civic_city')); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th><label for="civic_contact_email">Contact Email</label></th>
                    <td><input type="email" name="civic_contact_email" id="civic_contact_email" value="<?php echo esc_attr(get_option('civic_contact_email')); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th><label for="civic_phone">Phone Number</label></th>
                    <td><input type="text" name="civic_phone" id="civic_phone" value="<?php echo esc_attr(get_option('civic_phone')); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th>Enable Features</th>
                    <td>
                        <label><input type="checkbox" name="civic_enable_email" value="yes" <?php checked(get_option('civic_enable_email'), 'yes'); ?>> Email Notifications</label><br>
                        <label><input type="checkbox" name="civic_enable_calendar" value="yes" <?php checked(get_option('civic_enable_calendar'), 'yes'); ?>> Calendar View</label><br>
                        <label><input type="checkbox" name="civic_enable_maps" value="yes" <?php checked(get_option('civic_enable_maps'), 'yes'); ?>> Google Maps</label>
                    </td>
                </tr>
            </table>
        </div>

        <!-- SMS Settings -->
        <div id="sms" class="civic-settings-tab">
            <h2>SMS Notifications (Twilio)</h2>
            <table class="form-table">
                <tr>
                    <th>Enable SMS</th>
                    <td><label><input type="checkbox" name="civic_enable_sms" value="yes" <?php checked(get_option('civic_enable_sms'), 'yes'); ?>> Enable SMS Notifications</label></td>
                </tr>
                <tr>
                    <th><label for="civic_twilio_sid">Twilio Account SID</label></th>
                    <td><input type="text" name="civic_twilio_sid" id="civic_twilio_sid" value="<?php echo esc_attr(get_option('civic_twilio_sid')); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th><label for="civic_twilio_token">Twilio Auth Token</label></th>
                    <td><input type="password" name="civic_twilio_token" id="civic_twilio_token" value="<?php echo esc_attr(get_option('civic_twilio_token')); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th><label for="civic_twilio_phone">Twilio Phone Number</label></th>
                    <td><input type="text" name="civic_twilio_phone" id="civic_twilio_phone" value="<?php echo esc_attr(get_option('civic_twilio_phone')); ?>" class="regular-text" placeholder="+1234567890"></td>
                </tr>
                <tr>
                    <th><label for="civic_admin_phone">Admin Phone Number</label></th>
                    <td><input type="text" name="civic_admin_phone" id="civic_admin_phone" value="<?php echo esc_attr(get_option('civic_admin_phone')); ?>" class="regular-text" placeholder="+1234567890"></td>
                </tr>
            </table>
        </div>

        <!-- Payment Settings -->
        <div id="payments" class="civic-settings-tab">
            <h2>Payment Processing (Stripe)</h2>
            <table class="form-table">
                <tr>
                    <th>Enable Payments</th>
                    <td><label><input type="checkbox" name="civic_enable_payments" value="yes" <?php checked(get_option('civic_enable_payments'), 'yes'); ?>> Enable Payment Processing</label></td>
                </tr>
                <tr>
                    <th><label for="civic_stripe_publishable_key">Stripe Publishable Key</label></th>
                    <td><input type="text" name="civic_stripe_publishable_key" id="civic_stripe_publishable_key" value="<?php echo esc_attr(get_option('civic_stripe_publishable_key')); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th><label for="civic_stripe_secret_key">Stripe Secret Key</label></th>
                    <td><input type="password" name="civic_stripe_secret_key" id="civic_stripe_secret_key" value="<?php echo esc_attr(get_option('civic_stripe_secret_key')); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th><label for="civic_stripe_webhook_secret">Stripe Webhook Secret</label></th>
                    <td>
                        <input type="text" name="civic_stripe_webhook_secret" id="civic_stripe_webhook_secret" value="<?php echo esc_attr(get_option('civic_stripe_webhook_secret')); ?>" class="regular-text">
                        <p class="description">Webhook URL: <?php echo rest_url('civicconnect/v1/webhook/stripe'); ?></p>
                    </td>
                </tr>
            </table>
        </div>

        <!-- Maps Settings -->
        <div id="maps" class="civic-settings-tab">
            <h2>Google Maps Integration</h2>
            <table class="form-table">
                <tr>
                    <th><label for="civic_google_maps_key">Google Maps API Key</label></th>
                    <td><input type="text" name="civic_google_maps_key" id="civic_google_maps_key" value="<?php echo esc_attr(get_option('civic_google_maps_key')); ?>" class="regular-text"></td>
                </tr>
            </table>
        </div>

        <!-- API Settings -->
        <div id="api" class="civic-settings-tab">
            <h2>API Keys</h2>
            <p>Manage API keys for third-party integrations.</p>
            <?php
            global $wpdb;
            $api_keys = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}civic_api_keys WHERE status = 'active'");
            ?>
            <table class="widefat">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>API Key</th>
                        <th>Permission</th>
                        <th>Last Used</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($api_keys): foreach ($api_keys as $key): ?>
                    <tr>
                        <td><?php echo esc_html($key->name); ?></td>
                        <td><code><?php echo esc_html(substr($key->api_key, 0, 20)) . '...'; ?></code></td>
                        <td><?php echo esc_html($key->permission_level); ?></td>
                        <td><?php echo esc_html($key->last_used ?: 'Never'); ?></td>
                        <td><a href="#">Revoke</a></td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr><td colspan="5">No API keys generated yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
            <p><button type="button" class="button" onclick="civicGenerateAPIKey()">Generate New API Key</button></p>
        </div>

        <?php submit_button('Save Settings', 'primary', 'civic_save_settings'); ?>
    </form>
</div>

<script>
jQuery(document).ready(function($) {
    $('.nav-tab').click(function(e) {
        e.preventDefault();
        $('.nav-tab').removeClass('nav-tab-active');
        $(this).addClass('nav-tab-active');
        $('.civic-settings-tab').removeClass('active');
        $($(this).attr('href')).addClass('active');
    });
});

function civicGenerateAPIKey() {
    var name = prompt('Enter API key name:');
    if (!name) return;

    var permission = confirm('Grant write permissions? (Cancel for read-only)') ? 'write' : 'read';

    jQuery.post(ajaxurl, {
        action: 'civic_generate_api_key',
        name: name,
        permission: permission
    }, function(response) {
        if (response.success) {
            alert('API Key: ' + response.data.api_key + '\n\nSave this key - it will not be shown again!');
            location.reload();
        }
    });
}
</script>

<style>
.civic-settings-tab {
    display: none;
    background: #fff;
    padding: 25px;
    margin-top: 20px;
    border-radius: 8px;
}

.civic-settings-tab.active {
    display: block;
}

.form-table th {
    width: 200px;
}
</style>
