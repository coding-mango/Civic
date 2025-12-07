# CLAUDE.md - AI Assistant Guide for CivicConnect Pro

## Project Overview

**Project Name:** CivicConnect Pro
**Type:** WordPress Plugin
**Purpose:** Complete community management system for civic engagement and public service coordination
**Language:** PHP 7.4+
**Platform:** WordPress 5.8+
**Database:** MySQL 5.7+

### Core Functionality
CivicConnect Pro is a comprehensive WordPress plugin that enables civic organizations to manage community engagement through:
- Events management with calendar integration
- Service request tracking and management
- Public announcements and notifications
- Public services directory
- SMS notifications via Twilio
- Payment processing via Stripe
- REST API for third-party integrations
- Webhook system for real-time notifications

---

## Codebase Structure

### File Organization

```
/Civic/
├── civic_api_class.php      # REST API endpoints and webhook management
├── civic_sms_class.php      # Twilio SMS integration
├── civic_readme.txt         # User-facing documentation
└── civic_api_docs.txt       # API documentation
```

### Expected WordPress Plugin Structure
When deployed, the plugin follows standard WordPress conventions:

```
wp-content/plugins/civicconnect/
├── civicconnect.php         # Main plugin file (not in repo)
├── includes/
│   ├── class-civic-roles.php
│   ├── class-civic-emails.php
│   ├── class-civic-uploads.php
│   ├── class-civic-analytics.php
│   ├── class-civic-sms.php      # This file
│   ├── class-civic-payments.php
│   └── class-civic-api.php      # This file
├── templates/               # Admin and public templates
├── assets/                  # CSS and JavaScript files
```

**Note:** This repository contains core class files only. The main plugin file and additional components are not present.

---

## Architecture & Design Patterns

### WordPress Integration
- **Custom Post Types:** civic_event, civic_request, civic_announcement, civic_service
- **Custom Taxonomies:**
  - event_category
  - request_status (pending, in-progress, completed, closed)
  - request_category
  - request_priority
  - service_category
- **User Roles:** Citizen, Community Manager, Department Head, Administrator
- **Action Hooks:** civic_request_submitted, civic_status_updated, civic_urgent_notification
- **Filter Hooks:** civic_email_confirmation_template

### Class Architecture

#### Civic_API (civic_api_class.php:7-699)
Main REST API handler implementing WordPress REST API.

**Key Methods:**
- `register_routes()` - Registers all REST endpoints
- `check_api_permission()` - Validates read access via API key
- `check_write_permission()` - Validates write access via API key
- `get_events()`, `get_event()` - Event retrieval
- `get_requests()`, `create_request()`, `update_request()`, `delete_request()` - Request CRUD
- `trigger_webhook()` - Webhook delivery system

**Database Tables:**
- `{prefix}_civic_api_keys` - API key management
- `{prefix}_civic_webhooks` - Webhook registrations

#### Civic_SMS (civic_sms_class.php:6-199)
Twilio SMS integration for notifications.

**Key Methods:**
- `send_request_sms()` - Sends SMS when request submitted
- `send_status_sms()` - Sends SMS on status updates
- `send_urgent_sms()` - Sends urgent notifications
- `send_bulk_sms()` - Batch SMS delivery with rate limiting
- `send_sms()` - Core Twilio API integration

**Database Tables:**
- `{prefix}_civic_sms_log` - SMS delivery tracking

### Data Flow

```
User Action → WordPress Action Hook → Class Method → External Service (Twilio/Stripe/etc)
                                    ↓
                              Database Update
                                    ↓
                            Webhook Notification
```

---

## Key Conventions

### Coding Standards

#### WordPress Coding Standards
- Follow WordPress PHP Coding Standards
- Use WordPress functions over native PHP when available
- Always escape output: `esc_html()`, `esc_attr()`, `esc_url()`
- Sanitize input: `sanitize_text_field()`, `sanitize_email()`, `sanitize_textarea_field()`

