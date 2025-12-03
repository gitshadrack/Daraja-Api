#!/usr/bin/env php
<?php
/**
 * M-Pesa v2.0 Installation Verification Script
 * Checks if all components are properly installed
 */

$baseDir = dirname(__DIR__);
$errors = [];
$warnings = [];
$success = [];

echo "\n╔════════════════════════════════════════════════════════════╗\n";
echo "║     M-Pesa Fuliza Integration v2.0 - Verification         ║\n";
echo "╚════════════════════════════════════════════════════════════╝\n\n";

// Check critical files
$criticalFiles = [
    'app/Http/Controllers/MpesaController.php' => 'MpesaController with direct API methods',
    'app/Http/Controllers/SellPosController.php' => 'SellPosController with orphan linking',
    'public/js/mpesa.js' => 'M-Pesa JavaScript with orphan linking',
    'public/css/mpesa-button-fix.css' => 'Button visibility fix CSS',
    'resources/views/mpesa/settings.blade.php' => 'Settings UI page',
    'resources/views/sale_pos/partials/mpesa_payment_modal.blade.php' => 'Payment modal',
    'resources/views/sale_pos/partials/pos_form_actions.blade.php' => 'M-Pesa button',
    'resources/views/report/mpesa_report.blade.php' => 'M-Pesa reports page',
    'config/mpesa.php' => 'M-Pesa configuration',
];

echo "📋 Checking Critical Files...\n";
foreach ($criticalFiles as $file => $description) {
    $path = $baseDir . '/' . $file;
    if (file_exists($path)) {
        $success[] = "  ✅ $description";
    } else {
        $errors[] = "  ❌ Missing: $file";
    }
}

// Check for specific code patterns
echo "\n🔍 Checking Code Implementations...\n";

// Check MpesaController for direct API methods
$mpesaController = $baseDir . '/app/Http/Controllers/MpesaController.php';
if (file_exists($mpesaController)) {
    $content = file_get_contents($mpesaController);
    
    if (strpos($content, 'private function generateAccessToken') !== false) {
        $success[] = "  ✅ generateAccessToken() method found";
    } else {
        $errors[] = "  ❌ generateAccessToken() method missing";
    }
    
    if (strpos($content, 'private function stkPushRequest') !== false) {
        $success[] = "  ✅ stkPushRequest() method found";
    } else {
        $errors[] = "  ❌ stkPushRequest() method missing";
    }
    
    if (strpos($content, 'private function stkQueryRequest') !== false) {
        $success[] = "  ✅ stkQueryRequest() method found";
    } else {
        $errors[] = "  ❌ stkQueryRequest() method missing";
    }
    
    if (strpos($content, 'public function showSettings') !== false) {
        $success[] = "  ✅ showSettings() method found";
    } else {
        $errors[] = "  ❌ showSettings() method missing";
    }
    
    if (strpos($content, 'public function saveSettings') !== false) {
        $success[] = "  ✅ saveSettings() method found";
    } else {
        $errors[] = "  ❌ saveSettings() method missing";
    }
    
    if (strpos($content, 'use Illuminate\Support\Facades\Http;') !== false) {
        $success[] = "  ✅ HTTP facade imported";
    } else {
        $errors[] = "  ❌ HTTP facade not imported";
    }
}

// Check SellPosController for orphan linking
$sellPosController = $baseDir . '/app/Http/Controllers/SellPosController.php';
if (file_exists($sellPosController)) {
    $content = file_get_contents($sellPosController);
    
    if (strpos($content, 'selected_orphan_mpesa_id') !== false) {
        $success[] = "  ✅ Orphan linking code in SellPosController";
    } else {
        $errors[] = "  ❌ Orphan linking code missing";
    }
}

// Check mpesa.js for orphan linking
$mpesaJs = $baseDir . '/public/js/mpesa.js';
if (file_exists($mpesaJs)) {
    $content = file_get_contents($mpesaJs);
    
    if (strpos($content, '#link_orphan_mpesa') !== false) {
        $success[] = "  ✅ Orphan linking JavaScript found";
    } else {
        $errors[] = "  ❌ Orphan linking JavaScript missing";
    }
    
    if (strpos($content, 'selected_orphan_mpesa_id') !== false) {
        $success[] = "  ✅ Dynamic form field appending code found";
    } else {
        $errors[] = "  ❌ Dynamic form field appending code missing";
    }
}

// Check CSS fix
$cssFile = $baseDir . '/public/css/mpesa-button-fix.css';
if (file_exists($cssFile)) {
    $content = file_get_contents($cssFile);
    
    if (strpos($content, '!important') !== false && strpos($content, '#E7A500') !== false) {
        $success[] = "  ✅ Button color fix with !important rule";
    } else {
        $warnings[] = "  ⚠️  CSS file exists but may not have proper rules";
    }
}

