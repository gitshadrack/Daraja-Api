#!/usr/bin/env php
<?php
/**
 * Enable M-Pesa in BusinessLocation default_payment_accounts for all locations
 * Usage: php enable-mpesa-location-accounts.php
 */

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "\n🏧 Enabling M-Pesa in location payment accounts...\n\n";

$updated = 0;
foreach (\App\BusinessLocation::all() as $loc) {
    $json = $loc->default_payment_accounts ? json_decode($loc->default_payment_accounts, true) : [];
    if (!is_array($json)) { $json = []; }
    if (!isset($json['mpesa'])) {
        $json['mpesa'] = [
            'is_enabled' => 1,
            'account' => null,
        ];
        $loc->default_payment_accounts = json_encode($json);
        $loc->save();
        echo "  ✓ Updated location {$loc->name} (ID: {$loc->id})\n";
        $updated++;
    } elseif (empty($json['mpesa']['is_enabled'])) {
        $json['mpesa']['is_enabled'] = 1;
        $loc->default_payment_accounts = json_encode($json);
        $loc->save();
        echo "  ✓ Enabled for location {$loc->name} (ID: {$loc->id})\n";
        $updated++;
    } else {
        echo "  ℹ️  Already enabled: {$loc->name} (ID: {$loc->id})\n";
    }
}

echo "\nDone. Updated $updated location(s).\n\n";
