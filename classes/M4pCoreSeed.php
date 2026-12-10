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
 * Starting data of a fresh install: the newsletter photo, the hours of the sales desk and Polish
 * names of the footer blocks and CMS pages that PrestaShop installs in English. Nothing a shop
 * has already set is changed.
 */
class M4pCoreSeed
{
    /** Monday to Friday, 8:00–16:00, in the format of the "Hours" field. */
    private const SALES_HOURS = '{"1":["08:00","16:00"],"2":["08:00","16:00"],"3":["08:00","16:00"],"4":["08:00","16:00"],"5":["08:00","16:00"]}';

    /** English names PrestaShop installs => Polish names. */
    private const LINK_BLOCKS = ['Products' => 'Produkty', 'Our company' => 'Nasza firma'];

    /** English CMS titles PrestaShop installs => Polish title and address. */
    private const CMS_PAGES = [
        'Delivery' => ['Dostawa', 'dostawa'],
        'Legal Notice' => ['Informacje prawne', 'informacje-prawne'],
        'Terms and conditions of use' => ['Regulamin', 'regulamin'],
        'About us' => ['O nas', 'o-nas'],
        'Secure payment' => ['Bezpieczne płatności', 'bezpieczne-platnosci'],
    ];

    public static function run(): void
    {
        M4pCoreLogoMark::seed(__DIR__ . '/../views/img/seed/newsletter.jpg', M4pCoreLogoMark::NEWSLETTER_KEY);

        if (trim((string) M4pCoreSettings::get(M4pCoreSales::HOURS, '')) === '') {
            M4pCoreSettings::set(M4pCoreSales::HOURS, self::SALES_HOURS);
        }

        $idPolish = (int) Language::getIdByIso('pl');
        if ($idPolish > 0) {
            self::polishFooter($idPolish);
        }
    }

    private static function polishFooter(int $idLang): void
    {
        $db = Db::getInstance();
        if (Module::isInstalled('ps_linklist')) {
            foreach (self::LINK_BLOCKS as $english => $polish) {
                $db->update(
                    'link_block_lang',
                    ['name' => pSQL($polish)],
                    '`id_lang` = ' . $idLang . ' AND `name` = \'' . pSQL($english) . '\'',
                );
            }
        }

        foreach (self::CMS_PAGES as $english => [$title, $rewrite]) {
            $db->update(
                'cms_lang',
                ['meta_title' => pSQL($title), 'head_seo_title' => pSQL($title), 'link_rewrite' => pSQL($rewrite)],
                '`id_lang` = ' . $idLang . ' AND `meta_title` = \'' . pSQL($english) . '\'',
            );
        }
    }
}
