<?php

namespace App\Http\Controllers;

use App\Business;
use App\Transaction;
use App\TransactionPayment;
use App\Utils\Util;
use App\Utils\TransactionUtil;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Iankumu\Mpesa\Facades\Mpesa;

class MpesaController extends Controller
{
    protected $util;

    public function __construct(Util $util)
    {
        $this->util = $util;
    }

    /**
     * Get M-Pesa configuration for current business
     * Falls back to .env if business settings are not configured
     */
    protected function getMpesaConfig($businessId)
    {
        $business = Business::find($businessId);
        
        return [
            'env' => $business->mpesa_env ?: config('mpesa.environment', 'sandbox'),
            'consumer_key' => $business->mpesa_consumer_key ?: config('mpesa.consumer_key'),
            'consumer_secret' => $business->mpesa_consumer_secret ?: config('mpesa.consumer_secret'),
            'shortcode' => $business->mpesa_shortcode ?: config('mpesa.shortcode'),
            'passkey' => $business->mpesa_passkey ?: config('mpesa.passkey'),
            'callback_suffix' => $business->mpesa_callback_suffix ?: '',
            'initiator_name' => $business->mpesa_initiator_name ?: config('mpesa.initiator_name'),
            'security_credential' => $business->mpesa_security_credential ?: config('mpesa.security_credential'),
        ];
    }

