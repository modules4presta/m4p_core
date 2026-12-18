<?php

/**
 * m4p_core
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Which versions of the M4P theme and its modules are out. Reads the update manifest published with each theme
 * release, trusts it only with a valid Ed25519 signature and a sequence not older than the last one accepted,
 * and keeps it in the configuration. The request carries nothing about the shop.
 */
class M4pCoreUpdates
{
    public const MANIFEST_URL = 'https://github.com/modules4presta/Prestashop-B2B-B2C-Theme/releases/latest/download/m4p-manifest.json';

    /** Public keys of the release signature; a new key is added here before the old one is retired. */
    public const PUBLIC_KEYS = ['OpMOYuyJbBqMv7+evWNgGjNmslaQ9zb1G0V027x21ig='];

    public const KEY_ENABLED = 'M4P_CORE_UPDATES_ON';
    public const KEY_MANIFEST = 'M4P_CORE_UPDATES_MANIFEST';
    public const KEY_SEQUENCE = 'M4P_CORE_UPDATES_SEQUENCE';
    public const KEY_CHECKED_AT = 'M4P_CORE_UPDATES_CHECKED_AT';
    public const KEY_ERROR = 'M4P_CORE_UPDATES_ERROR';

    public const STATE_CURRENT = 'current';
    public const STATE_UPDATE = 'update';
    public const STATE_MISSING = 'missing';

    private const CHECK_INTERVAL_SECONDS = 86400;
    private const MAX_BYTES = 262144;
    private const CONNECT_TIMEOUT_SECONDS = 2;
    private const TIMEOUT_SECONDS = 4;
    private const NAME_PATTERN = '/^[a-z0-9_]{2,64}$/';
    private const VERSION_PATTERN = '/^\d+\.\d+\.\d+$/';
    private const URL_PREFIX = 'https://github.com/modules4presta/';

    /** @return string[] */
    public static function configKeys(): array
    {
        return [self::KEY_ENABLED, self::KEY_MANIFEST, self::KEY_SEQUENCE, self::KEY_CHECKED_AT, self::KEY_ERROR];
    }

    public static function enabled(): bool
    {
        return (string) Configuration::getGlobalValue(self::KEY_ENABLED) !== '0';
    }

    public static function setEnabled(bool $enabled): void
    {
        Configuration::updateGlobalValue(self::KEY_ENABLED, $enabled ? '1' : '0');
    }

    public static function checkedAt(): int
    {
        return (int) Configuration::getGlobalValue(self::KEY_CHECKED_AT);
    }

    /** Code of the last failed check, empty after a good one. */
    public static function lastError(): string
    {
        return (string) Configuration::getGlobalValue(self::KEY_ERROR);
    }

    /** Checks again when the last check is a day old; $force checks now. A failed check also waits a day. */
    public static function refresh(bool $force = false): void
    {
        if (!self::enabled()) {
            return;
        }

        if (!$force && time() - self::checkedAt() < self::CHECK_INTERVAL_SECONDS) {
            return;
        }

        Configuration::updateGlobalValue(self::KEY_CHECKED_AT, time());

        try {
            $raw = self::download(self::MANIFEST_URL);
            $signature = self::download(self::MANIFEST_URL . '.sig');
            self::accept($raw, $signature);
            Configuration::updateGlobalValue(self::KEY_ERROR, '');
        } catch (M4pCoreUpdatesException $error) {
            Configuration::updateGlobalValue(self::KEY_ERROR, $error->getMessage());
        }
    }

    /**
     * Stores a manifest when its signature, format and sequence hold.
     *
     * @throws M4pCoreUpdatesException
     */
    public static function accept(string $raw, string $signatureBase64): void
    {
        if (!self::signatureValid($raw, $signatureBase64)) {
            throw new M4pCoreUpdatesException('signature');
        }

        $manifest = self::parse($raw);
        if ($manifest['sequence'] < (int) Configuration::getGlobalValue(self::KEY_SEQUENCE)) {
            throw new M4pCoreUpdatesException('sequence');
        }

        Configuration::updateGlobalValue(self::KEY_MANIFEST, $raw);
        Configuration::updateGlobalValue(self::KEY_SEQUENCE, $manifest['sequence']);
    }

    /**
     * The manifest accepted last, or null before the first good check.
     *
     * @return array<string, mixed>|null
     */
    public static function manifest(): ?array
    {
        $raw = (string) Configuration::getGlobalValue(self::KEY_MANIFEST);
        if ($raw === '') {
            return null;
        }

        try {
            return self::parse($raw);
        } catch (M4pCoreUpdatesException $error) {
            return null;
        }
    }

