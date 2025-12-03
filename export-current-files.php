#!/usr/bin/env php
<?php
/**
 * Export Current M-Pesa Files to Package
 * This script exports your current M-Pesa implementation into the package structure
 * 
 * Usage: php export-current-files.php
 */

class MpesaFileExporter
{
    private $baseDir;
    private $packageDir;
    private $filesDir;

    public function __construct()
    {
        $this->packageDir = __DIR__;
        $this->baseDir = dirname($this->packageDir);
        $this->filesDir = $this->packageDir . '/files';
    }

    public function export()
    {
        echo "\n📦 M-Pesa Fuliza Package Exporter\n";
        echo "==================================\n\n";

        // Create files directory structure
        $this->createDirectories();

        // Export files
        $files = [
            'app/Http/Controllers/MpesaController.php',
            'public/js/mpesa.js',
            'resources/views/sale_pos/partials/mpesa_payment_modal.blade.php',
        ];

        $exported = 0;
        $skipped = 0;

        foreach ($files as $file) {
            $source = $this->baseDir . '/' . $file;
            $dest = $this->filesDir . '/' . $file;

            if (!file_exists($source)) {
                echo "⚠️  Skipped (not found): $file\n";
                $skipped++;
                continue;
            }

            $destDir = dirname($dest);
            if (!is_dir($destDir)) {
                mkdir($destDir, 0755, true);
            }

            if (copy($source, $dest)) {
                echo "✓ Exported: $file\n";
                $exported++;
            } else {
                echo "✗ Failed: $file\n";
            }
        }

        // Export language additions
        $this->exportLanguageAdditions();

        // Create .env example
        $this->createEnvExample();

        // Create migration template
        $this->createMigrationTemplate();

        echo "\n📊 Summary:\n";
        echo "  Exported: $exported files\n";
        echo "  Skipped: $skipped files\n";
        echo "\n✅ Package export completed!\n";
        echo "📁 Location: {$this->filesDir}\n\n";
    }

    private function createDirectories()
    {
        $dirs = [
            $this->filesDir,
            $this->filesDir . '/app/Http/Controllers',
            $this->filesDir . '/public/js',
            $this->filesDir . '/resources/views/sale_pos/partials',
            $this->filesDir . '/lang/en',
            $this->filesDir . '/database/migrations',
        ];

        foreach ($dirs as $dir) {
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
        }
    }

    private function exportLanguageAdditions()
    {
        $additions = [
            'select_payment' => 'Select Payment',
            'completed_payments' => 'Completed Payments',
            'mpesa_orphan_help' => 'Select a completed M-Pesa payment to link to this sale',
            'link_payment' => 'Link Payment',
        ];

        $content = "<?php\n\nreturn " . var_export($additions, true) . ";\n";
        
        file_put_contents(
            $this->filesDir . '/lang/en/lang_v1_additions.php',
            $content
        );

        echo "✓ Exported: Language additions\n";
    }

    private function createEnvExample()
    {
        $content = <<<EOT
# M-Pesa Configuration
MPESA_CONSUMER_KEY=your_consumer_key_here
MPESA_CONSUMER_SECRET=your_consumer_secret_here
MPESA_SHORTCODE=174379
MPESA_PASSKEY=your_passkey_here
MPESA_CALLBACK_URL=https://yourdomain.com/mpesa/callback
MPESA_ENVIRONMENT=sandbox
EOT;

        file_put_contents($this->filesDir . '/.env.mpesa.example', $content);
        echo "✓ Created: .env.mpesa.example\n";
    }

    private function createMigrationTemplate()
    {
        $content = <<<'EOT'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddMpesaColumnsToTransactionPayments extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('transaction_payments', function (Blueprint $table) {
            // Check if columns don't already exist
            if (!Schema::hasColumn('transaction_payments', 'mpesa_receipt_number')) {
                $table->string('mpesa_receipt_number')->nullable()->after('card_number');
            }
            if (!Schema::hasColumn('transaction_payments', 'mpesa_transaction_id')) {
                $table->string('mpesa_transaction_id')->nullable()->after('mpesa_receipt_number');
            }
            if (!Schema::hasColumn('transaction_payments', 'mpesa_phone_number')) {
                $table->string('mpesa_phone_number')->nullable()->after('mpesa_transaction_id');
            }
            if (!Schema::hasColumn('transaction_payments', 'mpesa_amount')) {
                $table->decimal('mpesa_amount', 22, 4)->nullable()->after('mpesa_phone_number');
            }
            if (!Schema::hasColumn('transaction_payments', 'mpesa_status')) {
                $table->string('mpesa_status')->nullable()->after('mpesa_amount');
            }
            if (!Schema::hasColumn('transaction_payments', 'mpesa_response')) {
                $table->text('mpesa_response')->nullable()->after('mpesa_status');
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('transaction_payments', function (Blueprint $table) {
            $table->dropColumn([
                'mpesa_receipt_number',
                'mpesa_transaction_id',
                'mpesa_phone_number',
                'mpesa_amount',
                'mpesa_status',
                'mpesa_response',
            ]);
        });
    }
}
EOT;

        file_put_contents(
            $this->filesDir . '/database/migrations/add_mpesa_columns_to_transaction_payments.php',
            $content
        );

        echo "✓ Created: Migration template\n";
    }
}

// Run exporter
$exporter = new MpesaFileExporter();
$exporter->export();
