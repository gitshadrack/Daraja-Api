# Installation Guide

## Quick Installation (Recommended)

### Windows

1. Double-click `install.bat`
2. Follow on-screen prompts
3. Update `.env` with M-Pesa credentials

### Linux/Mac

```bash
chmod +x install-mpesa-fuliza.php
php install-mpesa-fuliza.php
```

## Manual Installation

### Step 1: Backup Current Files

```bash
# Create backup directory
mkdir -p storage/mpesa-backups/manual-backup

# Backup files
cp app/Http/Controllers/MpesaController.php storage/mpesa-backups/manual-backup/
cp public/js/mpesa.js storage/mpesa-backups/manual-backup/
cp lang/en/lang_v1.php storage/mpesa-backups/manual-backup/
cp resources/views/sale_pos/partials/mpesa_payment_modal.blade.php storage/mpesa-backups/manual-backup/
cp .env storage/mpesa-backups/manual-backup/
```

### Step 2: Install Composer Package

```bash
composer require iankumu/mpesa:^1.3.6
```

### Step 3: Copy Files

```bash
# Controller
cp mpesa-fuliza-package/files/app/Http/Controllers/MpesaController.php app/Http/Controllers/

# JavaScript
cp mpesa-fuliza-package/files/public/js/mpesa.js public/js/

# View
cp mpesa-fuliza-package/files/resources/views/sale_pos/partials/mpesa_payment_modal.blade.php resources/views/sale_pos/partials/
```

### Step 4: Update Language File

Edit `lang/en/lang_v1.php` and add before the closing `];`:

```php
// M-Pesa Fuliza Integration
'select_payment' => 'Select Payment',
'completed_payments' => 'Completed Payments',
'mpesa_orphan_help' => 'Select a completed M-Pesa payment to link to this sale',
'link_payment' => 'Link Payment',
```

### Step 5: Run Migration

```bash
# Copy migration
cp mpesa-fuliza-package/files/database/migrations/add_mpesa_columns_to_transaction_payments.php database/migrations/2025_12_03_000000_add_mpesa_columns_to_transaction_payments.php

# Run migration
php artisan migrate
```

### Step 6: Update .env

Add M-Pesa configuration to your `.env` file:

```env
# M-Pesa Configuration
MPESA_CONSUMER_KEY=your_consumer_key_here
MPESA_CONSUMER_SECRET=your_consumer_secret_here
MPESA_SHORTCODE=174379
MPESA_PASSKEY=your_passkey_here
MPESA_CALLBACK_URL=https://yourdomain.com/mpesa/callback
MPESA_ENVIRONMENT=sandbox
```

### Step 7: Clear Cache

```bash
php artisan cache:clear
php artisan config:clear
php artisan view:clear
php artisan route:clear
```

## Configuration

### Getting M-Pesa Credentials

1. **Sandbox (Testing)**

    - Go to https://developer.safaricom.co.ke/
    - Create an account and login
    - Create a new app
    - Select "Lipa Na M-Pesa Online" API
    - Get Consumer Key, Consumer Secret, and Passkey

2. **Production**
    - Complete Safaricom business verification
    - Get production credentials from your Safaricom account
    - Update `.env` with production values
    - Set `MPESA_ENVIRONMENT=production`

### Callback URL Setup

Your callback URL must be:

-   Publicly accessible (not localhost)
-   HTTPS enabled
-   Format: `https://yourdomain.com/mpesa/callback`

For testing with localhost:

-   Use ngrok: `ngrok http 80`
-   Use localtunnel: `lt --port 80`
-   Update `MPESA_CALLBACK_URL` with the public URL

## Testing

### Test STK Push

1. Navigate to POS
2. Create a sale
3. Select M-Pesa payment method
4. Enter phone number (format: 254712345678)
5. Enter amount
6. Click "Pay Now"

### Test Fuliza Scenario

1. Initiate STK push with insufficient funds
2. Delay PIN entry or use Fuliza
3. Observe:
    - Polling extends to 5 minutes
    - Background monitoring continues for 10 more minutes
    - Payment appears in orphan dropdown if late
    - Can manually link orphan payment to sale

### Check Logs

```bash
# View Laravel logs
tail -f storage/logs/laravel-$(date +%Y-%m-%d).log

# Search for M-Pesa events
grep "M-Pesa" storage/logs/laravel-$(date +%Y-%m-%d).log

# Check late payments
grep "Late payment detected" storage/logs/laravel-$(date +%Y-%m-%d).log
```

## Troubleshooting

### Orphan Dropdown Empty

1. Check database: `SELECT COUNT(*) FROM transaction_payments WHERE transaction_id IS NULL AND method = 'mpesa'`
2. Check console for errors
3. Verify `MpesaController::listOrphanPayments()` query
4. Clear cache: `php artisan cache:clear`

### STK Push Fails

1. Verify credentials in `.env`
2. Check shortcode matches your account
3. Ensure callback URL is accessible
4. Check Laravel logs for API errors

### Payment Completes But Not Detected

1. Verify callback URL is correct
2. Check callback is receiving requests: `grep "mpesa/callback" storage/logs/laravel-$(date +%Y-%m-%d).log`
3. Ensure no firewall blocking webhook
4. Test callback manually with Postman

### Background Monitoring Not Working

1. Clear browser cache (Ctrl+F5)
2. Check console for JavaScript errors
3. Verify `mpesa.js` loaded correctly
4. Test with browser developer tools open

## Rollback

If you need to rollback:

```bash
# Find your backup
ls -la storage/mpesa-backups/

# Restore files (replace timestamp with your backup)
cp storage/mpesa-backups/YYYY-MM-DD_HH-MM-SS/app/Http/Controllers/MpesaController.php app/Http/Controllers/
cp storage/mpesa-backups/YYYY-MM-DD_HH-MM-SS/public/js/mpesa.js public/js/
cp storage/mpesa-backups/YYYY-MM-DD_HH-MM-SS/resources/views/sale_pos/partials/mpesa_payment_modal.blade.php resources/views/sale_pos/partials/
cp storage/mpesa-backups/YYYY-MM-DD_HH-MM-SS/.env .env

# Clear cache
php artisan cache:clear
```

## Support

For issues or questions:

1. Check Laravel logs: `storage/logs/laravel-YYYY-MM-DD.log`
2. Enable debug mode: Set `APP_DEBUG=true` in `.env`
3. Check browser console for JavaScript errors
4. Review Safaricom Daraja API documentation

## Features Included

✅ Extended STK push timeout (5 minutes)  
✅ Background payment monitoring (10 minutes)  
✅ Manual status checking  
✅ Orphan payment detection and linking  
✅ Late payment logging  
✅ Enhanced error handling  
✅ Fuliza-friendly UI messages  
✅ Comprehensive console logging  
✅ Database schema fixes

## Version

1.0.0 - December 3, 2025
