# M-Pesa v2.0 Quick Reference Card

## 🚀 Quick Install
```bash
php mpesa-fuliza-package/auto-install.php --verbose
php mpesa-fuliza-package/verify-install.php
php artisan config:clear && php artisan cache:clear
```

## ⚙️ Configure
**Settings UI:** `/mpesa/settings`  
**Or .env:**
```env
MPESA_CONSUMER_KEY=your_key
MPESA_CONSUMER_SECRET=your_secret
MPESA_SHORTCODE=174379
MPESA_PASSKEY=your_passkey
MPESA_ENVIRONMENT=sandbox
```

## 📍 Key URLs
- Settings: `/mpesa/settings`
- Reports: `/reports/mpesa-report`
- Orphans API: `/mpesa/orphans`
- STK Push: `/mpesa/stk-push` (POST)
- Check Status: `/mpesa/check-status` (POST)
- Callback: `/mpesa/callback` (POST)

## 🔧 Quick Fixes

### Button White?
```bash
cp mpesa-fuliza-package/files/public/css/mpesa-button-fix.css public/css/
# Clear browser cache: Ctrl+Shift+Delete
```

### 500 Error?
```bash
tail -50 storage/logs/laravel.log
php artisan config:clear
# Check credentials in .env or /mpesa/settings
```

### No Orphans?
```bash
php artisan tinker
>>> \App\TransactionPayment::whereNull('transaction_id')
      ->where('mpesa_status', 'completed')->count()
# Create test: see DEPLOYMENT-GUIDE.md
```

### DataTables Error?
```bash
cp mpesa-fuliza-package/files/resources/views/report/mpesa_report.blade.php \
   resources/views/report/
php artisan view:clear
```

## 📊 Quick Checks
```bash
# Verify installation
php mpesa-fuliza-package/verify-install.php

# Check methods exist
grep -c "generateAccessToken\|stkPushRequest\|stkQueryRequest" \
  app/Http/Controllers/MpesaController.php
# Expected: 3

# Check orphan linking
grep -c "selected_orphan_mpesa_id" \
  app/Http/Controllers/SellPosController.php
# Expected: 2+

# Count orphans
php artisan tinker
>>> \App\TransactionPayment::whereNull('transaction_id')
      ->where('mpesa_status', 'completed')
      ->where('method', 'mpesa')->count()
```

## 🧪 Test Credentials (Sandbox)
```
Consumer Key: Ers0z7WvwyfYWFf4G2XxjDp0F16wUOM6tvFiZl9pdG76jTcr
Consumer Secret: XxfDk9VxXLGe4AHAf0KHerxKZPWOn2tkyVezB6dL8nD9FNyooNkwux1n7Q7Y2E5b
Shortcode: 174379
Passkey: bfb279f9aa9bdbcf158e97dd71a467cd2e0c893059b10f78e6b72ada1ed2c919

Test Phone Numbers:
254708374149 - Success
254708374150 - Insufficient balance
```

## 📝 What's Fixed in v2.0
✅ Button visibility (orange #E7A500)  
✅ 500 errors (direct API)  
✅ Orphan linking (form field append)  
✅ DataTables error (no duplicate init)  
✅ Language keys (30+ added)  
✅ Settings UI (per-business config)  

## 🎯 Success Indicators
- Orange button in POS ✅
- No 500 errors in console ✅
- STK push reaches phone ✅
- Orphans show in dropdown ✅
- Linking completes sale ✅
- Settings save persists ✅

## 🆘 Emergency Rollback
```bash
cp -r storage/backups/mpesa-backup-YYYYMMDD-HHMMSS/* .
php artisan config:clear
```

## 📚 Documentation
- `README-v2.md` - Full docs
- `DEPLOYMENT-GUIDE.md` - Step-by-step
- `CHANGELOG.md` - Version history
- `SETTINGS-IMPLEMENTATION.md` - Settings details

## 🔐 Security
- Credentials in database (encrypted)
- Access tokens per-request (not stored)
- HTTPS enforced by Safaricom
- Laravel middleware protected

---
**Version:** 2.0.0 | **Updated:** Dec 4, 2025 | **Checks:** 27✅
