<?php
declare(strict_types=1);
require_once __DIR__.'/CookieConsentPath.php';

/** One idempotent install hook shared by native PM and the CLI installer. */
final class CookieConsentBundleInstall
{
    /** Repair moved external assets or a changed folder layout before the first Manager request. */
    public static function refreshBootstrap($modx): void
    {
        if ($modx->context->get('key') !== 'mgr' || !$modx->user->isAuthenticated('mgr')) return;
        try {
            self::writeBootstrap(MODX_BASE_PATH, MODX_ASSETS_PATH);
        } catch (Throwable $e) {
            $modx->log(\MODX\Revolution\modX::LOG_LEVEL_ERROR, '[CookieConsent] Cannot refresh bootstrap.php. Check MODX paths, file ownership and permissions.');
        }
    }

    public static function writeBootstrap(string $base, string $assets): void
    {
        $config = rtrim(CookieConsentPath::spelling($base), '/') . '/config.core.php';
        if (!is_file($config) || !CookieConsentPath::canonical($config)) throw new RuntimeException('bootstrap_config');
        $directory = rtrim(CookieConsentPath::spelling($assets), '/') . '/components/cookieconsentmanager3';
        $file = $directory . '/bootstrap.php';
        $source = CookieConsentPath::bootstrapSource($base, $directory);
        $expected = false;
        if (file_exists($file) || is_link($file)) {
            if (!CookieConsentPath::regular($file)) throw new RuntimeException('bootstrap_path');
            $current = file_get_contents($file);
            if ($current === $source) return;
            if (!is_string($current) || !self::generatedBootstrap($current)) {
                throw new RuntimeException('bootstrap_modified');
            }
            $expected = hash('sha256', $current);
        }
        require_once __DIR__ . '/CookieConsentBundleManager.php';
        if (!CookieConsentBundleManager::atomic($file, $source, $expected)) throw new RuntimeException('bootstrap_changed');
        if (function_exists('opcache_invalidate')) @opcache_invalidate($file, true);
    }

    /** Match the complete generated file without evaluating or following its old path. */
    private static function generatedBootstrap(string $source): bool
    {
        $prefix = "<?php\n// CookieConsent generated bootstrap\nrequire_once ";
        if (!str_starts_with($source, $prefix)) return false;
        $target = substr($source, strlen($prefix));
        if (preg_match("~^dirname\\(__DIR__, [1-9][0-9]*\\) \\. '/config\\.core\\.php';\\n$~D", $target)) return true;
        // Legacy files and external assets use var_export with a single absolute path.
        $absolute = <<<'REGEX'
~^'(?:/|[A-Za-z]:/)(?:[^'\\]|\\['\\])*config\.core\.php';\n$~D
REGEX;
        return preg_match($absolute, $target) === 1;
    }

    public static function run($modx): void
    {
        self::writeBootstrap((string)$modx->getOption('base_path'), (string)$modx->getOption('assets_path'));
        $name = 'CookieConsentCacheBuild';
        if ($modx->getCount('MODX\Revolution\modPlugin', ['name' => $name]) > 1) throw new RuntimeException('Duplicate cache plugin');
        $plugin = $modx->getObject('MODX\Revolution\modPlugin', ['name' => $name]) ?: $modx->newObject('MODX\Revolution\modPlugin');
        $source = file_get_contents(dirname(__DIR__) . '/plugins/cache-build.php');
        if ($source === false) throw new RuntimeException('Cache plugin source missing');
        $plugin->fromArray(['name' => $name, 'plugincode' => preg_replace('/^<\?php\s*/', '', $source), 'disabled' => false, 'static' => false]);
        if (!$plugin->save()) throw new RuntimeException('Cache plugin save failed');
        $criteria = ['pluginid' => $plugin->get('id'), 'event' => 'OnSiteRefresh'];
        if (!$modx->getObject('MODX\Revolution\modPluginEvent', $criteria)) {
            $event = $modx->newObject('MODX\Revolution\modPluginEvent');
            $event->fromArray($criteria, '', true, true);
            if (!$event->save()) throw new RuntimeException('Cache event save failed');
        }
        // Native preflight captured the old manifest before any file vehicles ran.
        // Synchronization and building share the same existing bundle lock.
        $synchronized = false;
        try {
            require_once __DIR__ . '/CookieConsentBundleManager.php';
            require_once __DIR__ . '/CookieConsentAdapterInstall.php';
            CookieConsentBundleManager::install($modx, static function () use ($modx, &$synchronized): void {
                CookieConsentAdapterInstall::synchronize($modx);
                $synchronized = true;
            });
            CookieConsentAdapterInstall::cleanupLegacy($modx);
        } catch (Throwable $e) {
            $reason = preg_match('/^[a-z_]{1,40}$/D', $e->getMessage()) ? $e->getMessage() : 'js_parse';
            $modx->log(\MODX\Revolution\modX::LOG_LEVEL_ERROR, '[CookieConsent] Install build failed; inspect component build status. reason=' . $reason);
            // A failed fresh installation cannot succeed without executable JS.
            // Native transport may already have copied files: no rollback claim.
            if (!$synchronized || !CookieConsentBundleManager::hasWorking($modx)) throw $e;
        } finally {
            $legacyLock = $modx->getOption('cookie_consent.legacy_lock');
            if (is_resource($legacyLock)) { flock($legacyLock, LOCK_UN); fclose($legacyLock); }
            $modx->setOption('cookie_consent.legacy_lock', null);
        }
    }
}
