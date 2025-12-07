<?php
/**
 * Service Request Form Template
 */

if (!defined('ABSPATH')) exit;
?>

<div class="civic-request-form">
    <form id="civic-service-request-form">
        <div class="form-row">
            <div class="form-group">
                <label for="request_title">Request Title *</label>
                <input type="text" id="request_title" name="title" required>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="request_category">Category *</label>
                <select id="request_category" name="category" required>
                    <option value="">Select Category</option>
                    <option value="roads">Roads & Infrastructure</option>
                    <option value="utilities">Utilities</option>
                    <option value="sanitation">Sanitation</option>
                    <option value="parks">Parks & Recreation</option>
                    <option value="public-safety">Public Safety</option>
                    <option value="other">Other</option>
                </select>
            </div>

            <div class="form-group">
                <label for="request_priority">Priority</label>
                <select id="request_priority" name="priority">
                    <option value="low">Low</option>
                    <option value="medium" selected>Medium</option>
                    <option value="high">High</option>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="request_description">Description *</label>
            <textarea id="request_description" name="description" rows="5" required></textarea>
        </div>

        <div class="form-group">
            <label for="request_location">Location *</label>
            <input type="text" id="request_location" name="location" placeholder="Address or description" required>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="request_email">Email *</label>
                <input type="email" id="request_email" name="email" required>
            </div>

            <div class="form-group">
                <label for="request_phone">Phone (optional)</label>
                <input type="tel" id="request_phone" name="phone" placeholder="+1234567890">
            </div>
        </div>

        <div class="form-group">
            <label for="request_photo">Photo (optional)</label>
            <input type="file" id="request_photo" name="photo" accept="image/*">
            <small>Upload a photo to help illustrate the issue</small>
        </div>

        <div id="civic-map-picker" style="height: 300px; margin: 20px 0; border-radius: 8px;"></div>
        <input type="hidden" id="request_lat" name="latitude">
        <input type="hidden" id="request_lng" name="longitude">

        <button type="submit" class="civic-button civic-button-submit">Submit Request</button>
        <div id="form-response"></div>
    </form>
</div>

<script>
jQuery(document).ready(function($) {
    $('#civic-service-request-form').on('submit', function(e) {
        e.preventDefault();

        var formData = new FormData(this);
        formData.append('action', 'civic_submit_request');
        formData.append('nonce', civicData.nonce);

        $.ajax({
            url: civicData.ajaxUrl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            beforeSend: function() {
                $('.civic-button-submit').prop('disabled', true).text('Submitting...');
            },
            success: function(response) {
                if (response.success) {
                    $('#form-response').html('<div class="success-message">✓ Request submitted successfully! Request ID: #' + response.data.request_id + '</div>');
                    $('#civic-service-request-form')[0].reset();
                } else {
                    $('#form-response').html('<div class="error-message">✗ ' + response.data.message + '</div>');
                }
            },
            error: function() {
                $('#form-response').html('<div class="error-message">✗ An error occurred. Please try again.</div>');
            },
            complete: function() {
                $('.civic-button-submit').prop('disabled', false).text('Submit Request');
            }
        });
    });
});
</script>

<style>
.civic-request-form {
    max-width: 800px;
    margin: 0 auto;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #333;
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 8px;
    font-size: 16px;
}

.form-group small {
    display: block;
    margin-top: 5px;
    color: #666;
    font-size: 14px;
}

.civic-button-submit {
    width: 100%;
    padding: 15px;
    font-size: 18px;
    margin-top: 20px;
}

.success-message {
    background: #d1e7dd;
    color: #0f5132;
    padding: 15px;
    border-radius: 8px;
    margin-top: 20px;
}

.error-message {
    background: #f8d7da;
    color: #842029;
    padding: 15px;
    border-radius: 8px;
    margin-top: 20px;
}
</style>
