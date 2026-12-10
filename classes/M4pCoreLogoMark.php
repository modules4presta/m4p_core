<?php

/**
 * m4p_core
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Logo files of the theme stored under img/m4p_logo/: the sign shown on phones and in the low header, and the
 * light logo for dark backgrounds (footer).
 */
class M4pCoreLogoMark
{
    public const KEY = 'LOGO_MARK';
    public const REMOVE_KEY = 'LOGO_MARK_REMOVE';
    /** Screen width, in px, from which the header shows the full logo instead of the sign. */
    public const WIDTH_KEY = 'LOGO_MARK_WIDTH';
    /** Bootstrap `lg`: phones and tablets show the sign. */
    public const DEFAULT_WIDTH = 992;
    /** The width the theme stylesheet switches at. */
    private const THEME_WIDTH = 720;
    public const LIGHT_KEY = 'LOGO_LIGHT';
    public const LIGHT_REMOVE_KEY = 'LOGO_LIGHT_REMOVE';
    public const NEWSLETTER_KEY = 'NEWSLETTER_IMAGE';
    public const NEWSLETTER_REMOVE_KEY = 'NEWSLETTER_IMAGE_REMOVE';
    /** Per language: the header logo instead of the shop logo, the light logo instead of LOGO_LIGHT. */
    public const LANG_KEY = 'LOGO_LANG';
    public const LIGHT_LANG_KEY = 'LOGO_LIGHT_LANG';
    /** Per language: the logo of e-mails instead of PS_LOGO_MAIL. */
    public const MAIL_LANG_KEY = 'LOGO_MAIL_LANG';
    /** Setting that holds the file => the switch that removes it, per `store` of a file field. */
    public const STORES = [
        'logo_mark' => [self::KEY, self::REMOVE_KEY],
        'logo_light' => [self::LIGHT_KEY, self::LIGHT_REMOVE_KEY],
        'newsletter_image' => [self::NEWSLETTER_KEY, self::NEWSLETTER_REMOVE_KEY],
    ];
    /** Stored file name prefix per setting. */
    private const PREFIX = [self::KEY => 'mark', self::LIGHT_KEY => 'light', self::NEWSLETTER_KEY => 'newsletter',
        self::LANG_KEY => 'logo', self::LIGHT_LANG_KEY => 'light', self::MAIL_LANG_KEY => 'mail'];
    private const DIR = 'm4p_logo/';
    private const TYPES = ['image/png' => 'png', 'image/webp' => 'webp', 'image/jpeg' => 'jpg'];
    private const MAX_BYTES = 1048576;

