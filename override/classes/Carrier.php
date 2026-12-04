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

class Carrier extends CarrierCore
{
    /**
     * On the storefront and in its e-mails a carrier takes the name set for the language in m4p_core ("Names in
     * other languages"); without one, or in the back office, it keeps its own name.
     *
     * @param int|null $id
     * @param int|null $id_lang
     */
    public function __construct($id = null, $id_lang = null)
    {
        parent::__construct($id, $id_lang);

        if (!$this->id || defined('_PS_ADMIN_DIR_') || !Module::isEnabled('m4p_core')) {
            return;
        }
        require_once _PS_MODULE_DIR_ . 'm4p_core/classes/M4pCoreSettings.php';
        require_once _PS_MODULE_DIR_ . 'm4p_core/classes/M4pCoreLocalNames.php';
        $language = Context::getContext()->language;
        $idLang = $id_lang ? (int) $id_lang : ($language ? (int) $language->id : 0);
        $name = $idLang ? M4pCoreLocalNames::carrierName($this, $idLang) : '';
        if ($name !== '') {
            $this->name = $name;
        }
    }
}