    /**
     * Initiate STK Push (Lipa Na M-Pesa Online)
     */
    public function stkPush(Request $request)
    {
        $request->validate([
            'phone_number' => 'required|regex:/^254[0-9]{9}$/',
            'amount' => 'required|numeric|min:1',
            'transaction_id' => 'nullable|exists:transactions,id',
            'account_reference' => 'nullable',
        ]);

        try {
            $businessId = session('user.business_id');
            $mpesaConfig = $this->getMpesaConfig($businessId);
            
            $accountReference = $request->account_reference ?: 'POS-' . time();
            
            Log::info('M-Pesa STK Push Request:', [
                'business_id' => $businessId,
                'phone' => $request->phone_number,
                'amount' => $request->amount,
                'reference' => $accountReference,
                'shortcode' => $mpesaConfig['shortcode'],
            ]);
            
            // Build callback URL with business-specific suffix if configured
            $baseCallbackUrl = config('mpesa.callback_url');
            $callbackUrl = $mpesaConfig['callback_suffix'] 
                ? rtrim($baseCallbackUrl, '/') . '/' . $mpesaConfig['callback_suffix']
                : $baseCallbackUrl;
            
            Log::info('M-Pesa STK Callback URL:', ['url' => $callbackUrl]);
            
            // Get access token with business-specific credentials
            $accessToken = $this->generateAccessToken($mpesaConfig);
            
            if (!$accessToken) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to generate M-Pesa access token. Please check credentials.'
                ], 500);
            }
            
            // Make STK Push request directly
            $response = $this->stkPushRequest(
                $mpesaConfig,
                $accessToken,
                $request->phone_number,
                $request->amount,
                $accountReference,
                $callbackUrl
            );
            
            Log::info('M-Pesa STK Push Response:', ['response' => $response]);

            // Response is now a plain array
            $responseCode = $response['ResponseCode'] ?? null;

            if ($responseCode == '0' || $responseCode === 0) {
                // Save pending payment
                $checkoutRequestId = $response['CheckoutRequestID'] ?? null;
                
                $payment = TransactionPayment::create([
                    'business_id' => $businessId,
                    'transaction_id' => $request->transaction_id ?: null,
                    'amount' => $request->amount,
                    'method' => 'mpesa',
                    'paid_on' => now(),
                    'gateway' => 'mpesa',
                    'mpesa_phone_number' => $request->phone_number,
                    'mpesa_amount' => $request->amount,
                    'mpesa_transaction_id' => $checkoutRequestId,
                    'mpesa_status' => 'pending',
                    'mpesa_response' => json_encode($responseData),
                    'created_by' => auth()->id(),
                ]);

                return response()->json([
                    'success' => true,
                    'message' => __('lang_v1.mpesa_payment_initiated'),
                    'checkout_request_id' => $checkoutRequestId,
                    'payment_id' => $payment->id,
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => $response['ResponseDescription'] ?? $response['errorMessage'] ?? __('lang_v1.mpesa_payment_failed'),
            ], 400);

        } catch (\Exception $e) {
            Log::error('M-Pesa STK Push Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => __('lang_v1.something_went_wrong'),
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Handle M-Pesa Callback
     */
    public function callback(Request $request)
    {
        Log::info('M-Pesa Callback Received:', $request->all());

        $data = json_decode($request->getContent(), true);
        
        if (!isset($data['Body']['stkCallback'])) {
            return response()->json(['ResultCode' => 1, 'ResultDesc' => 'Invalid callback']);
        }

        $callback = $data['Body']['stkCallback'];
        $checkoutRequestId = $callback['CheckoutRequestID'];
        $resultCode = $callback['ResultCode'];

        // Find payment by CheckoutRequestID
        $payment = TransactionPayment::where('mpesa_transaction_id', $checkoutRequestId)->first();

        if (!$payment) {
            Log::error('Payment not found for CheckoutRequestID: ' . $checkoutRequestId);
            return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
        }

        if ($resultCode == 0) {
            // Payment successful
            $metadata = $callback['CallbackMetadata']['Item'];
            $receiptNumber = collect($metadata)->firstWhere('Name', 'MpesaReceiptNumber')['Value'] ?? null;
            $amount = collect($metadata)->firstWhere('Name', 'Amount')['Value'] ?? null;
            $phoneNumber = collect($metadata)->firstWhere('Name', 'PhoneNumber')['Value'] ?? null;

            // Detect late payments (Fuliza scenario) - if payment was pending for more than 3 minutes
            $createdAt = \Carbon\Carbon::parse($payment->created_at);
            $delayMinutes = $createdAt->diffInMinutes(now());
            if ($delayMinutes > 3) {
                Log::warning('Late M-Pesa payment detected (possible Fuliza)', [
                    'receipt_number' => $receiptNumber,
                    'phone_number' => $phoneNumber,
                    'delay_minutes' => $delayMinutes,
                    'checkout_request_id' => $checkoutRequestId,
                    'payment_id' => $payment->id,
                    'transaction_id' => $payment->transaction_id,
                    'message' => 'Payment completed after extended delay. User may have used Fuliza or experienced network issues.'
                ]);
            }

            // Try to match customer by phone number if no transaction_id exists
            $transaction = null;
            if (!$payment->transaction_id && $phoneNumber) {
                $customer = $this->matchCustomerByPhone($phoneNumber);
                if ($customer) {
                    Log::info('Auto-matched M-Pesa payment to customer', [
                        'phone' => $phoneNumber,
                        'customer_id' => $customer->id,
                        'customer_name' => $customer->name
                    ]);
                    // Could create a transaction here if needed, or just log for reference
                }
            } else {
                $transaction = Transaction::find($payment->transaction_id);
            }

            $payment->update([
                'mpesa_status' => 'completed',
                'mpesa_receipt_number' => $receiptNumber,
                'mpesa_amount' => $amount,
                'mpesa_phone_number' => $phoneNumber,
                'mpesa_response' => json_encode($callback),
                'paid_on' => now(),
            ]);

            // Update transaction payment status
            if ($transaction) {
                $this->util->activityLog($transaction, 'payment_edit', $payment->id);
                // Auto-settle payment status based on total paid
                try {
                    app(TransactionUtil::class)->updatePaymentStatus($transaction->id);
                } catch (\Exception $e) {
                    Log::error('Failed to update payment status after M-Pesa success: ' . $e->getMessage());
                }
            }

            Log::info('M-Pesa Payment Completed: ' . $receiptNumber);
        } else {
            // Payment failed
            $payment->update([
                'mpesa_status' => 'failed',
                'mpesa_response' => json_encode($callback),
            ]);

            // Log with context-specific message
            $errorContext = '';
            if ($resultCode == 2001) {
                $errorContext = ' [Sandbox Config Issue: Initiator credentials invalid - this typically does not affect production STK Push]';
            } elseif ($resultCode == 1032) {
                $errorContext = ' [User cancelled the payment prompt]';
            } elseif ($resultCode == 1037) {
                $errorContext = ' [Timeout: User did not respond or device unreachable]';
            }
            
            Log::error('M-Pesa Payment Failed (Code ' . $resultCode . '): ' . $callback['ResultDesc'] . $errorContext);
        }

        return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
    }

    /**
     * Check STK Push Status
     */
    public function checkStatus(Request $request)
    {
        $request->validate([
            'checkout_request_id' => 'required',
        ]);

        try {
            $businessId = session('user.business_id');
            $mpesaConfig = $this->getMpesaConfig($businessId);
            
            // Get access token
            $accessToken = $this->generateAccessToken($mpesaConfig);
            
            if (!$accessToken) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to generate access token'
                ], 500);
            }
            
            // Query STK Push status
            $response = $this->stkQueryRequest(
                $mpesaConfig,
                $accessToken,
                $request->checkout_request_id
            );

            $payment = TransactionPayment::where('mpesa_transaction_id', $request->checkout_request_id)->first();

            // Response is now a plain array
            $respData = $response;

            if ($payment && isset($respData['ResultCode'])) {
                if ((string)$respData['ResultCode'] === '0') {
                    // If CallbackMetadata included, extract details
                    $metadataItems = $respData['CallbackMetadata']['Item'] ?? [];
                    $amount = null;
                    $receipt = null;
                    $phone = null;
                    foreach ($metadataItems as $item) {
                        if (($item['Name'] ?? '') === 'Amount') { $amount = $item['Value'] ?? null; }
                        if (($item['Name'] ?? '') === 'MpesaReceiptNumber') { $receipt = $item['Value'] ?? null; }
                        if (($item['Name'] ?? '') === 'PhoneNumber') { $phone = $item['Value'] ?? null; }
                    }

                    $payment->mpesa_status = 'completed';
                    if ($amount !== null) { $payment->mpesa_amount = $amount; }
                    if ($receipt !== null) { $payment->mpesa_receipt_number = $receipt; }
                    if ($phone !== null) { $payment->mpesa_phone_number = $phone; }
                    $payment->mpesa_response = json_encode($respData);
                    $payment->paid_on = now();
                    $payment->save();

                    // If linked to a transaction, update its payment status
                    if (!empty($payment->transaction_id)) {
                        try {
                            app(\App\Utils\TransactionUtil::class)->updatePaymentStatus($payment->transaction_id);
                        } catch (\Exception $e) {
                            \Log::error('M-Pesa checkStatus payment status update failed: ' . $e->getMessage());
                        }
                    }
                } elseif ((string)$respData['ResultCode'] !== '0' && $payment->mpesa_status !== 'failed') {
                    // Mark as failed if query indicates failure
                    $payment->mpesa_status = 'failed';
                    $payment->mpesa_response = json_encode($respData);
                    $payment->save();
                }
            }

            $status = $payment ? $payment->mpesa_status : 'unknown';
            $message = null;
            
            // Provide helpful messages for pending status
            if ($status === 'pending') {
                $resultCode = $respData['ResultCode'] ?? null;
                if ($resultCode === '500.001.1001') {
                    $message = 'Transaction still being processed. This may take 5-10 minutes with Fuliza.';
                } else {
                    $message = 'Payment is still pending. Please wait or check again in a moment.';
                }
            }
            
            return response()->json([
                'success' => true,
                'status' => $status,
                'payment' => $payment,
                'mpesa_response' => $respData,
                'message' => $message,
            ]);

        } catch (\Exception $e) {
            Log::error('M-Pesa Status Check Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => __('lang_v1.something_went_wrong'),
            ], 500);
        }
    }

    /**
     * Return orphan (unused) completed M-Pesa payments to allow manual linkage.
     */
    public function listOrphanPayments(Request $request)
    {
        try {
            $business_id = $request->session()->get('user.business_id');
            $location_id = $request->input('location_id');
            $phone_number = $request->input('phone_number');
            $limit = (int)($request->input('limit') ?? 20);
            
            Log::info('M-Pesa listOrphanPayments called', [
                'business_id' => $business_id,
                'location_id' => $location_id,
                'phone_number' => $phone_number,
                'limit' => $limit
            ]);
            
            if (!$business_id) {
                Log::error('M-Pesa orphans: No business_id in session');
                return response()->json(['success' => false, 'message' => 'Business ID not found', 'data' => []]);
            }
            
            $query = \App\TransactionPayment::whereNull('transaction_id')
                ->where('method', 'mpesa')
                ->where('mpesa_status', 'completed')
                ->where('business_id', $business_id);
                
            // Note: location_id is not in transaction_payments table
            // Filter by location happens through transaction relationship if needed
            // if (!empty($location_id)) {
            //     $query->where('location_id', $location_id);
            // }
            
            // Filter by phone number if provided (for Fuliza late payment detection)
            $phoneFiltered = false;
            if (!empty($phone_number)) {
                // Normalize phone to match different formats
                $cleanPhone = preg_replace('/[^0-9]/', '', $phone_number);
                // Try last 9 digits for partial match (removes country code variations)
                if (strlen($cleanPhone) >= 9) {
                    $lastNine = substr($cleanPhone, -9);
                    $phoneQuery = clone $query;
                    $phoneQuery->where('mpesa_phone_number', 'LIKE', '%' . $lastNine . '%')
                        ->where(function($q) {
                            $q->where('paid_on', '>=', now()->subMinutes(30))
                              ->orWhere(function($q2) {
                                  $q2->whereNull('paid_on')
                                     ->where('created_at', '>=', now()->subMinutes(30));
                              });
                        })
                        ->orderByRaw('COALESCE(paid_on, created_at) DESC');
                    $phoneRows = $phoneQuery->limit($limit)->get(['id','mpesa_receipt_number','mpesa_phone_number','mpesa_amount','paid_on','mpesa_transaction_id','created_at']);
                    
                    if ($phoneRows->isNotEmpty()) {
                        Log::info('M-Pesa: Found ' . $phoneRows->count() . ' orphan payment(s) matching phone: ' . $phone_number);
                        return response()->json(['success' => true, 'data' => $phoneRows, 'filtered_by_phone' => true]);
                    }
                    
                    Log::info('M-Pesa: No orphans found for phone ' . $phone_number . ', returning all recent orphans');
                }
            }
            
            // Return all orphans (not phone-filtered) or if phone filter had no results
            // Limit to last 24 hours to keep list manageable
            // Use created_at as fallback if paid_on is NULL
            $query->where(function($q) {
                $q->where('paid_on', '>=', now()->subHours(24))
                  ->orWhere(function($q2) {
                      $q2->whereNull('paid_on')
                         ->where('created_at', '>=', now()->subHours(24));
                  });
            })
            ->orderByRaw('COALESCE(paid_on, created_at) DESC');
            
            $rows = $query->limit($limit)->get(['id','mpesa_receipt_number','mpesa_phone_number','mpesa_amount','paid_on','mpesa_transaction_id','created_at']);
            
            Log::info('M-Pesa: Returning ' . $rows->count() . ' orphan payment(s) (all recent)');
            return response()->json(['success' => true, 'data' => $rows, 'filtered_by_phone' => false]);
            
        } catch (\Exception $e) {
            Log::error('M-Pesa listOrphanPayments error: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json(['success' => false, 'message' => 'Error loading payments: ' . $e->getMessage(), 'data' => []]);
        }
    }

    /**
     * C2B Validation (Optional)
     */
    public function validation(Request $request)
    {
        Log::info('M-Pesa C2B Validation:', $request->all());
        
        // Validate the transaction here if needed
        return response()->json([
            'ResultCode' => 0,
            'ResultDesc' => 'Accepted'
        ]);
    }

    /**
     * C2B Confirmation
     */
    public function confirmation(Request $request)
    {
        Log::info('M-Pesa C2B Confirmation:', $request->all());

        // Handle C2B confirmation - create payment record
        // Parse request and create TransactionPayment record

        return response()->json([
            'ResultCode' => 0,
            'ResultDesc' => 'Accepted'
        ]);
    }

    /**
     * Timeout handler
     */
    public function timeout(Request $request)
    {
        Log::error('M-Pesa Timeout:', $request->all());
        
        return response()->json([
            'ResultCode' => 0,
            'ResultDesc' => 'Timeout received'
        ]);
    }

    /**
     * Result handler (for B2C, reversals, etc.)
     */
    public function result(Request $request)
    {
        Log::info('M-Pesa Result:', $request->all());
        
        return response()->json([
            'ResultCode' => 0,
            'ResultDesc' => 'Accepted'
        ]);
    }

    /**
     * Match customer by phone number
     * Tries multiple phone formats to find a match
     */
    private function matchCustomerByPhone($phoneNumber)
    {
        if (!$phoneNumber) {
            return null;
        }

        // Normalize phone number - remove spaces, dashes, etc
        $cleanPhone = preg_replace('/[^0-9]/', '', $phoneNumber);
        
        // Try different phone number formats
        $phoneVariations = [
            $phoneNumber,           // Original format (e.g., 254714065340)
            $cleanPhone,            // Cleaned format
            '0' . substr($cleanPhone, 3), // Remove country code, add 0 (e.g., 0714065340)
            '+' . $cleanPhone,      // With + prefix
        ];

        // Also try last 9 digits match (for partial matches)
        if (strlen($cleanPhone) >= 9) {
            $lastNine = substr($cleanPhone, -9);
            $phoneVariations[] = $lastNine;
        }

        // Search for customer with matching mobile number
        $customer = \App\Contact::where('business_id', session('user.business_id'))
            ->where('type', 'customer')
            ->where(function($query) use ($phoneVariations) {
                foreach ($phoneVariations as $variation) {
                    $query->orWhere('mobile', 'LIKE', '%' . $variation . '%');
                }
            })
            ->first();

        return $customer;
    }

    /**
     * Show M-Pesa settings page
     */
    public function showSettings()
    {
        $business_id = session('user.business_id');
        $business = Business::find($business_id);
        
        $settings = [
            'mpesa_env' => $business->mpesa_env ?: 'sandbox',
            'mpesa_consumer_key' => $business->mpesa_consumer_key ?: '',
            'mpesa_shortcode' => $business->mpesa_shortcode ?: '',
            'mpesa_callback_suffix' => $business->mpesa_callback_suffix ?: '',
            'mpesa_initiator_name' => $business->mpesa_initiator_name ?: '',
        ];
        
        return view('mpesa.settings', compact('settings', 'business'));
    }

    /**
     * Save M-Pesa settings
     */
    public function saveSettings(Request $request)
    {
        try {
            $business_id = session('user.business_id');
            $business = Business::findOrFail($business_id);
            
            $validated = $request->validate([
                'mpesa_env' => 'nullable|in:sandbox,production',
                'mpesa_consumer_key' => 'nullable|string|max:255',
                'mpesa_consumer_secret' => 'nullable|string|max:255',
                'mpesa_shortcode' => 'nullable|string|max:50',
                'mpesa_passkey' => 'nullable|string',
                'mpesa_callback_suffix' => 'nullable|string|max:100',
                'mpesa_initiator_name' => 'nullable|string|max:100',
                'mpesa_security_credential' => 'nullable|string',
            ]);
            
            // Update business settings
            if ($request->filled('mpesa_env')) {
                $business->mpesa_env = $validated['mpesa_env'];
            }
            
            if ($request->filled('mpesa_consumer_key')) {
                $business->mpesa_consumer_key = $validated['mpesa_consumer_key'];
            }
            
            // Only update secret if provided (don't overwrite with empty)
            if ($request->filled('mpesa_consumer_secret')) {
                $business->mpesa_consumer_secret = $validated['mpesa_consumer_secret'];
            }
            
            if ($request->filled('mpesa_shortcode')) {
                $business->mpesa_shortcode = $validated['mpesa_shortcode'];
            }
            
            // Only update passkey if provided
            if ($request->filled('mpesa_passkey')) {
                $business->mpesa_passkey = $validated['mpesa_passkey'];
            }
            
            if ($request->filled('mpesa_callback_suffix')) {
                $business->mpesa_callback_suffix = $validated['mpesa_callback_suffix'];
            }
            
            if ($request->filled('mpesa_initiator_name')) {
                $business->mpesa_initiator_name = $validated['mpesa_initiator_name'];
            }
            
            // Only update security credential if provided
            if ($request->filled('mpesa_security_credential')) {
                $business->mpesa_security_credential = $validated['mpesa_security_credential'];
            }
            
            $business->save();
            
            $output = [
                'success' => true,
                'msg' => __('lang_v1.success')
            ];
            
        } catch (\Exception $e) {
            Log::error('M-Pesa settings save error: ' . $e->getMessage());
            
            $output = [
                'success' => false,
                'msg' => __('messages.something_went_wrong')
            ];
        }
        
        return redirect()->back()->with('status', $output);
    }
    
    /**
     * Generate M-Pesa access token
     */
    private function generateAccessToken($config)
    {
        try {
            $url = $config['env'] === 'production'
                ? 'https://api.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials'
                : 'https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials';
            
            $response = Http::withBasicAuth($config['consumer_key'], $config['consumer_secret'])
                ->get($url);
            
            if ($response->successful()) {
                $data = $response->json();
                return $data['access_token'] ?? null;
            }
            
            Log::error('M-Pesa access token error:', ['response' => $response->body()]);
            return null;
        } catch (\Exception $e) {
            Log::error('M-Pesa access token exception:', ['error' => $e->getMessage()]);
            return null;
        }
    }
    
    /**
     * Make STK Push request directly to Safaricom API
     */
    private function stkPushRequest($config, $accessToken, $phone, $amount, $reference, $callbackUrl)
    {
        try {
            $url = $config['env'] === 'production'
                ? 'https://api.safaricom.co.ke/mpesa/stkpush/v1/processrequest'
                : 'https://sandbox.safaricom.co.ke/mpesa/stkpush/v1/processrequest';
            
            $timestamp = date('YmdHis');
            $password = base64_encode($config['shortcode'] . $config['passkey'] . $timestamp);
            
            $payload = [
                'BusinessShortCode' => $config['shortcode'],
                'Password' => $password,
                'Timestamp' => $timestamp,
                'TransactionType' => 'CustomerPayBillOnline',
                'Amount' => $amount,
                'PartyA' => $phone,
                'PartyB' => $config['shortcode'],
                'PhoneNumber' => $phone,
                'CallBackURL' => $callbackUrl,
                'AccountReference' => $reference,
                'TransactionDesc' => 'Payment for ' . $reference,
            ];
            
            $response = Http::withToken($accessToken)
                ->post($url, $payload);
            
            return $response->json();
        } catch (\Exception $e) {
            Log::error('M-Pesa STK Push exception:', ['error' => $e->getMessage()]);
            return ['ResponseCode' => '1', 'ResponseDescription' => $e->getMessage()];
        }
    }
    
    /**
     * Query STK Push status directly from Safaricom API
     */
    private function stkQueryRequest($config, $accessToken, $checkoutRequestId)
    {
        try {
            $url = $config['env'] === 'production'
                ? 'https://api.safaricom.co.ke/mpesa/stkpushquery/v1/query'
                : 'https://sandbox.safaricom.co.ke/mpesa/stkpushquery/v1/query';
            
            $timestamp = date('YmdHis');
            $password = base64_encode($config['shortcode'] . $config['passkey'] . $timestamp);
            
            $payload = [
                'BusinessShortCode' => $config['shortcode'],
                'Password' => $password,
                'Timestamp' => $timestamp,
                'CheckoutRequestID' => $checkoutRequestId,
            ];
            
            $response = Http::withToken($accessToken)
                ->post($url, $payload);
            
            return $response->json();
        } catch (\Exception $e) {
            Log::error('M-Pesa STK Query exception:', ['error' => $e->getMessage()]);
            return ['ResultCode' => '1', 'ResultDesc' => $e->getMessage()];
        }
    }
}

