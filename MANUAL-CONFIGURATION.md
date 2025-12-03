# Manual Configuration Guide

This guide covers configurations that must be done manually through the UltimatePOS interface.

## 1. Add M-Pesa as Payment Method

M-Pesa must be added as a payment method in business settings. This cannot be automated due to varying database schemas across UltimatePOS versions.

### Steps:

1. **Login to UltimatePOS**
   - Use admin credentials

2. **Navigate to Business Settings**
   - Go to: **Settings → Business Settings**
   - Or click the gear icon ⚙️ → Business Settings

3. **Find Payment Methods Section**
   - Scroll down to find "Payment Types" or "Payment Methods"
   - You'll see options like: cash, card, cheque, bank_transfer, etc.

4. **Add M-Pesa**
   - **Option A**: If there's an "Add Payment Method" button:
     - Click "Add Payment Method"
     - Enter: `mpesa` (lowercase, no spaces)
     - Enter label: `M-Pesa`
     - Save
   
   - **Option B**: If there's a text field with comma-separated values:
     - Add `,mpesa` to the end of existing methods
     - Example: `cash,card,cheque,bank_transfer,mpesa`
     - Save
   
   - **Option C**: If there are checkboxes:
     - Look for "M-Pesa" checkbox
     - Check it to enable
     - Save

5. **Verify M-Pesa Button Appears**
   - Go to POS screen: **POS → Create Sale**
   - Click "Finalize Payment"
   - M-Pesa should now appear as a payment option

## 2. Configure M-Pesa Credentials in .env

Update your `.env` file with M-Pesa API credentials:

```env
# M-Pesa Configuration
MPESA_ENV=sandbox
MPESA_CONSUMER_KEY=your_consumer_key_here
MPESA_CONSUMER_SECRET=your_consumer_secret_here
MPESA_PASSKEY=your_passkey_here
MPESA_SHORTCODE=174379
MPESA_CALLBACK_URL=https://yourdomain.com/mpesa/callback
MPESA_TIMEOUT_URL=https://yourdomain.com/mpesa/timeout
MPESA_RESULT_URL=https://yourdomain.com/mpesa/result
```

### Get Credentials:

1. **Sandbox (Testing)**:
   - Visit: https://developer.safaricom.co.ke/
   - Create account → Create app → Get credentials
   - Sandbox shortcode: `174379`
   - Test credentials provided in portal

2. **Production (Live)**:
   - Apply for M-Pesa API access via Safaricom
   - Get approved business shortcode (Till/Paybill)
   - Obtain production credentials
   - Change `MPESA_ENV=production`

## 3. Set Up Public Callback URL

M-Pesa needs to reach your server for payment notifications.

### For Local Development:

Use ngrok or similar tunneling service:

```bash
ngrok http 80
```

Update `.env` with ngrok URL:
```env
MPESA_CALLBACK_URL=https://abc123.ngrok.io/mpesa/callback
MPESA_TIMEOUT_URL=https://abc123.ngrok.io/mpesa/timeout
MPESA_RESULT_URL=https://abc123.ngrok.io/mpesa/result
```

### For Production:

Use your actual domain:
```env
MPESA_CALLBACK_URL=https://yourpos.com/mpesa/callback
MPESA_TIMEOUT_URL=https://yourpos.com/mpesa/timeout
MPESA_RESULT_URL=https://yourpos.com/mpesa/result
```

**Important**: 
- URLs must be **HTTPS** (not HTTP)
- URLs must be publicly accessible
- Submit callback URLs to Safaricom for whitelisting

## 4. Enable M-Pesa for Specific Locations

If you have multiple business locations:

1. **Navigate to Business Locations**
   - Go to: **Settings → Business Locations**

2. **Edit Each Location**
   - Click edit for the location
   - Find "Default Payment Accounts" section
   - Enable `mpesa` for that location
   - Save

## 5. Test M-Pesa Integration

### Complete Test Flow:

1. **Create a Sale**:
   - Go to POS → Create Sale
   - Add products to cart
   - Click "Finalize Payment"

2. **Select M-Pesa**:
   - Choose "M-Pesa" as payment method
   - Enter customer phone: `254712345678` (use test number for sandbox)
   - Enter amount
   - Click "Initiate M-Pesa Payment"

3. **Check Phone**:
   - STK push notification appears on phone
   - Enter M-Pesa PIN
   - Complete payment

4. **Verify Status**:
   - Payment status updates in real-time
   - Sale completes automatically
   - Receipt generated

5. **Test Fuliza Scenario**:
   - Use phone with insufficient balance
   - Accept Fuliza offer when prompted
   - Payment should complete with extended polling (5-10 minutes)
   - Check orphan payments if timeout occurs

### Test Orphan Linking:

1. If payment times out but completes later:
   - Go to POS → Create Sale
   - Click "Link Orphan Payment" button
   - Select the orphaned M-Pesa transaction
   - Link to current sale

## 6. View M-Pesa Reports

Once reports are installed:

1. **Navigate to Reports**:
   - Go to: **Reports → M-Pesa Report**

2. **Filter Reports**:
   - Select location
   - Choose status (Completed/Pending/Failed)
   - Set date range
   - View detailed transaction history

3. **Report Columns**:
   - Date/Time of transaction
   - Invoice number
   - Customer details
   - M-Pesa phone number
   - Receipt number
   - Amount
   - Status
   - Completion time

## Troubleshooting

### M-Pesa Button Not Showing:

1. Clear browser cache
2. Verify payment method added correctly
3. Check if enabled for current location
4. Clear Laravel cache: `php artisan cache:clear`

### STK Push Not Received:

1. Verify phone number format (254XXXXXXXXX)
2. Check if shortcode is correct
3. Ensure callback URLs are accessible
4. Check Laravel logs: `storage/logs/laravel.log`

### Payment Stuck in Pending:

1. Check internet connection
2. Verify callback URLs are reachable
3. Test callbacks manually
4. Check M-Pesa dashboard for transaction status
5. Use "Check Payment Status" button
6. Link as orphan payment if confirmed paid

### Callbacks Not Working:

1. Ensure URLs are HTTPS
2. Test URL accessibility: `curl https://yoursite.com/mpesa/callback`
3. Check firewall settings
4. Verify URLs whitelisted with Safaricom
5. Check server logs for incoming requests

## Support

For issues:
1. Check Laravel logs: `storage/logs/laravel-YYYY-MM-DD.log`
2. Enable debug mode: `APP_DEBUG=true` in `.env`
3. Review M-Pesa API documentation
4. Test in sandbox first before production

## Security Best Practices

1. **Never commit `.env` file to version control**
2. **Use different credentials for sandbox/production**
3. **Restrict callback URL access to Safaricom IPs if possible**
4. **Regularly rotate API credentials**
5. **Monitor M-Pesa transaction logs for anomalies**
6. **Use HTTPS everywhere - never HTTP**
7. **Keep package and Laravel dependencies updated**

---

**Note**: Business settings UI varies by UltimatePOS version. If you can't find payment methods settings, contact your UltimatePOS administrator or check the documentation for your specific version.
