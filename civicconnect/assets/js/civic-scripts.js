/**
 * CivicConnect Public JavaScript
 */

(function($) {
    'use strict';

    // Service Request Form Submission
    $(document).on('submit', '#civic-service-request-form', function(e) {
        e.preventDefault();

        var $form = $(this);
        var $submitBtn = $form.find('button[type="submit"]');
        var $response = $('#form-response');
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
                $submitBtn.prop('disabled', true).text('Submitting...');
                $response.html('');
            },
            success: function(response) {
                if (response.success) {
                    $response.html(
                        '<div class="civic-message success">' +
                        '✓ Request submitted successfully! Request ID: #' +
                        response.data.request_id +
                        '</div>'
                    );
                    $form[0].reset();

                    // Send SMS if enabled
                    if (response.data.sms_sent) {
                        $response.append(
                            '<div class="civic-message info">📱 SMS confirmation sent!</div>'
                        );
                    }

                    // Scroll to response
                    $('html, body').animate({
                        scrollTop: $response.offset().top - 100
                    }, 500);
                } else {
                    $response.html(
                        '<div class="civic-message error">✗ ' +
                        (response.data.message || 'An error occurred. Please try again.') +
                        '</div>'
                    );
                }
            },
            error: function() {
                $response.html(
                    '<div class="civic-message error">✗ An error occurred. Please try again.</div>'
                );
            },
            complete: function() {
                $submitBtn.prop('disabled', false).text('Submit Request');
            }
        });
    });

    // Payment Form with Stripe
    if (typeof Stripe !== 'undefined' && civicData.stripePublishableKey) {
        var stripe = Stripe(civicData.stripePublishableKey);
        var elements = stripe.elements();
        var cardElement = elements.create('card', {
            style: {
                base: {
                    fontSize: '16px',
                    color: '#32325d',
                    fontFamily: '-apple-system, BlinkMacSystemFont, Segoe UI, Roboto, sans-serif',
                    '::placeholder': {
                        color: '#aab7c4'
                    }
                }
            }
        });

        if ($('#card-element').length) {
            cardElement.mount('#card-element');
        }

        $(document).on('submit', '#civic-payment-form', function(e) {
            e.preventDefault();

            var $form = $(this);
            var $submitBtn = $form.find('button[type="submit"]');
            var $result = $('#payment-result');

            var amount = $form.find('input[name="amount"]').val();
            var type = $form.data('type');
            var description = $form.find('input[name="description"]').val() || 'Payment';
            var email = $form.find('input[name="email"]').val();
            var name = $form.find('input[name="name"]').val();

            // Create payment intent
            $.ajax({
                url: civicData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'civic_create_payment_intent',
                    nonce: civicData.nonce,
                    amount: amount,
                    type: type,
                    description: description,
                    email: email,
                    name: name
                },
                beforeSend: function() {
                    $submitBtn.prop('disabled', true).text('Processing...');
                    $result.removeClass('success error').html('');
                },
                success: function(response) {
                    if (response.success) {
                        // Confirm payment with Stripe
                        stripe.confirmCardPayment(response.data.clientSecret, {
                            payment_method: {
                                card: cardElement,
                                billing_details: {
                                    name: name,
                                    email: email
                                }
                            }
                        }).then(function(result) {
                            if (result.error) {
                                $result.addClass('error').html('✗ ' + result.error.message);
                                $submitBtn.prop('disabled', false).text('Pay Now');
                            } else {
                                $result.addClass('success').html(
                                    '✓ Payment successful! Transaction ID: ' +
                                    result.paymentIntent.id
                                );
                                $form[0].reset();
                                cardElement.clear();
                            }
                        });
                    } else {
                        $result.addClass('error').html('✗ ' + response.data.message);
                        $submitBtn.prop('disabled', false).text('Pay Now');
                    }
                },
                error: function() {
                    $result.addClass('error').html('✗ An error occurred. Please try again.');
                    $submitBtn.prop('disabled', false).text('Pay Now');
                }
            });
        });
    }

    // File Upload with Drag & Drop
    $(document).on('submit', '#civic-upload-form', function(e) {
        e.preventDefault();

        var $form = $(this);
        var formData = new FormData(this);
        formData.append('action', 'civic_upload_file');
        formData.append('nonce', civicData.nonce);

        $.ajax({
            url: civicData.ajaxUrl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    alert('Files uploaded successfully!');
                    $form[0].reset();
                } else {
                    alert('Error: ' + response.data.message);
                }
            },
            error: function() {
                alert('An error occurred during upload.');
            }
        });
    });

    // Real-time Search
    var searchTimeout;
    $(document).on('input', '#civic-search-input', function() {
        var $input = $(this);
        var query = $input.val();
        var $results = $('#civic-search-results');

        clearTimeout(searchTimeout);

        if (query.length < 3) {
            $results.empty();
            return;
        }

        searchTimeout = setTimeout(function() {
            $.ajax({
                url: civicData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'civic_live_search',
                    nonce: civicData.nonce,
                    query: query
                },
                beforeSend: function() {
                    $results.html('<div class="civic-loading"></div>');
                },
                success: function(response) {
                    if (response.success && response.data.results.length > 0) {
                        var html = '<div class="search-results-dropdown">';
                        response.data.results.forEach(function(item) {
                            html += '<div class="search-result-item">' +
                                    '<a href="' + item.url + '">' +
                                    '<strong>' + item.title + '</strong>' +
                                    '<span>' + item.type + '</span>' +
                                    '</a></div>';
                        });
                        html += '</div>';
                        $results.html(html);
                    } else {
                        $results.html('<div class="search-no-results">No results found</div>');
                    }
                }
            });
        }, 300);
    });

    // Initialize Google Maps (if available)
    if (typeof google !== 'undefined' && google.maps) {
        var mapPicker = document.getElementById('civic-map-picker');
        if (mapPicker) {
            var map = new google.maps.Map(mapPicker, {
                center: { lat: 40.7128, lng: -74.0060 },
                zoom: 12
            });

            var marker = new google.maps.Marker({
                map: map,
                draggable: true
            });

            // Geocode location input
            $('#request_location').on('blur', function() {
                var address = $(this).val();
                if (address) {
                    var geocoder = new google.maps.Geocoder();
                    geocoder.geocode({ address: address }, function(results, status) {
                        if (status === 'OK') {
                            map.setCenter(results[0].geometry.location);
                            marker.setPosition(results[0].geometry.location);
                            $('#request_lat').val(results[0].geometry.location.lat());
                            $('#request_lng').val(results[0].geometry.location.lng());
                        }
                    });
                }
            });

            // Update coordinates on marker drag
            marker.addListener('dragend', function() {
                var position = marker.getPosition();
                $('#request_lat').val(position.lat());
                $('#request_lng').val(position.lng());
            });
        }
    }

    // Auto-save form data to localStorage
    function autoSaveForm(formId) {
        var $form = $(formId);
        if (!$form.length) return;

        // Load saved data
        var savedData = localStorage.getItem(formId);
        if (savedData) {
            savedData = JSON.parse(savedData);
            Object.keys(savedData).forEach(function(key) {
                $form.find('[name="' + key + '"]').val(savedData[key]);
            });
        }

        // Save on input change
        $form.on('input change', 'input, textarea, select', function() {
            var formData = {};
            $form.find('input, textarea, select').each(function() {
                var $field = $(this);
                if ($field.attr('name') && $field.attr('type') !== 'file') {
                    formData[$field.attr('name')] = $field.val();
                }
            });
            localStorage.setItem(formId, JSON.stringify(formData));
        });

        // Clear on successful submission
        $form.on('civic-form-submitted', function() {
            localStorage.removeItem(formId);
        });
    }

    autoSaveForm('#civic-service-request-form');

})(jQuery);
