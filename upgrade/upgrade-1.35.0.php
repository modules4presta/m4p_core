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
 * The shared screen widths (M4P_CORE_BREAKPOINTS) with the defaults that follow the theme layout.
 */
function upgrade_module_1_35_0(M4p_Core $module): bool
{
    require_once __DIR__ . '/../classes/M4pCoreBreakpoints.php';

    return M4pCoreBreakpoints::install();
}
