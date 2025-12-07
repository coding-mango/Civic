# CivicConnect Pro - Complete Community Management System

A comprehensive WordPress plugin for civic engagement, community management, and public service coordination.

## 🚀 Complete Feature Set

### Core Features
- ✅ **Events Management** - Full calendar with Google Maps integration
- ✅ **Service Requests** - Citizen issue reporting and tracking
- ✅ **Announcements** - Public notifications and updates
- ✅ **Public Services Directory** - Searchable service catalog
- ✅ **Document Management** - File uploads and attachments

### Advanced Features
- ✅ **SMS Notifications** - Twilio integration for text alerts
- ✅ **Payment Processing** - Stripe for permits, fines, fees, donations
- ✅ **REST API** - Full API for third-party integrations
- ✅ **Webhooks** - Real-time event notifications
- ✅ **User Roles** - Citizen, Manager, Department Head roles
- ✅ **Email Notifications** - Automated HTML emails
- ✅ **Analytics Dashboard** - Performance metrics and reports
- ✅ **Google Maps** - Location-based services
- ✅ **Interactive Calendar** - FullCalendar integration
- ✅ **Advanced Search** - Real-time search across all content
- ✅ **File Uploads** - Drag-and-drop document handling
- ✅ **Auto-save Forms** - Never lose user input
- ✅ **Mobile Responsive** - Works on all devices

## 📋 Requirements

- WordPress 5.8 or higher
- PHP 7.4 or higher
- MySQL 5.7 or higher
- HTTPS (required for Stripe)

### Optional Services
- **Twilio Account** (for SMS)
- **Stripe Account** (for payments)
- **Google Maps API Key** (for maps)

## 📥 Installation

### 1. Download and Install

```bash
# Via WordPress Admin
1. Download the plugin zip file
2. Go to Plugins → Add New → Upload Plugin
3. Choose the zip file and click Install Now
4. Activate the plugin

# Via FTP
1. Upload the 'civicconnect' folder to /wp-content/plugins/
2. Activate the plugin through the Plugins menu
```

### 2. Required Folder Structure

```
wp-content/plugins/civicconnect/
├── civicconnect.php (main plugin file)
├── README.md
├── API-DOCUMENTATION.md
├── includes/
│   ├── class-civic-roles.php
│   ├── class-civic-emails.php
│   ├── class-civic-uploads.php
│   ├── class-civic-analytics.php
│   ├── class-civic-sms.php
│   ├── class-civic-payments.php
│   └── class-civic-api.php
├── templates/
│   ├── admin-dashboard.php
│   ├── admin-analytics.php
│   ├── admin-settings.php
│   ├── public-dashboard.php
│   ├── events-list.php
│   ├── request-form.php
│   └── search-form.php
├── assets/
│   ├── css/
│   │   ├── civic-styles.css
│   │   └── civic-admin.css
│   └── js/
│       └── civic-scripts.js
```

### 3. Initial Configuration

After activation, the plugin will automatically:
- Create custom post types
- Create default pages
- Set up database tables
- Register user roles
- Create upload directories

## ⚙️ Configuration

### Basic Setup

1. **Navigate to CivicConnect → Settings**

2. **General Settings**
   - Contact Email
   - City/Location
   - Phone Number

3. **Enable Features**
   - Email Notifications
   - Calendar View
   - Maps Integration

### SMS Notifications (Twilio)

