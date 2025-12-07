/**
 * CivicConnect Admin JavaScript
 */

(function($) {
    'use strict';

    // Dashboard Analytics
    function loadAnalyticsData(range) {
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'civic_get_analytics_data',
                nonce: civicData.nonce,
                range: range
            },
            success: function(response) {
                if (response.success) {
                    updateAnalyticsCharts(response.data);
                }
            }
        });
    }

    // Handle date range changes
    $('#civic-date-range').on('change', function() {
        var range = $(this).val();
        loadAnalyticsData(range);
    });

    // Update analytics charts
    function updateAnalyticsCharts(data) {
        // Implementation depends on Chart.js being loaded
        if (typeof Chart !== 'undefined') {
            // Update charts with new data
            console.log('Analytics data updated', data);
        }
    }

    // API Key Generation
    window.civicGenerateAPIKey = function() {
        var name = prompt('Enter API key name:');
        if (!name) return;

        var permission = confirm('Grant write permissions? (Cancel for read-only)') ? 'write' : 'read';

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'civic_generate_api_key',
                nonce: civicData.nonce,
                name: name,
                permission: permission
            },
            success: function(response) {
                if (response.success) {
                    alert(
                        'API Key Generated!\n\n' +
                        'Key: ' + response.data.api_key + '\n\n' +
                        'IMPORTANT: Save this key securely. It will not be shown again!'
                    );
                    location.reload();
                } else {
                    alert('Error: ' + response.data.message);
                }
            },
            error: function() {
                alert('An error occurred while generating the API key.');
            }
        });
    };

    // Revoke API Key
    $(document).on('click', '.revoke-api-key', function(e) {
        e.preventDefault();

        if (!confirm('Are you sure you want to revoke this API key?')) {
            return;
        }

        var keyId = $(this).data('key-id');

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'civic_revoke_api_key',
                nonce: civicData.nonce,
                key_id: keyId
            },
            success: function(response) {
                if (response.success) {
                    alert('API key revoked successfully');
                    location.reload();
                } else {
                    alert('Error: ' + response.data.message);
                }
            }
        });
    });

    // Settings Tabs Navigation
    $('.nav-tab').on('click', function(e) {
        e.preventDefault();

        var target = $(this).attr('href');

        $('.nav-tab').removeClass('nav-tab-active');
        $(this).addClass('nav-tab-active');

        $('.civic-settings-tab').removeClass('active');
        $(target).addClass('active');

        // Update URL hash
        window.location.hash = target;
    });

    // Load correct tab on page load
    if (window.location.hash) {
        var hash = window.location.hash;
        $('.nav-tab[href="' + hash + '"]').click();
    }

    // Test SMS
    window.civicTestSMS = function() {
        var phone = $('#test_phone').val();
        var message = $('#test_message').val();
        var resultDiv = $('#sms-test-result');

        if (!phone || !message) {
            resultDiv.html('<p style="color: #dc3545;">Please fill in all fields</p>');
            return;
        }

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'civic_test_sms',
                nonce: $('#civic-sms-nonce').val(),
                phone: phone,
                message: message
            },
            beforeSend: function() {
                resultDiv.html('<p>Sending...</p>');
            },
            success: function(response) {
                if (response.success) {
                    resultDiv.html('<p style="color: #28a745;">✓ SMS sent successfully!</p>');
                } else {
                    resultDiv.html('<p style="color: #dc3545;">✗ Error: ' + response.data.message + '</p>');
                }
            },
            error: function() {
                resultDiv.html('<p style="color: #dc3545;">✗ Request failed</p>');
            }
        });
    };

    // Bulk Actions
    $('#civic-bulk-action-apply').on('click', function() {
        var action = $('#civic-bulk-action').val();
        var selected = [];

        $('.civic-checkbox:checked').each(function() {
            selected.push($(this).val());
        });

        if (selected.length === 0) {
            alert('Please select at least one item');
            return;
        }

        if (!confirm('Are you sure you want to perform this action on ' + selected.length + ' items?')) {
            return;
        }

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'civic_bulk_action',
                nonce: civicData.nonce,
                bulk_action: action,
                items: selected
            },
            success: function(response) {
                if (response.success) {
                    alert('Action completed successfully');
                    location.reload();
                } else {
                    alert('Error: ' + response.data.message);
                }
            }
        });
    });

    // Select/Deselect All Checkboxes
    $('#civic-select-all').on('change', function() {
        $('.civic-checkbox').prop('checked', $(this).prop('checked'));
    });

    // Request Status Update
    $('.request-status-dropdown').on('change', function() {
        var $dropdown = $(this);
        var requestId = $dropdown.data('request-id');
        var newStatus = $dropdown.val();

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'civic_update_request_status',
                nonce: civicData.nonce,
                request_id: requestId,
                status: newStatus
            },
            success: function(response) {
                if (response.success) {
                    $dropdown.closest('tr').find('.status-badge')
                        .removeClass()
                        .addClass('status-badge status-' + newStatus)
                        .text(newStatus.replace('-', ' ').toUpperCase());

                    // Show notification
                    showNotification('Status updated successfully', 'success');
                } else {
                    alert('Error: ' + response.data.message);
                    $dropdown.val($dropdown.data('original-status'));
                }
            }
        });
    });

    // Show Notification
    function showNotification(message, type) {
        var $notification = $('<div class="notice notice-' + type + ' is-dismissible"><p>' + message + '</p></div>');
        $('.wrap h1').after($notification);

        setTimeout(function() {
            $notification.fadeOut(function() {
                $(this).remove();
            });
        }, 3000);
    }

    // Export CSV
    $('#export-requests-csv').on('click', function(e) {
        e.preventDefault();
        window.location.href = ajaxurl + '?action=civic_export_csv&nonce=' + civicData.nonce;
    });

    // Initialize tooltips (if using WordPress tooltips)
    $('.civic-tooltip').tooltip();

    // Confirm dangerous actions
    $('.civic-delete-confirm').on('click', function(e) {
        if (!confirm('Are you sure you want to delete this item? This action cannot be undone.')) {
            e.preventDefault();
        }
    });

    // Auto-refresh stats every 30 seconds (optional)
    var autoRefresh = false;
    if (autoRefresh && $('.civic-admin-dashboard').length) {
        setInterval(function() {
            loadAnalyticsData(30);
        }, 30000);
    }

})(jQuery);

// AJAX handlers for WordPress
jQuery(document).ready(function($) {
    // Handle AJAX form submissions in admin
});

// Generate API Key Helper
function civicCopyAPIKey(key) {
    var tempInput = document.createElement('input');
    tempInput.value = key;
    document.body.appendChild(tempInput);
    tempInput.select();
    document.execCommand('copy');
    document.body.removeChild(tempInput);
    alert('API key copied to clipboard!');
}
