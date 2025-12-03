# Deployment Guide for M-Pesa Fuliza Integration

## Overview

This guide covers deploying the M-Pesa Fuliza integration package to another UltimatePOS installation.

## Package Contents

```
mpesa-fuliza-package/
├── README.md                    # Package overview
├── INSTALLATION.md              # Detailed installation guide
├── CHANGELOG.md                 # Version history
├── install.bat                  # Windows installer
├── install-mpesa-fuliza.php     # Main installer script
├── export-current-files.php     # Export utility
├── composer.json                # Composer package definition
├── package.json                 # NPM package definition
└── files/                       # Source files
    ├── app/Http/Controllers/
    │   └── MpesaController.php
    ├── public/js/
    │   └── mpesa.js
    ├── resources/views/sale_pos/partials/
    │   └── mpesa_payment_modal.blade.php
    ├── lang/en/
    │   └── lang_v1_additions.php
    ├── database/migrations/
    │   └── add_mpesa_columns_to_transaction_payments.php
    └── .env.mpesa.example
```

## Deployment Methods

### Method 1: Direct Copy + Auto Install (Recommended)

**On source system (current working installation):**

```bash
# Already completed - package is ready at:
# C:\xampp\htdocs\UltimatePOS\mpesa-fuliza-package
```

**Transfer to target system:**

```bash
# Compress package
cd C:\xampp\htdocs\UltimatePOS
powershell Compress-Archive -Path mpesa-fuliza-package -DestinationPath mpesa-fuliza-package.zip

# Transfer mpesa-fuliza-package.zip to target server via:
# - FTP/SFTP
# - SCP
# - Cloud storage
# - USB drive
```

**On target system:**

```bash
# Extract package to target UltimatePOS root
cd /path/to/target/ultimatepos
unzip mpesa-fuliza-package.zip

# Run automated installer
cd mpesa-fuliza-package
php install-mpesa-fuliza.php

# Or on Windows:
# Double-click install.bat
```

### Method 2: Git Repository

**Create Git repository:**

```bash
cd C:\xampp\htdocs\UltimatePOS\mpesa-fuliza-package

# Initialize git
git init

# Add all files
git add .
git commit -m "Initial commit: M-Pesa Fuliza Integration v1.0.0"

# Push to remote (GitHub, GitLab, etc.)
git remote add origin https://github.com/yourusername/mpesa-fuliza-package.git
git branch -M main
git push -u origin main
```

**On target system:**

```bash
cd /path/to/target/ultimatepos

# Clone package
git clone https://github.com/yourusername/mpesa-fuliza-package.git

# Install
cd mpesa-fuliza-package
php install-mpesa-fuliza.php
```

### Method 3: Composer Package (For Multiple Deployments)

**Publish to Packagist or private repository:**

```bash
# Already has composer.json configured

# Option A: Public Packagist
# 1. Push to GitHub
# 2. Submit to packagist.org
# 3. On target: composer require ultimatepos/mpesa-fuliza-integration

# Option B: Private Packagist or Satis
# 1. Set up private composer repository
# 2. Add repository to target's composer.json
# 3. Run: composer require ultimatepos/mpesa-fuliza-integration
```

### Method 4: Manual File Copy

**Transfer individual files:**

```bash
# Copy files from source to target manually
# Follow INSTALLATION.md for manual installation steps
```

## Pre-Deployment Checklist

-   [ ] Verify source installation is working correctly
-   [ ] Test all Fuliza features on source system
-   [ ] Export latest files: `php export-current-files.php`
-   [ ] Verify package contains all required files
-   [ ] Create compressed archive
-   [ ] Test installer on clean installation (if possible)

## Deployment Steps

### 1. Prepare Target System

```bash
# Ensure target system meets requirements
php --version  # PHP 7.4+
composer --version
php artisan --version  # Laravel installation

# Backup target system
php artisan backup:create  # If using laravel-backup
# Or manually backup database and files
```

### 2. Transfer Package

Choose transfer method:

**FTP/SFTP:**

```bash
# Upload mpesa-fuliza-package.zip to target server
# Extract in UltimatePOS root directory
```

**SCP:**

```bash
scp mpesa-fuliza-package.zip user@target-server:/path/to/ultimatepos/
```

**Git:**

```bash
git clone https://github.com/yourusername/mpesa-fuliza-package.git
```

### 3. Run Installation

```bash
cd /path/to/ultimatepos/mpesa-fuliza-package

# Automated installation
php install-mpesa-fuliza.php

# Follow prompts:
# - Confirm installation
# - Review installation progress
# - Note backup location
```

### 4. Configure Environment

```bash
# Edit .env file
nano /path/to/ultimatepos/.env

# Add M-Pesa credentials (provided by installer)
MPESA_CONSUMER_KEY=your_actual_key
MPESA_CONSUMER_SECRET=your_actual_secret
MPESA_SHORTCODE=your_shortcode
MPESA_PASSKEY=your_passkey
MPESA_CALLBACK_URL=https://target-domain.com/mpesa/callback
MPESA_ENVIRONMENT=sandbox  # or production
```

### 5. Verify Installation

