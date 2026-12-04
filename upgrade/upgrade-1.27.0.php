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
 * The texts the storefront shows keep one value per language: each stored value becomes the value of every language.
 */
function upgrade_module_1_27_0(M4p_Core $module): bool
{
    $names = [];
    foreach (['COMPANY_HOURS', 'FOOTER_PAYMENTS', 'FOOTER_DELIVERY', 'FOOTER_PICKUP', 'NEWSLETTER_TITLE', 'NEWSLETTER_TEXT',
        'HEADER_STRIP_GUEST', 'HEADER_STRIP_B2C', 'FEATURED_TILE_KICKER', 'FEATURED_TILE_TITLE', 'FEATURED_TILE_TEXT',
        'FEATURED_TILE_LINK_TEXT', 'TAB_BLUR_TITLE', 'PDP_GUEST_TEXT', 'COMPANY_CAPITAL'] as $key) {
        $names[] = '"' . pSQL(M4pCoreSettings::PREFIX . $key) . '"';
    }

    $db = Db::getInstance();
    $rows = $db->executeS(
        'SELECT c.`id_configuration`, c.`value` FROM `' . _DB_PREFIX_ . 'configuration` c'
        . ' WHERE (c.`name` IN (' . implode(',', $names) . ')'
        . ' OR c.`name` LIKE "M4P\_CORE\_PAYMENT\_NAME\_%" OR c.`name` LIKE "M4P\_CORE\_PAYMENT\_NOTE\_%")'
        . ' AND NOT EXISTS (SELECT 1 FROM `' . _DB_PREFIX_ . 'configuration_lang` cl WHERE cl.`id_configuration` = c.`id_configuration`)'
    );

    foreach ($rows ?: [] as $row) {
        foreach (Language::getIDs(false) as $idLang) {
            $db->insert('configuration_lang', [
                'id_configuration' => (int) $row['id_configuration'],
                'id_lang' => (int) $idLang,
                'value' => pSQL((string) $row['value'], true),
                'date_upd' => date('Y-m-d H:i:s'),
            ]);
        }
    }

    return true;
}
