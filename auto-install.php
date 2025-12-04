#!/usr/bin/env php
<?php
/**
 * Automated M-Pesa Fuliza Integration Installer v2.0
 * Non-interactive with flags, idempotent, and robust error handling.
 * 
 * Version 2.0 Changes:
 * - Fixed M-Pesa button visibility (orange color with CSS !important)
 * - Fixed DataTables reinitialization error
 * - Added comprehensive language translations
 * - Implemented orphan payment linking functionality
 * - Fixed M-Pesa API authentication (direct HTTP calls instead of facade)
 * - Added M-Pesa settings UI for per-business configuration
 * - Fixed STK Push and status check endpoints
 *
 * Usage examples:
 *   php auto-install.php --verbose
 *   php auto-install.php --dry-run
 *   php auto-install.php --skip-migrate --no-cache-clear
 *   php auto-install.php --log="storage/mpesa-logs/custom.log"
 *
 * Flags:
 *   --help              Show help
 *   --verbose           Verbose output
 *   --dry-run           Do not write any changes, just show actions
 *   --skip-backup       Do not create backup
 *   --skip-migrate      Do not run database migrations
 *   --no-cache-clear    Do not clear Laravel caches
 *   --add-routes[=0|1]  Also add M-Pesa routes using add-mpesa-routes.php (default 1)
 *   --log[=PATH]        Write log to file (default: storage/mpesa-logs/install-YYYYmmdd_HHMMSS.log)
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');

$startedAt = microtime(true);
$packageDir = __DIR__;
$baseDir = getcwd(); // Use current working directory as the target Laravel project

// ---- Args / Options ----
$longopts = [
    'help', 'verbose', 'dry-run', 'skip-backup', 'skip-migrate', 'no-cache-clear', 'add-routes::', 'log::'
];
$opts = function_exists('getopt') ? getopt('', $longopts) : [];

if (isset($opts['help'])) {
    echo "\nM-Pesa Fuliza AUTO Installer\n\n";
    echo "Usage: php auto-install.php [--verbose] [--dry-run] [--skip-backup] [--skip-migrate] [--no-cache-clear] [--add-routes[=0|1]] [--log=PATH]\n\n";
    exit(0);
}

$VERBOSE = isset($opts['verbose']);
$DRY_RUN = isset($opts['dry-run']);
$SKIP_BACKUP = isset($opts['skip-backup']);
$SKIP_MIGRATE = isset($opts['skip-migrate']);
$NO_CACHE_CLEAR = isset($opts['no-cache-clear']);
$ADD_ROUTES = array_key_exists('add-routes', $opts) ? (intval($opts['add-routes']) !== 0) : true;

$logDirDefault = $baseDir . '/storage/mpesa-logs';
if (!is_dir($logDirDefault)) { @mkdir($logDirDefault, 0755, true); }
$logFile = isset($opts['log']) && $opts['log'] !== false && $opts['log'] !== ''
    ? (is_string($opts['log']) ? $opts['log'] : ($logDirDefault . '/install.log'))
    : ($logDirDefault . '/install-' . date('Ymd_His') . '.log');

// ---- Logging helpers ----
function log_line($msg, $alsoEcho = true) {
    global $logFile;
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $msg . "\n";
    @file_put_contents($logFile, $line, FILE_APPEND | LOCK_EX);
    if ($alsoEcho) echo $msg . "\n";
}
function v($msg) { global $VERBOSE; if ($VERBOSE) log_line($msg); }
function info($msg) { log_line($msg); }
function warn($msg) { log_line('WARN: ' . $msg); }
function error_out($msg, $code = 1) { log_line('ERROR: ' . $msg); exit($code); }

function ensure_dir($dir) { if (!is_dir($dir)) { if (!@mkdir($dir, 0755, true) && !is_dir($dir)) { error_out("Failed to create dir: $dir"); } } }

function files_are_equal($a, $b) {
    if (!file_exists($a) || !file_exists($b)) return false;
    if (filesize($a) !== filesize($b)) return false;
    return sha1_file($a) === sha1_file($b);
}

function safe_copy($src, $dst, $dryRun = false) {
    $dstDir = dirname($dst);
    ensure_dir($dstDir);
    if ($dryRun) return true;
    
    // Create backup if destination exists and no backup exists yet
    if (file_exists($dst)) {
        $backup = $dst . '.bak';
        if (!file_exists($backup)) {
            copy($dst, $backup);
        }
    }
    
    return @copy($src, $dst);
}

function run_cmd($cmd, $cwd = null) {
    $desc = [1 => ['pipe','w'], 2 => ['pipe','w']];
    $proc = proc_open($cmd, $desc, $pipes, $cwd ?: null);
    $stdout = '';
    $stderr = '';
    $code = 1;
    if (is_resource($proc)) {
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        foreach ($pipes as $p) { @fclose($p); }
        $code = proc_close($proc);
    }
    return [$code, $stdout, $stderr];
}

function file_contains($file, $needle) { return file_exists($file) && strpos(file_get_contents($file), $needle) !== false; }

echo "\n";
echo "╔════════════════════════════════════════════════════════════╗\n";
echo "║    M-Pesa Fuliza AUTO Installer v1.1.0                    ║\n";
echo "║    Non-interactive, idempotent, with robust logging        ║\n";
echo "╚════════════════════════════════════════════════════════════╝\n";
echo "\n";

v("Log file: $logFile");

// ---- Pre-checks ----
info("🔍 Quick checks...");
$checks = [
    'Laravel (artisan)' => file_exists($baseDir . '/artisan'),
    'Package files' => file_exists($packageDir . '/files'),
    'Storage dir exists' => is_dir($baseDir . '/storage'),
    'Storage writable' => is_writable($baseDir . '/storage'),
];
foreach ($checks as $check => $passed) {
    info(($passed ? '  ✓' : '  ✗') . " $check");
    if (!$passed) {
        error_out("Check failed: $check");
    }
}

// Prepare backup dir
$backupDir = $baseDir . '/storage/mpesa-backups/auto-' . date('Y-m-d_H-i-s');
if ($SKIP_BACKUP) {
    info("\n📦 Skipping backup (--skip-backup)");
} else {
    info("\n📦 Creating backup...");
    if (!$DRY_RUN) ensure_dir($backupDir);
    $filesToBackup = [
        'app/Http/Controllers/MpesaController.php',
        'public/js/mpesa.js',
        'lang/en/lang_v1.php',
        'resources/views/sale_pos/partials/mpesa_payment_modal.blade.php',
        '.env',
    ];
    foreach ($filesToBackup as $file) {
        $src = $baseDir . '/' . $file;
        if (file_exists($src)) {
            $dst = $backupDir . '/' . $file;
            if (!safe_copy($src, $dst, $DRY_RUN)) warn("Failed to backup $file");
        }
    }
    info("  ✓ Backup location: $backupDir");
}

// Copy files
info("\n📝 Installing files...");
$files = [
    'app/Http/Controllers/MpesaController.php',
    'app/Http/Controllers/SellPosController.php',
    'public/js/mpesa.js',
    'public/css/mpesa-button-fix.css',
    'resources/views/sale_pos/partials/mpesa_payment_modal.blade.php',
    'resources/views/sale_pos/partials/pos_form_actions.blade.php',
    'resources/views/report/mpesa_report.blade.php',
    'resources/views/mpesa/settings.blade.php',
    'resources/views/business/partials/settings_mpesa.blade.php',
];
$installed = 0;
foreach ($files as $file) {
    $source = $packageDir . '/files/' . $file;
    $dest = $baseDir . '/' . $file;
    if (!file_exists($source)) { warn("  ⚠️  Source not found: $file"); continue; }
    if (file_exists($dest) && files_are_equal($source, $dest)) { v("  ≈ Unchanged: $file"); continue; }
    if (safe_copy($source, $dest, $DRY_RUN)) { info("  ✓ $file"); $installed++; } else { warn("  ✗ Failed: $file"); }
}

// Patch mpesa.js to add modal fallback and guard variables if not already present
info("\n🔧 Patching mpesa.js for modal fallback and guard variables...");
$mpesaJsFile = $baseDir . '/public/js/mpesa.js';
if (file_exists($mpesaJsFile)) {
    $jsContent = file_get_contents($mpesaJsFile);
    $modified = false;
    
    // 1. Add guard variables and function if missing
    if (strpos($jsContent, 'var mpesaFinalizeGuardEnabled') === false) {
        $guardCode = "// M-Pesa finalize guard (optional feature)\nvar mpesaFinalizeGuardEnabled = (typeof mpesaFinalizeGuardEnabled !== \"undefined\") ? mpesaFinalizeGuardEnabled : false;\nfunction setFinalizeEnabled(enabled) {\n    var finalizeButtons = $(\"#pos-finalize, .pos-finalize-btn\");\n    if (enabled) {\n        finalizeButtons.prop(\"disabled\", false).removeClass(\"disabled\");\n    } else {\n        finalizeButtons.prop(\"disabled\", true).addClass(\"disabled\");\n    }\n}\n\n";
        // Insert after $(document).ready(function() {
        $jsContent = preg_replace('/(\$\(document\)\.ready\(function\(\)\s*\{\s*)/', "$1\n$guardCode", $jsContent, 1);
        $modified = true;
        info("  ✓ Added guard variables and setFinalizeEnabled function");
    } else {
        info("  ℹ️  Guard variables already present");
    }
    
    // 2. Add modal fallback if missing
    if (strpos($jsContent, 'mpesa_modal_backdrop') === false) {
        $pattern = "/(\$\('#mpesa_payment_modal'\)\.modal\('show'\);)/";
        $replacement = "if (\$.fn && \$.fn.modal) {\n            \$('#mpesa_payment_modal').modal('show');\n        } else {\n            // Fallback: force-show modal if Bootstrap modal plugin is unavailable\n            var \$m = \$('#mpesa_payment_modal');\n            \$m.removeClass('fade').show();\n            // Add basic backdrop\n            if (\$('#mpesa_modal_backdrop').length === 0) {\n                \$('body').append('<div id=\"mpesa_modal_backdrop\" style=\"position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:1040;\"></div>');\n            }\n            // Close handlers\n            \$m.find('[data-dismiss=\"modal\"], .close').off('click.mpesaClose').on('click.mpesaClose', function(){\n                \$m.hide();\n                \$('#mpesa_modal_backdrop').remove();\n            });\n        }";
        $patched = preg_replace($pattern, $replacement, $jsContent);
        if ($patched !== $jsContent) {
            $jsContent = $patched;
            $modified = true;
            info("  ✓ Added modal fallback logic");
        } else {
            info("  ℹ️  Modal fallback pattern not found or already patched");
        }
    } else {
        info("  ℹ️  Modal fallback already present");
    }
    
    if ($modified && !$DRY_RUN) {
        file_put_contents($mpesaJsFile, $jsContent, LOCK_EX);
    }
} else {
    warn("  ⚠️  mpesa.js not found for patching");
}

// Update language file
info("\n🌍 Updating language file...");
$langFile = $baseDir . '/lang/en/lang_v1.php';
$patchFile = $packageDir . '/files/lang/en/lang_v1_additions.php';
if (file_exists($langFile) && file_exists($patchFile)) {
    $existingContent = file_get_contents($langFile);
    $additions = include $patchFile;
    $needsUpdate = false;
    foreach ($additions as $key => $value) {
        if (strpos($existingContent, "'$key'") === false) { $needsUpdate = true; break; }
    }
    if ($needsUpdate) {
        $newEntries = ",\n    // M-Pesa Fuliza Integration\n";
        foreach ($additions as $key => $value) { $value = str_replace("'", "\\'", $value); $newEntries .= "    '$key' => '$value',\n"; }
        $updatedContent = preg_replace('/(\];)\s*$/', $newEntries . '$1', $existingContent);
        if (!$DRY_RUN) file_put_contents($langFile, $updatedContent, LOCK_EX);
        info("  ✓ Language keys updated");
    } else {
        info("  ℹ️  Language keys already present");
    }
    // Lint language file to catch syntax errors early
    if (!$DRY_RUN) {
        [$lrc, $lout, $lerr] = run_cmd('php -l ' . escapeshellarg($langFile));
        if ($lrc !== 0) {
            warn("  ⚠️  Language file lint failed. Please review $langFile");
            v($lout . $lerr);
        }
    }
} else {
    warn("  ⚠️  Language file or patch not found");
}

// Ensure .env exists
$envFile = $baseDir . '/.env';
if (!file_exists($envFile)) {
    $envExample = $baseDir . '/.env.example';
    if (file_exists($envExample)) {
        info("\n📄 .env not found; creating from .env.example");
        if (!safe_copy($envExample, $envFile, $DRY_RUN)) warn("Failed to create .env from example");
    } else {
        warn("\n⚠️  .env not found and .env.example missing");
    }
}

// Copy migration (only if not exists)
info("\n🗄️  Installing migration...");
$migrationSource = $packageDir . '/files/database/migrations/add_mpesa_columns_to_transaction_payments.php';
$migrationDir = $baseDir . '/database/migrations';
$existingMigration = false;
if (is_dir($migrationDir)) {
    $existingFiles = glob($migrationDir . '/*_add_mpesa_columns_to_transaction_payments.php');
    if (!empty($existingFiles)) { $existingMigration = true; info("  ℹ️  Migration already exists"); }
}
if (!$existingMigration && file_exists($migrationSource)) {
    $timestamp = date('Y_m_d_His');
    $migrationDest = $baseDir . "/database/migrations/{$timestamp}_add_mpesa_columns_to_transaction_payments.php";
    if (safe_copy($migrationSource, $migrationDest, $DRY_RUN)) info("  ✓ Migration copied"); else warn("  ✗ Failed to copy migration");
}

// Optionally add routes
if ($ADD_ROUTES) {
    info("\n🛣️  Adding routes (add-mpesa-routes.php)...");
    $routeScript = $packageDir . '/add-mpesa-routes.php';
    if (file_exists($routeScript)) {
        if ($DRY_RUN) { info("  ✓ (dry-run) Would run routes script"); }
        else {
            [$rc, $out, $err] = run_cmd('php ' . escapeshellarg($routeScript), $packageDir);
            if ($rc === 0) { info("  ✓ Routes script completed"); v(trim($out)); if ($err) v("stderr: " . trim($err)); }
            else { warn("  ⚠️  Routes script exited with code $rc"); v(trim($out)); if ($err) v("stderr: " . trim($err)); }
        }
    } else {
        warn("  ⚠️  add-mpesa-routes.php not found");
    }
} else {
    info("\n🛣️  Skipping routes (--add-routes=0)");
}

// Add M-Pesa report to sidebar menu
info("\n📋 Adding M-Pesa report to sidebar menu...");
$sidebarFile = $baseDir . '/app/Http/Middleware/AdminSidebarMenu.php';
if (file_exists($sidebarFile)) {
    $sidebarContent = file_get_contents($sidebarFile);
    
    // Check if M-Pesa report menu already exists
    if (strpos($sidebarContent, 'getMpesaReport') !== false) {
        info("  ℹ️  M-Pesa report already in sidebar menu");
    } else {
        // Find the sell payment report line to insert after it
        $pattern = '/([\s]*\$sub->url\(\s*\n?\s*action\(\[\\\\App\\\\Http\\\\Controllers\\\\ReportController::class,\s*[\'"]sellPaymentReport[\'"]\]\),\s*\n?\s*__\([\'"]lang_v1\.sell_payment_report[\'"]\),\s*\n?\s*\[[^\]]*\]\s*\n?\s*\);)/';
        
        if (preg_match($pattern, $sidebarContent, $matches)) {
            $mpesaMenuItem = "\n\n                            \$sub->url(\n" .
                           "                                action([\\App\\Http\\Controllers\\ReportController::class, 'getMpesaReport']),\n" .
                           "                                __('lang_v1.mpesa_report'),\n" .
                           "                                ['icon' => '', 'active' => request()->segment(2) == 'mpesa-report']\n" .
                           "                            );";
            
            $replacement = $matches[0] . $mpesaMenuItem;
            $newContent = preg_replace($pattern, $replacement, $sidebarContent, 1);
            
            if ($newContent && $newContent !== $sidebarContent) {
                if ($DRY_RUN) {
                    info("  ✓ (dry-run) Would add M-Pesa report menu item");
                } else {
                    // Create backup
                    $backupFile = $sidebarFile . '.bak';
                    if (!file_exists($backupFile)) {
                        copy($sidebarFile, $backupFile);
                    }
                    
                    if (file_put_contents($sidebarFile, $newContent)) {
                        info("  ✓ M-Pesa report added to sidebar menu");
                    } else {
                        warn("  ⚠️  Failed to update sidebar menu");
                    }
                }
            } else {
                warn("  ⚠️  Could not modify sidebar content");
            }
        } else {
            warn("  ⚠️  Could not find sell payment report section in sidebar");
        }
    }
} else {
    warn("  ⚠️  AdminSidebarMenu.php not found");
}

// Add M-Pesa tab to business settings
info("\n⚙️  Adding M-Pesa to business settings...");
$settingsFile = $baseDir . '/resources/views/business/settings.blade.php';
if (file_exists($settingsFile)) {
    $settingsContent = file_get_contents($settingsFile);
    
    // Check if M-Pesa tab already exists (check for include, not just text)
    if (strpos($settingsContent, "include('business.partials.settings_mpesa')") !== false) {
        info("  ℹ️  M-Pesa already in business settings");
    } else {
        // Add M-Pesa to tab menu (after Modules)
        $menuPattern = '/(<a href="#" class="list-group-item text-center[^>]*>@lang\([\'"]lang_v1\.modules[\'"]\)<\/a>)/';
        if (preg_match($menuPattern, $settingsContent, $matches)) {
            $mpesaMenuItem = $matches[0] . "\n                    <a href=\"#\" class=\"list-group-item text-center tw-font-bold tw-text-sm md:tw-text-base\">M-Pesa</a>";
            $newContent = preg_replace($menuPattern, $mpesaMenuItem, $settingsContent, 1);
            
            // Add M-Pesa tab content (BEFORE settings_custom_labels to match menu order)
            $contentPattern = '/(@include\([\'"]business\.partials\.settings_modules[\'"]\)[^\n]*\n[^\n]*<!--[^>]*-->[^\n]*\n)(\s*)(@include\([\'"]business\.partials\.settings_custom_labels[\'"]\))/';
            if (preg_match($contentPattern, $newContent, $matches2)) {
                $mpesaTabContent = $matches2[1] . $matches2[2] . "@include('business.partials.settings_mpesa')\n" . $matches2[2] . $matches2[3];
                $newContent = preg_replace($contentPattern, $mpesaTabContent, $newContent, 1);
                
                if ($newContent && $newContent !== $settingsContent) {
                    if ($DRY_RUN) {
                        info("  ✓ (dry-run) Would add M-Pesa to business settings");
                    } else {
                        // Create backup
                        $backupFile = $settingsFile . '.bak';
                        if (!file_exists($backupFile)) {
                            copy($settingsFile, $backupFile);
                        }
                        
                        if (file_put_contents($settingsFile, $newContent)) {
                            info("  ✓ M-Pesa tab added to business settings");
                        } else {
                            warn("  ⚠️  Failed to update business settings");
                        }
                    }
                } else {
                    warn("  ⚠️  Could not modify settings content");
                }
            } else {
                warn("  ⚠️  Could not find settings_modules/custom_labels section");
            }
        } else {
            warn("  ⚠️  Could not find modules menu item");
        }
    }
} else {
    warn("  ⚠️  business/settings.blade.php not found");
}

// Run migration
if ($SKIP_MIGRATE) {
    info("\n🚀 Skipping migration (--skip-migrate)");
} else {
    info("\n🚀 Running migration...");
    if (!file_exists($baseDir . '/vendor/autoload.php')) {
        warn("  ⚠️  vendor/autoload.php not found; migrations may fail. Run 'composer install'.");
    }
    if ($DRY_RUN) {
        info("  ✓ (dry-run) Would run: php artisan migrate --force");
    } else {
        [$rc, $out, $err] = run_cmd('php artisan migrate --force', $baseDir);
        if ($rc === 0) { info("  ✓ Migration completed successfully"); v(trim($out)); }
        else { warn("  ⚠️  Migration failed with code $rc"); v(trim($out)); if ($err) v("stderr: " . trim($err)); }
    }
}

// Update .env with M-Pesa keys if missing
info("\n⚙️  Updating .env...");
$envContent = file_exists($envFile) ? file_get_contents($envFile) : '';
if (strpos($envContent, 'MPESA_CONSUMER_KEY') === false) {
    $envAdditions = "\n\n# M-Pesa Configuration\n" .
        "MPESA_CONSUMER_KEY=your_consumer_key_here\n" .
        "MPESA_CONSUMER_SECRET=your_consumer_secret_here\n" .
        "MPESA_SHORTCODE=174379\n" .
        "MPESA_PASSKEY=your_passkey_here\n" .
        "MPESA_CALLBACK_URL=https://yourdomain.com/mpesa/callback\n" .
        "MPESA_ENVIRONMENT=sandbox\n";
    if ($DRY_RUN) { info("  ✓ (dry-run) Would append M-Pesa config to .env"); }
    else { file_put_contents($envFile, rtrim($envContent) . $envAdditions, LOCK_EX); info("  ✓ Added M-Pesa configuration"); }
} else {
    info("  ℹ️  M-Pesa config already exists");
}

// Ensure mpesa.js is included on POS page and M-Pesa modal is rendered
info("\n🧩 Ensuring mpesa.js, M-Pesa CSS, and M-Pesa modal in POS view...");
$posCreateView = $baseDir . '/resources/views/sale_pos/create.blade.php';
if (file_exists($posCreateView)) {
    // Create backup if not exists
    $posCreateBackup = $posCreateView . '.bak';
    if (!file_exists($posCreateBackup)) {
        copy($posCreateView, $posCreateBackup);
        info("  ✓ Created backup: sale_pos/create.blade.php.bak");
    }
    
    $content = file_get_contents($posCreateView);
    $modified = false;
    
    // Add mpesa CSS if missing
    if (strpos($content, "css/mpesa-button-fix.css") === false) {
        $cssInsertion = "\n    <link rel=\"stylesheet\" href=\"{{ asset('css/mpesa-button-fix.css?v=' . \$asset_v) }}\">";
        $anchor = "@section('css')";
        $pos = strpos($content, $anchor);
        if ($pos !== false) {
            $lineEnd = strpos($content, "\n", $pos);
            $content = substr($content, 0, $lineEnd) . $cssInsertion . substr($content, $lineEnd);
            $modified = true;
            info("  ✓ Injected M-Pesa CSS into POS view");
        } else {
            warn("  ⚠️  Could not find a safe anchor to include M-Pesa CSS");
        }
    } else {
        info("  ℹ️  M-Pesa CSS already included");
    }
    
    // Add mpesa.js if missing
    if (strpos($content, "js/mpesa.js") === false) {
        $insertion = "\n    <script src=\"{{ asset('js/mpesa.js?v=' . \$asset_v) }}\"></script>";
        $anchor = "js/opening_stock.js";
        $pos = strpos($content, $anchor);
        if ($pos !== false) {
            $lineEnd = strpos($content, "\n", $pos);
            $content = substr($content, 0, $lineEnd) . $insertion . substr($content, $lineEnd);
            $modified = true;
            info("  ✓ Injected mpesa.js into POS view");
        } else {
            $needle = "@include('sale_pos.partials.keyboard_shortcuts')";
            $pos2 = strpos($content, $needle);
            if ($pos2 !== false) {
                $content = substr($content, 0, $pos2) . $insertion . "\n" . substr($content, $pos2);
                $modified = true;
                info("  ✓ Appended mpesa.js include");
            } else {
                warn("  ⚠️  Could not find a safe anchor to include mpesa.js; please add manually");
            }
        }
    } else {
        info("  ℹ️  mpesa.js already included");
    }
    
    // Add M-Pesa modal include if missing
    if (strpos($content, "mpesa_payment_modal") === false) {
        $modalInclude = "\n\n                                    @include('sale_pos.partials.mpesa_payment_modal')";
        $anchor = "@include('sale_pos.partials.payment_modal')";
        $pos = strpos($content, $anchor);
        if ($pos !== false) {
            $lineEnd = strpos($content, "\n", $pos + strlen($anchor));
            $content = substr($content, 0, $lineEnd) . $modalInclude . substr($content, $lineEnd);
            $modified = true;
            info("  ✓ Added M-Pesa modal include to POS view");
        } else {
            warn("  ⚠️  Could not find payment_modal anchor to add M-Pesa modal; please add manually");
        }
    } else {
        info("  ℹ️  M-Pesa modal already included");
    }
    
    if ($modified && !$DRY_RUN) {
        file_put_contents($posCreateView, $content, LOCK_EX);
    }
} else {
    warn("  ⚠️  POS view not found: $posCreateView");
}

// Enable M-Pesa for all locations via default_payment_accounts
info("\n🏧 Enabling M-Pesa in BusinessLocation accounts...");
if (!$DRY_RUN) {
    try {
        $autoload = $baseDir . '/vendor/autoload.php';
        if (file_exists($autoload)) {
            require_once $autoload;
            $app = require_once $baseDir . '/bootstrap/app.php';
            $kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
            $kernel->bootstrap();

            $locs = \App\BusinessLocation::all();
            foreach ($locs as $loc) {
                $json = $loc->default_payment_accounts ? json_decode($loc->default_payment_accounts, true) : [];
                if (!is_array($json)) { $json = []; }
                if (!isset($json['mpesa']) || empty($json['mpesa']['is_enabled'])) {
                    $json['mpesa'] = [ 'is_enabled' => 1, 'account' => $json['mpesa']['account'] ?? null ];
                    $loc->default_payment_accounts = json_encode($json);
                    $loc->save();
                    info("  ✓ Enabled M-Pesa for location: {$loc->name} (ID: {$loc->id})");
                }
            }
        } else {
            warn("  ⚠️  Composer autoload not found; skipping location enable step");
        }
    } catch (\Throwable $e) {
        warn("  ⚠️  Failed to enable locations: " . $e->getMessage());
    }
} else {
    info("  ✓ (dry-run) Would enable M-Pesa in locations");
}

// Ensure 'mpesa' exists in Util::payment_types()
info("\n🛠️  Ensuring 'mpesa' payment type exists...");
$utilFile = $baseDir . '/app/Utils/Util.php';
if (file_exists($utilFile)) {
    $util = file_get_contents($utilFile);
    
    // Create backup before modification
    if (!$DRY_RUN && !file_exists($utilFile . '.bak')) {
        copy($utilFile, $utilFile . '.bak');
    }
    
    if (strpos($util, "'mpesa'") === false && strpos($util, '"mpesa"') === false) {
        $modified = false;
        
        // Method 1: Single-line array format (most common in older Laravel)
        $singleLinePattern = "/'bank_transfer'\s*=>\s*__\('lang_v1\.bank_transfer'\)\s*,\s*'other'\s*=>\s*__\('lang_v1\.other'\)/";
        if (preg_match($singleLinePattern, $util)) {
            $new = preg_replace(
                $singleLinePattern,
                "'bank_transfer' => __('lang_v1.bank_transfer'), 'mpesa' => __('lang_v1.mpesa', [], null) ?: 'M-Pesa', 'other' => __('lang_v1.other')",
                $util
            );
            if ($new !== $util) {
                if (!$DRY_RUN) {
                    file_put_contents($utilFile, $new, LOCK_EX);
                }
                info("  ✓ Added 'mpesa' to Util::payment_types() (single-line format)");
                $modified = true;
                
                // Verify PHP syntax
                [$urc, $uout, $uerr] = run_cmd('php -l ' . escapeshellarg($utilFile));
                if ($urc !== 0) {
                    warn("  ⚠️  PHP syntax error after modification. Restoring backup...");
                    if (file_exists($utilFile . '.bak')) {
                        copy($utilFile . '.bak', $utilFile);
                    }
                } else {
                    info("  ✓ PHP syntax validated");
                }
            }
        }
        
        if (!$modified) {
            // Method 2: Multi-line format with proper spacing
            $patterns = [
                // Pattern 1: Multi-line with newlines
                "/'bank_transfer'\s*=>\s*__\([^)]+\)\s*,\s*\n\s*'other'/s" => "'bank_transfer' => __('lang_v1.bank_transfer'),\n            'mpesa' => __('lang_v1.mpesa', [], null) ?: 'M-Pesa',\n            'other'",
                
                // Pattern 2: Inline with spaces
                "/'bank_transfer'\s*=>\s*__\([^)]+\)\s*,\s*'other'/s" => "'bank_transfer' => __('lang_v1.bank_transfer'), 'mpesa' => __('lang_v1.mpesa', [], null) ?: 'M-Pesa', 'other'",
            ];
            
            foreach ($patterns as $pattern => $replacement) {
                if (preg_match($pattern, $util)) {
                    $new = preg_replace($pattern, $replacement, $util);
                    if ($new !== $util) {
                        if (!$DRY_RUN) {
                            file_put_contents($utilFile, $new, LOCK_EX);
                        }
                        info("  ✓ Added 'mpesa' to Util::payment_types()");
                        $modified = true;
                        
                        // Verify PHP syntax
                        [$urc, $uout, $uerr] = run_cmd('php -l ' . escapeshellarg($utilFile));
                        if ($urc !== 0) {
                            warn("  ⚠️  PHP syntax error after modification. Restoring backup...");
                            if (file_exists($utilFile . '.bak')) {
                                copy($utilFile . '.bak', $utilFile);
                            }
                        } else {
                            info("  ✓ PHP syntax validated");
                        }
                        break;
                    }
                }
            }
        }
        
        if (!$modified) {
            // Fallback: Try line-by-line search and replace
            $lines = explode("\n", $util);
            $found = false;
            foreach ($lines as $i => $line) {
                if (preg_match("/'bank_transfer'\s*=>\s*__/", $line) && !preg_match("/'mpesa'/", $line)) {
                    // Found bank_transfer line without mpesa
                    // Look for 'other' in next few lines
                    for ($j = $i; $j < min($i + 5, count($lines)); $j++) {
                        if (preg_match("/'other'\s*=>/", $lines[$j])) {
                            // Insert mpesa line before 'other'
                            $indent = str_repeat(' ', strlen($line) - strlen(ltrim($line)));
                            $mpesaLine = $indent . "'mpesa' => __('lang_v1.mpesa', [], null) ?: 'M-Pesa',";
                            array_splice($lines, $j, 0, [$mpesaLine]);
                            $new = implode("\n", $lines);
                            if (!$DRY_RUN) {
                                file_put_contents($utilFile, $new, LOCK_EX);
                            }
                            info("  ✓ Added 'mpesa' to Util::payment_types() (line-by-line method)");
                            $found = true;
                            break 2;
                        }
                    }
                }
            }
            
            if (!$found) {
                warn("  ⚠️  Could not locate payment_types array to inject 'mpesa'");
                warn("  ℹ️  Please manually add 'mpesa' to app/Utils/Util.php payment_types array");
            }
        }
    } else {
        info("  ℹ️  'mpesa' already present in Util::payment_types()");
    }
} else {
    warn("  ⚠️  Util.php not found");
}

// Add M-Pesa reports & menu (best-effort)
info("\n📊 Adding M-Pesa reports...");
if (!$DRY_RUN) {
    $reportScript = $packageDir . '/add-mpesa-reports.php';
    if (file_exists($reportScript)) {
        [$rrc, $rout, $rerr] = run_cmd('php ' . escapeshellarg($reportScript), $baseDir);
        if ($rrc === 0) { info("  ✓ Reports installer completed"); v(trim($rout)); }
        else { warn("  ⚠️  Reports installer exited with code $rrc"); v(trim($rout)); if ($rerr) v("stderr: " . trim($rerr)); }
    } else {
        warn("  ⚠️  add-mpesa-reports.php not found");
    }
} else {
    info("  ✓ (dry-run) Would run reports installer");
}

// Clear cache
if ($NO_CACHE_CLEAR) {
    info("\n🧹 Skipping cache clears (--no-cache-clear)");
} else {
    info("\n🧹 Clearing cache...");
    if ($DRY_RUN) { info("  ✓ (dry-run) Would run cache clear commands"); }
    else {
        run_cmd('php artisan cache:clear', $baseDir);
        run_cmd('php artisan config:clear', $baseDir);
        run_cmd('php artisan view:clear', $baseDir);
        info("  ✓ Cache cleared");
    }
}

// Verify and enforce POS form actions has correct M-Pesa button styling
info("\n🔧 Verifying POS form actions for M-Pesa button...");
$posFormActionsFile = $baseDir . '/resources/views/sale_pos/partials/pos_form_actions.blade.php';
if (file_exists($posFormActionsFile)) {
    // Create backup if not exists
    $posFormActionsBackup = $posFormActionsFile . '.bak';
    if (!file_exists($posFormActionsBackup)) {
        copy($posFormActionsFile, $posFormActionsBackup);
        info("  ✓ Created backup: pos_form_actions.blade.php.bak");
    }
    
    $content = file_get_contents($posFormActionsFile);
    $modified = false;
    
    // Check if it has the correct gate and button class
    $hasCorrectGate = strpos($content, "Gate::check('disable_mpesa')") !== false;
    $hasButtonClass = strpos($content, 'mpesa-express-button') !== false;
    $hasOrangeStyle = strpos($content, 'tw-bg-[#E7A500]') !== false;
    $hasCorrectWidth = strpos($content, 'tw-w-[8.5rem]') !== false && strpos($content, 'mpesa-express-button') !== false;
    
    // If the file is missing correct styling, force-copy from package
    if (!$hasCorrectGate || !$hasButtonClass || !$hasOrangeStyle || !$hasCorrectWidth) {
        warn("  ⚠️  M-Pesa button styling incorrect, forcing update from package...");
        $packagePosFormActions = $packageDir . '/files/resources/views/sale_pos/partials/pos_form_actions.blade.php';
        if (file_exists($packagePosFormActions)) {
            if (!$DRY_RUN) {
                if (safe_copy($packagePosFormActions, $posFormActionsFile, false)) {
                    info("  ✓ Updated pos_form_actions.blade.php with correct M-Pesa button");
                    $modified = true;
                } else {
                    warn("  ✗ Failed to update pos_form_actions.blade.php");
                }
            } else {
                info("  ✓ (dry-run) Would update pos_form_actions.blade.php");
            }
        } else {
            warn("  ⚠️  Package pos_form_actions.blade.php not found");
        }
    } else {
        info("  ✓ POS form actions has correct M-Pesa button configuration");
    }
} else {
    warn("  ⚠️  pos_form_actions.blade.php not found");
}

// Integrate M-Pesa modal into sell/create.blade.php
info("\n🛒 Integrating M-Pesa into sell/create page...");
$sellCreateFile = $baseDir . '/resources/views/sell/create.blade.php';
if (file_exists($sellCreateFile)) {
    $sellContent = file_get_contents($sellCreateFile);
    $modified = false;
    
    // Check if modal is already included
    if (strpos($sellContent, "mpesa_payment_modal") === false) {
        // Find @stop and add modal include before it
        if (preg_match('/(@include\([\'"]sale_pos\.partials\.configure_search_modal[\'"]\)[^\n]*\n)(\s*)(@stop)/', $sellContent, $matches)) {
            $replacement = $matches[1] . "\n" . $matches[2] . "@include('sale_pos.partials.mpesa_payment_modal')\n" . $matches[2] . $matches[3];
            $sellContent = preg_replace('/(@include\([\'"]sale_pos\.partials\.configure_search_modal[\'"]\)[^\n]*\n)(\s*)(@stop)/', $replacement, $sellContent, 1);
            $modified = true;
            info("  ✓ M-Pesa modal added to sell create page");
        } else {
            warn("  ⚠️  Could not find @stop marker in sell/create.blade.php");
        }
    } else {
        info("  ℹ️  M-Pesa modal already included in sell create page");
    }
    
    // Check if M-Pesa assets are loaded
    if (strpos($sellContent, "mpesa.js") === false || strpos($sellContent, "mpesa-button-fix.css") === false) {
        // Find @section('javascript') and add assets after initial scripts
        if (preg_match('/(asset\([\'"]js\/product\.js[^\)]*\)\s*}}"><\/script>)/', $sellContent, $matches)) {
            $assetsCode = "\n        <link rel=\"stylesheet\" href=\"{{ asset('css/mpesa-button-fix.css') }}\">\n        <script src=\"{{ asset('js/mpesa.js?v=' . \$asset_v) }}\"></script>";
            $sellContent = preg_replace('/(asset\([\'"]js\/product\.js[^\)]*\)\s*}}"><\/script>)/', $matches[0] . $assetsCode, $sellContent, 1);
            $modified = true;
            info("  ✓ M-Pesa assets added to sell create page");
        } else {
            warn("  ⚠️  Could not find javascript section in sell/create.blade.php");
        }
    } else {
        info("  ℹ️  M-Pesa assets already loaded in sell create page");
    }
    
    if ($modified && !$DRY_RUN) {
        file_put_contents($sellCreateFile, $sellContent);
    }
} else {
    warn("  ⚠️  sell/create.blade.php not found");
}

// Verify mpesa.js contains runtime guard logic
info("\n🔒 Verifying M-Pesa JS runtime guard...");
$mpesaJsFile = $baseDir . '/public/js/mpesa.js';
if (file_exists($mpesaJsFile)) {
    $jsContent = file_get_contents($mpesaJsFile);
    $hasGuard = strpos($jsContent, 'mpesaFinalizeGuardEnabled') !== false && strpos($jsContent, 'setFinalizeEnabled') !== false;
    $hasExpressHandler = strpos($jsContent, '.mpesa-express-button') !== false;
    if ($hasGuard && $hasExpressHandler) {
        info("  ✓ mpesa.js contains runtime guard and express button handler");
    } else {
        warn("  ⚠️  mpesa.js missing guard logic; please ensure it has mpesaFinalizeGuardEnabled and .mpesa-express-button handler");
    }
} else {
    warn("  ⚠️  mpesa.js not found");
}

// Enforce M-Pesa validation by disabling generic checkout until payment confirms
info("\n🔒 Enforcing M-Pesa validation (disable generic checkout until payment is confirmed)...");
if (!$DRY_RUN) {
    try {
        $autoload = $baseDir . '/vendor/autoload.php';
        if (file_exists($autoload)) {
            require_once $autoload;
            $app = require_once $baseDir . '/bootstrap/app.php';
            $kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
            $kernel->bootstrap();

            $businesses = \App\Business::all();
            foreach ($businesses as $biz) {
                $pos = !empty($biz->pos_settings) ? json_decode($biz->pos_settings, true) : [];
                if (!is_array($pos)) { $pos = []; }
                $original = $pos['disable_pay_checkout'] ?? null;
                $pos['disable_pay_checkout'] = 1; // prevent finalize until gateway confirms
                $biz->pos_settings = json_encode($pos);
                $biz->save();
                info("  ✓ Set disable_pay_checkout=1 for business ID {$biz->id} (was: " . var_export($original, true) . ")");
            }

            // Record a business common_settings flag for clarity
            foreach ($businesses as $biz) {
                $common = !empty($biz->common_settings) ? $biz->common_settings : [];
                if (!is_array($common)) { $common = []; }
                $common['mpesa_require_validation'] = true;
                $biz->common_settings = $common;
                $biz->save();
                info("  ✓ Flagged mpesa_require_validation in common_settings for business ID {$biz->id}");
            }
        } else {
            warn("  ⚠️  Composer autoload not found; skipping enforcement step");
        }
    } catch (\Throwable $e) {
        warn("  ⚠️  Failed to enforce validation: " . $e->getMessage());
    }
} else {
    info("  ✓ (dry-run) Would set disable_pay_checkout=1 and mpesa_require_validation=true");
}

// Summary
echo "\n";
echo "╔════════════════════════════════════════════════════════════╗\n";
echo "║           Installation Complete Successfully! ✅            ║\n";
echo "╚════════════════════════════════════════════════════════════╝\n";
echo "\n";

echo "✅ Installed:\n";
echo "  • $installed core files\n";
echo "  • Language translations\n";
echo "  • Database migration (if not skipped)\n";
echo "  • .env configuration\n";
echo "  • Routes (if not skipped)\n";
echo "  • M-Pesa report in sidebar menu\n";
echo "\n";

echo "📋 Next Steps:\n";
echo "  1. Update .env with your M-Pesa credentials:\n";
echo "     - MPESA_CONSUMER_KEY\n";
echo "     - MPESA_CONSUMER_SECRET\n";
echo "     - MPESA_SHORTCODE\n";
echo "     - MPESA_PASSKEY\n";
echo "     - MPESA_CALLBACK_URL\n";
echo "\n";
echo "  2. Ensure composer deps installed (vendor present).\n";
echo "\n";

echo "📝 Log file:\n";
echo "  $logFile\n";
echo "\n";

echo "✨ Installation took " . round(microtime(true) - $startedAt, 2) . " seconds\n\n";
