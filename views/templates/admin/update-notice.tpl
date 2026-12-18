{**
 * m4p_core
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}

<div class="alert alert-info m4p-core-update-notice" role="status">
  {l s='M4P updates available: %names%.' sprintf=['%names%' => $m4p_update_names] d='Modules.M4pcore.Admin'}
  <a href="{$m4p_update_link|escape:'html':'UTF-8'}">{l s='See versions' d='Modules.M4pcore.Admin'}</a>
</div>
