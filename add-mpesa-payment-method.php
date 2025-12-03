#!/usr/bin/env php
<?php
/**
 * Add M-Pesa Payment Method to Business Settings
 * 
 * Usage: php add-mpesa-payment-method.php
 */

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "\n💳 M-Pesa Payment Method Installer\n\n";

try {
    // Get all businesses
    $businesses = \App\Business::all();
    
    if ($businesses->isEmpty()) {
        die("❌ No businesses found!\n\n");
    }
    
    $updated = 0;
    foreach ($businesses as $business) {
        echo "Checking business: {$business->name} (ID: {$business->id})\n";
        
        // Get current payment types
        $paymentTypes = $business->payment_types ?? [];
        if (is_string($paymentTypes)) {
            $paymentTypes = json_decode($paymentTypes, true) ?? [];
        }
        
        // Check if mpesa already exists
        if (in_array('mpesa', $paymentTypes)) {
            echo "  ℹ️  M-Pesa already exists\n";
            continue;
        }
        
        // Add mpesa
        $paymentTypes[] = 'mpesa';
        $business->payment_types = $paymentTypes;
        $business->save();
        
        echo "  ✅ Added M-Pesa payment method\n";
        $updated++;
    }
    
    echo "\n";
    echo "╔════════════════════════════════════════════════════════════╗\n";
    echo "║         M-Pesa Payment Method Added!                       ║\n";
    echo "╚════════════════════════════════════════════════════════════╝\n";
    echo "\n";
    echo "✅ Updated $updated business(es)\n";
    echo "\n";
    echo "🎯 Next Steps:\n";
    echo "  1. Go to POS\n";
    echo "  2. Add items to cart\n";
    echo "  3. Click 'Payment'\n";
    echo "  4. You should now see 'M-Pesa' as a payment option\n";
    echo "  5. Select M-Pesa to test STK push\n";
    echo "\n";
    echo "💡 If M-Pesa doesn't appear:\n";
    echo "  • Go to Settings → Business Settings → POS\n";
    echo "  • Check 'Payment Methods' section\n";
    echo "  • Ensure 'mpesa' is listed and enabled\n";
    echo "\n";
    
} catch (\Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "   File: " . $e->getFile() . ":" . $e->getLine() . "\n\n";
    echo "💡 Try adding manually:\n";
    echo "   1. Go to Settings → Business Settings → POS\n";
    echo "   2. Add 'mpesa' to payment methods\n";
    echo "   3. Save settings\n\n";
}
