#!/usr/bin/env php
<?php
/**
 * M-Pesa Fuliza Integration Test Suite v2.0
 * Comprehensive installation verification
 * 
 * Usage: php test-installation.php
 */

$baseDir = dirname(__DIR__);
$errors = [];
$warnings = [];
$success = [];
$totalTests = 0;

echo "\n╔════════════════════════════════════════════════════════════╗\n";
echo "║       M-Pesa Fuliza Integration Test Suite v2.0           ║\n";
echo "╚════════════════════════════════════════════════════════════╝\n\n";

function test($description, $condition, $failMessage = '', $warnMessage = '', $isWarning = false) {
    global $success, $errors, $warnings, $totalTests;
    $totalTests++;
    
    if ($condition) {
        $success[] = "  ✓ $description";
        echo "  ✓ $description\n";
        return true;
    } else {
        if ($isWarning) {
            $warnings[] = "  ⚠ $description\n    → $warnMessage";
            echo "  ⚠ $description\n    → $warnMessage\n";
        } else {
            $errors[] = "  ✗ $description\n    → $failMessage";
            echo "  ✗ $description\n    → $failMessage\n";
        }
        return false;
    }
}

// Test 1: Environment Configuration
echo "📋 Testing: Environment Configuration (.env)\n";
$envFile = $baseDir . '/.env';
$envContent = file_exists($envFile) ? file_get_contents($envFile) : '';

test('.env file exists', file_exists($envFile), '.env file not found');

if (file_exists($envFile)) {
    test('M-Pesa Consumer Key configured', 
        strpos($envContent, 'MPESA_CONSUMER_KEY=') !== false,
        'MPESA_CONSUMER_KEY not in .env',
        'Update MPESA_CONSUMER_KEY in .env', true);
    
    test('M-Pesa Consumer Secret configured', 
        strpos($envContent, 'MPESA_CONSUMER_SECRET=') !== false,
        'MPESA_CONSUMER_SECRET not in .env',
        'Update MPESA_CONSUMER_SECRET in .env', true);
    
    test('M-Pesa Shortcode configured', 
        strpos($envContent, 'MPESA_SHORTCODE=') !== false,
        'MPESA_SHORTCODE not in .env');
    
    test('M-Pesa Passkey configured', 
        strpos($envContent, 'MPESA_PASSKEY=') !== false,
        'MPESA_PASSKEY not in .env',
        'Update MPESA_PASSKEY in .env', true);
    
    test('M-Pesa Callback URL configured', 
        strpos($envContent, 'MPESA_CALLBACK_URL=') !== false,
        'MPESA_CALLBACK_URL not in .env',
        'Update MPESA_CALLBACK_URL in .env', true);
    
    test('M-Pesa Environment configured', 
        strpos($envContent, 'MPESA_ENVIRONMENT=') !== false,
        'MPESA_ENVIRONMENT not in .env');
}

// Test 2: Core Files
echo "\n📂 Testing: Core M-Pesa Files\n";
$coreFiles = [
    'app/Http/Controllers/MpesaController.php' => 'M-Pesa Controller',
    'public/js/mpesa.js' => 'M-Pesa JavaScript',
    'public/css/mpesa-button-fix.css' => 'M-Pesa Button CSS',
    'resources/views/mpesa/settings.blade.php' => 'M-Pesa Settings View',
    'resources/views/sale_pos/partials/mpesa_payment_modal.blade.php' => 'M-Pesa Payment Modal',
    'resources/views/report/mpesa_report.blade.php' => 'M-Pesa Report View',
    'config/mpesa.php' => 'M-Pesa Config',
];

foreach ($coreFiles as $file => $name) {
    $path = $baseDir . '/' . $file;
    test("$name exists", file_exists($path), "$file not found");
    if (file_exists($path)) {
        $size = filesize($path);
        echo "  ℹ File size: " . number_format($size) . " bytes\n";
    }
}

