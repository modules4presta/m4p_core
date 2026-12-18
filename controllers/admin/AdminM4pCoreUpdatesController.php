<?php

/**
 * m4p_core
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */

class AdminM4pCoreUpdatesController extends ModuleAdminController
{
    public function __construct()
    {
        $this->bootstrap = true;
        $this->display = 'view';

        parent::__construct();
    }

    public function setMedia($isNewTheme = false): void
    {
        parent::setMedia($isNewTheme);

        $this->addCSS(_MODULE_DIR_ . 'm4p_core/views/css/admin.css');
    }

    public function initPageHeaderToolbar(): void
    {
        parent::initPageHeaderToolbar();

        $this->page_header_toolbar_title = $this->trans('Updates', [], 'Modules.M4pcore.Admin');
        $this->page_header_toolbar_btn = [];
    }

    public function postProcess()
    {
        if (Tools::isSubmit('m4p_updates_check')) {
            M4pCoreUpdates::refresh(true);
            $this->redirectAfterSave();
        }

        if (Tools::isSubmit('m4p_updates_switch')) {
            M4pCoreUpdates::setEnabled((bool) Tools::getValue('m4p_updates_on'));
            $this->redirectAfterSave();
        }

        return parent::postProcess();
    }

    public function initContent(): void
    {
        parent::initContent();

        M4pCoreUpdates::refresh();

        $error = M4pCoreUpdates::lastError();
        if ($error !== '' && M4pCoreUpdates::enabled()) {
            $this->warnings[] = $this->errorText($error);
        }

        $checkedAt = M4pCoreUpdates::checkedAt();

        $this->context->smarty->assign([
            'm4p_updates_on' => M4pCoreUpdates::enabled(),
            'm4p_updates_checked' => $checkedAt > 0 ? Tools::displayDate(date('Y-m-d H:i:s', $checkedAt), true) : '',
            'm4p_updates_rows' => M4pCoreUpdates::components(),
            'm4p_updates_pending' => count(M4pCoreUpdates::pending()),
            'm4p_updates_action' => $this->context->link->getAdminLink('AdminM4pCoreUpdates'),
            'm4p_updates_guide' => 'https://github.com/modules4presta/Prestashop-B2B-B2C-Theme#updating',
        ]);

        $this->content .= $this->context->smarty->fetch(
            _PS_MODULE_DIR_ . 'm4p_core/views/templates/admin/updates.tpl'
        );

        $this->context->smarty->assign('content', $this->content);
    }

    private function redirectAfterSave(): void
    {
        Tools::redirectAdmin($this->context->link->getAdminLink('AdminM4pCoreUpdates'));
    }

    private function errorText(string $code): string
    {
        switch ($code) {
            case 'network':
                return $this->trans('The list of versions could not be downloaded. The shop may block outgoing connections; the check repeats tomorrow, or now with "Check now".', [], 'Modules.M4pcore.Admin');
            case 'curl':
                return $this->trans('PHP on this server has no cURL extension, so the shop cannot check for updates. Ask the hosting provider to enable it.', [], 'Modules.M4pcore.Admin');
            case 'sodium':
                return $this->trans('PHP on this server has no sodium extension, so the shop cannot verify the list of versions. Ask the hosting provider to enable it.', [], 'Modules.M4pcore.Admin');
            default:
                return $this->trans('The downloaded list of versions failed the signature or format check and was not used. The page shows the last verified list.', [], 'Modules.M4pcore.Admin');
        }
    }
}
