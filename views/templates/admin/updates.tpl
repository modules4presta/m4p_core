{**
 * m4p_core
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}

<div class="panel">
  <div class="panel-heading"><i class="icon-refresh"></i> {l s='Theme and module versions' d='Modules.M4pcore.Admin'}</div>

  {if !$m4p_updates_on}
    <p>{l s='Checking for updates is off.' d='Modules.M4pcore.Admin'}</p>
  {elseif !$m4p_updates_rows}
    <p>{l s='No verified list of versions yet. Use "Check now".' d='Modules.M4pcore.Admin'}</p>
  {else}
    {if $m4p_updates_pending}
      <p class="m4p-core-updates__lead">
        {l s='Updates available: %count%. Update m4p_core first, then the other modules, then the theme.' sprintf=['%count%' => $m4p_updates_pending] d='Modules.M4pcore.Admin'}
        <a href="{$m4p_updates_guide|escape:'html':'UTF-8'}" target="_blank" rel="noopener noreferrer">{l s='How to update' d='Modules.M4pcore.Admin'}</a>
      </p>
    {else}
      <p class="m4p-core-updates__lead">{l s='The theme and the installed modules are up to date.' d='Modules.M4pcore.Admin'}</p>
    {/if}

    <table class="table m4p-core-updates">
      <thead>
        <tr>
          <th>{l s='Component' d='Modules.M4pcore.Admin'}</th>
          <th>{l s='Installed' d='Modules.M4pcore.Admin'}</th>
          <th>{l s='Latest' d='Modules.M4pcore.Admin'}</th>
          <th>{l s='State' d='Modules.M4pcore.Admin'}</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        {foreach from=$m4p_updates_rows item=row}
          <tr>
            <td>
              <code>{$row.name|escape:'html':'UTF-8'}</code>
              {if $row.theme} <span class="m4p-core-updates__kind">{l s='theme' d='Modules.M4pcore.Admin'}</span>{/if}
            </td>
            <td>{if $row.installed}{$row.installed|escape:'html':'UTF-8'}{else}–{/if}</td>
            <td>{$row.available|escape:'html':'UTF-8'}</td>
            <td>
              {if $row.state == 'update'}
                <span class="badge badge-warning">{l s='update available' d='Modules.M4pcore.Admin'}</span>
              {elseif $row.state == 'current'}
                <span class="badge badge-success">{l s='up to date' d='Modules.M4pcore.Admin'}</span>
              {else}
                <span class="m4p-core-updates__muted">{l s='not installed' d='Modules.M4pcore.Admin'}</span>
              {/if}
            </td>
            <td class="text-right">
              <a href="{$row.changelog|escape:'html':'UTF-8'}" target="_blank" rel="noopener noreferrer">{l s='Changes' d='Modules.M4pcore.Admin'}</a>
              {if $row.state == 'update'}
                | <a href="{$row.url|escape:'html':'UTF-8'}" rel="noopener noreferrer">{l s='Download zip' d='Modules.M4pcore.Admin'}</a>
              {/if}
            </td>
          </tr>
        {/foreach}
      </tbody>
    </table>
  {/if}

  <form method="post" action="{$m4p_updates_action|escape:'html':'UTF-8'}" class="m4p-core-updates__foot">
    {if $m4p_updates_on}
      <span class="m4p-core-updates__muted">
        {if $m4p_updates_checked}{l s='Last check: %date%' sprintf=['%date%' => $m4p_updates_checked] d='Modules.M4pcore.Admin'}{/if}
      </span>
      <button type="submit" name="m4p_updates_check" class="btn btn-default">
        <i class="icon-refresh"></i> {l s='Check now' d='Modules.M4pcore.Admin'}
      </button>
    {/if}
  </form>
</div>

<div class="panel">
  <div class="panel-heading"><i class="icon-cogs"></i> {l s='Checking for updates' d='Modules.M4pcore.Admin'}</div>
  <form method="post" action="{$m4p_updates_action|escape:'html':'UTF-8'}">
    <p>{l s='Once a day, when someone opens the back office, the shop downloads the list of versions published with each theme release from GitHub. The request sends nothing about the shop, and the list is used only with a valid signature.' d='Modules.M4pcore.Admin'}</p>
    <label class="m4p-core-check">
      <input type="checkbox" name="m4p_updates_on" value="1"{if $m4p_updates_on} checked{/if}>
      {l s='Check for updates' d='Modules.M4pcore.Admin'}
    </label>
    <div class="m4p-core-updates__foot">
      <button type="submit" name="m4p_updates_switch" class="btn btn-primary">{l s='Save' d='Modules.M4pcore.Admin'}</button>
    </div>
  </form>
</div>