#### Naming Conventions
- **Classes:** PascalCase with `Civic_` prefix (e.g., `Civic_API`, `Civic_SMS`)
- **Functions:** snake_case with `civic_` prefix (e.g., `civic_test_sms()`)
- **Hooks:** snake_case with `civic_` prefix (e.g., `civic_request_submitted`)
- **Database Tables:** WordPress prefix + `civic_` + table name
- **Post Meta Keys:** `{post_type}_{field_name}` (e.g., `event_date`, `request_location`)
- **Options:** `civic_{setting_name}` (e.g., `civic_enable_sms`, `civic_twilio_sid`)

#### Security Practices
1. **Input Validation:** Always sanitize user input
2. **Output Escaping:** Always escape output to prevent XSS
3. **Nonce Verification:** Use nonces for form submissions
4. **Capability Checks:** Verify user permissions before sensitive operations
5. **SQL Preparation:** Use `$wpdb->prepare()` for all database queries
6. **API Authentication:** Validate API keys for all REST requests
7. **Webhook Verification:** Use HMAC signatures for webhook payloads

#### Error Handling
- Use `error_log()` for server-side logging
- Return `WP_Error` objects from functions that can fail
- Provide meaningful error messages with status codes
- Log all third-party API failures (Twilio, Stripe)

### Database Operations

#### Custom Tables
All custom tables are created with:
- `dbDelta()` for schema updates
- Proper character set collation
- Appropriate indexes for performance
- Created via activation hooks

#### Post Meta
Stored using WordPress post meta functions:
- `get_post_meta()`, `update_post_meta()`, `delete_post_meta()`
- Always specify `true` for single values

---

## Development Workflows

### Adding New Features

#### 1. New REST API Endpoint

```php
// In Civic_API::register_routes()
register_rest_route($this->namespace, '/your-endpoint', array(
    'methods' => 'GET',
    'callback' => array($this, 'your_callback'),
    'permission_callback' => array($this, 'check_api_permission'),
    'args' => array(
        'param_name' => array('default' => 'value')
    )
));

// Implement callback
public function your_callback($request) {
    // Validate input
    $param = sanitize_text_field($request['param_name']);

    // Process request
    $data = $this->get_your_data($param);

    // Return response
    return new WP_REST_Response($data, 200);
}
```

**Location:** civic_api_class.php:16-130

#### 2. New SMS Notification Type

```php
// Add action hook in constructor
add_action('your_custom_action', array($this, 'send_custom_sms'), 10, 2);

// Implement method
public function send_custom_sms($param1, $param2) {
    if (get_option('civic_enable_sms') != 'yes' || !$this->is_configured()) {
        return;
    }

    $phone = /* get phone number */;
    $message = /* build message */;

    $this->send_sms($phone, $message);
}
```

**Location:** civic_sms_class.php:17-70

#### 3. New Webhook Event

```php
// Trigger webhook after action
do_action('your_custom_action', $data);

// In the handler
$this->trigger_webhook('your.event.name', $data);
```

**Location:** civic_api_class.php:634-661

### Modifying Existing Features

#### Guidelines
1. **Read the code first:** Always use the Read tool to understand existing implementation
2. **Maintain backwards compatibility:** Don't break existing API contracts
3. **Update documentation:** Modify civic_api_docs.txt when changing API behavior
4. **Test thoroughly:** Verify changes don't break existing functionality
5. **Follow existing patterns:** Match the coding style and architecture already in place

#### Common Modification Points

**Adding fields to API responses:**
- Modify `format_event()` (civic_api_class.php:236-253)
- Modify `format_request()` (civic_api_class.php:411-432)

**Changing SMS message format:**
- Modify message templates in Civic_SMS methods (civic_sms_class.php:22-70)

**Adding API validation:**
- Modify permission callbacks (civic_api_class.php:133-182)

### Testing & Debugging

#### Enable WordPress Debug Mode

```php
// In wp-config.php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', false);
```

**Log Location:** `wp-content/debug.log`

#### Testing REST API Endpoints

```bash
# Test with curl
curl -X GET "https://yoursite.com/wp-json/civicconnect/v1/events" \
  -H "X-API-Key: your_api_key"

# Test POST request
curl -X POST "https://yoursite.com/wp-json/civicconnect/v1/requests" \
  -H "X-API-Key: your_api_key" \
  -H "Content-Type: application/json" \
  -d '{"title":"Test","description":"Test request"}'
```