// Check routes
echo "\n🛣️  Checking Routes...\n";
$routesFile = $baseDir . '/routes/web.php';
if (file_exists($routesFile)) {
    $content = file_get_contents($routesFile);
    
    if (strpos($content, "Route::post('/stk-push'") !== false) {
        $success[] = "  ✅ STK Push route found";
    } else {
        $errors[] = "  ❌ STK Push route missing";
    }
    
    if (strpos($content, "Route::post('/check-status'") !== false) {
        $success[] = "  ✅ Check Status route found";
    } else {
        $errors[] = "  ❌ Check Status route missing";
    }
    
    if (strpos($content, "Route::get('/orphans'") !== false) {
        $success[] = "  ✅ Orphans route found";
    } else {
        $errors[] = "  ❌ Orphans route missing";
    }
    
    if (strpos($content, "Route::get('/settings'") !== false && strpos($content, "Route::post('/settings'") !== false) {
        $success[] = "  ✅ Settings routes found (GET and POST)";
    } else {
        $errors[] = "  ❌ Settings routes missing";
    }
}

// Check language translations
echo "\n🌐 Checking Language Translations...\n";
$langFile = $baseDir . '/lang/en/lang_v1.php';
if (file_exists($langFile)) {
    $content = file_get_contents($langFile);
    
    $keys = [
        'mpesa_payment', 'phone_number', 'mpesa_settings', 
        'mpesa_environment', 'sandbox', 'production',
        'mpesa_consumer_key', 'mpesa_consumer_secret', 'mpesa_shortcode'
    ];
    
    $missing = [];
    foreach ($keys as $key) {
        if (strpos($content, "'$key'") === false) {
            $missing[] = $key;
        }
    }
    
    if (empty($missing)) {
        $success[] = "  ✅ All language keys found";
    } else {
        $errors[] = "  ❌ Missing language keys: " . implode(', ', $missing);
    }
}

// Check .env configuration
echo "\n⚙️  Checking Environment Configuration...\n";
$envFile = $baseDir . '/.env';
if (file_exists($envFile)) {
    $content = file_get_contents($envFile);
    
    if (strpos($content, 'MPESA_CONSUMER_KEY') !== false) {
        $success[] = "  ✅ MPESA_CONSUMER_KEY in .env";
    } else {
        $warnings[] = "  ⚠️  MPESA_CONSUMER_KEY not in .env";
    }
    
    if (strpos($content, 'MPESA_CONSUMER_SECRET') !== false) {
        $success[] = "  ✅ MPESA_CONSUMER_SECRET in .env";
    } else {
        $warnings[] = "  ⚠️  MPESA_CONSUMER_SECRET not in .env";
    }
    
    if (strpos($content, 'MPESA_SHORTCODE') !== false) {
        $success[] = "  ✅ MPESA_SHORTCODE in .env";
    } else {
        $warnings[] = "  ⚠️  MPESA_SHORTCODE not in .env";
    }
}

// Print results
echo "\n╔════════════════════════════════════════════════════════════╗\n";
echo "║                    Verification Results                   ║\n";
echo "╚════════════════════════════════════════════════════════════╝\n\n";

if (!empty($success)) {
    echo "✅ SUCCESS (" . count($success) . "):\n";
    foreach ($success as $msg) {
        echo "$msg\n";
    }
}

if (!empty($warnings)) {
    echo "\n⚠️  WARNINGS (" . count($warnings) . "):\n";
    foreach ($warnings as $msg) {
        echo "$msg\n";
    }
}

if (!empty($errors)) {
    echo "\n❌ ERRORS (" . count($errors) . "):\n";
    foreach ($errors as $msg) {
        echo "$msg\n";
    }
    echo "\n🔧 Action Required: Run the installer again:\n";
    echo "   php mpesa-fuliza-package/auto-install.php --verbose\n\n";
    exit(1);
}

echo "\n╔════════════════════════════════════════════════════════════╗\n";
echo "║              ✅ Installation Verified!                     ║\n";
echo "╚════════════════════════════════════════════════════════════╝\n\n";

echo "🎉 Next Steps:\n";
echo "1. Configure credentials at: /mpesa/settings\n";
echo "2. Or update .env with your M-Pesa credentials\n";
echo "3. Clear caches: php artisan config:clear\n";
echo "4. Test STK Push from POS\n";
echo "5. Verify orphan payment linking\n\n";

exit(0);
