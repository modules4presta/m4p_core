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

use PrestaShop\PrestaShop\Adapter\MailTemplate\MailPartialTemplateRenderer;
use PrestaShop\PrestaShop\Adapter\SymfonyContainer;
use PrestaShop\PrestaShop\Core\MailTemplate\FolderThemeScanner;
use PrestaShop\PrestaShop\Core\MailTemplate\ThemeCollectionInterface;
use Twig\Loader\FilesystemLoader;

/**
 * E-mails of the M4P theme: the mail themes the shop theme carries in mails/_theme/, the data of the mail footer,
 * the light logo, the status icons, the parcel tracking and destination of the shipping mails, the tax row of the order
 * confirmation and the image of each order line.
 *
 * The parts that depend on this module come as slots: the generated template holds <!--{m4p_…}--> and the value
 * closes and reopens the comment around its markup, so without the module the slot stays a hidden comment.
 * The markup of a slot is a partial of the shop theme (mails/<iso>/m4p_*.tpl), rendered like the core partials.
 */
class M4pCoreMail
{
    public const THEMES_DIR = 'mails/_theme';

    public const IMAGE_TYPE = 'cart';

    private const TWIG_LOADER = 'prestashop.twig.modules.loader';

    /** Icons of the m4p mail theme (PNG 2x in mails/_theme/m4p/assets/): slot name => file, displayed size. */
    private const ICONS = [
        'check' => ['check-white.png', 16],
        'ok' => ['circle-check.png', 20],
        'info' => ['info.png', 20],
        'warn' => ['triangle-alert.png', 20],
        'err' => ['circle-alert.png', 20],
    ];

    private const ICON_DIR = self::THEMES_DIR . '/m4p/assets/';

    private const TRACKING_TEMPLATES = ['shipped', 'in_transit'];

    /** Label – value rows of these mails that stay out when their value is empty: [label, domain, value]. */
    private const OPTIONAL_ROWS = [
        'contact' => [['Email', 'Shop.Forms.Labels', '{email}'], ['Order', 'Modules.M4pcore.Shop', '{order_name}'], ['Attached file', 'Modules.M4pcore.Shop', '{attached_file}']],
        'contact_form' => [['Order', 'Modules.M4pcore.Shop', '{order_name}'], ['Product', 'Emails.Body', '{product_name}'], ['Attached file', 'Modules.M4pcore.Shop', '{attached_file}']],
        'new_order' => [['Customer', 'Modules.M4pcore.Shop', '{firstname} {lastname}'], ['Email', 'Shop.Forms.Labels', '{email}'], ['Payment', 'Emails.Body', '{payment}'], ['Carrier', 'Emails.Body', '{carrier}']],
        'm4p_manager_message' => [['Customer', 'Modules.M4pcore.Shop', '{customer_name}'], ['Company', 'Shop.Forms.Labels', '{company}'], ['Email', 'Shop.Forms.Labels', '{customer_email}']],
    ];

    /** A message panel of these mails that stays out when the message is empty. */
    private const OPTIONAL_PANELS = [
        'contact' => ['Message', 'Modules.M4pcore.Shop', '{message}'],
        'new_order' => ['Customer message', 'Modules.M4pcore.Shop', '{message}'],
    ];

    /** A totals row of these mails that stays out when the amount is zero. */
    private const OPTIONAL_TOTALS = [
        'new_order' => ['Gift wrapping', 'Shop.Theme.Checkout', '{total_wrapping}'],
    ];

    /**
     * Adds the mail themes of the active shop theme; their Twig files resolve under @MailThemes.
     */
    public static function addThemeMailThemes(ThemeCollectionInterface $mailThemes): void
    {
        $base = _PS_THEME_DIR_ . self::THEMES_DIR;
        $folders = is_dir($base) ? glob($base . '/*', GLOB_ONLYDIR) : [];
        $loader = $folders ? self::twigFilesystemLoader() : null;
        if ($loader === null) {
            return;
        }
        if (!in_array($base, $loader->getPaths('MailThemes'), true)) {
            $loader->addPath($base, 'MailThemes');
        }

        $known = [];
        foreach ($mailThemes as $theme) {
            $known[] = $theme->getName();
        }
        $scanner = new FolderThemeScanner(_PS_MODULE_DIR_);
        foreach ($folders as $folder) {
            if (in_array(basename($folder), $known, true)) {
                continue;
            }
            $theme = $scanner->scan($folder);
            if ($theme->getLayouts()->count() > 0) {
                $mailThemes->add($theme);
            }
        }
    }

