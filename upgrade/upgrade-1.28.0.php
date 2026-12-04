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
 * Names PrestaShop keeps in one language get a value per language in m4p_core: the hooks that apply them, the
 * carrier override, and the current PrestaShop values as the values of the default language. The legal name of
 * the company becomes a value per language too.
 */
function upgrade_module_1_28_0(M4p_Core $module): bool
{
    if (!$module->registerHook(['actionFrontControllerInitAfter', 'actionEmailSendBefore', 'actionPresentProduct', 'actionPresentProductListing'])) {
        return false;
    }
    $installed = _PS_OVERRIDE_DIR_ . 'classes/Carrier.php';
    if (!(is_file($installed) && strpos((string) file_get_contents($installed), 'M4pCoreLocalNames') !== false) && !$module->addOverride('Carrier')) {
        return false;
    }

    $db = Db::getInstance();
    $company = $db->executeS(
        'SELECT c.`id_configuration`, c.`value` FROM `' . _DB_PREFIX_ . 'configuration` c'
        . ' WHERE c.`name` = "' . pSQL(M4pCoreSettings::PREFIX . 'COMPANY_NAME') . '"'
        . ' AND NOT EXISTS (SELECT 1 FROM `' . _DB_PREFIX_ . 'configuration_lang` cl WHERE cl.`id_configuration` = c.`id_configuration`)'
    );
    foreach ($company ?: [] as $row) {
        foreach (Language::getIDs(false) as $idLang) {
            $db->insert('configuration_lang', [
                'id_configuration' => (int) $row['id_configuration'],
                'id_lang' => (int) $idLang,
                'value' => pSQL((string) $row['value'], true),
                'date_upd' => date('Y-m-d H:i:s'),
            ]);
        }
    }

    $idDefault = (int) Configuration::get('PS_LANG_DEFAULT');
    $current = [
        M4pCoreLocalNames::SHOP_NAME => (string) Configuration::get('PS_SHOP_NAME'),
        M4pCoreLocalNames::WIRE_OWNER => (string) Configuration::get('BANK_WIRE_OWNER'),
        M4pCoreLocalNames::WIRE_ADDRESS => (string) Configuration::get('BANK_WIRE_ADDRESS'),
    ];
    foreach (M4pCoreLocalNames::carriers() as $carrier) {
        $current[M4pCoreLocalNames::carrierKey((int) $carrier['id_reference'])] = (string) $carrier['name'];
    }
    foreach (M4pCoreLocalNames::units() as $unity) {
        $current[M4pCoreLocalNames::unitKey($unity)] = $unity;
    }
    foreach ($current as $key => $value) {
        if (trim($value) === '' || M4pCoreSettings::get($key, null, null, $idDefault) !== null) {
            continue;
        }
        $values = array_fill_keys(Language::getIDs(false), '');
        $values[$idDefault] = $value;
        M4pCoreSettings::set($key, $values);
    }

    return true;
}
