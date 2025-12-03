# M-Pesa Fuliza Integration for UltimatePOS v2.0

## 🎉 What's New in Version 2.0

### Critical Fixes

✅ **M-Pesa Button Now Visible** - Orange color forced with CSS !important  
✅ **500 Errors Fixed** - Direct API integration replacing broken facade  
✅ **Orphan Linking Works** - Dynamic form field appending solution  
✅ **DataTables Error Gone** - Removed duplicate initialization  
✅ **All Translations Added** - 30+ M-Pesa language keys included

### New Features

🆕 **Settings UI** - Configure M-Pesa per business at `/mpesa/settings`  
🆕 **Direct API Calls** - Bypasses Laravel facade for reliable authentication  
🆕 **Multi-Business Ready** - Each business can have separate credentials  
🆕 **Better Error Messages** - Descriptive feedback for all operations

---

## 📦 Installation

### Quick Install

```bash
cd /path/to/your/ultimatepos
php mpesa-fuliza-package/auto-install.php --verbose
```

### Manual Install

```bash
# 1. Copy files
php mpesa-fuliza-package/auto-install.php --dry-run  # Preview changes
php mpesa-fuliza-package/auto-install.php            # Execute

# 2. Clear caches
php artisan config:clear
php artisan cache:clear

# 3. Configure credentials
# Option A: Via Settings UI (recommended)
# Navigate to: http://yoursite.com/mpesa/settings

# Option B: Via .env file
# Update these values in .env:
MPESA_CONSUMER_KEY=your_consumer_key
MPESA_CONSUMER_SECRET=your_consumer_secret
MPESA_SHORTCODE=174379
MPESA_PASSKEY=your_passkey
MPESA_CALLBACK_URL=https://yourdomain.com/mpesa/callback
MPESA_ENVIRONMENT=sandbox
```

---

## 🔧 Configuration

### Business Settings (Recommended)

1. Navigate to `/mpesa/settings`
2. Choose environment (Sandbox/Production)
3. Enter credentials from Safaricom Daraja Portal
4. Save configuration

**Benefits:**

-   Per-business credentials
-   No manual .env editing
-   Multi-tenant support
-   Instant updates

### Environment Variables (Legacy)

Update `.env` file:

```env
MPESA_CONSUMER_KEY=Ers0z7WvwyfYWFf4G2XxjDp0F16wUOM6tvFiZl9pdG76jTcr
MPESA_CONSUMER_SECRET=XxfDk9VxXLGe4AHAf0KHerxKZPWOn2tkyVezB6dL8nD9FNyooNkwux1n7Q7Y2E5b
MPESA_SHORTCODE=174379
MPESA_PASSKEY=bfb279f9aa9bdbcf158e97dd71a467cd2e0c893059b10f78e6b72ada1ed2c919
MPESA_CALLBACK_URL=https://your-ngrok-url.ngrok-free.dev/your-project/public/mpesa/callback
MPESA_ENVIRONMENT=sandbox
```

**Get Credentials:**