```bash
# Check installed files
ls -la app/Http/Controllers/MpesaController.php
ls -la public/js/mpesa.js
ls -la resources/views/sale_pos/partials/mpesa_payment_modal.blade.php

# Verify database migration
php artisan migrate:status

# Check for M-Pesa columns
php artisan tinker
>>> Schema::hasColumn('transaction_payments', 'mpesa_receipt_number')
# Should return: true

# Test routes
php artisan route:list | grep mpesa
```

### 6. Test Functionality

**Basic STK Push Test:**

```bash
# 1. Access POS: https://target-domain.com/pos
# 2. Create sale
# 3. Select M-Pesa payment
# 4. Enter test phone: 254712345678
# 5. Initiate payment
# 6. Verify STK push received
```

**Fuliza Flow Test:**

```bash
# 1. Initiate STK with insufficient funds
# 2. Observe extended polling (5 min)
# 3. Check background monitoring (10 min)
# 4. Verify orphan dropdown loads
# 5. Test manual payment linking
```

**Log Monitoring:**

```bash
# Watch logs during testing
tail -f storage/logs/laravel-$(date +%Y-%m-%d).log | grep "M-Pesa"
```

## Post-Deployment

### 1. Production Configuration

```bash
# Update .env for production
MPESA_ENVIRONMENT=production
MPESA_CONSUMER_KEY=prod_key
MPESA_CONSUMER_SECRET=prod_secret
MPESA_SHORTCODE=prod_shortcode
MPESA_PASSKEY=prod_passkey
MPESA_CALLBACK_URL=https://production-domain.com/mpesa/callback

# Disable debug mode
APP_DEBUG=false

# Clear cache
php artisan cache:clear
php artisan config:clear
php artisan view:clear
```

### 2. Monitoring Setup

```bash
# Enable Laravel logging
LOG_CHANNEL=daily
LOG_LEVEL=info

# Monitor late payments
grep "Late payment detected" storage/logs/laravel-*.log

# Monitor orphan payments
grep "M-Pesa: Returning.*orphan" storage/logs/laravel-*.log
```

### 3. Backup Verification

```bash
# Verify installer created backup
ls -la storage/mpesa-backups/

# Backup location shown during installation:
# storage/mpesa-backups/YYYY-MM-DD_HH-MM-SS/
```

## Rollback Procedure

If deployment fails:

```bash
# Use installer's backup
cd /path/to/ultimatepos

# Find backup
ls -la storage/mpesa-backups/

# Restore files (use your backup timestamp)
BACKUP_DIR="storage/mpesa-backups/2025-12-03_14-30-00"

cp $BACKUP_DIR/app/Http/Controllers/MpesaController.php app/Http/Controllers/
cp $BACKUP_DIR/public/js/mpesa.js public/js/
cp $BACKUP_DIR/resources/views/sale_pos/partials/mpesa_payment_modal.blade.php resources/views/sale_pos/partials/
cp $BACKUP_DIR/.env .env

# Rollback migration
php artisan migrate:rollback --step=1

# Clear cache
php artisan cache:clear
php artisan config:clear
php artisan view:clear
```

## Updating Existing Installation

To update an already-deployed installation:

```bash
# Pull latest package
cd mpesa-fuliza-package
git pull origin main

# Re-export files (if needed)
php export-current-files.php

# Re-run installer (will detect existing installation)
php install-mpesa-fuliza.php
```

## Multi-Site Deployment

For deploying to multiple UltimatePOS instances:

```bash
# Create deployment script
#!/bin/bash
SITES=(
    "site1.com:/var/www/site1"
    "site2.com:/var/www/site2"
    "site3.com:/var/www/site3"
)

for site in "${SITES[@]}"; do
    IFS=':' read -r host path <<< "$site"
    echo "Deploying to $host..."

    # Transfer package
    scp mpesa-fuliza-package.zip user@$host:$path/

    # Install
    ssh user@$host "cd $path && unzip -o mpesa-fuliza-package.zip && cd mpesa-fuliza-package && php install-mpesa-fuliza.php"

    echo "✓ Deployed to $host"
done
```

## Troubleshooting Deployment

### Installation Fails

```bash
# Check PHP version
php --version

# Check permissions
ls -la app/Http/Controllers/
ls -la public/js/
ls -la storage/

# Fix permissions if needed
chmod -R 775 storage/
chmod -R 775 bootstrap/cache/
```

### Files Not Copying

```bash
# Verify package structure
ls -la mpesa-fuliza-package/files/

# Check source files exist
ls -la mpesa-fuliza-package/files/app/Http/Controllers/MpesaController.php
```

### Migration Fails

```bash
# Check migration file
ls -la database/migrations/*add_mpesa_columns*

# Run migration with verbose output
php artisan migrate --verbose

# Check if columns already exist
php artisan tinker
>>> Schema::getColumnListing('transaction_payments')
```

### .env Not Updated

```bash
# Manually add M-Pesa config
nano .env

# Copy from mpesa-fuliza-package/files/.env.mpesa.example
```

## Installer Hardening (Prevent Future 500s)

To avoid intermittent 500 errors and ensure idempotent installs, update the installer and follow these checks. This documents the fixes we applied and should be codified in the installer.