    /**
     * Stores an uploaded file or removes the current one when asked to.
     *
     * @param array<string, mixed>|null $upload one entry of $_FILES
     * @param bool $remove
     *
     * @return bool false when the upload is not an image the field accepts
     */
    public static function save(?array $upload, bool $remove, string $key = self::KEY): bool
    {
        M4pCoreSettings::set(self::removeKey($key), 0);

        if ($upload !== null && (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            return self::store($upload, $key);
        }

        if ($remove) {
            self::delete((string) M4pCoreSettings::get($key, ''));
            M4pCoreSettings::set($key, '');
        }

        return true;
    }

    /**
     * Stores the file uploaded for each language of a field with one file per language, or removes it.
     *
     * @param array<string, mixed>|null $upload the $_FILES entry of the field, files keyed by language id
     * @param array<int|string, mixed> $remove language id => remove switch
     *
     * @return bool false when an upload is not an image the field accepts
     */
    public static function saveLang(?array $upload, array $remove, string $key): bool
    {
        $stored = true;
        foreach (Language::getIDs(false) as $idLang) {
            $idLang = (int) $idLang;
            $file = $upload === null ? null : [
                'name' => $upload['name'][$idLang] ?? '',
                'tmp_name' => $upload['tmp_name'][$idLang] ?? '',
                'error' => $upload['error'][$idLang] ?? UPLOAD_ERR_NO_FILE,
            ];
            if ($file !== null && (int) $file['error'] !== UPLOAD_ERR_NO_FILE) {
                $stored = self::store($file, $key, $idLang) && $stored;
                continue;
            }
            if (!empty($remove[$idLang])) {
                self::delete(self::langFile($key, $idLang));
                self::setLang($key, $idLang, '');
            }
        }

        return $stored;
    }

    /** The file of one language of a field with one file per language, '' without one. */
    public static function langFile(string $key, int $idLang): string
    {
        $file = trim((string) M4pCoreSettings::get($key, '', null, $idLang));

        return $file !== '' && is_file(_PS_IMG_DIR_ . self::DIR . $file) ? $file : '';
    }

    /** Path of a logo of the language under img/, the way PS_LOGO and PS_LOGO_MAIL store it; '' without one. */
    public static function langLogo(int $idLang, string $key = self::LANG_KEY): string
    {
        $file = self::langFile($key, $idLang);

        return $file !== '' ? self::DIR . $file : '';
    }

    /**
     * Moves the switch between the sign and the full logo away from the width of the theme stylesheet. The low
     * header keeps the sign at every width.
     *
     * @return string a style element, empty without a sign or at the width of the theme stylesheet
     */
    public static function widthCss(): string
    {
        $width = (int) M4pCoreSettings::get(self::WIDTH_KEY, self::DEFAULT_WIDTH);
        if ($width === self::THEME_WIDTH || self::url() === '') {
            return '';
        }

        if ($width < self::THEME_WIDTH) {
            $css = '@media (min-width:' . $width . 'px) and (max-width:' . (self::THEME_WIDTH - 0.02) . 'px){'
                . '.hd:not(.compact) .hd-logo--mark .hd-logo-d{display:block}'
                . '.hd:not(.compact) .hd-logo--mark .hd-logo-m{display:none}}';
        } else {
            $css = '@media (min-width:' . self::THEME_WIDTH . 'px) and (max-width:' . ($width - 0.02) . 'px){'
                . '.hd .hd-logo--mark .hd-logo-d{display:none}'
                . '.hd .hd-logo--mark .hd-logo-m{display:block;height:34px}}';
        }

        return '<style id="m4p-core-logo">' . $css . '</style>';
    }

    public static function url(string $key = self::KEY): string
    {
        $file = (string) M4pCoreSettings::get($key, '');
        if ($key === self::LIGHT_KEY) {
            $language = Context::getContext()->language;
            $file = ($language ? self::langFile(self::LIGHT_LANG_KEY, (int) $language->id) : '') ?: $file;
        }
        if ($file === '' || !is_file(_PS_IMG_DIR_ . self::DIR . $file)) {
            return '';
        }

        return _PS_IMG_ . self::DIR . $file;
    }

    /**
     * @return array{width: int, height: int}|null
     */
    public static function size(string $key): ?array
    {
        $file = (string) M4pCoreSettings::get($key, '');
        $size = $file !== '' && is_file(_PS_IMG_DIR_ . self::DIR . $file) ? @getimagesize(_PS_IMG_DIR_ . self::DIR . $file) : false;

        return $size ? ['width' => (int) $size[0], 'height' => (int) $size[1]] : null;
    }

    /**
     * @param array<string, mixed> $upload
     */
    /**
     * Copies a file shipped with the module in as the image of a setting that has none yet.
     *
     * @return bool false when the file is not an image the field accepts
     */
    public static function seed(string $path, string $key): bool
    {
        if ((string) M4pCoreSettings::get($key, '') !== '') {
            return true;
        }

        $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($path);
        if (!isset(self::TYPES[$mime]) || @getimagesize($path) === false || filesize($path) > self::MAX_BYTES) {
            return false;
        }

        $dir = _PS_IMG_DIR_ . self::DIR;
        if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
            return false;
        }
        if (!is_file($dir . 'index.php')) {
            copy(_PS_IMG_DIR_ . 'index.php', $dir . 'index.php');
        }

        $file = (self::PREFIX[$key] ?? 'logo') . '-' . substr(sha1_file($path), 0, 12) . '.' . self::TYPES[$mime];

        return copy($path, $dir . $file) && M4pCoreSettings::set($key, $file);
    }

    private static function store(array $upload, string $key, ?int $idLang = null): bool
    {
        $tmp = (string) ($upload['tmp_name'] ?? '');
        if ((int) $upload['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($tmp) || filesize($tmp) > self::MAX_BYTES) {
            return false;
        }

        $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
        if (!isset(self::TYPES[$mime]) || @getimagesize($tmp) === false) {
            return false;
        }

        $dir = _PS_IMG_DIR_ . self::DIR;
        if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
            return false;
        }
        if (!is_file($dir . 'index.php')) {
            copy(_PS_IMG_DIR_ . 'index.php', $dir . 'index.php');
        }

        $file = (self::PREFIX[$key] ?? 'logo') . '-' . substr(sha1_file($tmp), 0, 12) . '.' . self::TYPES[$mime];
        if (!move_uploaded_file($tmp, $dir . $file)) {
            return false;
        }

        if ($idLang !== null) {
            $previous = self::langFile($key, $idLang);
            self::setLang($key, $idLang, $file);
            if ($previous !== $file) {
                self::delete($previous);
            }

            return true;
        }

        $previous = (string) M4pCoreSettings::get($key, '');
        M4pCoreSettings::set($key, $file);
        if ($previous !== $file) {
            self::delete($previous);
        }

        return true;
    }

    private static function setLang(string $key, int $idLang, string $file): void
    {
        $values = [];
        foreach (Language::getIDs(false) as $id) {
            $values[(int) $id] = (string) M4pCoreSettings::get($key, '', null, (int) $id);
        }
        $values[$idLang] = $file;
        M4pCoreSettings::set($key, $values);
    }

    private static function removeKey(string $key): string
    {
        foreach (self::STORES as [$fileKey, $removeKey]) {
            if ($fileKey === $key) {
                return $removeKey;
            }
        }

        return self::REMOVE_KEY;
    }

    private static function delete(string $file): void
    {
        if ($file !== '' && basename($file) === $file && is_file(_PS_IMG_DIR_ . self::DIR . $file)) {
            unlink(_PS_IMG_DIR_ . self::DIR . $file);
        }
    }
}
