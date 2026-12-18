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
 * The screen widths the M4P modules lay themselves out by, e.g. where a floating button sits. One global list of
 * {key, label, min}: the first width starts at 0, the rest ascend. Modules read it with all(); a missing or broken
 * value gives the defaults, which match the switch points of the M4P theme layout.
 */
class M4pCoreBreakpoints
{
    public const CONFIG_KEY = 'M4P_CORE_BREAKPOINTS';

    public const MIN_ITEMS = 2;
    public const MAX_ITEMS = 6;
    public const LABEL_MAX_CHARS = 32;
    public const WIDTH_MAX_PX = 3840;

    public const ERROR_COUNT = 'count';
    public const ERROR_LABEL = 'label';
    public const ERROR_WIDTH = 'width';
    public const ERROR_FIRST = 'first';
    public const ERROR_UNIQUE = 'unique';

    /**
     * @return array<int, array{key: string, label: string, min: int}>
     */
    public static function all(): array
    {
        $stored = json_decode((string) Configuration::getGlobalValue(self::CONFIG_KEY), true);
        if (!is_array($stored)) {
            return self::defaults();
        }

        $rows = self::normalize($stored);

        return self::validate($rows) === '' ? $rows : self::defaults();
    }

    /**
     * Phone from 0, tablet from 720 (the theme's header and grids switch there), computer from 1200 (the full
     * header labels, the wide gutter and the desktop container).
     *
     * @return array<int, array{key: string, label: string, min: int}>
     */
    public static function defaults(): array
    {
        $translator = Context::getContext()->getTranslator();

        return [
            ['key' => 'phone', 'label' => $translator->trans('Phone', [], 'Modules.M4pcore.Admin'), 'min' => 0],
            ['key' => 'tablet', 'label' => $translator->trans('Tablet', [], 'Modules.M4pcore.Admin'), 'min' => 720],
            ['key' => 'desktop', 'label' => $translator->trans('Computer', [], 'Modules.M4pcore.Admin'), 'min' => 1200],
        ];
    }

    /**
     * Rows posted by the settings form (or read from storage) as clean rows sorted by width; rows left blank are
     * dropped, a missing key is made from the label.
     *
     * @param array<int|string, mixed> $input
     *
     * @return array<int, array{key: string, label: string, min: int}>
     */
    public static function normalize(array $input): array
    {
        $rows = [];
        $keys = [];
        foreach ($input as $row) {
            if (!is_array($row)) {
                continue;
            }
            $label = trim((string) ($row['label'] ?? ''));
            $min = trim((string) ($row['min'] ?? ''));
            if ($label === '' && $min === '') {
                continue;
            }
            $key = self::uniqueKey(self::slug((string) ($row['key'] ?? '')) ?: self::slug($label) ?: 'width', $keys);
            $keys[] = $key;
            $rows[] = [
                'key' => $key,
                'label' => $label,
                'min' => preg_match('/^\d+$/', $min) ? (int) $min : -1,
            ];
        }
        usort($rows, static function (array $a, array $b): int {
            return $a['min'] <=> $b['min'];
        });

        return $rows;
    }

    /**
     * @param array<int, array{key: string, label: string, min: int}> $rows normalized rows
     *
     * @return string '' when the list is valid, otherwise one of the ERROR_* codes
     */
    public static function validate(array $rows): string
    {
        if (count($rows) < self::MIN_ITEMS || count($rows) > self::MAX_ITEMS) {
            return self::ERROR_COUNT;
        }
        $widths = [];
        foreach ($rows as $row) {
            if ($row['label'] === '' || Tools::strlen($row['label']) > self::LABEL_MAX_CHARS || !Validate::isGenericName($row['label'])) {
                return self::ERROR_LABEL;
            }
            if ($row['min'] < 0 || $row['min'] > self::WIDTH_MAX_PX) {
                return self::ERROR_WIDTH;
            }
            $widths[] = $row['min'];
        }
        if ($rows[0]['min'] !== 0) {
            return self::ERROR_FIRST;
        }

        return count(array_unique($widths)) === count($widths) ? '' : self::ERROR_UNIQUE;
    }

    /**
     * @param array<int, array{key: string, label: string, min: int}> $rows valid, normalized rows
     */
    public static function save(array $rows): bool
    {
        return Configuration::updateGlobalValue(self::CONFIG_KEY, (string) json_encode(array_values($rows), JSON_UNESCAPED_UNICODE));
    }

    public static function install(): bool
    {
        return Configuration::hasKey(self::CONFIG_KEY) || self::save(self::defaults());
    }

    public static function uninstall(): bool
    {
        return Configuration::deleteByName(self::CONFIG_KEY);
    }

    private static function slug(string $text): string
    {
        $ascii = Tools::str2url($text);

        return Tools::substr(trim((string) preg_replace('/[^a-z0-9-]+/', '-', strtolower((string) $ascii)), '-'), 0, 32);
    }

    /**
     * @param string[] $taken
     */
    private static function uniqueKey(string $key, array $taken): string
    {
        $candidate = $key;
        for ($suffix = 2; in_array($candidate, $taken, true); ++$suffix) {
            $candidate = $key . '-' . $suffix;
        }

        return $candidate;
    }
}
