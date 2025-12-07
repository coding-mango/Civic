# CivicConnect Pro - Complete API Documentation

## Table of Contents
1. [SMS Notifications](#sms-notifications)
2. [Payment Integration](#payment-integration)
3. [REST API Endpoints](#rest-api-endpoints)
4. [Webhooks](#webhooks)
5. [Authentication](#authentication)

---

## SMS Notifications

### Overview
CivicConnect integrates with Twilio to send SMS notifications for service requests and urgent updates.

### Setup

1. **Get Twilio Credentials**
   - Sign up at [twilio.com](https://www.twilio.com)
   - Get your Account SID and Auth Token from the console
   - Purchase a phone number

2. **Configure in WordPress**
   - Navigate to CivicConnect → Settings → SMS
   - Enter your Twilio credentials
   - Set admin phone number for notifications

### SMS Features

#### Automatic Notifications
- **New Request Submitted**: Sent to citizen and admin
- **Status Updates**: Sent when request status changes
- **Urgent Alerts**: For high-priority issues

#### Usage Example

```php
// Send custom SMS
$sms = new Civic_SMS();
$sms->send_urgent_sms('+1234567890', 'Emergency alert message');

// Bulk SMS
$phones = array('+1234567890', '+0987654321');
$result = $sms->send_bulk_sms($phones, 'Community update message');
```

### SMS Rate Limits
- Twilio: 1 message per second
- Recommended: Batch processing for bulk messages

---

## Payment Integration

### Overview
Stripe integration for permits, fines, fees, and donations.

### Setup

1. **Get Stripe Keys**
   - Sign up at [stripe.com](https://stripe.com)
   - Get Publishable Key and Secret Key from dashboard
   - Set up webhook endpoint

2. **Configure in WordPress**
   - Navigate to CivicConnect → Settings → Payments
   - Enter Stripe API keys
   - Configure webhook URL: `https://yourdomain.com/wp-json/civicconnect/v1/webhook/stripe`

### Payment Types

#### 1. General Payment
```
[civic_payment_form type="general" description="General Payment"]
```

#### 2. Permit Fees
```
[civic_payment_form type="permit" amount="150" description="Building Permit Fee"]
```

#### 3. Fine Payment
```
[civic_payment_form type="fine" description="Parking Violation Payment"]
```

#### 4. Donations
```
[civic_payment_form type="donation" description="Support CivicConnect"]
```

### Payment Process Flow

1. User fills payment form
2. Stripe creates Payment Intent
3. Card details captured securely (PCI compliant)
4. Payment processed through Stripe
5. Confirmation email sent
6. Receipt generated
7. Transaction logged in database

### Payment Webhooks

Stripe sends webhooks for payment events:

```php
// Handle webhook events
add_action('civic_webhook_payment_succeeded', function($payment_intent) {
    // Process successful payment
    $amount = $payment_intent['amount'] / 100;
    error_log("Payment succeeded: $amount");
});

add_action('civic_webhook_payment_failed', function($payment_intent) {
    // Handle failed payment
    error_log("Payment failed: " . $payment_intent['id']);
});
```

### Testing Payments

Use Stripe test cards:
- Success: `4242 4242 4242 4242`
- Decline: `4000 0000 0000 0002`
- 3D Secure: `4000 0025 0000 3155`

---

## REST API Endpoints

### Authentication

All API requests require an API key in the header:

```bash
X-API-Key: your_api_key_here
```

Or as query parameter:
```
?api_key=your_api_key_here
```

### Base URL
```
https://yourdomain.com/wp-json/civicconnect/v1
```

---

### Events

#### GET /events
Get list of events

**Parameters:**
- `per_page` (default: 10) - Results per page
- `page` (default: 1) - Page number
- `category` - Filter by category slug
- `from_date` - Filter events from date (YYYY-MM-DD)
- `to_date` - Filter events to date (YYYY-MM-DD)

**Example Request:**
```bash
curl -X GET "https://yourdomain.com/wp-json/civicconnect/v1/events?per_page=5&category=community" \
  -H "X-API-Key: your_api_key"
```

**Example Response:**
```json
{
  "data": [
    {
      "id": 123,
      "title": "Community Town Hall",
      "description": "Monthly community meeting",
      "date": "2024-12-15",
      "time": "18:00",
      "location": "City Hall",
      "latitude": "40.7128",
      "longitude": "-74.0060",
      "categories": ["community", "government"],
      "image": "https://example.com/image.jpg",
      "url": "https://example.com/events/town-hall",
      "created_at": "2024-12-01 10:00:00",
      "updated_at": "2024-12-01 10:00:00"
    }
  ],
  "total": 25,
  "pages": 5
}
```

#### GET /events/{id}
Get single event

**Example:**
```bash
curl -X GET "https://yourdomain.com/wp-json/civicconnect/v1/events/123" \
  -H "X-API-Key: your_api_key"
```

---

### Service Requests

#### GET /requests
Get list of service requests

**Parameters:**
- `per_page` (default: 10)
- `page` (default: 1)
- `status` - Filter by status (pending, in-progress, completed, closed)
- `category` - Filter by category

**Example:**
```bash
curl -X GET "https://yourdomain.com/wp-json/civicconnect/v1/requests?status=pending" \
  -H "X-API-Key: your_api_key"
```

#### POST /requests
Create new service request

**Required Fields:**
- `title` - Request title
- `description` - Detailed description

**Optional Fields:**
- `category` - Request category
- `location` - Location description
- `email` - Contact email
- `phone` - Contact phone
- `latitude` - GPS latitude
- `longitude` - GPS longitude

**Example:**
```bash
curl -X POST "https://yourdomain.com/wp-json/civicconnect/v1/requests" \
  -H "X-API-Key: your_api_key" \
  -H "Content-Type: application/json" \
  -d '{
    "title": "Pothole on Main Street",
    "description": "Large pothole near intersection",
    "category": "roads",
    "location": "Main St & 5th Ave",
    "email": "citizen@example.com",
    "phone": "+1234567890",
    "latitude": 40.7128,
    "longitude": -74.0060
  }'
```

**Response:**
```json
{
  "id": 456,
  "title": "Pothole on Main Street",
  "description": "Large pothole near intersection",
  "category": "roads",
  "location": "Main St & 5th Ave",
  "latitude": "40.7128",
  "longitude": "-74.0060",
  "email": "citizen@example.com",
  "phone": "+1234567890",
  "status": "pending",
  "priority": "medium",
  "created_at": "2024-12-07 14:30:00",
  "updated_at": "2024-12-07 14:30:00"
}
```

#### PUT /requests/{id}
Update existing request (requires write permission)

**Example:**
```bash
curl -X PUT "https://yourdomain.com/wp-json/civicconnect/v1/requests/456" \
  -H "X-API-Key: your_write_api_key" \
  -H "Content-Type: application/json" \
  -d '{
    "status": "in-progress"
  }'
```

#### DELETE /requests/{id}
Delete request (requires write permission)

```bash
curl -X DELETE "https://yourdomain.com/wp-json/civicconnect/v1/requests/456" \
  -H "X-API-Key: your_write_api_key"
```

---

### Announcements

#### GET /announcements
Get list of announcements

**Example:**
```bash
curl -X GET "https://yourdomain.com/wp-json/civicconnect/v1/announcements?per_page=10" \
  -H "X-API-Key: your_api_key"
```

---

### Services

#### GET /services
Get list of public services

**Example:**
```bash
curl -X GET "https://yourdomain.com/wp-json/civicconnect/v1/services" \
  -H "X-API-Key: your_api_key"
```

---

### Statistics

#### GET /statistics
Get platform statistics

**Example:**
```bash
curl -X GET "https://yourdomain.com/wp-json/civicconnect/v1/statistics" \
  -H "X-API-Key: your_api_key"
```

**Response:**
```json
{
  "events": {
    "total": 45,
    "upcoming": 12
  },
  "requests": {
    "total": 234,
    "pending": 23,
    "in_progress": 45,
    "completed": 166
  },
  "announcements": 18,
  "services": 32
}
```

---

### Search

#### GET /search
Search across all content types

**Parameters:**
- `q` (required) - Search query
- `type` (default: all) - Content type (all, event, request, announcement, service)

**Example:**
```bash
curl -X GET "https://yourdomain.com/wp-json/civicconnect/v1/search?q=pothole&type=request" \
  -H "X-API-Key: your_api_key"
```

---

## Webhooks

### Overview
Webhooks allow you to receive real-time notifications when events occur in CivicConnect.

### Register Webhook

#### POST /webhooks

**Example:**
```bash
curl -X POST "https://yourdomain.com/wp-json/civicconnect/v1/webhooks" \
  -H "X-API-Key: your_write_api_key" \
  -H "Content-Type: application/json" \
  -d '{
    "url": "https://your-app.com/webhook",
    "event": "request.created"
  }'
```

**Response:**
```json
{
  "id": 1,
  "url": "https://your-app.com/webhook",
  "event": "request.created",
  "secret": "wh_secret_key_here",
  "status": "active",
  "created_at": "2024-12-07 15:00:00"
}
```

### Available Events

- `request.created` - New service request submitted
- `request.updated` - Request status or details changed
- `request.deleted` - Request deleted
- `payment.succeeded` - Payment completed successfully
- `payment.failed` - Payment failed

### Webhook Payload

```json
{
  "event": "request.created",
  "data": {
    "id": 456,
    "title": "Pothole on Main Street",
    "status": "pending",
    ...
  },
  "timestamp": "2024-12-07 15:30:00"
}
```

### Verifying Webhooks

Each webhook includes a signature header:

```
X-Civic-Signature: sha256_hash_here
```

Verify the signature:

```php
$payload = file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_CIVIC_SIGNATURE'];
$secret = 'your_webhook_secret';

$expected_signature = hash_hmac('sha256', $payload, $secret);

if (hash_equals($expected_signature, $signature)) {
    // Webhook is valid
    $data = json_decode($payload, true);
    // Process webhook
}
```

### List Webhooks

#### GET /webhooks

```bash
curl -X GET "https://yourdomain.com/wp-json/civicconnect/v1/webhooks" \
  -H "X-API-Key: your_write_api_key"
```

### Delete Webhook

#### DELETE /webhooks/{id}

```bash
curl -X DELETE "https://yourdomain.com/wp-json/civicconnect/v1/webhooks/1" \
  -H "X-API-Key: your_write_api_key"
```

---

## Authentication

### API Key Management

#### Generate API Key (Admin Only)

Navigate to: **CivicConnect → Settings → API Keys**

1. Click "Generate New API Key"
2. Set name and permission level (read/write)
3. Copy the generated key (shown only once)

#### Permission Levels

- **Read**: GET requests only
- **Write**: All HTTP methods (GET, POST, PUT, DELETE)

#### Using API Keys

**Header (Recommended):**
```bash
-H "X-API-Key: your_api_key_here"
```

**Query Parameter:**
```
?api_key=your_api_key_here
```

### Rate Limiting

- **Read operations**: 1000 requests/hour
- **Write operations**: 100 requests/hour
- **Webhook deliveries**: 30 seconds timeout

---

## Code Examples

### JavaScript

```javascript
// Fetch events
async function getEvents() {
  const response = await fetch('https://yourdomain.com/wp-json/civicconnect/v1/events', {
    headers: {
      'X-API-Key': 'your_api_key'
    }
  });
  
  const data = await response.json();
  return data;
}

// Create request
async function createRequest(requestData) {
  const response = await fetch('https://yourdomain.com/wp-json/civicconnect/v1/requests', {
    method: 'POST',
    headers: {
      'X-API-Key': 'your_api_key',
      'Content-Type': 'application/json'
    },
    body: JSON.stringify(requestData)
  });
  
  return await response.json();
}
```

### Python

```python
import requests

API_KEY = 'your_api_key'
BASE_URL = 'https://yourdomain.com/wp-json/civicconnect/v1'

# Get events
response = requests.get(
    f'{BASE_URL}/events',
    headers={'X-API-Key': API_KEY}
)
events = response.json()

# Create request
request_data = {
    'title': 'Street Light Out',
    'description': 'Light not working on Elm St',
    'category': 'utilities',
    'location': 'Elm Street'
}

response = requests.post(
    f'{BASE_URL}/requests',
    headers={'X-API-Key': API_KEY},
    json=request_data
)
new_request = response.json()
```

### PHP

```php
// Get events
$ch = curl_init('https://yourdomain.com/wp-json/civicconnect/v1/events');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'X-API-Key: your_api_key'
]);
$response = curl_exec($ch);
$events = json_decode($response, true);

// Create request
$data = [
    'title' => 'Graffiti Removal',
    'description' => 'Graffiti on building wall',
    'category' => 'public_works'
];

$ch = curl_init('https://yourdomain.com/wp-json/civicconnect/v1/requests');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'X-API-Key: your_api_key',
    'Content-Type: application/json'
]);
$response = curl_exec($ch);
$new_request = json_decode($response, true);
```

---

## Error Handling

### HTTP Status Codes

- `200` - Success
- `201` - Created
- `400` - Bad Request
- `401` - Unauthorized
- `403` - Forbidden
- `404` - Not Found
- `429` - Too Many Requests (Rate Limited)
- `500` - Internal Server Error

### Error Response Format

```json
{
  "code": "missing_fields",
  "message": "Title and description are required",
  "data": {
    "status": 400
  }
}
```

---

## Support

For questions or issues:
- Email: support@civicconnect.com
- Documentation: https://docs.civicconnect.com
- GitHub: https://github.com/civicconnect/plugin

---

## Changelog

### Version 2.0.0
- Added SMS notifications via Twilio
- Stripe payment integration
- Comprehensive REST API
- Webhook system
- API key management

### Version 1.0.0
- Initial release
- Basic civic management features