    /**
     * The recipient address for the footer sentence (actionEmailSendBefore, the only hook that sees the recipient):
     * {recipient_email} and the slots that show the sentence naming it in place of the general one. The first
     * address of several; without a valid one the general sentence stays.
     *
     * @param array<string, mixed> $params the hook parameters, templateVars by reference
     */
    public static function addRecipient(array $params): void
    {
        if (!isset($params['templateVars']) || !is_array($params['templateVars'])) {
            return;
        }
        $to = $params['to'] ?? '';
        $email = trim((string) (is_array($to) ? (reset($to) ?: '') : $to));
        $vars = &$params['templateVars'];
        if (!Validate::isEmail($email)) {
            $vars += ['{recipient_email}' => '', '{m4p_recipient_on}' => '', '{m4p_recipient_on_end}' => '', '{m4p_recipient_off}' => '', '{m4p_recipient_off_end}' => ''];

            return;
        }
        $vars['{recipient_email}'] = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');
        $vars['{m4p_recipient_on}'] = '-->';
        $vars['{m4p_recipient_on_end}'] = '<!--';
        $vars['{m4p_recipient_off}'] = '--><span style="display:none;max-height:0;overflow:hidden;mso-hide:all;"><!--';
        $vars['{m4p_recipient_off_end}'] = '--></span><!--';
    }

    /**
     * Values for actionGetExtraMailTemplateVars: plain values, and the slots rendered from the theme partials.
     *
     * @param array<string, mixed> $templateVars the variables of the mail, keys with braces
     *
     * @return array<string, string>
     */
    public static function extraTemplateVars(string $template, array $templateVars, int $idLang): array
    {
        $context = Context::getContext();
        $idShop = (int) $context->shop->id;
        $language = new Language($idLang);
        $locale = (string) $language->locale;
        $translator = $context->getTranslator();

        $email = M4pCoreSales::email();
        $phone = M4pCoreSales::phone();
        $contactUrl = $context->link->getPageLink('contact', null, $idLang, null, false, $idShop);
        $logoLight = self::logoLightUrl($idLang);
        $address = self::addressLine();

        $vars = [
            '{shop_email}' => $email,
            '{shop_phone}' => $phone,
            '{shop_contact_url}' => $contactUrl,
            '{shop_address_line}' => $address,
            '{shop_logo_light}' => $logoLight,
        ];

        $links = [];
        if ($email !== '') {
            $links[] = ['href' => 'mailto:' . $email, 'label' => $email, 'text' => $email];
        }
        if ($phone !== '') {
            $links[] = ['href' => 'tel:' . preg_replace('/[^0-9+]/', '', $phone), 'label' => $phone, 'text' => $phone];
        }
        $contactLabel = $translator->trans('Contact', [], 'Emails.Body', $locale);
        $links[] = ['href' => $contactUrl, 'label' => $contactLabel, 'text' => $contactLabel . ': ' . $contactUrl];
        $company = trim((string) M4pCoreSettings::get('COMPANY_NAME', '', null, $idLang));
        $footerAddress = self::pickupShowsCompanyAddress($template, $templateVars) ? '' : $address;
        $footer = ['name' => $company !== '' ? $company : (string) ($templateVars['{shop_name}'] ?? ''), 'address' => $footerAddress, 'links' => $links];

        $renderer = self::partialRenderer();
        $vars['{m4p_footer_contact}'] = self::slot($renderer, 'm4p_footer_contact.tpl', $language, $footer);
        $vars['{m4p_footer_contact_txt}'] = self::render($renderer, 'm4p_footer_contact.txt', $language, $footer);
        $vars += self::footerNameSlots($company);
        $vars['{m4p_logo_light}'] = $logoLight === '' ? '' : self::slot($renderer, 'm4p_logo_light.tpl', $language, ['src' => $logoLight]);

        foreach (self::ICONS as $name => [$file, $size]) {
            $vars['{m4p_icon_' . $name . '}'] = self::iconSlot($renderer, $language, $file, $size);
        }

        if ($template === 'order_conf') {
            $vars += self::taxSlots($renderer, $language, $templateVars);
        }
        if ($template === 'bankwire') {
            $note = trim(strip_tags((string) ($templateVars['{bankwire_address}'] ?? '')));
            $vars['{m4p_bankwire_note}'] = $note === '' ? '' : self::slot($renderer, 'm4p_bankwire_note.tpl', $language, ['note' => (string) $templateVars['{bankwire_address}']]);
        }
        if (in_array($template, self::TRACKING_TEMPLATES, true)) {
            $vars += self::trackingSlots($renderer, $language, $templateVars);
        }
        $vars += self::optionalSlots($renderer, $language, $template, $templateVars);

        return $vars;
    }