### 1) Language File Safety (lint + rollback)

-   When adding translation keys to `lang/en/lang_v1.php`, always:
    -   Append with a trailing comma before closing `];`
    -   Run `php -l lang/en/lang_v1.php` to verify syntax
    -   If lint fails, restore from backup and abort with a clear log message

### 2) POS Action Buttons (M-Pesa Express)

-   Ensure `resources/views/sale_pos/partials/pos_form_actions.blade.php` contains two M-Pesa express buttons:
    -   Mobile section (top action bar): button with `data-pay_method="mpesa"`
    -   Desktop section (bottom action bar): button with `data-pay_method="mpesa"`
-   Guard with: hide when `!array_key_exists('mpesa', $payment_types)` and respect Gate checks
-   Add language keys:
    -   `express_checkout_mpesa` => `M-Pesa`
    -   `tooltip_express_checkout_mpesa` => `Quick checkout with M-Pesa payment`

### 3) Report Menu + Route

-   Add M-Pesa Report entry in `app/Http/Middleware/AdminSidebarMenu.php` under Reports dropdown:
    -   Action: `action([\App\Http\Controllers\ReportController::class, 'getMpesaReport'])`
    -   Label: `__('lang_v1.mpesa_report')`
-   Ensure route exists in `routes/web.php`:
    ```php
    use App\Http\Controllers\ReportController; // single import only
    Route::get('/reports/mpesa-report', [ReportController::class, 'getMpesaReport'])
            ->name('reports.mpesa');
    ```

### 4) Payment Types + Location Enablement

-   In `app/Utils/Util.php`, ensure `'mpesa' => __('lang_v1.mpesa')` is present in `payment_types()`
-   In `business_locations.default_payment_accounts` JSON, set `{ "mpesa": { "is_enabled": 1 } }` for all locations

### 5) Cache & Autoloader Hygiene

-   After installer runs, always:
    ```bash
    php artisan cache:clear
    php artisan config:clear
    php artisan route:clear
    php artisan view:clear
    composer dump-autoload
    ```

### 6) Runtime Verification (Fail Fast)

-   Add post-install checks; abort install with clear log if any fails:

    ```bash
    # Payment type
    php artisan tinker --execute="echo isset(app('App\\Utils\\Util')->payment_types()['mpesa']) ? 'OK' : 'FAIL';"

    # Route presence (human check)
    php artisan route:list | grep -i mpesa-report || echo "M-Pesa report route missing"

    # File presence
    test -f public/js/mpesa.js && echo OK || echo MISSING
    test -f app/Http/Controllers/MpesaController.php && echo OK || echo MISSING
    ```

### 7) Logging & Backups

-   Log to `storage/mpesa-logs/` with timestamps
-   Backup modified files to `storage/mpesa-backups/` before changes, including:
    -   `lang/en/lang_v1.php`
    -   `resources/views/sale_pos/partials/pos_form_actions.blade.php`
    -   `routes/web.php`
    -   `.env`

### 8) Idempotency Guards

-   Before modifying, check if content already exists to avoid duplicate inserts:
    -   Search for `data-pay_method="mpesa"` before adding buttons
    -   Check for `getMpesaReport` in `AdminSidebarMenu.php`
    -   Check for existing route string in `routes/web.php`

By implementing the above in the installer (and following these steps when deploying manually), you’ll avoid random 500 errors caused by missing routes, stale caches, or language file syntax issues.

## Security Considerations

-   [ ] Keep M-Pesa credentials secure
-   [ ] Use HTTPS for callback URLs
-   [ ] Set `APP_DEBUG=false` in production
-   [ ] Restrict access to `.env` file (chmod 600)
-   [ ] Regularly update iankumu/mpesa package
-   [ ] Monitor logs for suspicious activity
-   [ ] Implement rate limiting on M-Pesa endpoints

## Support & Maintenance

**Regular maintenance:**

```bash
# Weekly log review
grep "M-Pesa" storage/logs/laravel-*.log | grep -i "error\|fail"

# Monthly orphan cleanup
# Review old orphan payments in database

# Quarterly package updates
cd mpesa-fuliza-package
git pull origin main
php install-mpesa-fuliza.php
```

**Documentation:**

-   Keep CHANGELOG.md updated with any customizations
-   Document environment-specific configurations
-   Maintain deployment notes

---

## Quick Reference

**One-Command Deployment:**

```bash
curl -O https://yourdomain.com/packages/mpesa-fuliza-package.zip && \
unzip mpesa-fuliza-package.zip && \
cd mpesa-fuliza-package && \
php install-mpesa-fuliza.php
```

**Verification Commands:**

```bash
# Check installation
php artisan route:list | grep mpesa
php artisan tinker --execute="dd(Schema::hasColumn('transaction_payments', 'mpesa_receipt_number'));"

# Test connectivity
php artisan tinker --execute="dd((new \Iankumu\Mpesa\Mpesa())->getAccessToken());"
```

---

**Package Version:** 1.0.0  
**Last Updated:** December 3, 2025  
**Compatible With:** UltimatePOS (Laravel 8/9), PHP 7.4+