    /**
     * The theme and each module of the manifest with the version in this shop and its state.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function components(): array
    {
        $manifest = self::manifest();
        if ($manifest === null) {
            return [];
        }

        $rows = [self::row($manifest['theme'], self::themeVersion($manifest['theme']['name']), true)];

        $installed = self::moduleVersions(array_column($manifest['modules'], 'name'));
        foreach ($manifest['modules'] as $module) {
            $rows[] = self::row($module, $installed[$module['name']] ?? '', false);
        }

        return $rows;
    }

    /**
     * Components installed here in an older version than the manifest's.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function pending(): array
    {
        return array_values(array_filter(self::components(), static function (array $row): bool {
            return $row['state'] === self::STATE_UPDATE;
        }));
    }

    /**
     * @param array<string, string> $entry
     *
     * @return array<string, mixed>
     */
    private static function row(array $entry, string $installed, bool $isTheme): array
    {
        if ($installed === '') {
            $state = self::STATE_MISSING;
        } elseif (version_compare($installed, $entry['version'], '<')) {
            $state = self::STATE_UPDATE;
        } else {
            $state = self::STATE_CURRENT;
        }

        return [
            'name' => $entry['name'],
            'theme' => $isTheme,
            'installed' => $installed,
            'available' => $entry['version'],
            'state' => $state,
            'url' => $entry['url'],
            'changelog' => $entry['changelog'],
        ];
    }

    private static function themeVersion(string $themeName): string
    {
        $file = _PS_ALL_THEMES_DIR_ . $themeName . '/config/theme.yml';
        if (!is_file($file)) {
            return '';
        }

        return preg_match('/^version:\s*["\']?([0-9.]+)/m', (string) file_get_contents($file), $match) ? $match[1] : '';
    }

    /**
     * @param string[] $names
     *
     * @return array<string, string> version by module name, installed modules only
     */
    private static function moduleVersions(array $names): array
    {
        if ($names === []) {
            return [];
        }

        $quoted = array_map(static function (string $name): string {
            return '"' . pSQL($name) . '"';
        }, $names);

        $rows = Db::getInstance()->executeS(
            'SELECT `name`, `version` FROM `' . _DB_PREFIX_ . 'module` WHERE `name` IN (' . implode(',', $quoted) . ')'
        );

        return array_column(is_array($rows) ? $rows : [], 'version', 'name');
    }

    private static function signatureValid(string $raw, string $signatureBase64): bool
    {
        if (!function_exists('sodium_crypto_sign_verify_detached')) {
            throw new M4pCoreUpdatesException('sodium');
        }

        $signature = base64_decode(trim($signatureBase64), true);
        if ($signature === false || strlen($signature) !== SODIUM_CRYPTO_SIGN_BYTES) {
            return false;
        }

        foreach (self::PUBLIC_KEYS as $publicKeyBase64) {
            $publicKey = base64_decode($publicKeyBase64, true);
            if ($publicKey !== false && sodium_crypto_sign_verify_detached($signature, $raw, $publicKey)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array{sequence: int, theme: array<string, string>, modules: array<int, array<string, string>>}
     *
     * @throws M4pCoreUpdatesException
     */
    private static function parse(string $raw): array
    {
        $data = json_decode($raw, true);
        if (!is_array($data) || ($data['schema'] ?? null) !== 1 || !is_int($data['sequence'] ?? null)
            || !is_array($data['theme'] ?? null) || !is_array($data['modules'] ?? null)) {
            throw new M4pCoreUpdatesException('format');
        }

        $modules = [];
        foreach ($data['modules'] as $module) {
            $modules[] = self::entry($module);
        }

        return ['sequence' => $data['sequence'], 'theme' => self::entry($data['theme']), 'modules' => $modules];
    }

    /**
     * @param mixed $entry
     *
     * @return array<string, string>
     *
     * @throws M4pCoreUpdatesException
     */
    private static function entry($entry): array
    {
        if (!is_array($entry)) {
            throw new M4pCoreUpdatesException('format');
        }

        $name = (string) ($entry['name'] ?? '');
        $version = (string) ($entry['version'] ?? '');
        $url = (string) ($entry['url'] ?? '');
        $changelog = (string) ($entry['changelog'] ?? '');

        if (!preg_match(self::NAME_PATTERN, $name) || !preg_match(self::VERSION_PATTERN, $version)
            || strpos($url, self::URL_PREFIX) !== 0 || strpos($changelog, self::URL_PREFIX) !== 0) {
            throw new M4pCoreUpdatesException('format');
        }

        return ['name' => $name, 'version' => $version, 'url' => $url, 'changelog' => $changelog];
    }

    /**
     * @throws M4pCoreUpdatesException
     */
    private static function download(string $url): string
    {
        if (!function_exists('curl_init')) {
            throw new M4pCoreUpdatesException('curl');
        }

        $body = '';
        $handle = curl_init($url);
        curl_setopt_array($handle, [
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_CONNECTTIMEOUT => self::CONNECT_TIMEOUT_SECONDS,
            CURLOPT_TIMEOUT => self::TIMEOUT_SECONDS,
            CURLOPT_USERAGENT => 'm4p_core',
            CURLOPT_WRITEFUNCTION => static function ($curl, string $chunk) use (&$body): int {
                $body .= $chunk;

                // Returning less than the chunk length aborts the transfer.
                return strlen($body) > self::MAX_BYTES ? 0 : strlen($chunk);
            },
        ]);

        $done = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);

        if ($done === false || $status !== 200) {
            throw new M4pCoreUpdatesException('network');
        }

        return $body;
    }
}

class M4pCoreUpdatesException extends Exception
{
}