#### Testing SMS Functionality
- Use test form in admin: CivicConnect → Settings → SMS → Test SMS
- Use Twilio test credentials for development
- Check SMS log table for delivery status

#### Common Debugging Tasks

**Check if SMS is configured:**
```php
$sms = new Civic_SMS();
if (!$sms->is_configured()) {
    error_log('SMS not configured');
}
```

**View API key validation:**
```php
// Check civic_api_keys table
global $wpdb;
$keys = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}civic_api_keys");
print_r($keys);
```

**Test webhook delivery:**
```php
// Manually trigger webhook
$api = new Civic_API();
$api->trigger_webhook('request.created', array('id' => 123));
```

---

## Integration Points

### Third-Party Services

#### Twilio (SMS)
- **API:** `https://api.twilio.com/2010-04-01/Accounts/{sid}/Messages.json`
- **Authentication:** Basic Auth with SID:Token
- **Configuration:** civic_twilio_sid, civic_twilio_token, civic_twilio_phone
- **Rate Limit:** 1 message/second (handled in send_bulk_sms)
- **Code Location:** civic_sms_class.php:72-112

#### Stripe (Payments)
- **Configuration:** civic_stripe_publishable_key, civic_stripe_secret_key
- **Webhook Endpoint:** `/wp-json/civicconnect/v1/webhook/stripe`
- **Events:** payment_intent.succeeded, payment_intent.payment_failed
- **Documentation Reference:** civic_readme.txt:134-156

#### Google Maps
- **Configuration:** civic_google_maps_api_key
- **APIs Required:** Maps JavaScript API, Places API
- **Documentation Reference:** civic_readme.txt:158-170

### WordPress Integration

#### Action Hooks (for extending functionality)
- `civic_request_submitted` - Fired when new request created
- `civic_status_updated` - Fired when request status changes
- `civic_urgent_notification` - Fired for urgent alerts
- `civic_webhook_payment_succeeded` - Fired on successful payment
- `civic_webhook_payment_failed` - Fired on failed payment

#### Filter Hooks (for modifying output)
- `civic_email_confirmation_template` - Modify email templates
- `rest_pre_dispatch` - Used for API key validation

#### REST API Namespace
- **Base:** `civicconnect/v1`
- **Authentication:** X-API-Key header or api_key query parameter
- **Full Documentation:** civic_api_docs.txt

---

## Security Considerations

### Critical Security Points

#### 1. API Key Management (civic_api_class.php:153-182)
- API keys stored in `civic_api_keys` table
- Keys validated on every request
- Permission levels: 'read' (GET only) or 'write' (all methods)
- Keys should never be exposed in client-side code

#### 2. Webhook Signature Verification (civic_api_class.php:650)
- All webhooks signed with HMAC-SHA256
- Secret key unique per webhook registration
- Signature sent in X-Civic-Signature header
- Recipients must verify signatures to prevent spoofing

#### 3. Input Sanitization
- All user input sanitized with WordPress functions
- Text fields: `sanitize_text_field()`
- Emails: `sanitize_email()`
- Text areas: `sanitize_textarea_field()`
- URLs: `esc_url_raw()`

#### 4. SQL Injection Prevention
- Always use `$wpdb->prepare()` for queries
- Example: civic_api_class.php:161-164

#### 5. Phone Number Handling (civic_sms_class.php:114-133)
- Phone numbers validated and formatted
- Prevents injection attacks via phone fields
- Length validation applied

### Sensitive Data

#### Never Commit:
- Twilio credentials (SID, Auth Token)
- Stripe keys (Secret Key, Webhook Secret)
- Google Maps API keys
- Production API keys
- Database credentials

#### Secure Storage:
All credentials stored in WordPress options table, accessible only to administrators.

---

## Common Tasks for AI Assistants

### Task 1: Add New API Endpoint

**Steps:**
1. Read civic_api_class.php to understand existing patterns
2. Add route registration in `register_routes()` method
3. Implement callback method following naming convention
4. Add appropriate permission callback
5. Format response data consistently
6. Update civic_api_docs.txt with new endpoint documentation
7. Test with curl commands

