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
 * E-mails of the M4P theme: its mail themes, the data of the mail footer and the image of each order line.
 */
function upgrade_module_1_31_0(M4p_Core $module): bool
{
    return $module->registerHook(M4p_Core::MAIL_HOOKS);
}
