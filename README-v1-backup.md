# M-Pesa Fuliza Integration Package

## Overview

This package adds comprehensive M-Pesa payment handling with Fuliza support to UltimatePOS.

## Features

-   Extended STK push timeout (5 minutes)
-   Background payment monitoring (10 minutes)
-   Manual status checking
-   Orphan payment detection and linking
-   Late payment logging
-   Fuliza-friendly UI messages

## Installation

### Option 1: Quick Installation ⚡ (Fastest - 30 seconds)

**Best for slow internet or quick testing**

```bash
php quick-install.php
php add-mpesa-routes.php  # Important: Adds routes & fixes
# Then manually run:
composer require iankumu/mpesa:^1.3.6
```

**Windows:**

```
1. Double-click: quick-install.bat
2. Run: php add-mpesa-routes.php
3. Run: composer require iankumu/mpesa:^1.3.6
```

### Option 2: Full Automated Installation (Recommended)

**Includes composer package (may take 2-5 minutes)**

```bash
php install-mpesa-fuliza.php
php add-mpesa-routes.php
php fix-array-keys.php
php add-mpesa-reports.php
```

**Manual Steps** (see [MANUAL-CONFIGURATION.md](MANUAL-CONFIGURATION.md)):
1. Add 'mpesa' payment method in Settings → Business Settings
2. Update `.env` with M-Pesa credentials
3. Configure callback URLs

```bash
php install-mpesa-fuliza.php
php add-mpesa-routes.php  # Important: Adds routes & fixes
```

**Windows:**

```
1. Double-click: install.bat
2. Run: php add-mpesa-routes.php
```

### Option 3: Manual Installation

1. Copy files from `files/` to your app root
2. Run `composer require iankumu/mpesa:^1.3.6`
3. Run `php artisan migrate`
4. Update your `.env` with M-Pesa credentials
5. Clear cache: `php artisan cache:clear`

## Configuration

Update your `.env` file with:

```
MPESA_CONSUMER_KEY=your_key
MPESA_CONSUMER_SECRET=your_secret
MPESA_SHORTCODE=your_shortcode
MPESA_PASSKEY=your_passkey
MPESA_CALLBACK_URL=https://yourdomain.com/mpesa/callback
MPESA_ENVIRONMENT=sandbox
```

## Files Modified/Added

-   `app/Http/Controllers/MpesaController.php` - Enhanced with Fuliza handling
-   `public/js/mpesa.js` - Extended timeout and background monitoring
-   `lang/en/lang_v1.php` - New translation keys
-   `resources/views/sale_pos/partials/mpesa_payment_modal.blade.php` - Enhanced UI
-   `database/migrations/YYYY_MM_DD_add_mpesa_columns_to_transaction_payments.php` - DB schema

## Testing

1. Initiate STK push
2. Use Fuliza or delay PIN entry
3. Verify background monitoring catches payment
4. Check orphan payments load correctly

## Support

For issues, check Laravel logs: `storage/logs/laravel-YYYY-MM-DD.log`

## Re-installation & Updates

**Safe to re-run on already installed systems:**

-   ✅ Routes: Checks if exist, skips if found
-   ✅ Array fixes: Checks if fixed, skips if done
-   ⚠️ Files: Overwrites (backup created first)
-   ✅ Composer: Skips if already installed

```bash
# Re-run to update
php install-mpesa-fuliza.php
php add-mpesa-routes.php
```

## Uninstallation

To remove M-Pesa Fuliza integration:

```bash
php uninstall-mpesa-fuliza.php
```

**What it does:**

-   Lists available backups
-   Optionally restores previous files
-   Removes M-Pesa files
-   Removes routes from web.php
-   Rollbacks migration (optional)
-   Removes .env configuration
-   Removes composer package (optional)

**Manual cleanup after uninstall:**

1. Remove 'mpesa' from payment methods in Settings
2. Verify routes/web.php is clean

## Version

1.0.0 - Initial Release with Fuliza Support