**Example Location:** civic_api_class.php:16-130

### Task 2: Add Custom SMS Notification

**Steps:**
1. Read civic_sms_class.php to understand SMS flow
2. Add action hook in constructor
3. Implement notification method
4. Check configuration before sending
5. Format phone number properly
6. Build appropriate message
7. Call `send_sms()` method
8. Test with SMS test form

**Example Location:** civic_sms_class.php:17-70

### Task 3: Add New Custom Field to Request

**Steps:**
1. Update `format_request()` to include new field in API response
2. Add post meta save logic in `create_request()`
3. Add post meta update logic in `update_request()`
4. Sanitize input appropriately
5. Update API documentation
6. Test via API endpoint

**Example Location:** civic_api_class.php:310-356, 411-432

### Task 4: Create New Webhook Event

**Steps:**
1. Identify trigger point in code
2. Add `trigger_webhook()` call with event name
3. Document new event in civic_api_docs.txt
4. Test webhook delivery
5. Provide example payload format

**Available Events:** civic_api_docs.txt:403-410

### Task 5: Modify SMS Message Template

**Steps:**
1. Read civic_sms_class.php to find message template
2. Locate specific method (send_request_sms, send_status_sms, etc.)
3. Modify message text
4. Ensure message stays under 160 characters for single SMS
5. Test with actual phone number

**Example Location:** civic_sms_class.php:33-34, 59-60

### Task 6: Add Request Validation

**Steps:**
1. Identify endpoint requiring validation
2. Add validation logic before processing
3. Return `WP_Error` with appropriate message and status code
4. Update API documentation with validation requirements
5. Test error cases

**Example Location:** civic_api_class.php:313-315

### Task 7: Implement Rate Limiting

**Pattern already implemented in:**
- Bulk SMS: civic_sms_class.php:189-190
- Twilio: 1 message/second
- API: civic_api_docs.txt:499-503

**To add rate limiting:**
1. Create database table to track requests
2. Check limit before processing
3. Return 429 status code when exceeded
4. Document limits in API docs

---

## Code Quality Guidelines

### When Modifying Code

#### DO:
- Read existing code before making changes
- Follow WordPress coding standards
- Sanitize all inputs
- Escape all outputs
- Use prepared statements for SQL
- Return proper HTTP status codes
- Log errors for debugging
- Update documentation
- Test with actual integrations when possible
- Maintain backwards compatibility

#### DON'T:
- Expose sensitive credentials in code
- Skip input validation
- Use native PHP functions when WordPress equivalents exist
- Hard-code values that should be configurable
- Break existing API contracts
- Remove error logging
- Ignore rate limits for external services
- Skip nonce verification for forms
- Use `eval()` or `exec()`
- Trust user input

### Performance Considerations

1. **Database Queries:**
   - Use indexes on frequently queried fields
   - Limit results with `posts_per_page`
   - Use `fields => 'ids'` when only IDs needed
   - Avoid queries in loops

2. **External API Calls:**
   - Set appropriate timeouts (15 seconds)
   - Handle failures gracefully
   - Respect rate limits
   - Log failures for debugging

3. **Webhook Delivery:**
   - Use async processing for bulk deliveries
   - Implement retry logic for failures
   - Set reasonable timeouts
   - Log delivery attempts

---

## Documentation References

### Internal Documentation
- **User Guide:** civic_readme.txt - Complete installation, configuration, and usage guide
- **API Reference:** civic_api_docs.txt - REST API endpoints, webhooks, code examples
- **This File:** CLAUDE.md - AI assistant development guide

### External Documentation
- **WordPress REST API:** https://developer.wordpress.org/rest-api/
- **Twilio API:** https://www.twilio.com/docs/sms/api
- **Stripe API:** https://stripe.com/docs/api
- **WordPress Plugin Handbook:** https://developer.wordpress.org/plugins/

---

## Repository Information

### Git Workflow

#### Branch Naming
- Feature branches: `claude/feature-description-{session-id}`
- Current branch: `claude/claude-md-miw2gaxea7zwxjyl-01WNTWV7XgC99bLwGYBKp8uu`