1. Visit [Safaricom Daraja Portal](https://developer.safaricom.co.ke/)
2. Create/Login to account
3. Create new app (Sandbox or Production)
4. Copy Consumer Key, Consumer Secret, and Passkey

---

## 🚀 Usage

### POS Integration

1. **Add Items to Cart** in POS
2. **Click "M-Pesa" Button** (orange button, 8.5rem width)
3. **Enter Phone Number** (format: 254XXXXXXXXX)
4. **Initiate STK Push**
5. **Customer Enters PIN** on phone
6. **Payment Completes** automatically

### Orphan Payment Linking

If payment completes but wasn't linked to a sale:

1. **Create New Sale** in POS
2. **Click "M-Pesa" Button**
3. **Click "Link Existing Payment"** tab
4. **Select Orphan Payment** from dropdown
5. **Finalize Sale** - payment links automatically

### Check Payment Status

-   **Automatic:** Status updates every 5 seconds during active monitoring
-   **Manual:** Click "Check Status Now" button in modal
-   **Background:** Continues checking for 10 minutes after modal close

---

## 🔍 Troubleshooting

### Button Not Visible

**Fixed in v2.0** with `mpesa-button-fix.css`

Verify:

```bash
# Check if CSS file exists
ls -la public/css/mpesa-button-fix.css

# Check if included in blade
grep "mpesa-button-fix.css" resources/views/layouts/app.blade.php
```

### 500 Internal Server Error

**Fixed in v2.0** with direct API integration

Check logs:

```bash
tail -50 storage/logs/laravel.log
```

Verify credentials:

```bash
grep MPESA_ .env
```

Test settings:

```bash
php artisan tinker
>>> config('mpesa.consumer_key')
>>> config('mpesa.consumer_secret')
```

### Orphan Payments Not Showing

**Fixed in v2.0** with proper form field handling

Verify orphans exist:

```bash
php artisan tinker
>>> \App\TransactionPayment::whereNull('transaction_id')
    ->where('mpesa_status', 'completed')
    ->where('method', 'mpesa')
    ->get(['id', 'amount', 'mpesa_phone_number', 'mpesa_receipt_number'])
```

Check AJAX call:

-   Open browser console (F12)
-   Click M-Pesa button
-   Look for `/mpesa/orphans` request
-   Check response data

### DataTables Error

**Fixed in v2.0** by removing duplicate initialization

If error persists:

```bash
# Reinstall report view
cp mpesa-fuliza-package/files/resources/views/report/mpesa_report.blade.php \
   resources/views/report/mpesa_report.blade.php
```

---

## 📁 Files Installed

### Controllers

-   `app/Http/Controllers/MpesaController.php` - M-Pesa API integration
-   `app/Http/Controllers/SellPosController.php` - POS orphan linking

### Views

-   `resources/views/mpesa/settings.blade.php` - Settings UI
-   `resources/views/sale_pos/partials/mpesa_payment_modal.blade.php` - Payment modal
-   `resources/views/sale_pos/partials/pos_form_actions.blade.php` - M-Pesa button
-   `resources/views/report/mpesa_report.blade.php` - Reports page

### Assets

-   `public/js/mpesa.js` - Frontend logic with orphan linking
-   `public/css/mpesa-button-fix.css` - Button visibility fix

### Configuration

-   `config/mpesa.php` - M-Pesa configuration
-   `routes/web.php` - M-Pesa routes (added automatically)
-   `lang/en/lang_v1.php` - Language translations (updated)

---

## 🎯 Key Features

### Direct API Integration

-   **OAuth2 Authentication** - Fresh token per request
-   **STK Push** - Direct POST to Safaricom API
-   **Status Query** - Direct status checking
-   **No Facade Issues** - Bypasses Laravel package limitations

### Per-Business Configuration

-   **Business Model** - Credentials stored in `business` table
-   **Environment Fallback** - Uses .env if business config not set
-   **Multi-Tenant** - Each business has separate credentials
-   **UI Management** - Easy configuration via web interface

### Robust Error Handling

-   **Try-Catch** - All methods wrapped in exception handlers
-   **Logging** - Comprehensive debug logging
-   **User Feedback** - Descriptive error messages
-   **Graceful Degradation** - Continues working on partial failures

### Orphan Payment Recovery

-   **Auto-Detection** - Finds completed payments without transactions
-   **Phone Matching** - Links by customer phone number
-   **Manual Linking** - UI dropdown for explicit linking
-   **Form Integration** - Seamless POS workflow

---

## 🔐 Security

### Credentials Storage

-   Business credentials encrypted in database
-   Secrets never displayed in UI (password fields)
-   Only overwrites if new value provided
-   .env values as fallback

### API Communication

-   HTTPS only (enforced by Safaricom)
-   Access tokens not persisted
-   Fresh authentication per request
-   No credentials in logs (masked)

### Access Control

-   Settings page requires authentication
-   Business-level isolation
-   Laravel middleware protection
-   CSRF protection on forms

---

## 📊 Database Schema

### Business Table (Updated)

```sql
ALTER TABLE business ADD COLUMN mpesa_env VARCHAR(20);
ALTER TABLE business ADD COLUMN mpesa_consumer_key VARCHAR(255);
ALTER TABLE business ADD COLUMN mpesa_consumer_secret VARCHAR(255);
ALTER TABLE business ADD COLUMN mpesa_shortcode VARCHAR(50);
ALTER TABLE business ADD COLUMN mpesa_passkey TEXT;
ALTER TABLE business ADD COLUMN mpesa_callback_suffix VARCHAR(100);
ALTER TABLE business ADD COLUMN mpesa_initiator_name VARCHAR(100);
ALTER TABLE business ADD COLUMN mpesa_security_credential TEXT;
```

### Transaction Payments (Existing)

```sql
-- M-Pesa columns already exist from v1.0
mpesa_transaction_id VARCHAR(255)
mpesa_status VARCHAR(50)
mpesa_receipt_number VARCHAR(255)
mpesa_phone_number VARCHAR(20)
mpesa_amount DECIMAL(22,4)
mpesa_response TEXT
```

---

## 🧪 Testing

### Sandbox Testing

```bash
# 1. Set environment to sandbox
MPESA_ENVIRONMENT=sandbox

# 2. Use test credentials
MPESA_CONSUMER_KEY=your_sandbox_key
MPESA_CONSUMER_SECRET=your_sandbox_secret
MPESA_SHORTCODE=174379  # Sandbox shortcode

# 3. Test phone numbers
254708374149  # Successful payment
254708374150  # Insufficient balance
```

### Production Testing

```bash
# 1. Set environment to production
MPESA_ENVIRONMENT=production

# 2. Use production credentials
MPESA_CONSUMER_KEY=your_production_key
MPESA_CONSUMER_SECRET=your_production_secret
MPESA_SHORTCODE=your_paybill_number

# 3. Use real phone numbers
# Real payments will be processed!
```

### Callback Testing (Local Development)

```bash
# 1. Install ngrok
# Download from https://ngrok.com/

# 2. Start ngrok tunnel
ngrok http 80

# 3. Update callback URL
MPESA_CALLBACK_URL=https://your-url.ngrok-free.dev/your-project/public/mpesa/callback

# 4. Test STK Push
# Callback will be received via ngrok tunnel
```

---

## 📈 Monitoring

### Log Files

```bash
# Laravel logs
tail -f storage/logs/laravel.log | grep -i mpesa

# M-Pesa specific logs
tail -f storage/mpesa-logs/install-*.log
```

### Database Queries

```bash
# Check recent payments
php artisan tinker
>>> \App\TransactionPayment::where('method', 'mpesa')
    ->orderBy('id', 'desc')
    ->limit(10)
    ->get(['id', 'transaction_id', 'amount', 'mpesa_status', 'created_at'])

# Check orphan payments
>>> \App\TransactionPayment::whereNull('transaction_id')
    ->where('mpesa_status', 'completed')
    ->where('method', 'mpesa')
    ->count()
```

### API Response Codes

-   `0` - Success
-   `1` - Rejected
-   `500.001.1001` - Transaction in process (Fuliza)
-   `1032` - Request cancelled by user
-   `1037` - Timeout (user didn't enter PIN)

---

## 🆘 Support

### Common Issues

**Issue:** Button still white/invisible  
**Solution:** Clear browser cache, check `mpesa-button-fix.css` included

**Issue:** 500 error on STK Push  
**Solution:** Verify credentials, check `getMpesaConfig()` returns valid values

**Issue:** Orphans not linking  
**Solution:** Check browser console for JavaScript errors, verify form field appended

**Issue:** Callbacks not received  
**Solution:** Verify ngrok tunnel active, check callback URL in .env

### Getting Help

1. Check `CHANGELOG.md` for known issues
2. Review `storage/logs/laravel.log` for errors
3. Test with sandbox credentials first
4. Verify all files copied correctly
5. Clear all Laravel caches

---

## 📝 Changelog

See [CHANGELOG.md](CHANGELOG.md) for detailed version history.

---

## 📜 License

This package is provided as-is for UltimatePOS integration. Please ensure you have proper licensing for both UltimatePOS and Safaricom M-Pesa services.

---

## 🙏 Credits

**Version 2.0 Fixes:**

-   M-Pesa button visibility fix
-   Direct API integration implementation
-   Orphan payment linking solution
-   Settings UI development
-   Comprehensive testing and debugging

**Original Package:**

-   iankumu/mpesa Laravel package
-   UltimatePOS framework
-   Safaricom Daraja API

---

## 🔄 Version History

-   **v2.0.0** (2025-12-04) - Major fixes: button visibility, 500 errors, orphan linking, settings UI
-   **v1.0.0** (2025-12-03) - Initial release with Fuliza support, orphan detection, extended timeouts

---

**Last Updated:** December 4, 2025  
**Package Version:** 2.0.0  
**Compatibility:** UltimatePOS v4.x, v5.x, v6.x  
**PHP Requirements:** ^7.4|^8.0  
**Laravel Requirements:** ^8.0|^9.0