1. **Get Twilio Credentials**
   - Sign up at [twilio.com](https://www.twilio.com)
   - Get Account SID and Auth Token
   - Purchase a phone number

2. **Configure in WordPress**
   ```
   CivicConnect → Settings → SMS
   - Enable SMS: Yes
   - Account SID: ACxxxxxxxxxxxxxxxx
   - Auth Token: your_auth_token
   - Twilio Phone: +1234567890
   - Admin Phone: +1234567890
   ```

3. **Test SMS**
   - Use the built-in test form
   - Send a test message

### Payment Processing (Stripe)

1. **Get Stripe Keys**
   - Sign up at [stripe.com](https://stripe.com)
   - Get Publishable and Secret keys
   - Enable webhook endpoint

2. **Configure in WordPress**
   ```
   CivicConnect → Settings → Payments
   - Enable Payments: Yes
   - Publishable Key: pk_test_xxxxx
   - Secret Key: sk_test_xxxxx
   - Webhook Secret: whsec_xxxxx
   ```

3. **Set Up Webhook**
   ```
   Stripe Dashboard → Developers → Webhooks
   - Endpoint URL: https://yoursite.com/wp-json/civicconnect/v1/webhook/stripe
   - Events: payment_intent.succeeded, payment_intent.payment_failed
   ```

### Google Maps

1. **Get API Key**
   - Go to [Google Cloud Console](https://console.cloud.google.com)
   - Create project and enable Maps JavaScript API
   - Enable Places API
   - Create API key and restrict it

2. **Configure in WordPress**
   ```
   CivicConnect → Settings → General
   - Enable Maps: Yes
   - Google Maps API Key: your_api_key
   ```

### REST API

1. **Generate API Key**
   ```
   CivicConnect → Settings → API Keys
   - Click "Generate New Key"
   - Set name and permission level
   - Copy the key (shown only once)
   ```

2. **Test API**
   ```bash
   curl -X GET "https://yoursite.com/wp-json/civicconnect/v1/events" \
     -H "X-API-Key: your_api_key"
   ```

## 📖 Usage

### Shortcodes

#### Display Community Dashboard
```
[civic_dashboard]
```

#### Display Events with Calendar
```
[civic_calendar]
[civic_events limit="10" category="community"]
```

#### Display Service Request Form
```
[civic_requests]
```

#### Display Search Form
```
[civic_search]
```

#### Display Map
```
[civic_map height="400px" zoom="12"]
```

#### Display Payment Form
```
[civic_payment_form type="permit" amount="150" description="Building Permit"]
[civic_payment_form type="fine" description="Pay Citation"]
[civic_payment_form type="donation" description="Support Us"]
```

#### Display Document Upload
```
[civic_document_upload request_id="123"]
```

### User Roles

#### Citizen
- Submit service requests
- View public events
- Upload documents
- Receive notifications

#### Community Manager
- Manage events
- Handle service requests
- Post announcements
- View analytics

#### Department Head
- Full department access
- Assign requests
- Department analytics
- Team management

#### Administrator
- Full system access
- Configure settings
- Manage all content
- API management

## 🔧 Customization

### Custom Event Fields

```php
// Add custom meta box
add_action('add_meta_boxes', 'my_custom_event_meta');
function my_custom_event_meta() {
    add_meta_box('custom_event', 'Custom Fields', 
        'custom_event_callback', 'civic_event');
}

function custom_event_callback($post) {
    $capacity = get_post_meta($post->ID, 'event_capacity', true);
    echo '<input type="number" name="event_capacity" value="' . $capacity . '">';
}

// Save custom field
add_action('save_post', 'save_custom_event_meta');
function save_custom_event_meta($post_id) {
    if (isset($_POST['event_capacity'])) {
        update_post_meta($post_id, 'event_capacity', 
            intval($_POST['event_capacity']));
    }
}
```

### Custom Request Categories

```php
// Add custom categories
add_action('init', 'add_custom_request_categories');
function add_custom_request_categories() {
    $categories = array('snow-removal', 'tree-trimming', 'noise-complaint');
    
    foreach ($categories as $cat) {
        if (!term_exists($cat, 'request_category')) {
            wp_insert_term(ucwords(str_replace('-', ' ', $cat)), 'request_category');
        }
    }
}
```

### Custom Email Templates

```php
// Modify confirmation email
add_filter('civic_email_confirmation_template', 'custom_email_template', 10, 2);
function custom_email_template($template, $post) {
    // Add custom content
    $custom_content = '<p>Custom message here</p>';
    return str_replace('</body>', $custom_content . '</body>', $template);
}
```

### Custom API Endpoints

```php
// Add custom endpoint
add_action('rest_api_init', 'register_custom_civic_endpoint');
function register_custom_civic_endpoint() {
    register_rest_route('civicconnect/v1', '/custom', array(
        'methods' => 'GET',
        'callback' => 'custom_endpoint_callback',
        'permission_callback' => '__return_true'
    ));
}

function custom_endpoint_callback($request) {
    return new WP_REST_Response(array(
        'message' => 'Custom endpoint response'
    ), 200);
}
```

## 🎨 Styling

### Custom CSS

Add to your theme's `style.css` or use the Customizer:

```css
/* Customize button colors */
.civic-button {
    background: #your-color !important;
}

/* Customize card styles */
.civic-event-card {
    border-radius: 15px;
    box-shadow: 0 8px 30px rgba(0,0,0,0.12);
}

/* Customize dashboard */
.civic-dashboard-hero {
    background: linear-gradient(135deg, #your-color1 0%, #your-color2 100%);
}
```

## 📊 Analytics

### View Statistics

```
CivicConnect → Analytics
- Total requests by date range
- Completion rates
- Average response times
- Category breakdown
- Department performance
```

### Export Data

```php
// Export requests to CSV
add_action('admin_init', 'export_civic_requests');
function export_civic_requests() {
    if (isset($_GET['export_requests'])) {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="requests.csv"');
        
        $output = fopen('php://output', 'w');
        fputcsv($output, array('ID', 'Title', 'Status', 'Date'));
        
        $requests = get_posts(array('post_type' => 'civic_request', 'posts_per_page' => -1));
        foreach ($requests as $req) {
            fputcsv($output, array($req->ID, $req->post_title, 'status', $req->post_date));
        }
        
        fclose($output);
        exit;
    }
}
```

## 🔒 Security

### Best Practices

1. **Use HTTPS** - Required for Stripe and recommended for all operations
2. **Secure API Keys** - Never expose in client-side code
3. **Validate Input** - All user input is sanitized
4. **Rate Limiting** - API requests are rate-limited
5. **Webhook Verification** - All webhooks are signature-verified

### Permissions

```php
// Check if user can edit request
if (Civic_Roles::can_user_edit_request(get_current_user_id(), $request_id)) {
    // Allow edit
}

// Check department access
$user_dept = Civic_Roles::get_user_department($user_id);
```

## 🐛 Troubleshooting

### Common Issues

**SMS not sending**
- Check Twilio credentials
- Verify phone number format (+1XXXXXXXXXX)
- Check Twilio account balance
- Review SMS logs in database

**Payments failing**
- Verify Stripe keys (test vs live)
- Check webhook endpoint URL
- Review Stripe dashboard logs
- Ensure HTTPS is enabled

**Maps not displaying**
- Verify API key is correct
- Check API key restrictions
- Enable required APIs (Maps JavaScript, Places)
- Check browser console for errors

**Calendar not loading**
- Ensure FullCalendar is enabled in settings
- Check for JavaScript conflicts
- Verify events have valid dates

### Debug Mode

Enable WordPress debug mode in `wp-config.php`:

```php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', false);
```

Check logs at: `wp-content/debug.log`

## 📚 Documentation

- **API Documentation**: See `API-DOCUMENTATION.md`
- **REST API**: Full API reference included
- **Webhooks**: Event-driven integrations
- **Code Examples**: JavaScript, Python, PHP samples

## 🔄 Updates

### Update Plugin

```bash
# Via WordPress Admin
1. Go to Plugins → Installed Plugins
2. Click "Update Now" when available

# Via FTP
1. Backup current version
2. Upload new version
3. Overwrite files
4. Visit /wp-admin to run database updates
```

### Database Migrations

Database updates are handled automatically on plugin activation.

## 🤝 Contributing

We welcome contributions! Please:

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Submit a pull request

## 📄 License

GPL v2 or later

## 💬 Support

- **Email**: support@civicconnect.com
- **Documentation**: https://docs.civicconnect.com
- **Community Forum**: https://forum.civicconnect.com
- **GitHub Issues**: https://github.com/civicconnect/plugin/issues

## 🎯 Roadmap

### Upcoming Features
- [ ] Mobile apps (iOS/Android)
- [ ] Multi-language support
- [ ] Advanced reporting tools
- [ ] Integration with 311 systems
- [ ] AI-powered request categorization
- [ ] Chatbot support
- [ ] Social media integration
- [ ] Public API marketplace

## 📸 Screenshots

1. **Dashboard** - Beautiful admin dashboard with statistics
2. **Service Requests** - Easy request submission with maps
3. **Calendar** - Interactive event calendar
4. **Analytics** - Comprehensive reporting
5. **Mobile View** - Fully responsive design

## 🏆 Credits

Developed with ❤️ for civic engagement

**Technologies Used:**
- WordPress
- Twilio (SMS)
- Stripe (Payments)
- Google Maps API
- FullCalendar
- Chart.js

## 📝 Changelog

### Version 2.0.0 (Current)
- ✨ Added SMS notifications via Twilio
- ✨ Stripe payment integration
- ✨ Comprehensive REST API
- ✨ Webhook system
- ✨ Document upload system
- ✨ Advanced user roles
- ✨ Email notifications with HTML templates
- ✨ Analytics dashboard
- ✨ Google Maps integration
- ✨ FullCalendar integration
- ✨ Advanced search functionality
- 🐛 Bug fixes and performance improvements

### Version 1.0.0
- 🎉 Initial release
- ✅ Events management
- ✅ Service requests
- ✅ Announcements
- ✅ Public services
- ✅ Basic user roles

---

Made with ❤️ for communities worldwide