#### Commit Messages
- Use clear, descriptive commit messages
- Format: "Add [feature]", "Fix [bug]", "Update [component]"
- Reference issue numbers when applicable

#### Push Requirements
- Always use: `git push -u origin <branch-name>`
- Branch must start with 'claude/' and end with matching session ID
- Retry on network failures: 4 attempts with exponential backoff (2s, 4s, 8s, 16s)

### Current State
- **Last Commit:** 7a9a2ef - "Add files via upload"
- **Working Directory:** Clean
- **Files in Repo:** 4 files (2 PHP classes, 2 documentation files)

---

## Quick Reference

### File Locations
| Component | File | Key Lines |
|-----------|------|-----------|
| API Routes | civic_api_class.php | 16-130 |
| API Authentication | civic_api_class.php | 133-182 |
| Event Endpoints | civic_api_class.php | 184-253 |
| Request Endpoints | civic_api_class.php | 255-432 |
| Webhooks | civic_api_class.php | 588-661 |
| SMS Constructor | civic_sms_class.php | 12-20 |
| SMS Sending | civic_sms_class.php | 72-112 |
| Bulk SMS | civic_sms_class.php | 174-198 |
| Phone Formatting | civic_sms_class.php | 114-133 |

### Database Tables
| Table | Purpose | Created By |
|-------|---------|------------|
| civic_api_keys | API key storage | Civic_API::create_api_tables() |
| civic_webhooks | Webhook registrations | Civic_API::create_api_tables() |
| civic_sms_log | SMS delivery log | Civic_SMS::create_sms_log_table() |

### WordPress Options
| Option | Purpose | Type |
|--------|---------|------|
| civic_enable_sms | Enable/disable SMS | yes/no |
| civic_twilio_sid | Twilio Account SID | string |
| civic_twilio_token | Twilio Auth Token | string |
| civic_twilio_phone | Twilio phone number | string |
| civic_admin_phone | Admin notification phone | string |

### REST API Endpoints
| Endpoint | Method | Purpose |
|----------|--------|---------|
| /events | GET | List events |
| /events/{id} | GET | Single event |
| /requests | GET, POST | List/create requests |
| /requests/{id} | GET, PUT, DELETE | Request CRUD |
| /announcements | GET | List announcements |
| /services | GET | List services |
| /statistics | GET | Platform statistics |
| /search | GET | Search all content |
| /webhooks | GET, POST | Webhook management |
| /webhooks/{id} | DELETE | Delete webhook |

---

## Support & Troubleshooting

### Common Issues

#### SMS Not Sending
1. Check `civic_enable_sms` is 'yes'
2. Verify Twilio credentials are set
3. Check Twilio account balance
4. Review SMS log table for errors
5. Check `wp-content/debug.log`

#### API Authentication Failing
1. Verify API key exists in database
2. Check key status is 'active'
3. Verify permission level matches endpoint
4. Check header format: `X-API-Key: {key}`

#### Webhooks Not Delivering
1. Check webhook is active in database
2. Verify endpoint URL is reachable
3. Check signature verification on recipient
4. Review error logs for delivery failures

### Debug Checklist
- [ ] WordPress debug mode enabled
- [ ] Checking wp-content/debug.log
- [ ] Testing with curl/Postman
- [ ] Verifying database records
- [ ] Checking third-party service dashboards
- [ ] Testing with valid credentials
- [ ] Reviewing action hook execution
- [ ] Confirming database tables exist

---

## Version History

### Current Version: 2.0.0
- SMS notifications via Twilio
- Stripe payment integration
- Comprehensive REST API
- Webhook system
- Document upload system
- Advanced user roles
- Email notifications
- Analytics dashboard
- Google Maps integration
- FullCalendar integration

### Future Considerations
When extending this plugin, consider:
- Mobile app API requirements
- Multi-language support
- Advanced reporting features
- Integration with 311 systems
- AI-powered categorization
- Chatbot integration
- Social media hooks
- Public API marketplace

---

**Last Updated:** 2025-12-07
**For AI Assistants:** This document provides comprehensive guidance for understanding and modifying the CivicConnect Pro codebase. Always read existing code before making changes, follow WordPress standards, and maintain security best practices.
