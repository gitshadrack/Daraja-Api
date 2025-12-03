#!/usr/bin/env php
<?php
/**
 * Quick M-Pesa Fuliza Integration Installer
 * Fast installation - skips composer package (install manually later)
 * 
 * Usage: php quick-install.php
 */

echo "\n";
echo "╔════════════════════════════════════════════════════════════╗\n";
echo "║    M-Pesa Fuliza QUICK Installer v1.0.0                   ║\n";
echo "║    (Skips composer - install manually later)               ║\n";
echo "╚════════════════════════════════════════════════════════════╝\n";
echo "\n";

$packageDir = __DIR__;
$baseDir = dirname($packageDir);
$backupDir = $baseDir . '/storage/mpesa-backups/quick-' . date('Y-m-d_H-i-s');

// Quick checksy
echo "🔍 Quick checks...\n";
$checks = [
    'Laravel' => file_exists($baseDir . '/artisan'),
    'Package files' => file_exists($packageDir . '/files'),
    'Storage writable' => is_writable($baseDir . '/storage'),
];

foreach ($checks as $check => $passed) {
    echo ($passed ? '  ✓' : '  ✗') . " $check\n";
    if (!$passed) {
        die("\n❌ Check failed: $check\n\n");
    }
}

// Confirm
echo "\n⚡ This will install M-Pesa Fuliza files (WITHOUT composer package)\n";
echo "   You'll need to run manually: composer require iankumu/mpesa:^1.3.6\n\n";
echo "Continue? (y/n): ";
$handle = fopen("php://stdin", "r");
$line = trim(fgets($handle));
fclose($handle);

if (strtolower($line) !== 'y') {
    die("❌ Cancelled\n\n");
}

// Create backup
echo "\n📦 Creating backup...\n";
if (!is_dir($backupDir)) {
    mkdir($backupDir, 0755, true);
}

$filesToBackup = [
    'app/Http/Controllers/MpesaController.php',
    'public/js/mpesa.js',
    'lang/en/lang_v1.php',
    'resources/views/sale_pos/partials/mpesa_payment_modal.blade.php',
    '.env',
];

foreach ($filesToBackup as $file) {
    $source = $baseDir . '/' . $file;
    if (file_exists($source)) {
        $dest = $backupDir . '/' . $file;
        $destDir = dirname($dest);
        if (!is_dir($destDir)) {
            mkdir($destDir, 0755, true);
        }
        copy($source, $dest);
    }
}
echo "  ✓ Backup created: $backupDir\n";

// Copy files
echo "\n📝 Installing files...\n";

$files = [
    'app/Http/Controllers/MpesaController.php',
    'public/js/mpesa.js',
    'resources/views/sale_pos/partials/mpesa_payment_modal.blade.php',
];

$installed = 0;
foreach ($files as $file) {
    $source = $packageDir . '/files/' . $file;
    $dest = $baseDir . '/' . $file;
    
    if (!file_exists($source)) {
        echo "  ⚠️  Source not found: $file\n";
        continue;
    }
    
    $destDir = dirname($dest);
    if (!is_dir($destDir)) {
        mkdir($destDir, 0755, true);
    }
    
    if (copy($source, $dest)) {
        echo "  ✓ $file\n";
        $installed++;
    } else {
        echo "  ✗ Failed: $file\n";
    }
}

// Update language file
echo "\n🌍 Updating language file...\n";
$langFile = $baseDir . '/lang/en/lang_v1.php';
$patchFile = $packageDir . '/files/lang/en/lang_v1_additions.php';

if (file_exists($langFile) && file_exists($patchFile)) {
    $existingContent = file_get_contents($langFile);
    $additions = include $patchFile;
    
    $needsUpdate = false;
    foreach ($additions as $key => $value) {
        if (strpos($existingContent, "'$key'") === false) {
            $needsUpdate = true;
            break;
        }
    }
    
    if ($needsUpdate) {
        $newEntries = "\n    // M-Pesa Fuliza Integration\n";
        foreach ($additions as $key => $value) {
            $value = str_replace("'", "\\'", $value);
            $newEntries .= "    '$key' => '$value',\n";
        }
        
        $updatedContent = preg_replace('/(\];)\s*$/', $newEntries . '$1', $existingContent);
        file_put_contents($langFile, $updatedContent);
        echo "  ✓ Added " . count($additions) . " language keys\n";
    } else {
        echo "  ℹ️  Language keys already present\n";
    }
}

// Copy migration
echo "\n🗄️  Installing migration...\n";
$migrationSource = $packageDir . '/files/database/migrations/add_mpesa_columns_to_transaction_payments.php';
if (file_exists($migrationSource)) {
    $timestamp = date('Y_m_d_His');
    $migrationDest = $baseDir . "/database/migrations/{$timestamp}_add_mpesa_columns_to_transaction_payments.php";
    copy($migrationSource, $migrationDest);
    echo "  ✓ Migration copied\n";
}

// Run migration
chdir($baseDir);
exec('php artisan migrate --force 2>&1', $output, $returnCode);
if ($returnCode === 0) {
    echo "  ✓ Migration completed\n";
} else {
    echo "  ⚠️  Migration may have failed (check manually)\n";
}

// Update .env
echo "\n⚙️  Updating .env...\n";
$envFile = $baseDir . '/.env';
$envContent = file_get_contents($envFile);

if (strpos($envContent, 'MPESA_CONSUMER_KEY') === false) {
    $envAdditions = "\n\n# M-Pesa Configuration\n";
    $envAdditions .= "MPESA_CONSUMER_KEY=your_consumer_key_here\n";
    $envAdditions .= "MPESA_CONSUMER_SECRET=your_consumer_secret_here\n";
    $envAdditions .= "MPESA_SHORTCODE=174379\n";
    $envAdditions .= "MPESA_PASSKEY=your_passkey_here\n";
    $envAdditions .= "MPESA_CALLBACK_URL=https://yourdomain.com/mpesa/callback\n";
    $envAdditions .= "MPESA_ENVIRONMENT=sandbox\n";
    
    file_put_contents($envFile, rtrim($envContent) . $envAdditions);
    echo "  ✓ Added M-Pesa configuration\n";
} else {
    echo "  ℹ️  M-Pesa config already exists\n";
}

// Clear cache
echo "\n🧹 Clearing cache...\n";
exec('php artisan cache:clear 2>&1');
exec('php artisan config:clear 2>&1');
exec('php artisan view:clear 2>&1');
echo "  ✓ Cache cleared\n";

// Summary
echo "\n";
echo "╔════════════════════════════════════════════════════════════╗\n";
echo "║              Quick Installation Complete! ⚡                ║\n";
echo "╚════════════════════════════════════════════════════════════╝\n";
echo "\n";

echo "✅ Installed:\n";
echo "  • $installed core files\n";
echo "  • Language translations\n";
echo "  • Database migration\n";
echo "  • .env configuration\n";
echo "\n";

echo "⚠️  IMPORTANT - Manual Steps Required:\n";
echo "  1. Install composer package:\n";
echo "     composer require iankumu/mpesa:^1.3.6\n";
echo "\n";
echo "  2. Update .env with your M-Pesa credentials\n";
echo "\n";
echo "  3. Clear cache again:\n";
echo "     php artisan cache:clear\n";
echo "\n";

echo "📁 Backup location:\n";
echo "  $backupDir\n";
echo "\n";

echo "✨ Installation took " . round(microtime(true) - $_SERVER['REQUEST_TIME_FLOAT'], 2) . " seconds\n\n";