    /**
     * The image of an order line for the order confirmation partial (actionPaymentModuleProductVarTplAfter).
     *
     * @param array<string, mixed> $product a line of Order::$product_list
     */
    public static function productImageUrl(array $product, Context $context): string
    {
        $idImage = (string) ($product['id_image'] ?? '');
        $rewrite = (string) ($product['link_rewrite'] ?? '');
        if (!preg_match('/^\d+-\d+$/', $idImage) || $rewrite === '') {
            return '';
        }

        return (string) $context->link->getImageLink($rewrite, $idImage, ImageType::getFormattedName(self::IMAGE_TYPE));
    }

    /**
     * A tax row added to the subtotal (prices without tax) or a row under the total that the total includes it.
     *
     * @param array<string, mixed> $templateVars
     *
     * @return array<string, string>
     */
    private static function taxSlots(?MailPartialTemplateRenderer $renderer, Language $language, array $templateVars): array
    {
        $order = new Order((int) ($templateVars['{id_order}'] ?? 0));
        if (!Validate::isLoadedObject($order)) {
            return ['{m4p_tax_added}' => '', '{m4p_tax_included}' => '', '{m4p_tax_added_txt}' => '', '{m4p_tax_included_txt}' => ''];
        }
        $context = Context::getContext();
        $sameCustomer = $context->customer && (int) $context->customer->id === (int) $order->id_customer;
        $taxExcluded = (int) ($sameCustomer ? Product::getTaxCalculationMethod() : Product::getTaxCalculationMethod((int) $order->id_customer)) === PS_TAX_EXC;

        $locale = (string) $language->locale;
        $translator = $context->getTranslator();
        $row = [
            'label' => $taxExcluded ? $translator->trans('VAT', [], 'Modules.M4pcore.Shop', $locale) : $translator->trans('incl. VAT', [], 'Modules.M4pcore.Shop', $locale),
            'value' => (string) ($templateVars['{total_tax_paid}'] ?? ''),
            'included' => !$taxExcluded,
        ];
        $slot = self::slot($renderer, 'm4p_order_tax.tpl', $language, $row);
        $text = self::render($renderer, 'm4p_order_tax.txt', $language, $row);

        return [
            '{m4p_tax_added}' => $taxExcluded ? $slot : '',
            '{m4p_tax_included}' => $taxExcluded ? '' : $slot,
            '{m4p_tax_added_txt}' => $taxExcluded ? $text : '',
            '{m4p_tax_included_txt}' => $taxExcluded ? '' : $text,
        ];
    }

    /**
     * Carrier and tracking number of a shipping mail, with the tracking link when the carrier has one.
     *
     * @param array<string, mixed> $templateVars
     *
     * @return array<string, string>
     */
    private static function trackingSlots(?MailPartialTemplateRenderer $renderer, Language $language, array $templateVars): array
    {
        $order = new Order((int) ($templateVars['{id_order}'] ?? 0));
        if (!Validate::isLoadedObject($order)) {
            return ['{m4p_tracking}' => '', '{m4p_tracking_txt}' => ''];
        }
        $carrier = new Carrier((int) $order->id_carrier, (int) $language->id);
        $number = trim((string) ($templateVars['{shipping_number}'] ?? $order->getShippingNumber()));
        $followup = trim((string) ($templateVars['{followup}'] ?? ''));

        $locale = (string) $language->locale;
        $translator = Context::getContext()->getTranslator();
        $rows = [];
        if (Validate::isLoadedObject($carrier)) {
            $rows[] = ['label' => $translator->trans('Carrier', [], 'Emails.Body', $locale), 'value' => M4pCoreLocalNames::carrierName($carrier, (int) $language->id) ?: (string) $carrier->name];
        }
        if ($number !== '') {
            $rows[] = ['label' => $translator->trans('Tracking number', [], 'Shop.Theme.Checkout', $locale), 'value' => $number];
        }
        $pickup = Validate::isLoadedObject($carrier) && M4pCoreMethodIcons::carrierIcon($carrier) === 'warehouse';
        $destination = $pickup ? self::pickupLines() : self::deliveryLines((int) $order->id_address_delivery);
        if ($destination) {
            $rows[] = [
                'label' => $pickup ? $translator->trans('Pickup point', [], 'Modules.M4pcore.Shop', $locale) : $translator->trans('Delivery address', [], 'Emails.Body', $locale),
                'value' => implode("\n", $destination),
                'lines' => $destination,
            ];
        }
        $tracking = [
            'rows' => $rows,
            'link' => $number !== '' && Validate::isAbsoluteUrl($followup) ? $followup : '',
            'link_label' => $translator->trans('Track the parcel', [], 'Modules.M4pcore.Shop', $locale),
        ];
        if (!$rows) {
            return ['{m4p_tracking}' => '', '{m4p_tracking_txt}' => ''];
        }

        return [
            '{m4p_tracking}' => self::slot($renderer, 'm4p_tracking.tpl', $language, $tracking),
            '{m4p_tracking_txt}' => self::render($renderer, 'm4p_tracking.txt', $language, $tracking),
        ];
    }

