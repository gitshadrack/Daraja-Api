#!/usr/bin/env php
<?php
/**
 * M-Pesa Fuliza Integration Uninstaller
 * Removes M-Pesa Fuliza integration and restores backups
 * 
 * Usage: php uninstall-mpesa-fuliza.php
 */

class MpesaFulizaUninstaller
{
    private $baseDir;
    private $packageDir;
    private $storageDir;
    private $removed = [];
    private $errors = [];
    private $backupRestored = false;

    public function __construct()
    {
        $this->packageDir = __DIR__;
        $this->baseDir = dirname($this->packageDir);
        $this->storageDir = $this->baseDir . '/storage/mpesa-backups';
    }

    public function run()
    {
        $this->printHeader();
        
        // List available backups
        $backups = $this->listBackups();
        
        if (empty($backups)) {
            echo "⚠️  No backups found!\n";
            echo "   Uninstallation will remove M-Pesa files WITHOUT restoring previous versions.\n\n";
        } else {
            echo "📦 Available backups:\n";
            foreach ($backups as $idx => $backup) {
                echo "   " . ($idx + 1) . ". " . basename($backup) . "\n";
            }
            echo "\n";
        }
        
        // Confirm uninstallation
        if (!$this->confirm("⚠️  This will REMOVE M-Pesa Fuliza integration. Continue?")) {
            echo "❌ Uninstallation cancelled.\n";
            return false;
        }

        // Ask about backup restoration
        if (!empty($backups)) {
            if ($this->confirm("Restore files from most recent backup?")) {
                $this->restoreBackup(end($backups));
            }
        }

        // Uninstall steps
        echo "\n🗑️  Uninstalling M-Pesa Fuliza...\n\n";

        $this->removeFiles();
        $this->removeRoutes();
        $this->removeMigration();
        $this->removeEnvConfig();
        $this->removeComposerPackage();
        $this->clearCache();

        $this->printSummary();
        return true;
    }

    private function listBackups()
    {
        if (!is_dir($this->storageDir)) {
            return [];
        }

        $backups = glob($this->storageDir . '/*', GLOB_ONLYDIR);
        usort($backups, function($a, $b) {
            return filemtime($b) - filemtime($a);
        });

        return $backups;
    }

    private function restoreBackup($backupDir)
    {
        echo "📦 Restoring backup from " . basename($backupDir) . "...\n";

        $filesToRestore = [
            'app/Http/Controllers/MpesaController.php',
            'public/js/mpesa.js',
            'lang/en/lang_v1.php',
            'resources/views/sale_pos/partials/mpesa_payment_modal.blade.php',
            'resources/views/sale_pos/partials/payment_modal.blade.php',
            '.env',
        ];

        foreach ($filesToRestore as $file) {
            $backupFile = $backupDir . '/' . $file;
            $targetFile = $this->baseDir . '/' . $file;

            if (file_exists($backupFile)) {
                copy($backupFile, $targetFile);
                echo "  ✓ Restored: $file\n";
            }
        }

        $this->backupRestored = true;
        echo "\n";
    }

    private function removeFiles()
    {
        echo "🗑️  Removing M-Pesa files...\n";

        $filesToRemove = [
            'app/Http/Controllers/MpesaController.php',
            'public/js/mpesa.js',
            'resources/views/sale_pos/partials/mpesa_payment_modal.blade.php',
        ];

        foreach ($filesToRemove as $file) {
            $filePath = $this->baseDir . '/' . $file;
            if (file_exists($filePath)) {
                if (unlink($filePath)) {
                    echo "  ✓ Removed: $file\n";
                    $this->removed[] = $file;
                } else {
                    echo "  ✗ Failed to remove: $file\n";
                    $this->errors[] = "Failed to remove: $file";
                }
            }
        }
    }

