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
 * The Updates page in the M4P menu and the notice about new versions of the theme and its modules.
 */
function upgrade_module_1_34_0(M4p_Core $module): bool
{
    return $module->installTabs() && $module->registerHook(M4p_Core::UPDATE_HOOKS);
}
