#!/usr/bin/env php
<?php
/**
 * M-Pesa Fuliza Integration Installer
 * Automates deployment of M-Pesa Fuliza features to existing UltimatePOS installation
 * 
 * Usage: php install-mpesa-fuliza.php
 */

class MpesaFulizaInstaller
{
    private $baseDir;
    private $packageDir;
    private $backupDir;
    private $errors = [];
    private $warnings = [];
    private $installed = [];

    public function __construct()
    {
        $this->packageDir = __DIR__;
        $this->baseDir = dirname($this->packageDir);
        $this->backupDir = $this->baseDir . '/storage/mpesa-backups/' . date('Y-m-d_H-i-s');
    }

    public function run($skipComposer = false)
    {
        $this->printHeader();
        
        // Pre-flight checks
        if (!$this->checkRequirements()) {
            $this->printErrors();
            return false;
        }

        // Check if composer package already exists
        $composerInstalled = $this->checkComposerPackage();
        
        // Confirm installation
        echo "Installation Options:\n";
        echo "  1. Full installation (includes composer package - may take 2-5 minutes)\n";
        echo "  2. Quick installation (skip composer, install manually later)\n";
        if ($composerInstalled) {
            echo "  ✓ Note: iankumu/mpesa is already installed\n";
        }
        echo "\n";
        
        if (!$this->confirm("Continue with installation?")) {
            echo "❌ Installation cancelled.\n";
            return false;
        }

        // Ask about composer installation if not already installed
        if (!$composerInstalled && !$skipComposer) {
            if (!$this->confirm("Include composer package installation? (No = faster but manual install needed)")) {
                $skipComposer = true;
            }
        }

        // Create backup
        echo "\n📦 Creating backup...\n";
        $this->createBackup();

        // Installation steps
        $steps = [];
        
        // Skip composer if requested or already installed
        if (!$skipComposer && !$composerInstalled) {
            $steps[] = 'installComposerPackage';
        } else {
            if ($composerInstalled) {
                echo "\n✓ Composer package already installed, skipping...\n";
                $this->installed[] = "Composer package: iankumu/mpesa (already installed)";
            } else {
                echo "\n⏭️  Skipping composer installation (install manually later)\n";
                $this->warnings[] = "Composer package skipped - run: composer require iankumu/mpesa:^1.3.6";
            }
        }
        
        $steps = array_merge($steps, [
            'copyControllerFile',
            'copyJavaScriptFile',
            'copyViewFile',
            'updateLanguageFile',
            'runMigrations',
            'updateEnvFile',
            'clearCache',
        ]);

        foreach ($steps as $step) {
            if (!$this->$step()) {
                $this->printErrors();
                $this->offerRollback();
                return false;
            }
        }

        $this->printSummary();
        return true;
    }

    private function printHeader()
    {
        echo "\n";
        echo "╔════════════════════════════════════════════════════════════╗\n";
        echo "║    M-Pesa Fuliza Integration Installer v1.0.0             ║\n";
        echo "║    UltimatePOS Enhancement Package                         ║\n";
        echo "╚════════════════════════════════════════════════════════════╝\n";
        echo "\n";
    }

    private function checkRequirements()
    {
        echo "🔍 Checking requirements...\n";

        $checks = [
            'PHP Version >= 7.4' => version_compare(PHP_VERSION, '7.4.0', '>='),
            'Laravel installation detected' => file_exists($this->baseDir . '/artisan'),
            'Package files exist' => file_exists($this->packageDir . '/files'),
            'Storage writable' => is_writable($this->baseDir . '/storage'),
            'Public writable' => is_writable($this->baseDir . '/public'),
        ];

        $allPassed = true;
        foreach ($checks as $check => $passed) {
            echo ($passed ? '  ✓' : '  ✗') . " $check\n";
            if (!$passed) {
                $this->errors[] = "Requirement failed: $check";
                $allPassed = false;
            }
        }

        return $allPassed;
    }

    private function checkComposerPackage()
    {
        $composerLock = $this->baseDir . '/composer.lock';
        if (file_exists($composerLock)) {
            $lock = json_decode(file_get_contents($composerLock), true);
            foreach ($lock['packages'] ?? [] as $package) {
                if ($package['name'] === 'iankumu/mpesa') {
                    return true;
                }
            }
        }
        return false;
    }