    /**
     * The company name in place of the shop name in the footer: the first slot prints it and hides {shop_name} in a
     * span the second slot closes. Without a company name both stay empty and the shop name shows.
     *
     * @return array<string, string>
     */
    private static function footerNameSlots(string $company): array
    {
        if ($company === '') {
            return ['{m4p_footer_name}' => '', '{m4p_footer_name_end}' => ''];
        }

        return [
            '{m4p_footer_name}' => '-->' . htmlspecialchars($company, ENT_QUOTES, 'UTF-8') . '<span style="display:none;max-height:0;overflow:hidden;mso-hide:all;"><!--',
            '{m4p_footer_name_end}' => '--></span><!--',
        ];
    }

    /**
     * A shipping mail of a pickup order whose pickup point is the company address: the footer leaves that address out.
     *
     * @param array<string, mixed> $templateVars
     */
    private static function pickupShowsCompanyAddress(string $template, array $templateVars): bool
    {
        if (!in_array($template, self::TRACKING_TEMPLATES, true) || trim((string) M4pCoreSettings::get('PICKUP_ADDRESS', '')) !== '') {
            return false;
        }
        $order = new Order((int) ($templateVars['{id_order}'] ?? 0));
        if (!Validate::isLoadedObject($order)) {
            return false;
        }
        $carrier = new Carrier((int) $order->id_carrier);

        return Validate::isLoadedObject($carrier) && M4pCoreMethodIcons::carrierIcon($carrier) === 'warehouse';
    }

    /**
     * The delivery address of an order on lines: company, name, street, postcode and city, country; no phone.
     *
     * @return string[]
     */
    private static function deliveryLines(int $idAddress): array
    {
        $address = new Address($idAddress);
        if (!Validate::isLoadedObject($address)) {
            return [];
        }
        $text = AddressFormat::generateAddress($address, ['avoid' => ['phone', 'phone_mobile', 'vat_number', 'dni', 'other']], "\n");

        return array_values(array_filter(array_map('trim', explode("\n", $text))));
    }

