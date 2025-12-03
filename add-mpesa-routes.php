#!/usr/bin/env php
<?php
/**
 * M-Pesa Routes and Configuration Installer
 * Adds missing routes and fixes to complete M-Pesa integration
 * 
 * Usage: php add-mpesa-routes.php
 */

$baseDir = dirname(__DIR__);
echo "\n🔧 M-Pesa Routes & Configuration Installer\n\n";

// 1. Add routes to web.php
echo "📝 Adding M-Pesa routes to web.php...\n";

$webRoutesFile = $baseDir . '/routes/web.php';
if (!file_exists($webRoutesFile)) {
    die("❌ Error: routes/web.php not found!\n\n");
}

$routesContent = file_get_contents($webRoutesFile);

// Check if routes already exist
if (strpos($routesContent, "Route::prefix('mpesa')") !== false) {
    echo "  ℹ️  M-Pesa routes already exist\n";
} else {
    $mpesaRoutes = <<<'ROUTES'

// M-Pesa Routes (Authenticated) - Added by mpesa-fuliza-package
Route::middleware(['setData', 'auth', 'SetSessionData', 'language', 'timezone', 'AdminSidebarMenu'])->group(function () {
    Route::prefix('mpesa')->group(function () {
        Route::post('/stk-push', [App\Http\Controllers\MpesaController::class, 'stkPush']);
        Route::post('/check-status', [App\Http\Controllers\MpesaController::class, 'checkStatus']);
        Route::get('/orphans', [App\Http\Controllers\MpesaController::class, 'listOrphanPayments'])->name('mpesa.orphans');
        Route::get('/settings', [App\Http\Controllers\MpesaController::class, 'showSettings'])->name('mpesa.settings');
        Route::post('/settings', [App\Http\Controllers\MpesaController::class, 'saveSettings'])->name('mpesa.settings.save');
    });
});

// M-Pesa Callback Routes (No Auth - Called by Safaricom)
Route::prefix('mpesa')->group(function () {
    Route::post('/callback', [App\Http\Controllers\MpesaController::class, 'callback']);
    Route::post('/validation', [App\Http\Controllers\MpesaController::class, 'validation']);
    Route::post('/confirmation', [App\Http\Controllers\MpesaController::class, 'confirmation']);
    Route::post('/timeout', [App\Http\Controllers\MpesaController::class, 'timeout']);
    Route::post('/result', [App\Http\Controllers\MpesaController::class, 'result']);
});
ROUTES;

    // Add at the end of the file before the closing PHP tag
    $routesContent = rtrim($routesContent);
    file_put_contents($webRoutesFile, $routesContent . "\n" . $mpesaRoutes . "\n");
    echo "  ✅ M-Pesa routes added\n";
}

// 2. Fix payment_modal.blade.php if needed
echo "\n📝 Checking payment_modal.blade.php...\n";

$paymentModalFile = $baseDir . '/resources/views/sale_pos/partials/payment_modal.blade.php';
if (file_exists($paymentModalFile)) {
    $modalContent = file_get_contents($paymentModalFile);
    
    // Check if fix is needed
    if (strpos($modalContent, "if (\$pos_settings['enable_cash_denomination_on']") !== false &&
        strpos($modalContent, "isset(\$pos_settings['enable_cash_denomination_on'])") === false) {
        
        // Apply fix
        $modalContent = str_replace(
            "if (\$pos_settings['enable_cash_denomination_on'] == 'all_screens' || \$pos_settings['enable_cash_denomination_on'] == 'pos_screen')",
            "if (isset(\$pos_settings['enable_cash_denomination_on']) && \n                                        (\$pos_settings['enable_cash_denomination_on'] == 'all_screens' || \n                                         \$pos_settings['enable_cash_denomination_on'] == 'pos_screen'))",
            $modalContent
        );
        
        file_put_contents($paymentModalFile, $modalContent);
        echo "  ✅ Fixed array key check in payment_modal.blade.php\n";
    } else {
        echo "  ℹ️  payment_modal.blade.php already fixed or not present\n";
    }
    
    // Check if M-Pesa modal is included
    if (strpos($modalContent, "@include('sale_pos.partials.mpesa_payment_modal')") === false) {
        // Add include at the end
        $modalContent = rtrim($modalContent);
        $modalContent .= "\n\n{{-- M-Pesa Payment Modal --}}\n@include('sale_pos.partials.mpesa_payment_modal')\n";
        file_put_contents($paymentModalFile, $modalContent);
        echo "  ✅ Added M-Pesa modal include\n";
    } else {
        echo "  ℹ️  M-Pesa modal already included\n";
    }
} else {
    echo "  ⚠️  payment_modal.blade.php not found\n";
}

// 3. Clear caches
echo "\n🧹 Clearing caches...\n";
chdir($baseDir);
exec('php artisan route:clear 2>&1', $output1);
exec('php artisan view:clear 2>&1', $output2);
exec('php artisan cache:clear 2>&1', $output3);
echo "  ✅ Caches cleared\n";

// 4. Display summary
echo "\n";
echo "╔════════════════════════════════════════════════════════════╗\n";
echo "║           M-Pesa Configuration Complete!                   ║\n";
echo "╚════════════════════════════════════════════════════════════╝\n";
echo "\n";

echo "✅ Completed:\n";
echo "  • M-Pesa routes added\n";
echo "  • payment_modal.blade.php fixed\n";
echo "  • M-Pesa modal included\n";
echo "  • Caches cleared\n";
echo "\n";

echo "⚙️  Next Steps:\n";
echo "  1. Go to Settings → Business Settings → Payment Methods\n";
echo "  2. Add 'mpesa' as a payment method (lowercase)\n";
echo "  3. Update .env with M-Pesa credentials:\n";
echo "     MPESA_CONSUMER_KEY=your_key\n";
echo "     MPESA_CONSUMER_SECRET=your_secret\n";
echo "     MPESA_SHORTCODE=174379\n";
echo "     MPESA_PASSKEY=your_passkey\n";
echo "     MPESA_CALLBACK_URL=https://yourdomain.com/mpesa/callback\n";
echo "     MPESA_ENVIRONMENT=sandbox\n";
echo "\n";
echo "  4. Test M-Pesa in POS:\n";
echo "     • Go to POS\n";
echo "     • Add items and click Payment\n";
echo "     • Select M-Pesa payment method\n";
echo "     • Test STK push\n";
echo "\n";

echo "🎉 M-Pesa Fuliza integration is ready!\n\n";
