<?php
/**
 * Fix Array Key Errors - M-Pesa Fuliza Package
 * Fixes "Undefined array key" errors in payment blade files
 * 
 * Run this after installation if you encounter array key errors
 */

class ArrayKeyFixer
{
    private $basePath;
    private $fixed = [];
    private $errors = [];

    public function __construct($basePath = null)
    {
        $this->basePath = $basePath ?: getcwd();
    }

    public function run()
    {
        $this->printHeader();
        
        echo "\n🔍 Checking for array key issues...\n";
        
        // Fix payment_modal.blade.php
        $this->fixPaymentModal();
        
        // Fix payment_row.blade.php
        $this->fixPaymentRow();
        
        // Fix payment_row_form.blade.php if exists
        $this->fixPaymentRowForm();
        
        $this->printSummary();
    }

    private function fixPaymentModal()
    {
        $file = $this->basePath . '/resources/views/sale_pos/partials/payment_modal.blade.php';
        
        if (!file_exists($file)) {
            echo "  ⚠️  payment_modal.blade.php not found\n";
            return;
        }

        $content = file_get_contents($file);
        $modified = false;

        // Fix: $pos_settings['enable_cash_denomination_on']
        if (strpos($content, "isset(\$pos_settings['enable_cash_denomination_on'])") === false) {
            if (preg_match("/\\\$pos_settings\['enable_cash_denomination_on'\]/", $content)) {
                $content = preg_replace(
                    "/if\s*\(\s*\\\$pos_settings\['enable_cash_denomination_on'\]\s*==/",
                    "if (isset(\$pos_settings['enable_cash_denomination_on']) && \$pos_settings['enable_cash_denomination_on'] ==",
                    $content
                );
                $modified = true;
            }
        }

        // Add M-Pesa modal include if missing
        if (strpos($content, "mpesa_payment_modal") === false) {
            $content = preg_replace(
                "/(@include\('sale_pos\.partials\.payment_row_form'[^\)]*\)\s*\))/",
                "$1\n@include('sale_pos.partials.mpesa_payment_modal')",
                $content
            );
            $modified = true;
        }

        if ($modified) {
            file_put_contents($file, $content);
            $this->fixed[] = 'payment_modal.blade.php';
            echo "  ✓ Fixed payment_modal.blade.php\n";
        } else {
            echo "  ℹ️  payment_modal.blade.php already fixed\n";
        }
    }

    private function fixPaymentRow()
    {
        $file = $this->basePath . '/resources/views/sale_pos/partials/payment_row.blade.php';
        
        if (!file_exists($file)) {
            echo "  ⚠️  payment_row.blade.php not found\n";
            return;
        }

        $content = file_get_contents($file);
        $modified = false;

        // Fix: $pos_settings['enable_cash_denomination_on']
        if (strpos($content, "isset(\$pos_settings['enable_cash_denomination_on'])") === false) {
            // Pattern 1: Direct array access
            $pattern1 = "/if\s*\(\s*\\\$pos_settings\['enable_cash_denomination_on'\]\s*==/";
            if (preg_match($pattern1, $content)) {
                $content = preg_replace(
                    $pattern1,
                    "if (isset(\$pos_settings['enable_cash_denomination_on']) && \$pos_settings['enable_cash_denomination_on'] ==",
                    $content
                );
                $modified = true;
            }

            // Pattern 2: In condition without isset
            $pattern2 = "/\\\$pos_settings\['enable_cash_denomination_on'\]\s*==/";
            if (preg_match($pattern2, $content) && !preg_match("/isset\([^)]*\['enable_cash_denomination_on'\]/", $content)) {
                $content = preg_replace(
                    $pattern2,
                    "isset(\$pos_settings['enable_cash_denomination_on']) && \$pos_settings['enable_cash_denomination_on'] ==",
                    $content
                );
                $modified = true;
            }
        }

        if ($modified) {
            file_put_contents($file, $content);
            $this->fixed[] = 'payment_row.blade.php';
            echo "  ✓ Fixed payment_row.blade.php\n";
        } else {
            echo "  ℹ️  payment_row.blade.php already fixed\n";
        }
    }

    private function fixPaymentRowForm()
    {
        $file = $this->basePath . '/resources/views/sale_pos/partials/payment_row_form.blade.php';
        
        if (!file_exists($file)) {
            return; // Optional file
        }

        $content = file_get_contents($file);
        $modified = false;

        // Fix any array key access without isset
        $arrayKeys = [
            'enable_cash_denomination_on',
            'cash_denominations',
            'amount',
            'method'
        ];

        foreach ($arrayKeys as $key) {
            $pattern = "/\\\$pos_settings\['$key'\](?!\s*\?)/";
            if (preg_match($pattern, $content) && strpos($content, "isset(\$pos_settings['$key'])") === false) {
                $content = preg_replace(
                    $pattern,
                    "(\$pos_settings['$key'] ?? null)",
                    $content
                );
                $modified = true;
            }
        }

        if ($modified) {
            file_put_contents($file, $content);
            $this->fixed[] = 'payment_row_form.blade.php';
            echo "  ✓ Fixed payment_row_form.blade.php\n";
        }
    }

    private function clearCache()
    {
        echo "\n🧹 Clearing application cache...\n";
        
        $commands = [
            'php artisan view:clear',
            'php artisan cache:clear',
            'php artisan config:clear'
        ];

        foreach ($commands as $cmd) {
            exec("cd {$this->basePath} && $cmd 2>&1", $output, $return);
            if ($return === 0) {
                echo "  ✓ " . explode(' ', $cmd)[2] . "\n";
            }
        }
    }

    private function printHeader()
    {
        echo "\n";
        echo "╔════════════════════════════════════════════════════════════╗\n";
        echo "║        Fix Array Key Errors - M-Pesa Fuliza v1.0.0        ║\n";
        echo "╚════════════════════════════════════════════════════════════╝\n";
    }

    private function printSummary()
    {
        echo "\n";
        echo "╔════════════════════════════════════════════════════════════╗\n";
        echo "║                   Fix Completed!                           ║\n";
        echo "╚════════════════════════════════════════════════════════════╝\n";
        echo "\n";

        if (!empty($this->fixed)) {
            echo "✅ Fixed Files:\n";
            foreach ($this->fixed as $file) {
                echo "  • $file\n";
            }
        }

        if (!empty($this->errors)) {
            echo "\n⚠️  Errors:\n";
            foreach ($this->errors as $error) {
                echo "  • $error\n";
            }
        }

        $this->clearCache();

        echo "\n✨ Array key errors should now be resolved!\n";
        echo "   Refresh your browser and try again.\n\n";
    }
}

// Run the fixer
$fixer = new ArrayKeyFixer();
$fixer->run();