// Test 3: Controller Methods
echo "\n🔧 Testing: Controller Integration\n";
$mpesaController = $baseDir . '/app/Http/Controllers/MpesaController.php';
if (file_exists($mpesaController)) {
    $content = file_get_contents($mpesaController);
    
    test('STK Push method exists', 
        strpos($content, 'public function stkPush') !== false,
        'stkPush method not found in MpesaController');
    
    test('Callback Handler method exists', 
        strpos($content, 'public function callback') !== false,
        'callback method not found');
    
    test('Check Status method exists', 
        strpos($content, 'public function checkStatus') !== false,
        'checkStatus method not found');
    
    test('Show Settings method exists', 
        strpos($content, 'public function showSettings') !== false,
        'showSettings method not found');
    
    test('Save Settings method exists', 
        strpos($content, 'public function saveSettings') !== false,
        'saveSettings method not found');
    
    test('List Orphan Payments method exists', 
        strpos($content, 'public function listOrphanPayments') !== false,
        'listOrphanPayments method not found');
    
    test('Direct API integration (generateAccessToken)', 
        strpos($content, 'private function generateAccessToken') !== false || 
        strpos($content, 'function generateAccessToken') !== false,
        'generateAccessToken method not found - direct API not implemented');
    
    test('Direct STK Push implementation', 
        strpos($content, 'private function stkPushRequest') !== false || 
        strpos($content, 'function stkPushRequest') !== false,
        'stkPushRequest method not found');
}

// Test 4: SellPosController Integration
$sellPosController = $baseDir . '/app/Http/Controllers/SellPosController.php';
if (file_exists($sellPosController)) {
    $content = file_get_contents($sellPosController);
    test('SellPosController has M-Pesa orphan linking', 
        strpos($content, 'selected_orphan_mpesa_id') !== false,
        'Orphan payment linking not found in SellPosController');
}

// Test 5: View Templates
echo "\n🎨 Testing: View Templates\n";
$posFormActions = $baseDir . '/resources/views/sale_pos/partials/pos_form_actions.blade.php';
if (file_exists($posFormActions)) {
    $content = file_get_contents($posFormActions);
    test('POS Form Actions contains M-Pesa button', 
        strpos($content, 'mpesa-express-button') !== false || 
        strpos($content, 'mpesa_express_button') !== false || 
        strpos($content, 'disable_mpesa') !== false ||
        strpos($content, 'express_checkout_mpesa') !== false,
        'M-Pesa button not found in pos_form_actions.blade.php');
}

$paymentModal = $baseDir . '/resources/views/sale_pos/partials/payment_modal.blade.php';
if (file_exists($paymentModal)) {
    $content = file_get_contents($paymentModal);
    test('Payment Modal includes M-Pesa modal', 
        strpos($content, 'mpesa_payment_modal') !== false,
        'M-Pesa modal include not found in payment_modal.blade.php');
}

// Test 6: JavaScript & CSS
echo "\n💻 Testing: JavaScript & CSS Assets\n";
$mpesaJs = $baseDir . '/public/js/mpesa.js';
if (file_exists($mpesaJs)) {
    $content = file_get_contents($mpesaJs);
    $size = filesize($mpesaJs);
    test("M-Pesa JavaScript Handler exists ($size bytes)", 
        $size > 1000,
        'mpesa.js file too small - may be incomplete');
    
    test('M-Pesa JS has orphan linking', 
        strpos($content, 'selected_orphan_mpesa_id') !== false,
        'Orphan linking not found in mpesa.js');
}

$mpesaCss = $baseDir . '/public/css/mpesa-button-fix.css';
test('M-Pesa Button CSS exists', file_exists($mpesaCss), 'mpesa-button-fix.css not found');

// Test 7: Route Configuration
echo "\n🛣️  Testing: Route Configuration\n";
$webRoutes = $baseDir . '/routes/web.php';
if (file_exists($webRoutes)) {
    $content = file_get_contents($webRoutes);
    
    test('STK Push Route configured', 
        strpos($content, "'/stk-push'") !== false || strpos($content, '"/stk-push"') !== false,
        'STK Push route not found in web.php');
    
    test('Callback Route configured', 
        strpos($content, "'/callback'") !== false || strpos($content, '"/callback"') !== false,
        'Callback route not found');
    
    test('Check Status Route configured', 
        strpos($content, "'/check-status'") !== false || strpos($content, '"/check-status"') !== false,
        'Check Status route not found');
    
    test('Settings Route configured', 
        strpos($content, "'/settings'") !== false || strpos($content, '"/settings"') !== false,
        'Settings route not found');
    
    test('M-Pesa Report Route configured', 
        strpos($content, 'getMpesaReport') !== false || strpos($content, 'mpesa-report') !== false,
        'M-Pesa Report route not found');
}

