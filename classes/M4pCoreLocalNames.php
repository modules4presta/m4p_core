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
 * Names PrestaShop keeps in one language – the shop name and logo, carrier names, the account owner and bank of
 * the bank transfer module and the unit of the unit price – with a value per language. A language without a value keeps
 * the PrestaShop value, and nothing is written back to PrestaShop: the storefront and the e-mails get the value
 * of their language for the current request only.
 */
class M4pCoreLocalNames
{
    public const SHOP_NAME = 'SHOP_NAME';
    public const WIRE_OWNER = 'WIRE_OWNER';
    public const WIRE_ADDRESS = 'WIRE_ADDRESS';

    /** PrestaShop setting => the setting with its value per language. */
    private const CONFIG = ['PS_SHOP_NAME' => self::SHOP_NAME, 'BANK_WIRE_OWNER' => self::WIRE_OWNER, 'BANK_WIRE_ADDRESS' => self::WIRE_ADDRESS];

    private const CARRIER_PREFIX = 'CARRIER_NAME_';
    private const UNIT_PREFIX = 'UNIT_';
    private const WIRE_MODULE = 'ps_wirepayment';

    public static function carrierKey(int $idReference): string
    {
        return self::CARRIER_PREFIX . $idReference;
    }

    /** pcs. → UNIT_PCS, kg → UNIT_KG */
    public static function unitKey(string $unity): string
    {
        return self::UNIT_PREFIX . strtoupper(trim((string) preg_replace('/[^A-Za-z0-9]+/', '_', trim($unity)), '_'));
    }

    public static function value(string $key, int $idLang): string
    {
        return trim((string) M4pCoreSettings::get($key, '', null, $idLang));
    }

    /** The carrier name in the language, '' when the language keeps the PrestaShop name. */
    public static function carrierName(Carrier $carrier, int $idLang): string
    {
        return $carrier->id_reference ? self::value(self::carrierKey((int) $carrier->id_reference), $idLang) : '';
    }

    public static function unit(string $unity, int $idLang): string
    {
        $unity = trim($unity);

        return $unity === '' ? '' : self::value(self::unitKey($unity), $idLang);
    }

    /**
     * The shop name and the bank account owner of the language for the rest of the request.
     */
    public static function applyToRequest(int $idLang): void
    {
        foreach (self::CONFIG as $configKey => $key) {
            $value = self::value($key, $idLang);
            if ($value !== '') {
                Configuration::set($configKey, $value);
            }
        }
        $logo = M4pCoreLogoMark::langLogo($idLang);
        if ($logo !== '') {
            Configuration::set('PS_LOGO', $logo);
        }
    }

    /**
     * An e-mail in the language of its recipient: the shop name and the bank account owner through the
     * configuration the mailer reads, the carrier name and the account owner in the template variables.
     *
     * @param array<string, mixed> $params the parameters of actionEmailSendBefore
     */
    public static function applyToMail(array $params): void
    {
        $idLang = (int) ($params['idLang'] ?? 0);
        if (!$idLang || !isset($params['templateVars']) || !is_array($params['templateVars'])) {
            return;
        }
        self::applyToRequest($idLang);
        $mailLogo = M4pCoreLogoMark::langLogo($idLang, M4pCoreLogoMark::MAIL_LANG_KEY);
        if ($mailLogo !== '') {
            Configuration::set('PS_LOGO_MAIL', $mailLogo);
        }
        $vars = &$params['templateVars'];

        foreach (['{bankwire_owner}' => self::WIRE_OWNER, '{bankwire_address}' => self::WIRE_ADDRESS] as $var => $key) {
            $value = self::value($key, $idLang);
            if ($value !== '' && isset($vars[$var])) {
                $vars[$var] = $value;
            }
        }

        if (isset($vars['{carrier}']) && is_string($vars['{carrier}'])) {
            foreach (self::carriers() as $row) {
                $name = self::value(self::carrierKey((int) $row['id_reference']), $idLang);
                if ($name !== '' && $vars['{carrier}'] === (string) $row['name']) {
                    $vars['{carrier}'] = $name;
                    break;
                }
            }
        }
    }

    /**
     * The unit of the unit price of a presented product in the language of the page.
     *
     * @param ArrayAccess<string, mixed>|array<string, mixed> $product
     */
    public static function applyToProduct(&$product, int $idLang): void
    {
        $unity = isset($product['unity']) ? (string) $product['unity'] : '';
        $unit = self::unit($unity, $idLang);
        if ($unit === '') {
            return;
        }
        $fullPrice = isset($product['unit_price_full']) ? (string) $product['unit_price_full'] : '';
        self::write($product, 'unity', $unit);
        if ($fullPrice !== '' && substr($fullPrice, -strlen($unity)) === $unity) {
            self::write($product, 'unit_price_full', substr($fullPrice, 0, -strlen($unity)) . $unit);
        }
    }

