# Installation Speed Comparison

## Problem: Slow iankumu/mpesa Package Installation

The `composer require iankumu/mpesa` command can take **2-5 minutes** depending on:

-   Internet connection speed
-   Composer cache
-   Server location
-   Packagist availability

## Solutions Provided

### ⚡ Option 1: Quick Install (30 seconds)

**Best for:** Testing, slow internet, quick deployment

```bash
php quick-install.php
```

**What it does:**

-   ✅ Installs all M-Pesa Fuliza files (instant)
-   ✅ Runs database migration (instant)
-   ✅ Updates .env configuration (instant)
-   ✅ Clears cache (instant)
-   ⏭️ **SKIPS** composer package (do manually later)

**Total time:** ~30 seconds

**Manual step required:**

```bash
composer require iankumu/mpesa:^1.3.6
```

_Run this whenever convenient (background, off-peak hours, etc.)_

---

### 🔧 Option 2: Full Install with Progress (2-5 minutes)

**Best for:** Production deployment, first-time setup

```bash
php install-mpesa-fuliza.php
```

**What it does:**

-   ✅ Shows progress indicators while downloading
-   ✅ Displays "Downloading...", "Installing..." messages
-   ✅ Can be skipped if taking too long
-   ✅ Graceful fallback to manual installation
-   ✅ Detects if already installed (instant skip)

**Features:**

-   Progress dots: `....`
-   Key milestone messages
-   Option to skip and continue
-   Automatic detection of existing package

---

### 📊 Speed Comparison

| Method                      | Files      | Migration  | Composer   | Total Time  |
| --------------------------- | ---------- | ---------- | ---------- | ----------- |
| **Quick Install**           | ✅ Instant | ✅ Instant | ⏭️ Skip    | **~30 sec** |
| **Full Install**            | ✅ Instant | ✅ Instant | ⏳ 2-5 min | **2-5 min** |
| **Full Install (cached)**   | ✅ Instant | ✅ Instant | ✅ 30 sec  | **~1 min**  |
| **Full Install (existing)** | ✅ Instant | ✅ Instant | ✅ Skip    | **~30 sec** |

---

## Usage Recommendations

### 🎯 Use Quick Install When:

-   Testing on local/staging environment
-   Internet is slow or unreliable
-   Need immediate deployment
-   Package will be installed during off-peak hours
-   Multiple deployments (install composer once, then reuse)

### 🎯 Use Full Install When:

-   Production deployment (one-time setup)
-   Fast, reliable internet connection
-   Composer cache is primed
-   Complete automated setup needed
-   Package not yet installed

---

## Enhanced Full Installer Features

### 1. Progress Indicators

```
📦 Installing iankumu/mpesa package...
  ⏳ This may take 2-5 minutes depending on your connection...
  💡 TIP: You can install manually later with: composer require iankumu/mpesa:^1.3.6

Install iankumu/mpesa now? (Recommended) (y/n): y
  ⏳ Installing... (this may take a few minutes)
  📥 Downloading dependencies from Packagist...
  📥 Downloading...
  🔧 Installing...
  ⚙️  Generating autoload files...
  ✓ Installed iankumu/mpesa
```

### 2. Smart Detection

-   Checks `composer.lock` before installation
-   Skips if package already installed
-   Shows installed version
-   Instant completion when already present

### 3. Graceful Fallback

```
  ⚠️  Installation failed. You can:
      1. Run manually: composer require iankumu/mpesa:^1.3.6
      2. Continue without it (some features may not work)

Continue installation without composer package? (y/n):
```

### 4. User Control

```
Installation Options:
  1. Full installation (includes composer package - may take 2-5 minutes)
  2. Quick installation (skip composer, install manually later)
  ✓ Note: iankumu/mpesa is already installed

Continue with installation? (y/n): y
Include composer package installation? (No = faster but manual install needed) (y/n):
```

---

## Command Reference

### Quick Install Commands

**Linux/Mac:**

```bash
php quick-install.php
```

**Windows:**

```
quick-install.bat
```

or

```
php quick-install.php
```

### Full Install Commands

**Linux/Mac:**

```bash
php install-mpesa-fuliza.php
```

**Windows:**

```
install.bat
```

or

```
php install-mpesa-fuliza.php
```

### Manual Composer Install

After quick install, run:

```bash
composer require iankumu/mpesa:^1.3.6
```

**Speed tips:**

```bash
# Use parallel downloads (Composer 2.0+)
composer require iankumu/mpesa:^1.3.6 --prefer-dist

# Clear cache first if having issues
composer clear-cache
composer require iankumu/mpesa:^1.3.6

# Use specific mirror
composer config -g repos.packagist composer https://packagist.org
composer require iankumu/mpesa:^1.3.6
```

---

## Troubleshooting Slow Installation

### Problem: Composer hangs at "Downloading..."

**Solution:**

```bash
# Use quick install instead
php quick-install.php

# Then install composer package separately
composer require iankumu/mpesa:^1.3.6 --prefer-dist
```

### Problem: Network timeout

**Solution:**

```bash
# Increase timeout
composer config -g process-timeout 600

# Or use quick install
php quick-install.php
```

### Problem: Packagist unreachable

**Solution:**

```bash
# Use quick install (doesn't need Packagist)
php quick-install.php

# Install composer package later when Packagist is available
composer require iankumu/mpesa:^1.3.6
```

---

## Best Practices

### For Single Deployment

```bash
# If internet is fast and reliable:
php install-mpesa-fuliza.php

# If internet is slow or unreliable:
php quick-install.php
composer require iankumu/mpesa:^1.3.6  # Later
```

### For Multiple Deployments

```bash
# First server: Full install
php install-mpesa-fuliza.php

# Subsequent servers: Quick install
# (composer package can be copied from first server)
php quick-install.php

# Copy vendor folder from first server
scp -r server1:/path/vendor/iankumu server2:/path/vendor/
```

### For CI/CD Pipeline

```yaml
# .gitlab-ci.yml or similar
deploy:
    script:
        # Quick install during deployment
        - php quick-install.php

        # Composer in separate cached stage
        - composer install --no-dev --optimize-autoloader
```

---

## Summary

✅ **Two installer scripts provided:**

1. `quick-install.php` - 30 seconds, skip composer
2. `install-mpesa-fuliza.php` - 2-5 min, includes composer with progress

✅ **Enhanced full installer:**

-   Progress indicators
-   Smart detection
-   Graceful fallback
-   User control

✅ **Flexibility:**

-   Choose based on your situation
-   Can switch between methods
-   Manual steps clearly documented

**Result:** Fast, reliable installation regardless of internet speed or environment! 🚀
