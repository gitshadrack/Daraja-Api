# M-Pesa v2.0 Complete Package - Deployment Guide

## 🎉 Package Contents

This installer includes **ALL fixes and enhancements** from our comprehensive troubleshooting session:

### ✅ Critical Fixes Included
1. **M-Pesa Button Visibility** - Orange color with CSS !important
2. **500 Internal Server Error (STK Push)** - Direct API integration
3. **500 Internal Server Error (Check Status)** - Direct STK Query implementation
4. **DataTables Reinitialization Error** - Fixed duplicate initialization
5. **Orphan Payment Linking** - Dynamic form field appending
6. **Missing Language Keys** - 30+ comprehensive translations

### 🆕 New Features Included
1. **M-Pesa Settings UI** - Per-business configuration page
2. **Direct API Calls** - Bypasses Laravel facade issues
3. **Multi-Business Support** - Separate credentials per business
4. **Enhanced Error Handling** - Descriptive messages throughout

---

## 📦 Installation Steps

### Step 1: Backup Current System
```bash
# Automatic backup is created, but make your own too
cp -r app/Http/Controllers app/Http/Controllers.backup
cp -r resources/views/sale_pos resources/views/sale_pos.backup
cp -r public/js public/js.backup
cp .env .env.backup
```

### Step 2: Run Installer
```bash
cd /path/to/your/ultimatepos

# Dry run to preview changes
php mpesa-fuliza-package/auto-install.php --dry-run --verbose

# Actual installation
php mpesa-fuliza-package/auto-install.php --verbose
```

### Step 3: Verify Installation
```bash
php mpesa-fuliza-package/verify-install.php
```

Expected output: **27 SUCCESS checks** ✅

### Step 4: Clear Caches
```bash
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear
```

### Step 5: Configure Credentials

#### Option A: Via Settings UI (Recommended)
1. Navigate to: `http://yoursite.com/mpesa/settings`
2. Select Environment: Sandbox or Production
3. Enter credentials from Daraja Portal:
   - Consumer Key
   - Consumer Secret
   - Shortcode (e.g., 174379)
   - Passkey
4. Click Save

#### Option B: Via .env File (Legacy)
```env
MPESA_CONSUMER_KEY=Ers0z7WvwyfYWFf4G2XxjDp0F16wUOM6tvFiZl9pdG76jTcr
MPESA_CONSUMER_SECRET=XxfDk9VxXLGe4AHAf0KHerxKZPWOn2tkyVezB6dL8nD9FNyooNkwux1n7Q7Y2E5b
MPESA_SHORTCODE=174379
MPESA_PASSKEY=bfb279f9aa9bdbcf158e97dd71a467cd2e0c893059b10f78e6b72ada1ed2c919
MPESA_CALLBACK_URL=https://your-ngrok-url.ngrok-free.dev/your-project/public/mpesa/callback
MPESA_ENVIRONMENT=sandbox
```

### Step 6: Test Integration
```bash
# Test in browser
1. Go to POS
2. Add items to cart
3. Click orange "M-Pesa" button
4. Enter phone: 254708374149
5. Click "Initiate Payment"
6. Check phone for STK push prompt

# Monitor logs
tail -f storage/logs/laravel.log | grep -i mpesa
```

---

## 🔍 Verification Checklist