    private function createBackup()
    {
        if (!is_dir($this->backupDir)) {
            mkdir($this->backupDir, 0755, true);
        }

        $filesToBackup = [
            'app/Http/Controllers/MpesaController.php',
            'public/js/mpesa.js',
            'lang/en/lang_v1.php',
            'resources/views/sale_pos/partials/mpesa_payment_modal.blade.php',
            '.env',
        ];

        foreach ($filesToBackup as $file) {
            $source = $this->baseDir . '/' . $file;
            if (file_exists($source)) {
                $dest = $this->backupDir . '/' . $file;
                $destDir = dirname($dest);
                if (!is_dir($destDir)) {
                    mkdir($destDir, 0755, true);
                }
                copy($source, $dest);
                echo "  ✓ Backed up: $file\n";
            }
        }

        echo "  📁 Backup location: {$this->backupDir}\n";
    }

    private function installComposerPackage()
    {
        echo "\n📦 Installing iankumu/mpesa package...\n";

        // Check if already installed
        $composerLock = $this->baseDir . '/composer.lock';
        if (file_exists($composerLock)) {
            $lock = json_decode(file_get_contents($composerLock), true);
            foreach ($lock['packages'] ?? [] as $package) {
                if ($package['name'] === 'iankumu/mpesa') {
                    echo "  ✓ Package already installed (version {$package['version']})\n";
                    $this->installed[] = "Composer package: iankumu/mpesa (already installed)";
                    return true;
                }
            }
        }

        // Ask user if they want to skip (if taking too long)
        echo "  ⏳ This may take 2-5 minutes depending on your connection...\n";
        echo "  💡 TIP: You can install manually later with: composer require iankumu/mpesa:^1.3.6\n";
        echo "\n";
        
        if ($this->confirm("Install iankumu/mpesa now? (Recommended)")) {
            // Install package with progress indicator
            chdir($this->baseDir);
            
            echo "  ⏳ Installing... (this may take a few minutes)\n";
            echo "  📥 Downloading dependencies from Packagist...\n";
            
            // Run composer in background and show progress
            $descriptorspec = [
                0 => ["pipe", "r"],  // stdin
                1 => ["pipe", "w"],  // stdout
                2 => ["pipe", "w"]   // stderr
            ];
            
            $process = proc_open(
                'composer require iankumu/mpesa:^1.3.6 --no-interaction 2>&1',
                $descriptorspec,
                $pipes,
                $this->baseDir
            );

            if (is_resource($process)) {
                fclose($pipes[0]);
                
                // Show progress dots while waiting
                stream_set_blocking($pipes[1], false);
                $output = '';
                $lastDot = time();
                
                while (!feof($pipes[1])) {
                    $line = fgets($pipes[1]);
                    if ($line !== false) {
                        $output .= $line;
                        
                        // Show key progress messages
                        if (stripos($line, 'downloading') !== false) {
                            echo "  📥 Downloading...\n";
                        } elseif (stripos($line, 'installing') !== false) {
                            echo "  🔧 Installing...\n";
                        } elseif (stripos($line, 'generating') !== false) {
                            echo "  ⚙️  Generating autoload files...\n";
                        }
                    } else {
                        // Show progress dots
                        if (time() - $lastDot > 2) {
                            echo ".";
                            $lastDot = time();
                        }
                        usleep(100000); // 0.1 second
                    }
                }
                
                fclose($pipes[1]);
                fclose($pipes[2]);
                $returnCode = proc_close($process);
                
                echo "\n";

                if ($returnCode !== 0) {
                    $this->errors[] = "Failed to install iankumu/mpesa: " . $output;
                    echo "  ⚠️  Installation failed. You can:\n";
                    echo "      1. Run manually: composer require iankumu/mpesa:^1.3.6\n";
                    echo "      2. Continue without it (some features may not work)\n\n";
                    
                    if ($this->confirm("Continue installation without composer package?")) {
                        $this->warnings[] = "Composer package not installed - install manually";
                        return true;
                    }
                    return false;
                }

                echo "  ✓ Installed iankumu/mpesa\n";
                $this->installed[] = "Composer package: iankumu/mpesa";
                return true;
            } else {
                $this->errors[] = "Failed to start composer process";
                return false;
            }
        } else {
            echo "  ⏭️  Skipped composer package installation\n";
            echo "  ⚠️  Remember to run: composer require iankumu/mpesa:^1.3.6\n";
            $this->warnings[] = "Composer package installation skipped - install manually";
            return true;
        }
    }

    private function copyControllerFile()
    {
        echo "\n📝 Installing MpesaController...\n";

        $source = $this->packageDir . '/files/app/Http/Controllers/MpesaController.php';
        $dest = $this->baseDir . '/app/Http/Controllers/MpesaController.php';

        if (!file_exists($source)) {
            $this->errors[] = "Source file not found: $source";
            return false;
        }

        if (file_exists($dest)) {
            echo "  ⚠️  MpesaController already exists - will be overwritten\n";
        }

        $destDir = dirname($dest);
        if (!is_dir($destDir)) {
            mkdir($destDir, 0755, true);
        }

        if (!copy($source, $dest)) {
            $this->errors[] = "Failed to copy MpesaController.php";
            return false;
        }

        echo "  ✓ Installed MpesaController with Fuliza support\n";
        $this->installed[] = "Controller: MpesaController.php";
        return true;
    }