    /**
     * Fields of the settings page: one field per language for every name, the PrestaShop value as the placeholder.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function fields(Module $module): array
    {
        $fields = [[
            'key' => self::SHOP_NAME, 'lang' => true, 'type' => 'text',
            'label' => $module->trans('Shop name', [], 'Modules.M4pcore.Admin'),
            'placeholder' => (string) Configuration::get('PS_SHOP_NAME'),
        ], [
            'key' => M4pCoreLogoMark::LANG_KEY, 'lang' => true, 'type' => 'file', 'accept' => '.png,.webp,.jpg,.jpeg',
            'label' => $module->trans('Logo', [], 'Modules.M4pcore.Admin'),
            'hint' => $module->trans('PNG, WebP or JPG in the size of the shop logo. Empty: the shop logo.', [], 'Modules.M4pcore.Admin'),
        ], [
            'key' => M4pCoreLogoMark::LIGHT_LANG_KEY, 'lang' => true, 'type' => 'file', 'accept' => '.png,.webp,.jpg,.jpeg',
            'label' => $module->trans('Light logo', [], 'Modules.M4pcore.Admin'),
            'hint' => $module->trans('PNG, WebP or JPG for dark backgrounds (footer). Empty: the light logo from Footer.', [], 'Modules.M4pcore.Admin'),
        ], [
            'key' => M4pCoreLogoMark::MAIL_LANG_KEY, 'lang' => true, 'type' => 'file', 'accept' => '.png,.jpg,.jpeg',
            'label' => $module->trans('Logo in e-mails', [], 'Modules.M4pcore.Admin'),
            'hint' => $module->trans('PNG or JPG, twice the width it is shown at in the e-mail. Empty: the e-mail logo of the shop.', [], 'Modules.M4pcore.Admin'),
        ]];
        if (Module::isInstalled(self::WIRE_MODULE)) {
            $fields[] = [
                'key' => self::WIRE_OWNER, 'lang' => true, 'type' => 'text',
                'label' => $module->trans('Bank transfer: account owner', [], 'Modules.M4pcore.Admin'),
                'placeholder' => (string) Configuration::get('BANK_WIRE_OWNER'),
            ];
            $fields[] = [
                'key' => self::WIRE_ADDRESS, 'lang' => true, 'type' => 'text',
                'label' => $module->trans('Bank transfer: bank name and address', [], 'Modules.M4pcore.Admin'),
                'placeholder' => (string) Configuration::get('BANK_WIRE_ADDRESS'),
            ];
        }
        foreach (self::carriers() as $row) {
            $fields[] = [
                'key' => self::carrierKey((int) $row['id_reference']), 'lang' => true, 'type' => 'text',
                'label' => $module->trans('Carrier: %name%', ['%name%' => $row['name']], 'Modules.M4pcore.Admin'),
                'placeholder' => (string) $row['name'],
            ];
        }
        foreach (self::units() as $unity) {
            $fields[] = [
                'key' => self::unitKey($unity), 'lang' => true, 'type' => 'text',
                'label' => $module->trans('Unit of the unit price: %unit%', ['%unit%' => $unity], 'Modules.M4pcore.Admin'),
                'placeholder' => $unity,
            ];
        }

        return $fields;
    }

    /** @return array<int, array<string, mixed>> active carriers, one row per carrier reference */
    public static function carriers(): array
    {
        $rows = [];
        foreach (Carrier::getCarriers((int) Configuration::get('PS_LANG_DEFAULT'), false, false, false, null, Carrier::ALL_CARRIERS) as $row) {
            $rows[(int) $row['id_reference']] = $row;
        }

        return array_values($rows);
    }

    /** @return string[] the units products use for their unit price */
    public static function units(): array
    {
        $units = Db::getInstance()->executeS(
            'SELECT DISTINCT TRIM(`unity`) AS unity FROM `' . _DB_PREFIX_ . 'product_shop`'
            . ' WHERE TRIM(`unity`) <> "" ORDER BY unity'
        ) ?: [];

        return array_values(array_filter(array_map(static function (array $row): string {
            return (string) $row['unity'];
        }, $units)));
    }

    /**
     * @param ArrayAccess<string, mixed>|array<string, mixed> $product
     * @param string $value
     */
    private static function write(&$product, string $key, string $value): void
    {
        if ($product instanceof PrestaShop\PrestaShop\Adapter\Presenter\AbstractLazyArray) {
            $product->offsetSet($key, $value, true);

            return;
        }
        $product[$key] = $value;
    }
}