### Visual Checks
- [ ] M-Pesa button is **orange** (#E7A500)
- [ ] Button width matches "Multiple Payment" (8.5rem)
- [ ] Button text is white and readable
- [ ] Modal opens when button clicked
- [ ] Phone number field accepts 254XXXXXXXXX format

### Functional Checks
- [ ] STK Push initiates without 500 error
- [ ] Phone receives payment prompt
- [ ] Status checking works (manual button)
- [ ] Orphan payments display in dropdown
- [ ] Linking orphan to sale works
- [ ] Reports page shows M-Pesa transactions
- [ ] Settings page loads at /mpesa/settings

### Backend Checks
```bash
# Check MpesaController methods
grep -c "private function generateAccessToken" app/Http/Controllers/MpesaController.php
# Expected: 1

grep -c "private function stkPushRequest" app/Http/Controllers/MpesaController.php
# Expected: 1

grep -c "private function stkQueryRequest" app/Http/Controllers/MpesaController.php
# Expected: 1

# Check orphan linking
grep -c "selected_orphan_mpesa_id" app/Http/Controllers/SellPosController.php
# Expected: 2+

# Check button fix CSS
cat public/css/mpesa-button-fix.css | grep -c "!important"
# Expected: 1+
```

---

## 🐛 Troubleshooting

### Issue: Button Still White
```bash
# Check CSS file
ls -la public/css/mpesa-button-fix.css

# Verify included in layout
grep "mpesa-button-fix.css" resources/views/layouts/app.blade.php

# Force reinstall CSS
cp mpesa-fuliza-package/files/public/css/mpesa-button-fix.css public/css/

# Clear browser cache
Ctrl + Shift + Delete (Chrome/Firefox)
```

### Issue: 500 Error Persists
```bash
# Check logs
tail -50 storage/logs/laravel.log

# Verify credentials
php artisan tinker
>>> config('mpesa.consumer_key')
>>> config('mpesa.consumer_secret')

# Test direct API
>>> \Illuminate\Support\Facades\Http::withBasicAuth(
      config('mpesa.consumer_key'), 
      config('mpesa.consumer_secret')
    )->get('https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials')

# Reinstall controller
cp mpesa-fuliza-package/files/app/Http/Controllers/MpesaController.php app/Http/Controllers/
php artisan config:clear
```

### Issue: Orphans Not Showing
```bash
# Create test orphan
php artisan tinker
>>> $payment = new \App\TransactionPayment();
>>> $payment->business_id = 1;
>>> $payment->amount = 10;
>>> $payment->method = 'mpesa';
>>> $payment->mpesa_status = 'completed';
>>> $payment->mpesa_phone_number = '254708374149';
>>> $payment->mpesa_receipt_number = 'TEST' . time();
>>> $payment->paid_on = now();
>>> $payment->save();
>>> exit

# Check database
php artisan tinker
>>> \App\TransactionPayment::whereNull('transaction_id')
      ->where('mpesa_status', 'completed')
      ->where('method', 'mpesa')
      ->get(['id', 'amount', 'mpesa_phone_number'])

# Test AJAX endpoint
curl http://localhost/your-project/public/mpesa/orphans
```

### Issue: DataTables Error
```bash
# Reinstall report view
cp mpesa-fuliza-package/files/resources/views/report/mpesa_report.blade.php \
   resources/views/report/

# Clear view cache
php artisan view:clear
```

---

## 📊 Database Schema Check

Run this to verify database columns exist:

```bash
php artisan tinker
>>> Schema::hasColumn('business', 'mpesa_env')
>>> Schema::hasColumn('business', 'mpesa_consumer_key')
>>> Schema::hasColumn('transaction_payments', 'mpesa_status')
>>> Schema::hasColumn('transaction_payments', 'mpesa_receipt_number')
```

All should return `true`. If not, run migrations:
```bash
php artisan migrate
```

---

## 🚀 Production Deployment

### Before Going Live
1. **Test thoroughly in sandbox** with test credentials
2. **Verify callbacks work** via ngrok or public URL
3. **Check orphan linking** works correctly
4. **Test settings save** and credential updates
5. **Monitor logs** for any errors

### Production Checklist
- [ ] Switch to production credentials
- [ ] Update MPESA_ENVIRONMENT=production in .env
- [ ] Use real Paybill/Till number
- [ ] Update callback URL to public domain
- [ ] Test with small amounts first
- [ ] Monitor first few transactions closely
- [ ] Have fallback payment method ready

### Production Credentials
```bash
# Get from Daraja Portal
1. Go to https://developer.safaricom.co.ke/
2. Login to your account
3. Go to "My Apps" → Your Production App
4. Copy Consumer Key and Consumer Secret
5. Get Passkey from app details
6. Note your Paybill/Till shortcode

# Update via Settings UI or .env
MPESA_ENVIRONMENT=production
MPESA_CONSUMER_KEY=your_production_key
MPESA_CONSUMER_SECRET=your_production_secret
MPESA_SHORTCODE=your_paybill_number
MPESA_PASSKEY=your_production_passkey
```

---

## 📈 Performance Monitoring

### Key Metrics to Track
```bash
# Payment success rate
SELECT 
  COUNT(*) as total,
  SUM(CASE WHEN mpesa_status = 'completed' THEN 1 ELSE 0 END) as completed,
  SUM(CASE WHEN mpesa_status = 'failed' THEN 1 ELSE 0 END) as failed,
  SUM(CASE WHEN mpesa_status = 'pending' THEN 1 ELSE 0 END) as pending
FROM transaction_payments 
WHERE method = 'mpesa' 
AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR);

# Orphan rate
SELECT 
  COUNT(*) as orphan_count,
  SUM(amount) as orphan_amount
FROM transaction_payments 
WHERE method = 'mpesa' 
AND mpesa_status = 'completed'
AND transaction_id IS NULL;

# Average completion time
SELECT 
  AVG(TIMESTAMPDIFF(SECOND, created_at, paid_on)) as avg_seconds
FROM transaction_payments 
WHERE method = 'mpesa' 
AND mpesa_status = 'completed'
AND paid_on IS NOT NULL;
```

---

## 📞 Support Resources

### Documentation
- `README-v2.md` - Full package documentation
- `CHANGELOG.md` - Version history and changes
- `SETTINGS-IMPLEMENTATION.md` - Settings UI details
- `verify-install.php` - Installation verification script

### Log Files
- `storage/logs/laravel.log` - Application logs
- `storage/mpesa-logs/install-*.log` - Installation logs

### Safaricom Resources
- [Daraja Portal](https://developer.safaricom.co.ke/)
- [API Documentation](https://developer.safaricom.co.ke/Documentation)
- [Support Email](mailto:apisupport@safaricom.co.ke)

---

## 🎯 Success Indicators

You'll know installation is successful when:

✅ **Visual**: Orange M-Pesa button visible in POS  
✅ **Functional**: STK Push sends without errors  
✅ **Backend**: No 500 errors in browser console  
✅ **Logs**: Shows "M-Pesa STK Push Response" with ResultCode 0  
✅ **Database**: Payments created with proper status  
✅ **Orphans**: Completed payments show in dropdown  
✅ **Linking**: Orphan links to sale successfully  
✅ **Settings**: Configuration saves and persists  

---

## 📝 Post-Installation Notes

### Files Modified by Installer
- `app/Http/Controllers/MpesaController.php` ✅
- `app/Http/Controllers/SellPosController.php` ✅
- `public/js/mpesa.js` ✅
- `public/css/mpesa-button-fix.css` ✅ (new)
- `resources/views/mpesa/settings.blade.php` ✅ (new)
- `resources/views/sale_pos/partials/*.blade.php` ✅
- `resources/views/report/mpesa_report.blade.php` ✅
- `routes/web.php` ✅ (routes added)
- `lang/en/lang_v1.php` ✅ (translations added)
- `config/mpesa.php` ✅

### Backup Location
Automatic backup created at: `storage/backups/mpesa-backup-YYYYMMDD-HHMMSS/`

### Rollback Instructions
```bash
# If something goes wrong, restore from backup
cp -r storage/backups/mpesa-backup-YYYYMMDD-HHMMSS/* .
php artisan config:clear
php artisan cache:clear
```

---

**Package Version:** 2.0.0  
**Last Updated:** December 4, 2025  
**Installation Time:** ~2 minutes  
**Verified Components:** 27 checks  

🎉 **You're all set! Happy selling with M-Pesa!** 🎉