    private function copyJavaScriptFile()
    {
        echo "\n📝 Installing JavaScript files...\n";

        $source = $this->packageDir . '/files/public/js/mpesa.js';
        $dest = $this->baseDir . '/public/js/mpesa.js';

        if (!file_exists($source)) {
            $this->errors[] = "Source file not found: $source";
            return false;
        }

        $destDir = dirname($dest);
        if (!is_dir($destDir)) {
            mkdir($destDir, 0755, true);
        }

        if (!copy($source, $dest)) {
            $this->errors[] = "Failed to copy mpesa.js";
            return false;
        }

        echo "  ✓ Installed mpesa.js with background monitoring\n";
        $this->installed[] = "JavaScript: mpesa.js";
        return true;
    }

    private function copyViewFile()
    {
        echo "\n📝 Installing view files...\n";

        $source = $this->packageDir . '/files/resources/views/sale_pos/partials/mpesa_payment_modal.blade.php';
        $dest = $this->baseDir . '/resources/views/sale_pos/partials/mpesa_payment_modal.blade.php';

        if (!file_exists($source)) {
            $this->errors[] = "Source file not found: $source";
            return false;
        }

        $destDir = dirname($dest);
        if (!is_dir($destDir)) {
            mkdir($destDir, 0755, true);
        }

        if (!copy($source, $dest)) {
            $this->errors[] = "Failed to copy mpesa_payment_modal.blade.php";
            return false;
        }

        echo "  ✓ Installed enhanced M-Pesa payment modal\n";
        $this->installed[] = "View: mpesa_payment_modal.blade.php";
        return true;
    }

    private function updateLanguageFile()
    {
        echo "\n🌍 Updating language files...\n";

        $langFile = $this->baseDir . '/lang/en/lang_v1.php';
        $patchFile = $this->packageDir . '/files/lang/en/lang_v1_additions.php';

        if (!file_exists($langFile)) {
            $this->errors[] = "Language file not found: $langFile";
            return false;
        }

        if (!file_exists($patchFile)) {
            $this->errors[] = "Language patch file not found: $patchFile";
            return false;
        }

        // Load existing language file
        $existingContent = file_get_contents($langFile);
        $additions = include $patchFile;

        // Check if additions already exist
        $needsUpdate = false;
        foreach ($additions as $key => $value) {
            if (strpos($existingContent, "'$key'") === false) {
                $needsUpdate = true;
                break;
            }
        }

        if (!$needsUpdate) {
            echo "  ℹ️  Language keys already present\n";
            return true;
        }

        // Add new keys before the closing ];
        $newEntries = "\n    // M-Pesa Fuliza Integration\n";
        foreach ($additions as $key => $value) {
            $value = str_replace("'", "\\'", $value);
            $newEntries .= "    '$key' => '$value',\n";
        }

        $updatedContent = preg_replace(
            '/(\];)\s*$/',
            $newEntries . '$1',
            $existingContent
        );

        if (file_put_contents($langFile, $updatedContent) === false) {
            $this->errors[] = "Failed to update language file";
            return false;
        }

        echo "  ✓ Added " . count($additions) . " language keys\n";
        $this->installed[] = "Language: " . count($additions) . " new keys";
        return true;
    }

    private function runMigrations()
    {
        echo "\n🗄️  Running database migrations...\n";

        $migrationSource = $this->packageDir . '/files/database/migrations/add_mpesa_columns_to_transaction_payments.php';
        
        if (!file_exists($migrationSource)) {
            $this->warnings[] = "Migration file not found - may already be applied";
            echo "  ℹ️  No new migrations to run\n";
            return true;
        }

        // Copy migration with timestamp
        $timestamp = date('Y_m_d_His');
        $migrationDest = $this->baseDir . "/database/migrations/{$timestamp}_add_mpesa_columns_to_transaction_payments.php";
        
        copy($migrationSource, $migrationDest);

        chdir($this->baseDir);
        exec('php artisan migrate --force 2>&1', $output, $returnCode);

        if ($returnCode !== 0) {
            $this->errors[] = "Migration failed: " . implode("\n", $output);
            return false;
        }

        echo "  ✓ Database migrations completed\n";
        $this->installed[] = "Migration: add_mpesa_columns_to_transaction_payments";
        return true;
    }

