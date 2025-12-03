# Changelog

All notable changes to the M-Pesa Fuliza Integration will be documented in this file.

## [2.0.0] - 2025-12-04

### 🎉 Major Fixes & Enhancements

#### Fixed Critical Issues

-   **M-Pesa Button Visibility** - Button now displays with proper orange color (#E7A500) using CSS !important rules
-   **500 Internal Server Error on STK Push** - Replaced facade with direct HTTP API calls to Safaricom
-   **500 Internal Server Error on Check Status** - Implemented direct STK Query API integration
-   **DataTables Reinitialization Error** - Removed duplicate initialization in mpesa_report.blade.php
-   **Orphan Payment Linking** - Fixed form submission by dynamically appending hidden field to POS form
-   **Missing Language Keys** - Added 30+ comprehensive M-Pesa translations

#### New Features

-   **M-Pesa Settings UI** - Per-business configuration page at `/mpesa/settings`
-   **Direct API Integration** - Bypasses Laravel facade for reliable authentication
-   **Settings Persistence** - Business-specific credentials stored in database
-   **Multi-Business Support** - Each business can have separate M-Pesa credentials

#### Backend Improvements

-   Added `generateAccessToken()` method for OAuth2 authentication
-   Added `stkPushRequest()` method for direct STK Push API calls
-   Added `stkQueryRequest()` method for direct status checking
-   Added `showSettings()` method to display settings form
-   Added `saveSettings()` method to persist configuration
-   Enhanced orphan payment linking with debug logging
-   Improved error handling with descriptive messages

#### Frontend Improvements

-   Created `mpesa-button-fix.css` with !important color rules
-   Updated button size to match "Multiple Payment" button (8.5rem width)
-   Fixed orphan payment modal integration
-   Added comprehensive help text in settings UI
-   Enhanced JavaScript console logging for debugging

#### Language Support

Added translations for:

-   `mpesa_payment`, `phone_number`, `mpesa_settings`
-   `mpesa_environment`, `sandbox`, `production`
-   `mpesa_consumer_key`, `mpesa_consumer_secret`, `mpesa_shortcode`
-   `mpesa_passkey`, `mpesa_callback_suffix`, `mpesa_initiator_name`
-   `from_daraja_portal`, `leave_empty_to_keep_current`
-   `sandbox_for_testing_production_for_live`
-   And 20+ more M-Pesa-related keys

### Changed

-   `MpesaController::stkPush()` - Now uses direct API calls instead of facade
-   `MpesaController::checkStatus()` - Replaced facade with direct HTTP client
-   `SellPosController` - Enhanced orphan payment linking with logging
-   `mpesa.js` - Added dynamic form field appending for orphan selection
-   `routes/web.php` - Added GET and POST routes for settings page

### Added Files

-   `public/css/mpesa-button-fix.css` - Force orange button color
-   `resources/views/mpesa/settings.blade.php` - Settings configuration UI
-   `mpesa-fuliza-package/SETTINGS-IMPLEMENTATION.md` - Settings documentation

### Technical Details

-   **Authentication**: Direct OAuth2 calls to Safaricom API
-   **API Endpoints**: Sandbox and production URLs automatically selected
-   **Password Generation**: `base64_encode(shortcode + passkey + timestamp)`
-   **Token Management**: Fresh access token generated for each request
-   **Error Handling**: Comprehensive try-catch with Log facade
-   **Response Format**: Plain arrays instead of objects for consistency

### Migration from v1.x

1. Run installer: `php auto-install.php`
2. Clear caches: `php artisan config:clear && php artisan cache:clear`
3. Configure credentials at `/mpesa/settings` or update .env
4. Test STK Push from POS
5. Verify orphan payment linking

### Dependencies

-   iankumu/mpesa: ^1.3.6 (package installed but bypassed)
-   Laravel HTTP Client: For direct API calls
-   PHP: ^7.4|^8.0
-   Laravel: ^8.0|^9.0

### Security

-   Business credentials encrypted in database
-   Secrets only overwritten if provided (never displayed)
-   Access tokens not persisted (generated per-request)
-   Follows Laravel security best practices

---

## [1.0.0] - 2025-12-03

### Added

-   Extended STK push timeout from 3 to 5 minutes for Fuliza compatibility
-   Background payment monitoring for 10 additional minutes after initial timeout
-   Manual "Check Status Now" button for on-demand payment verification
-   Automatic orphan payment detection by phone number with fallback
-   Late payment logging for payments completing after 3+ minutes
-   Enhanced error handling with detailed console logging and HTTP status codes
-   Orphan payment linking UI with dropdown selector
-   Comprehensive database query fixes for NULL `paid_on` values
-   Fixed location_id column issue in transaction_payments queries
-   Business Settings UI to capture M-Pesa credentials (env fallback)
-   POS Express Checkout buttons for M-Pesa (mobile + desktop)
-   Admin Reports menu item and route for M-Pesa Report
-   Application config `config/mpesa.php` mapping to `.env`
-   Runtime finalize guard: M-Pesa button disables checkout until payment confirms
-   Installer enforces `disable_pay_checkout=1` and `mpesa_require_validation` flag
-   `mpesa-express-button` class prevents premature transaction completion

### Changed

-   `MpesaController::listOrphanPayments()` - Enhanced with try-catch, COALESCE for NULL handling
-   `MpesaController::callback()` - Added late payment detection and logging
-   `MpesaController::checkStatus()` - Added helpful pending status messages for Fuliza
-   `mpesa.js` - Extended timeout, added background monitoring, enhanced error messages
-   `mpesa_payment_modal.blade.php` - Updated orphan selector with clearer labels

### Fixed

-   SQL error when `paid_on` column contains NULL values
-   SQL error for non-existent `location_id` column in transaction_payments
-   Orphan dropdown showing "error loading" when payments exist
-   Background monitoring not preserving CheckoutRequestID after modal close
-   Manual check button not recovering CheckoutRequestID from hidden field

### Technical Details

-   Polling sequence: 5min active → 10min passive (every 15s) → manual check → orphan linking
-   Query pattern: `COALESCE(paid_on, created_at)` for NULL-safe date filtering
-   Error handling: Comprehensive console logging with HTTP status codes
-   Database: Removed location_id filter (column doesn't exist in transaction_payments)

### Dependencies

-   iankumu/mpesa: ^1.3.6
-   Laravel: ^8.0|^9.0
-   PHP: ^7.4|^8.0

### Migration Notes

-   Backup automatically created before installation
-   All cache cleared automatically after installation
-   .env file updated with M-Pesa configuration template
-   Manual credential update required in .env
-   New Business Settings tab "M-Pesa"—values persist to `business` table
-   Added `config/mpesa.php` for app-level defaults
-   Installer patches `pos_form_actions.blade.php` to use `mpesa-express-button` class
-   Runtime guard in `mpesa.js` disables finalize buttons until M-Pesa confirms
-   Automatic `disable_pay_checkout=1` on install to prevent premature completion

### Known Issues

-   None reported

### Security

-   No security vulnerabilities introduced
-   Follows Laravel security best practices
-   Credentials stored securely in .env
