$(document).ready(function() {
// M-Pesa finalize guard (optional feature)
var mpesaFinalizeGuardEnabled = (typeof mpesaFinalizeGuardEnabled !== "undefined") ? mpesaFinalizeGuardEnabled : false;
function setFinalizeEnabled(enabled) {
    var finalizeButtons = $("#pos-finalize, .pos-finalize-btn");
    if (enabled) {
        finalizeButtons.prop("disabled", false).removeClass("disabled");
    } else {
        finalizeButtons.prop("disabled", true).addClass("disabled");
    }
}

    var checkoutRequestId = null;
    var statusCheckInterval = null;
    var currentPaymentRow = null;
    var backgroundCheckInterval = null; // For passive monitoring after timeout
    var lastCheckoutRequestId = null; // Persist for manual checks

    // Show M-Pesa modal when payment method is selected OR mpesa express button clicked
    $(document).on('change', '.payment_types_dropdown', function() {
        if ($(this).val() == 'mpesa') {
            if (mpesaFinalizeGuardEnabled) { setFinalizeEnabled(false); }
            openMpesaModalFromPaymentRow($(this).closest('.payment_row'));
        }
    });
    $(document).on('click', '.mpesa-express-button', function() {
        if (mpesaFinalizeGuardEnabled) { setFinalizeEnabled(false); }
        openMpesaModalFromPaymentRow(null);
    });

    function openMpesaModalFromPaymentRow(row) {
        // Pre-check required fields before showing modal to avoid orphan payments
        var customerId = $('#customer_id').val();
        if (!customerId || customerId === '') {
            toastr.warning(LANG.select_customer || 'Please select a customer before initiating M-Pesa.');
            return;
        }
        var commissionEl = $('#commission_agent');
        // Only validate commission agent if field exists, is visible, and marked required
        if (commissionEl.length && commissionEl.is(':visible') && commissionEl.prop('required')) {
            if (!commissionEl.val() || commissionEl.val() === '') {
                toastr.warning(LANG.select_commission_agent || 'Please select a commission/agent before initiating M-Pesa.');
                return;
            }
        }
        var productsCount = $('#pos_table tbody tr').length;
        if (!productsCount || productsCount === 0) {
            toastr.warning(LANG.add_products_first || 'Please add products to cart before initiating M-Pesa.');
            return;
        }
        currentPaymentRow = row || $('.payment_row').first();
        // Prefill with this payment row's amount (supports multiple payments)
        var rowAmountInput = currentPaymentRow.find('.payment-amount');
        var rowAmount = 0;
        if (rowAmountInput && rowAmountInput.length) {
            rowAmount = __read_number(rowAmountInput);
        } else {
            // Fallback to remaining due if row amount not present
            rowAmount = __read_number($('#payment_due')); // remaining due element in POS
            if (!rowAmount || rowAmount <= 0) {
                rowAmount = __read_number($('#final_total_input'));
            }
        }
        $('#mpesa_amount').val(__currency_trans_from_en(rowAmount, false));
        if ($.fn && $.fn.modal) {
            $('#mpesa_payment_modal').modal('show');
        } else {
            // Fallback: force-show modal if Bootstrap modal plugin is unavailable
            var $m = $('#mpesa_payment_modal');
            $m.removeClass('fade').show();
            // Add basic backdrop
            if ($('#mpesa_modal_backdrop').length === 0) {
                $('body').append('<div id="mpesa_modal_backdrop" style="position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:1040;"></div>');
            }
            // Close handlers
            $m.find('[data-dismiss="modal"], .close').off('click.mpesaClose').on('click.mpesaClose', function(){
                $m.hide();
                $('#mpesa_modal_backdrop').remove();
            });
        }
    }

    // Manual status check after timeout
    $(document).on('click', '#manual_check_status', function() {
        var btn = $(this);
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Checking...');
        
        // Use lastCheckoutRequestId if checkoutRequestId is null
        var requestIdToCheck = checkoutRequestId || lastCheckoutRequestId;
        
        if (!requestIdToCheck) {
            // Try to get from hidden field as last resort
            var hiddenVal = $('#mpesa_checkout_request_id').val();
            if (hiddenVal) {
                requestIdToCheck = hiddenVal;
                checkoutRequestId = hiddenVal;
            }
        }
        
        if (requestIdToCheck) {
            checkPaymentStatus();
            // Also check orphans as backup
            setTimeout(function() {
                checkForMatchingOrphans();
            }, 1000);
        } else {
            showMpesaStatus('warning', 'No pending payment found. Please check "Completed Payments" below.');
            checkForMatchingOrphans();
        }
        
        // Re-enable after 3 seconds
        setTimeout(function() {
            btn.prop('disabled', false).html('<i class="fa fa-refresh"></i> Check Status Now');
        }, 3000);
    });

    // Initiate M-Pesa payment
    $(document).on('click', '#initiate_mpesa_payment', function() {
        // Hard pre-check to prevent STK when required fields are missing
        var customerId = $('#customer_id').val();
        if (!customerId || customerId === '') {
            showMpesaStatus('warning', LANG.select_customer || 'Please select a customer before initiating M-Pesa.');
            return;
        }
        var commissionEl = $('#commission_agent');
        // Only validate commission agent if field exists, is visible, and marked required
        if (commissionEl.length && commissionEl.is(':visible') && commissionEl.prop('required')) {
            if (!commissionEl.val() || commissionEl.val() === '') {
                showMpesaStatus('warning', LANG.select_commission_agent || 'Please select a commission/agent before initiating M-Pesa.');
                return;
            }
        }
        var phone = $('#mpesa_phone_number').val().trim();
        // Use the current payment row amount to honor split payments
        var amount = 0;
        if (currentPaymentRow) {
            var rowAmountInput = currentPaymentRow.find('.payment-amount');
            if (rowAmountInput && rowAmountInput.length) {
                amount = __read_number(rowAmountInput);
            }
        }
        // Fallback to modal amount if row value not found
        if (!amount || amount <= 0) {
            amount = __read_number($('#mpesa_amount'));
        }
        
        // Get transaction ID from form (could be in different places)
        var transaction_id = null;
        if ($('input#transaction_id').length) {
            transaction_id = $('input#transaction_id').val();
        } else if ($('input[name="transaction_id"]').length) {
            transaction_id = $('input[name="transaction_id"]').val();
        }
        
        // Get invoice number for account reference
        var invoice_no = null;
        if ($('input[name="invoice_no"]').length) {
            invoice_no = $('input[name="invoice_no"]').val();
        } else if ($('#invoice_no').length) {
            invoice_no = $('#invoice_no').val();
        } else {
            invoice_no = 'POS-' + Date.now();
        }

        // Validation
        if (!phone) {
            showMpesaStatus('error', LANG.mpesa_phone_required || 'Phone number is required');
            $('#mpesa_phone_number').focus();
            return;
        }

        if (!phone.match(/^254[0-9]{9}$/)) {
            showMpesaStatus('error', LANG.mpesa_invalid_phone || 'Invalid phone number. Use format 254XXXXXXXXX');
            $('#mpesa_phone_number').select();
            return;
        }

        if (!amount || amount <= 0) {
            showMpesaStatus('error', LANG.invalid_amount || 'Invalid amount');
            return;
        }

        // Disable button and show processing
        $(this).prop('disabled', true).html(
            '<i class="fa fa-spinner fa-spin"></i> ' + (LANG.processing || 'Processing...')
        );

        $.ajax({
            url: '/mpesa/stk-push',
            type: 'POST',
            data: {
                phone_number: phone,
                amount: amount,
                transaction_id: transaction_id,
                account_reference: invoice_no,
                _token: $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                if (response.success) {
                    checkoutRequestId = response.checkout_request_id;
                    lastCheckoutRequestId = checkoutRequestId; // Store for recovery
                    // Persist CheckoutRequestID to the POS form for backend linking
                    var hiddenCheckout = $('#mpesa_checkout_request_id');
                    if (hiddenCheckout.length) {
                        hiddenCheckout.val(checkoutRequestId);
                    }
                    showMpesaStatus('info', LANG.mpesa_check_phone || 'Check your phone and enter M-Pesa PIN to complete payment');
                    
                    // Start checking payment status every 5 seconds
                    statusCheckInterval = setInterval(checkPaymentStatus, 5000);
                    
                    // Stop checking after 5 minutes (300 seconds) to accommodate Fuliza delays
                    setTimeout(function() {
                        if (statusCheckInterval) {
                            clearInterval(statusCheckInterval);
                            statusCheckInterval = null;
                            $('#initiate_mpesa_payment').prop('disabled', false)
                                .html('<i class="fa fa-mobile"></i> ' + (LANG.initiate_payment || 'Initiate Payment'));
                            // Show timeout message with manual check button
                            showMpesaStatus('warning', (LANG.mpesa_timeout || 'Payment request timed out.') + ' <button type="button" id="manual_check_status" class="btn btn-xs btn-primary"><i class="fa fa-refresh"></i> Check Status Now</button>');
                            // Also check for orphan payments that match this phone
                            checkForMatchingOrphans();
                            
                            // Start background monitoring (every 15 seconds for up to 10 more minutes)
                            // This catches Fuliza payments that complete very late
                            startBackgroundMonitoring();
                        }
                    }, 300000);
                } else {
                    showMpesaStatus('error', response.message);
                    $('#initiate_mpesa_payment').prop('disabled', false)
                        .html('<i class="fa fa-mobile"></i> ' + (LANG.initiate_payment || 'Initiate Payment'));
                }
            },
            error: function(xhr) {
                var message = LANG.something_went_wrong || 'Something went wrong. Please try again.';
                if (xhr.responseJSON) {
                    message = xhr.responseJSON.message || message;
                    // Log detailed error for debugging
                    console.error('M-Pesa STK Error:', xhr.responseJSON);
                } else if (xhr.responseText) {
                    console.error('M-Pesa STK Response:', xhr.responseText);
                }
                console.error('M-Pesa STK Status:', xhr.status, xhr.statusText);
                showMpesaStatus('error', message);
                $('#initiate_mpesa_payment').prop('disabled', false)
                    .html('<i class="fa fa-mobile"></i> ' + (LANG.initiate_payment || 'Initiate Payment'));
            }
        });
    });

    // Load orphan completed M-Pesa payments into selector when modal opens
    $('#mpesa_payment_modal').on('shown.bs.modal', function() {
        var orphanSelect = $('#mpesa_orphan_select');
        if (!orphanSelect.length) {
            console.error('Orphan select element not found!');
            return;
        }
        
        console.log('Loading orphan payments...');
        orphanSelect.empty().append('<option value="">Loading...</option>');
        
        $.ajax({
            url: '/mpesa/orphans',
            type: 'GET',
            data: { location_id: $('#location_id').val(), limit: 20 },
            success: function(res) {
                console.log('M-Pesa orphans response:', res);
                orphanSelect.empty();
                
                if (res && res.success) {
                    orphanSelect.append('<option value="">'+(LANG.none || 'None')+'</option>');
                    if (res.data && res.data.length > 0) {
                        res.data.forEach(function(p){
                            var label = (p.mpesa_receipt_number || '—')+' • '+(p.mpesa_phone_number||'—')+' • '+__currency_trans_from_en(p.mpesa_amount, true);
                            orphanSelect.append('<option value="'+p.id+'">'+label+'</option>');
                        });
                        console.log('✓ Loaded ' + res.data.length + ' orphan payment(s)');
                    } else {
                        orphanSelect.append('<option value="" disabled>No completed payments available</option>');
                        console.log('No orphan payments found');
                    }
                } else {
                    var errMsg = res && res.message ? res.message : 'Failed to load';
                    orphanSelect.append('<option value="" disabled>'+errMsg+'</option>');
                    console.error('M-Pesa orphans error:', res);
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX ERROR - Failed to load orphan payments:', {
                    status: xhr.status,
                    statusText: xhr.statusText,
                    responseText: xhr.responseText,
                    error: error
                });
                
                var errMsg = 'Error loading';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errMsg = xhr.responseJSON.message;
                } else if (xhr.responseJSON && xhr.responseJSON.error) {
                    errMsg = xhr.responseJSON.error;
                } else if (xhr.status === 401) {
                    errMsg = 'Not authenticated';
                } else if (xhr.status === 403) {
                    errMsg = 'Access denied';
                } else if (xhr.status === 404) {
                    errMsg = 'Endpoint not found';
                } else if (xhr.status === 500) {
                    errMsg = 'Server error';
                } else if (xhr.responseText) {
                    try {
                        var parsed = JSON.parse(xhr.responseText);
                        errMsg = parsed.message || parsed.error || errMsg;
                    } catch(e) {
                        errMsg = 'Server error ('+xhr.status+')';
                    }
                }
                orphanSelect.empty().append('<option value="" disabled>'+errMsg+'</option>');
            }
        });
    });

    // If an orphan payment is selected, set hidden field and skip STK push
    $(document).on('click', '#link_orphan_mpesa', function() {
        var sel = $('#mpesa_orphan_select').val();
        console.log('Link orphan clicked, selected value:', sel);
        
        if (!sel) {
            showMpesaStatus('warning', LANG.select_option || 'Select an M-Pesa payment to link.');
            return;
        }
        
        // Close modal first
        $('#mpesa_payment_modal').modal('hide');
        
        // Find the POS form
        var pos_form = $('form#add_pos_sell_form');
        if (pos_form.length === 0) {
            pos_form = $('form#edit_pos_sell_form');
        }
        
        console.log('POS form found:', pos_form.length > 0);
        
        if (pos_form.length > 0) {
            // Remove any existing orphan payment field
            pos_form.find('input[name="selected_orphan_mpesa_id"]').remove();
            
            // Append the selected orphan payment ID to the form
            pos_form.append('<input type="hidden" name="selected_orphan_mpesa_id" value="' + sel + '">');
            
            console.log('Added hidden field with value:', sel);
            console.log('Form data before submit:', pos_form.serialize());
            
            // Submit the form
            pos_form.submit();
        } else {
            console.error('POS form not found');
            toastr.error('Form not found');
        }
    });

    function checkPaymentStatus() {
        if (!checkoutRequestId) return;

        $.ajax({
            url: '/mpesa/check-status',
            type: 'POST',
            data: {
                checkout_request_id: checkoutRequestId,
                _token: $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                if (response.status == 'completed') {
                    clearInterval(statusCheckInterval);
                    statusCheckInterval = null;
                    showMpesaStatus('success', LANG.mpesa_payment_successful || 'Payment completed successfully!');
                    
                    // Update payment row with M-Pesa receipt details
                    if (currentPaymentRow && response.payment) {
                        var paymentAmount = currentPaymentRow.find('.payment-amount');
                        if (paymentAmount.length) {
                            __write_number(paymentAmount, response.payment.mpesa_amount || response.payment.amount);
                            paymentAmount.trigger('change');
                        }
                    }
                    
                    setTimeout(function() {
                        $('#mpesa_payment_modal').modal('hide');
                        toastr.success(LANG.mpesa_payment_successful || 'M-Pesa payment completed successfully!');
                        
                        // If on edit page, reload to show payment
                        if ($('form#edit_pos_sell_form').length > 0 || $('form#edit_sell_form').length > 0) {
                            location.reload();
                        } else {
                            // On create page, submit the form to complete transaction and print
                            var pos_form = $('form#add_pos_sell_form');
                            if (pos_form.length > 0) {
                                pos_form.submit();
                            }
                        }
                    }, 2000);
                } else if (response.status == 'failed') {
                    clearInterval(statusCheckInterval);
                    statusCheckInterval = null;
                    var reason = extractFailureReason(response);
                    var msg = (LANG.mpesa_payment_failed || 'Payment failed.') + (reason ? ' ' + reason : ' Please try again.');
                    showMpesaStatus('error', msg);
                    $('#initiate_mpesa_payment').prop('disabled', false)
                        .html('<i class="fa fa-mobile"></i> ' + (LANG.initiate_payment || 'Initiate Payment'));
                } else if (response.status == 'pending' && response.message) {
                    // Show helpful message for pending status
                    showMpesaStatus('info', '<i class="fa fa-clock-o"></i> ' + response.message);
                }
                // If status is still 'pending', keep checking
            },
            error: function() {
                // Continue checking even if one request fails
                console.log('Status check request failed, will retry...');
            }
        });
    }

    function extractFailureReason(response) {
        try {
            if (response && response.payment && response.payment.mpesa_response) {
                var raw = response.payment.mpesa_response;
                var data = typeof raw === 'string' ? JSON.parse(raw) : raw;
                // Handle both callback and direct formats
                if (data && data.Body && data.Body.stkCallback) {
                    var resultCode = data.Body.stkCallback.ResultCode;
                    var resultDesc = data.Body.stkCallback.ResultDesc || '';
                    
                    // Map common error codes to user-friendly messages
                    if (resultCode == 2001) {
                        return 'Configuration issue (sandbox only - will work in production).';
                    } else if (resultCode == 1032) {
                        return 'You cancelled the payment.';
                    } else if (resultCode == 1037) {
                        return 'Request timed out. Please keep your phone unlocked and on mobile data.';
                    } else if (resultCode == 1) {
                        return 'Insufficient balance in M-Pesa account.';
                    } else if (resultCode == 1019) {
                        return 'Transaction expired. Please try again.';
                    }
                    
                    return resultDesc;
                }
                if (data && data.ResultDesc) {
                    return data.ResultDesc;
                }
            }
        } catch (e) {
            console.log('Failed to parse mpesa_response', e);
        }
        return '';
    }

    function startBackgroundMonitoring() {
        if (backgroundCheckInterval) {
            clearInterval(backgroundCheckInterval);
        }
        
        var checksRemaining = 40; // 40 checks × 15 seconds = 10 minutes
        
        backgroundCheckInterval = setInterval(function() {
            checksRemaining--;
            
            if (checksRemaining <= 0) {
                clearInterval(backgroundCheckInterval);
                backgroundCheckInterval = null;
                console.log('Background M-Pesa monitoring stopped after 10 minutes');
                return;
            }
            
            // Silently check status
            var requestIdToCheck = checkoutRequestId || lastCheckoutRequestId;
            if (!requestIdToCheck) {
                requestIdToCheck = $('#mpesa_checkout_request_id').val();
            }
            
            if (requestIdToCheck) {
                $.ajax({
                    url: '/mpesa/check-status',
                    type: 'POST',
                    data: {
                        checkout_request_id: requestIdToCheck,
                        _token: $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(response) {
                        if (response.status == 'completed') {
                            clearInterval(backgroundCheckInterval);
                            backgroundCheckInterval = null;
                            
                            // Show prominent success notification
                            toastr.success(
                                'Late M-Pesa payment completed! Receipt: ' + (response.payment.mpesa_receipt_number || 'N/A'),
                                'Payment Received',
                                { timeOut: 0, extendedTimeOut: 0, closeButton: true }
                            );
                            
                            // If modal still open, update it
                            if ($('#mpesa_payment_modal').is(':visible')) {
                                showMpesaStatus('success', 'Payment completed! Receipt: ' + response.payment.mpesa_receipt_number);
                                // Submit form after delay
                                setTimeout(function() {
                                    $('#mpesa_payment_modal').modal('hide');
                                    var pos_form = $('form#add_pos_sell_form');
                                    if (pos_form.length > 0) {
                                        pos_form.submit();
                                    }
                                }, 2000);
                            } else {
                                // Modal closed - show banner and reload option
                                var banner = '<div class="alert alert-success" style="position: fixed; top: 60px; right: 20px; z-index: 9999; max-width: 400px;">' +
                                    '<button type="button" class="close" data-dismiss="alert">&times;</button>' +
                                    '<strong><i class="fa fa-check-circle"></i> M-Pesa Payment Completed!</strong><br>' +
                                    'Receipt: ' + (response.payment.mpesa_receipt_number || 'N/A') + '<br>' +
                                    'Amount: ' + __currency_trans_from_en(response.payment.mpesa_amount, true) + '<br>' +
                                    '<button class="btn btn-sm btn-primary mt-2" onclick="location.reload();">Refresh Page</button>' +
                                    '</div>';
                                $('body').append(banner);
                            }
                            
                            console.log('Background monitor detected late payment completion');
                        } else if (response.status == 'failed') {
                            clearInterval(backgroundCheckInterval);
                            backgroundCheckInterval = null;
                            console.log('Background monitor detected payment failure');
                        }
                    },
                    error: function() {
                        // Silently continue monitoring
                    }
                });
            }
        }, 15000); // Check every 15 seconds
        
        console.log('Started background M-Pesa monitoring (10 minutes)');
    }
    
    function checkForMatchingOrphans() {
        var phone = $('#mpesa_phone_number').val().trim();
        var orphanSelect = $('#mpesa_orphan_select');
        
        if (!orphanSelect.length) return;
        
        console.log('Checking for matching orphans, phone:', phone);
        
        $.ajax({
            url: '/mpesa/orphans',
            type: 'GET',
            data: { 
                location_id: $('#location_id').val(), 
                phone_number: phone || null,
                limit: 20 
            },
            success: function(res) {
                console.log('checkForMatchingOrphans response:', res);
                orphanSelect.empty();
                
                if (res && res.success) {
                    orphanSelect.append('<option value="">'+(LANG.select_payment || 'Select Payment')+'</option>');
                    
                    if (res.data && res.data.length > 0) {
                        res.data.forEach(function(p){
                            var label = (p.mpesa_receipt_number || '—')+' • '+(p.mpesa_phone_number||'—')+' • '+__currency_trans_from_en(p.mpesa_amount, true);
                            orphanSelect.append('<option value="'+p.id+'">'+label+'</option>');
                        });
                        
                        // Show notification if phone-filtered results
                        if (phone && res.filtered_by_phone) {
                            var msg = '<strong>Payment may have completed!</strong> We found ' + res.data.length + ' completed payment(s) for this phone number. Please check below and link if applicable.';
                            showMpesaStatus('info', msg);
                            // Scroll to orphan selector
                            $('html, body').animate({
                                scrollTop: orphanSelect.offset().top - 100
                            }, 500);
                        } else if (res.data.length > 0) {
                            console.log('Loaded ' + res.data.length + ' orphan payment(s)');
                        }
                    } else {
                        console.log('No orphan payments found');
                        orphanSelect.append('<option value="" disabled>No completed payments available</option>');
                    }
                } else {
                    var errMsg = res && res.message ? res.message : 'Failed to load payments';
                    console.error('Orphan query failed:', res);
                    orphanSelect.append('<option value="" disabled>'+errMsg+'</option>');
                }
            },
            error: function(xhr, status, error) {
                console.error('Failed to load orphan payments:', {xhr: xhr, status: status, error: error});
                var errMsg = 'Error loading payments';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errMsg = xhr.responseJSON.message;
                } else if (xhr.status) {
                    errMsg = 'Server error ('+xhr.status+')';
                }
                orphanSelect.empty().append('<option value="" disabled>'+errMsg+'</option>');
            }
        });
    }

    function showMpesaStatus(type, message) {
        var alertClass = type == 'success' ? 'alert-success' : 
                        type == 'error' ? 'alert-danger' : 
                        type == 'warning' ? 'alert-warning' : 'alert-info';
        
        var icon = type == 'success' ? 'fa-check-circle' : 
                  type == 'error' ? 'fa-times-circle' : 
                  type == 'warning' ? 'fa-exclamation-triangle' : 'fa-info-circle';
        
        $('#mpesa_status').removeClass('alert-success alert-danger alert-info alert-warning')
                         .addClass(alertClass)
                         .html('<i class="fa ' + icon + '"></i> ' + message)
                         .show();
    }

    // Reset modal when closed
    $('#mpesa_payment_modal').on('hidden.bs.modal', function() {
        if (statusCheckInterval) {
            clearInterval(statusCheckInterval);
            statusCheckInterval = null;
        }
        // Don't clear checkoutRequestId - keep for background monitoring
        // checkoutRequestId will be used by background checks
        currentPaymentRow = null;
        $('#mpesa_phone_number').val('');
        $('#mpesa_amount').val('');
        $('#mpesa_status').hide();
        $('#initiate_mpesa_payment').prop('disabled', false)
            .html('<i class="fa fa-mobile"></i> ' + (LANG.initiate_payment || 'Initiate Payment'));
    });

    // Pre-fill phone number if customer phone is available
    $('#mpesa_payment_modal').on('shown.bs.modal', function() {
        // Try to get customer phone number
        var customerPhone = '';
        if ($('#customer_id').length) {
            var selectedCustomer = $('#customer_id').select2('data')[0];
            if (selectedCustomer && selectedCustomer.mobile) {
                customerPhone = selectedCustomer.mobile.replace(/[^0-9]/g, '');
                // Convert to 254 format if starts with 0
                if (customerPhone.startsWith('0')) {
                    customerPhone = '254' + customerPhone.substring(1);
                }
                // Only set if it's a valid Kenyan number
                if (customerPhone.match(/^254[0-9]{9}$/)) {
                    $('#mpesa_phone_number').val(customerPhone);
                }
            }
        }
        $('#mpesa_phone_number').focus();
    });
});