    /**
     * The pickup point of orders whose carrier has the warehouse icon: its own address, else the company address.
     *
     * @return string[]
     */
    private static function pickupLines(): array
    {
        foreach (['PICKUP_ADDRESS', 'COMPANY_ADDRESS'] as $key) {
            $lines = array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) M4pCoreSettings::get($key, '')) ?: [])));
            if ($lines) {
                return $lines;
            }
        }

        return [];
    }

    /**
     * The rows, the message panel and the totals row of OPTIONAL_* with the empty ones left out.
     *
     * @param array<string, mixed> $templateVars
     *
     * @return array<string, string>
     */
    private static function optionalSlots(?MailPartialTemplateRenderer $renderer, Language $language, string $template, array $templateVars): array
    {
        $locale = (string) $language->locale;
        $translator = Context::getContext()->getTranslator();
        $fill = static function (string $value) use ($templateVars): string {
            return trim(strtr($value, array_map('strval', $templateVars)));
        };
        $vars = [];

        if (isset(self::OPTIONAL_ROWS[$template])) {
            $rows = [];
            foreach (self::OPTIONAL_ROWS[$template] as [$label, $domain, $value]) {
                $value = $fill($value);
                if ($value !== '') {
                    $rows[] = ['label' => $translator->trans($label, [], $domain, $locale), 'value' => $value];
                }
            }
            $list = ['rows' => $rows, 'link' => '', 'link_label' => ''];
            $vars['{m4p_rows}'] = $rows ? self::slot($renderer, 'm4p_tracking.tpl', $language, $list) : '';
            $vars['{m4p_rows_txt}'] = $rows ? self::render($renderer, 'm4p_tracking.txt', $language, $list) : '';
        }

        if (isset(self::OPTIONAL_PANELS[$template])) {
            [$label, $domain, $value] = self::OPTIONAL_PANELS[$template];
            $html = $fill($value);
            $panel = ['label' => $translator->trans($label, [], $domain, $locale), 'html' => $html];
            $empty = trim(strip_tags($html)) === '';
            $vars['{m4p_panel}'] = $empty ? '' : self::slot($renderer, 'm4p_panel.tpl', $language, $panel);
            $vars['{m4p_panel_txt}'] = $empty ? '' : $panel['label'] . ":\n" . trim(strip_tags($html));
        }

        if (isset(self::OPTIONAL_TOTALS[$template])) {
            [$label, $domain, $value] = self::OPTIONAL_TOTALS[$template];
            $amount = $fill($value);
            $row = ['label' => $translator->trans($label, [], $domain, $locale), 'value' => $amount, 'included' => false];
            $zero = !preg_match('/[1-9]/', $amount);
            $vars['{m4p_total_optional}'] = $zero ? '' : self::slot($renderer, 'm4p_order_tax.tpl', $language, $row);
            $vars['{m4p_total_optional_txt}'] = $zero ? '' : self::render($renderer, 'm4p_order_tax.txt', $language, $row);
        }

        return $vars;
    }

    private static function iconSlot(?MailPartialTemplateRenderer $renderer, Language $language, string $file, int $size): string
    {
        if (!is_file(_PS_THEME_DIR_ . self::ICON_DIR . $file)) {
            return '';
        }
        $src = (string) Context::getContext()->link->getMediaLink(_THEME_DIR_ . self::ICON_DIR . $file);

        return self::slot($renderer, 'm4p_icon.tpl', $language, ['src' => $src, 'size' => $size]);
    }

    /**
     * @param array<string, mixed> $variables
     */
    private static function slot(?MailPartialTemplateRenderer $renderer, string $partial, Language $language, array $variables): string
    {
        $html = trim(self::render($renderer, $partial, $language, $variables));

        return $html === '' ? '' : '-->' . $html . '<!--';
    }

    /**
     * @param array<string, mixed> $variables
     */
    private static function render(?MailPartialTemplateRenderer $renderer, string $partial, Language $language, array $variables): string
    {
        return $renderer === null ? '' : $renderer->render($partial, $language, $variables, true);
    }

    private static function partialRenderer(): ?MailPartialTemplateRenderer
    {
        $smarty = Context::getContext()->smarty;

        return $smarty instanceof Smarty ? new MailPartialTemplateRenderer($smarty) : null;
    }

    private static function logoLightUrl(int $idLang): string
    {
        $file = M4pCoreLogoMark::langLogo($idLang, M4pCoreLogoMark::LIGHT_LANG_KEY);
        $path = $file !== '' ? _PS_IMG_ . $file : M4pCoreLogoMark::url(M4pCoreLogoMark::LIGHT_KEY);

        return $path === '' ? '' : (string) Context::getContext()->link->getMediaLink($path);
    }

    private static function addressLine(): string
    {
        $lines = array_filter(array_map('trim', preg_split('/\R/u', (string) M4pCoreSettings::get('COMPANY_ADDRESS', '')) ?: []));
        if (!$lines) {
            $city = trim(Configuration::get('PS_SHOP_CODE') . ' ' . Configuration::get('PS_SHOP_CITY'));
            $lines = array_filter([trim((string) Configuration::get('PS_SHOP_ADDR1')), $city]);
        }

        return implode(', ', $lines);
    }

    /**
     * The module template loader of the Twig chain: the only filesystem loader the container makes public.
     */
    private static function twigFilesystemLoader(): ?FilesystemLoader
    {
        $container = SymfonyContainer::getInstance();
        if ($container === null || !$container->has(self::TWIG_LOADER)) {
            return null;
        }
        $loader = $container->get(self::TWIG_LOADER);

        return $loader instanceof FilesystemLoader ? $loader : null;
    }
}