    private function removeRoutes()
    {
        echo "\n🗑️  Removing M-Pesa routes...\n";

        $webRoutesFile = $this->baseDir . '/routes/web.php';
        if (!file_exists($webRoutesFile)) {
            echo "  ⚠️  routes/web.php not found\n";
            return;
        }

        $content = file_get_contents($webRoutesFile);
        
        // Remove M-Pesa routes sections
        $patterns = [
            '/\/\/ M-Pesa Routes.*?Route::prefix\(\'mpesa\'\).*?}\);/s',
            '/\/\/ M-Pesa Callback Routes.*?Route::prefix\(\'mpesa\'\).*?}\);/s',
            '/Route::prefix\(\'payment\'\).*?Route::post\(\'\/result\'.*?}\);/s',
        ];

        $modified = false;
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $content)) {
                $content = preg_replace($pattern, '', $content);
                $modified = true;
            }
        }

        if ($modified) {
            file_put_contents($webRoutesFile, $content);
            echo "  ✓ M-Pesa routes removed\n";
            $this->removed[] = "M-Pesa routes";
        } else {
            echo "  ℹ️  No M-Pesa routes found\n";
        }
    }

    private function removeMigration()
    {
        echo "\n🗑️  Checking for M-Pesa migration...\n";

        $migrationsDir = $this->baseDir . '/database/migrations';
        $migrations = glob($migrationsDir . '/*add_mpesa_columns_to_transaction_payments.php');

        if (empty($migrations)) {
            echo "  ℹ️  No M-Pesa migration found\n";
            return;
        }

        foreach ($migrations as $migration) {
            if ($this->confirm("Rollback migration " . basename($migration) . "?")) {
                chdir($this->baseDir);
                exec('php artisan migrate:rollback --step=1 2>&1', $output, $returnCode);
                
                if ($returnCode === 0) {
                    unlink($migration);
                    echo "  ✓ Migration rolled back and removed\n";
                    $this->removed[] = "M-Pesa migration";
                } else {
                    echo "  ⚠️  Migration rollback failed, but file removed\n";
                    unlink($migration);
                }
            }
        }
    }

    private function removeEnvConfig()
    {
        echo "\n🗑️  Removing M-Pesa .env configuration...\n";

        $envFile = $this->baseDir . '/.env';
        if (!file_exists($envFile)) {
            echo "  ⚠️  .env not found\n";
            return;
        }

        $content = file_get_contents($envFile);
        
        // Remove M-Pesa section
        $pattern = '/\n# M-Pesa Configuration.*?MPESA_ENVIRONMENT=.*?\n/s';
        if (preg_match($pattern, $content)) {
            $content = preg_replace($pattern, "\n", $content);
            file_put_contents($envFile, $content);
            echo "  ✓ M-Pesa .env configuration removed\n";
            $this->removed[] = ".env M-Pesa config";
        } else {
            echo "  ℹ️  No M-Pesa configuration found in .env\n";
        }
    }

    private function removeComposerPackage()
    {
        echo "\n🗑️  Checking composer package...\n";

        if ($this->confirm("Remove iankumu/mpesa composer package?")) {
            chdir($this->baseDir);
            exec('composer remove iankumu/mpesa 2>&1', $output, $returnCode);
            
            if ($returnCode === 0) {
                echo "  ✓ iankumu/mpesa package removed\n";
                $this->removed[] = "Composer package";
            } else {
                echo "  ⚠️  Failed to remove package (may not be installed)\n";
            }
        } else {
            echo "  ⏭️  Skipped composer package removal\n";
        }
    }

    private function clearCache()
    {
        echo "\n🧹 Clearing caches...\n";
        chdir($this->baseDir);
        exec('php artisan cache:clear 2>&1');
        exec('php artisan config:clear 2>&1');
        exec('php artisan view:clear 2>&1');
        exec('php artisan route:clear 2>&1');
        echo "  ✓ Caches cleared\n";
    }

    private function printHeader()
    {
        echo "\n";
        echo "╔════════════════════════════════════════════════════════════╗\n";
        echo "║    M-Pesa Fuliza Integration Uninstaller                  ║\n";
        echo "╚════════════════════════════════════════════════════════════╝\n";
        echo "\n";
    }

    private function printSummary()
    {
        echo "\n";
        echo "╔════════════════════════════════════════════════════════════╗\n";
        echo "║           Uninstallation Complete                          ║\n";
        echo "╚════════════════════════════════════════════════════════════╝\n";
        echo "\n";

        if (!empty($this->removed)) {
            echo "✅ Removed:\n";
            foreach ($this->removed as $item) {
                echo "  • $item\n";
            }
            echo "\n";
        }

        if ($this->backupRestored) {
            echo "📦 Previous files restored from backup\n\n";
        }

        if (!empty($this->errors)) {
            echo "⚠️  Errors:\n";
            foreach ($this->errors as $error) {
                echo "  • $error\n";
            }
            echo "\n";
        }

        echo "📋 Manual Steps:\n";
        echo "  1. Remove 'mpesa' from payment methods in Settings\n";
        echo "  2. Check routes/web.php for any remaining M-Pesa routes\n";
        echo "  3. Verify database - transaction_payments table may still have M-Pesa columns\n";
        echo "\n";

        echo "✨ M-Pesa Fuliza has been uninstalled\n\n";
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

// Run uninstaller
$uninstaller = new MpesaFulizaUninstaller();
$success = $uninstaller->run();
exit($success ? 0 : 1);