// Test 8: Sidebar Menu
echo "\n📋 Testing: Sidebar Menu\n";
$sidebarFile = $baseDir . '/app/Http/Middleware/AdminSidebarMenu.php';
if (file_exists($sidebarFile)) {
    $content = file_get_contents($sidebarFile);
    test('M-Pesa Report in sidebar menu', 
        strpos($content, 'getMpesaReport') !== false && strpos($content, 'mpesa_report') !== false,
        'M-Pesa Report not found in sidebar menu',
        'M-Pesa Report menu may be missing', 
        strpos($content, 'getMpesaReport') !== false || strpos($content, 'mpesa') !== false);
} else {
    test('AdminSidebarMenu.php exists', false, 'Sidebar menu file not found');
}

// Test 9: Database Migration
echo "\n🗄️  Testing: Database Migration\n";
$migrationDir = $baseDir . '/database/migrations';
if (is_dir($migrationDir)) {
    $migrations = glob($migrationDir . '/*mpesa*.php');
    test('M-Pesa migration exists', 
        count($migrations) > 0,
        'No M-Pesa migration found in database/migrations');
    
    if (count($migrations) > 0) {
        echo "  ℹ Found migration: " . basename($migrations[0]) . "\n";
    }
}

// Test 10: Language Translations
echo "\n🌐 Testing: Language Translations\n";
$langFile = $baseDir . '/lang/en/lang_v1.php';
if (file_exists($langFile)) {
    $content = file_get_contents($langFile);
    $keys = ['mpesa_payment', 'phone_number', 'mpesa_settings', 'mpesa_report'];
    $foundKeys = 0;
    
    foreach ($keys as $key) {
        if (strpos($content, "'$key'") !== false) {
            $foundKeys++;
        }
    }
    
    test("M-Pesa language keys found ($foundKeys/" . count($keys) . ")", 
        $foundKeys >= 3,
        'Missing critical language keys',
        'Some language keys missing', $foundKeys > 0);
}

// Test 11: Configuration Cache
echo "\n⚙️  Testing: Configuration\n";
$configCachePath = $baseDir . '/bootstrap/cache/config.php';
test('Config cache is clear (recommended)', 
    !file_exists($configCachePath),
    'Config cache exists - run: php artisan config:clear',
    'Config is cached - clear if you made changes', true);

// Print Summary
echo "\n╔════════════════════════════════════════════════════════════╗\n";
echo "║                    TEST SUMMARY                            ║\n";
echo "╚════════════════════════════════════════════════════════════╝\n\n";

echo "✓ Passed: " . count($success) . "\n";
echo "✗ Failed: " . count($errors) . "\n";
echo "⚠ Warnings: " . count($warnings) . "\n";
echo "Total Tests: $totalTests\n\n";

if (!empty($errors)) {
    echo "Critical Issues:\n";
    foreach ($errors as $error) {
        echo "$error\n";
    }
    echo "\n";
}

if (!empty($warnings)) {
    echo "Warnings:\n";
    foreach ($warnings as $warning) {
        echo "$warning\n";
    }
    echo "\n";
}

if (count($errors) > 0) {
    echo "❌ Integration has critical issues. Please fix errors above.\n\n";
    echo "🔧 Recommended Actions:\n";
    echo "  1. Run installer: php mpesa-fuliza-package/auto-install.php\n";
    echo "  2. Clear caches: php artisan config:clear && php artisan cache:clear\n";
    echo "  3. Run this test again\n\n";
    exit(1);
} elseif (count($warnings) > 0) {
    echo "⚠️  Installation complete with warnings.\n\n";
    echo "Next Steps:\n";
    echo "  1. Configure M-Pesa credentials in .env file\n";
    echo "  2. Enable M-Pesa at: Settings → Business Settings → Payment Methods\n";
    echo "  3. Clear caches: php artisan config:clear\n";
    echo "  4. Test M-Pesa in POS\n\n";
    exit(0);
} else {
    echo "✅ All tests passed! M-Pesa integration is properly installed.\n\n";
    echo "Next Steps:\n";
    echo "  1. Configure credentials at: /mpesa/settings\n";
    echo "  2. Test STK Push from POS\n";
    echo "  3. Verify orphan payment linking\n";
    echo "  4. Check reports at: /reports/mpesa-report\n\n";
    exit(0);
}
