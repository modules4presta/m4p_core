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
 * Dates in the format of the visitor's language (its "date format" in Localization > Languages): 12.11.2026 in
 * Polish, 12 Nov 2026 in English. The short form drops the year (12.11, 12 Nov). In templates: {$date|m4p_date},
 * {$date|m4p_date:'time'}, {$date|m4p_date:'day'}, {$date|m4p_date:'daytime'}.
 */
class M4pCoreDates
{
    private const FALLBACK = 'd.m.Y';

    /**
     * @param int|string|DateTimeInterface $date a timestamp, a date string or a date
     */
    public static function date($date, bool $withTime = false): string
    {
        return self::format($date, self::pattern() . ($withTime ? ', H:i' : ''));
    }

    /**
     * @param int|string|DateTimeInterface $date
     */
    public static function day($date, bool $withTime = false): string
    {
        return self::format($date, self::withoutYear(self::pattern()) . ($withTime ? ', H:i' : ''));
    }

    /**
     * @param int|string|DateTimeInterface $date
     */
    public static function modifier($date, string $kind = ''): string
    {
        switch ($kind) {
            case 'time':
                return self::date($date, true);
            case 'day':
                return self::day($date);
            case 'daytime':
                return self::day($date, true);
            default:
                return self::date($date);
        }
    }

    public static function registerModifier(Smarty $smarty): void
    {
        if (!isset($smarty->registered_plugins['modifier']['m4p_date'])) {
            $smarty->registerPlugin('modifier', 'm4p_date', [self::class, 'modifier']);
        }
    }

    /**
     * @param int|string|DateTimeInterface $date
     */
    private static function format($date, string $pattern): string
    {
        if ($date instanceof DateTimeInterface) {
            return $date->format($pattern);
        }
        $time = is_numeric($date) ? (int) $date : strtotime((string) $date);

        return $time ? date($pattern, $time) : '';
    }

    private static function pattern(): string
    {
        $language = Context::getContext()->language;
        $pattern = $language ? trim((string) $language->date_format_lite) : '';

        return $pattern !== '' ? $pattern : self::FALLBACK;
    }

    /** Y-m-d → m-d, d.m.Y → d.m, j M Y → j M, m/d/Y → m/d: the year goes with the separator next to it. */
    private static function withoutYear(string $pattern): string
    {
        $pattern = preg_match('/^[Yy]/', $pattern)
            ? (string) preg_replace('/^[Yy][\s.,\/-]*/', '', $pattern)
            : (string) preg_replace('/[\s.,\/-]*[Yy]/', '', $pattern);

        return trim($pattern, " \t.,/-");
    }
}