    private function updateEnvFile()
    {
        echo "\n⚙️  Updating .env configuration...\n";

        $envFile = $this->baseDir . '/.env';
        $envExample = $this->packageDir . '/files/.env.mpesa.example';

        if (!file_exists($envFile)) {
            $this->errors[] = ".env file not found";
            return false;
        }

        $envContent = file_get_contents($envFile);
        $envAdditions = file_exists($envExample) ? file_get_contents($envExample) : $this->getDefaultEnvAdditions();

        // Check if M-Pesa config already exists
        if (strpos($envContent, 'MPESA_CONSUMER_KEY') !== false) {
            echo "  ℹ️  M-Pesa configuration already exists in .env\n";
            $this->warnings[] = "M-Pesa .env keys already present";
            return true;
        }

        // Append M-Pesa configuration
        $updatedContent = rtrim($envContent) . "\n\n" . $envAdditions;

        if (file_put_contents($envFile, $updatedContent) === false) {
            $this->errors[] = "Failed to update .env file";
            return false;
        }

        echo "  ✓ Added M-Pesa configuration to .env\n";
        echo "  ⚠️  IMPORTANT: Update .env with your actual M-Pesa credentials!\n";
        $this->installed[] = ".env: M-Pesa configuration added";
        return true;
    }

    private function clearCache()
    {
        echo "\n🧹 Clearing application cache...\n";

        chdir($this->baseDir);
        $commands = [
            'php artisan cache:clear',
            'php artisan config:clear',
            'php artisan view:clear',
            'php artisan route:clear',
        ];

        foreach ($commands as $cmd) {
            exec($cmd . ' 2>&1', $output, $returnCode);
            if ($returnCode === 0) {
                echo "  ✓ " . str_replace('php artisan ', '', $cmd) . "\n";
            }
        }

        $this->installed[] = "Cache cleared";
        return true;
    }

    private function getDefaultEnvAdditions()
    {
        return <<<EOT
# M-Pesa Configuration
MPESA_CONSUMER_KEY=your_consumer_key_here
MPESA_CONSUMER_SECRET=your_consumer_secret_here
MPESA_SHORTCODE=174379
MPESA_PASSKEY=your_passkey_here
MPESA_CALLBACK_URL=https://yourdomain.com/mpesa/callback
MPESA_ENVIRONMENT=sandbox
EOT;
    }

    private function printSummary()
    {
        echo "\n";
        echo "╔════════════════════════════════════════════════════════════╗\n";
        echo "║              Installation Completed Successfully!          ║\n";
        echo "╚════════════════════════════════════════════════════════════╝\n";
        echo "\n";

        echo "✅ Installed Components:\n";
        foreach ($this->installed as $item) {
            echo "  • $item\n";
        }

        if (!empty($this->warnings)) {
            echo "\n⚠️  Warnings:\n";
            foreach ($this->warnings as $warning) {
                echo "  • $warning\n";
            }
        }

        echo "\n📋 Next Steps:\n";
        echo "  1. Update .env with your M-Pesa credentials\n";
        echo "  2. Test in sandbox environment first\n";
        echo "  3. Verify callback URL is publicly accessible\n";
        echo "  4. Test Fuliza flow with delayed payments\n";

        echo "\n📁 Backup Location:\n";
        echo "  {$this->backupDir}\n";

        echo "\n✨ M-Pesa Fuliza integration is ready to use!\n\n";
    }

    private function printErrors()
    {
        if (empty($this->errors)) {
            return;
        }

        echo "\n❌ Installation Errors:\n";
        foreach ($this->errors as $error) {
            echo "  • $error\n";
        }
        echo "\n";
    }

    private function offerRollback()
    {
        if ($this->confirm("Would you like to rollback changes?")) {
            echo "\n🔄 Rolling back...\n";
            $this->rollback();
        }
    }

    private function rollback()
    {
        if (!is_dir($this->backupDir)) {
            echo "  ⚠️  No backup found to restore\n";
            return;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->backupDir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $item) {
            if ($item->isFile()) {
                $relativePath = substr($item->getPathname(), strlen($this->backupDir) + 1);
                $destPath = $this->baseDir . '/' . $relativePath;
                
                if (copy($item->getPathname(), $destPath)) {
                    echo "  ✓ Restored: $relativePath\n";
                }
            }
        }

        echo "  ✓ Rollback completed\n";
    }

    private function confirm($message)
    {
        echo "$message (y/n): ";
        $handle = fopen("php://stdin", "r");
        $line = fgets($handle);
        fclose($handle);
        return trim(strtolower($line)) === 'y';
    }
}

// Run installer
$installer = new MpesaFulizaInstaller();
$success = $installer->run();
exit($success ? 0 : 1);
