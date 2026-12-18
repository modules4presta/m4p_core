{**
 * m4p_core
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}

<div class="m4p-core-settings">
  <div class="panel m4p-core-settings__nav">
    <div class="panel-heading"><i class="icon-list"></i> {l s='Sections' d='Modules.M4pcore.Admin'}</div>
    <ul>
      {foreach from=$m4p_sections key=id item=section}
        <li{if $id == $m4p_current} class="is-current"{/if}>
          <a href="{$m4p_base_link|escape:'html':'UTF-8'}&amp;section={$id|escape:'url'}">
            <i class="{$section.icon|escape:'html':'UTF-8'}"></i> {$section.title|escape:'html':'UTF-8'}
          </a>
        </li>
      {/foreach}
    </ul>
  </div>

  <div class="panel m4p-core-settings__form">
    <div class="panel-heading">
      <i class="{$m4p_section.icon|escape:'html':'UTF-8'}"></i> {$m4p_section.title|escape:'html':'UTF-8'}
      <span class="badge">{$m4p_shop|escape:'html':'UTF-8'}</span>
    </div>

    {if $m4p_section.description}
      <p class="text-muted">{$m4p_section.description|escape:'html':'UTF-8'}</p>
    {/if}

    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="section" value="{$m4p_current|escape:'html':'UTF-8'}">

      {foreach from=$m4p_section.fields item=field}
        {assign var=value value=$m4p_values[$field.key]}
        <div class="form-group{if $field.key|in_array:$m4p_refused} has-error{/if}">
          {if $field.type == 'switch' || $field.type == 'days' || $field.type == 'week' || $field.type == 'breakpoints'}
            <span class="control-label">{$field.label|escape:'html':'UTF-8'}</span>
          {else}
            <label for="f-{$field.key|escape:'html':'UTF-8'}">{$field.label|escape:'html':'UTF-8'}</label>
          {/if}

          {if $field.type == 'switch'}
            <label class="m4p-core-check" for="f-{$field.key|escape:'html':'UTF-8'}">
              <input type="checkbox" id="f-{$field.key|escape:'html':'UTF-8'}" name="{$field.key|escape:'html':'UTF-8'}"
                value="1"{if $value} checked{/if}{if !$m4p_can_edit} disabled{/if}>
              <span>{l s='On' d='Modules.M4pcore.Admin'}</span>
            </label>
          {elseif $field.type == 'week'}
            <div class="m4p-core-week">
              {foreach from=$m4p_day_names key=day item=dayName}
                <label class="m4p-core-week__day" for="f-{$field.key|escape:'html':'UTF-8'}-{$day|intval}">
                  <span>{$dayName|escape:'html':'UTF-8'}</span>
                  <input type="text" class="form-control fixed-width-md" id="f-{$field.key|escape:'html':'UTF-8'}-{$day|intval}"
                    name="{$field.key|escape:'html':'UTF-8'}[{$day|intval}]" value="{$m4p_week[$field.key][$day]|default:''|escape:'html':'UTF-8'}"
                    placeholder="{l s='Closed' d='Modules.M4pcore.Admin'}"{if !$m4p_can_edit} readonly{/if}>
                </label>
              {/foreach}
            </div>
          {elseif $field.type == 'breakpoints'}
            {capture name=m4p_bp_row}
              <tr data-m4p-bp-row>
                <td>
                  <input type="hidden" name="{$field.key|escape:'html':'UTF-8'}[__ROW__][key]" value="">
                  <input type="text" class="form-control" name="{$field.key|escape:'html':'UTF-8'}[__ROW__][label]" value="" maxlength="32"
                    aria-label="{l s='Name' d='Modules.M4pcore.Admin'}">
                </td>
                <td>
                  <div class="input-group m4p-core-bp__width">
                    <input type="number" class="form-control" name="{$field.key|escape:'html':'UTF-8'}[__ROW__][min]" value="" min="0" max="3840"
                      aria-label="{l s='From width' d='Modules.M4pcore.Admin'}">
                    <span class="input-group-addon">px</span>
                  </div>
                </td>
                <td class="text-right"><button type="button" class="btn btn-default" data-m4p-bp-remove>{l s='Delete' d='Modules.M4pcore.Admin'}</button></td>
              </tr>
            {/capture}
            <div class="m4p-core-bp" data-m4p-bp data-max="{$m4p_breakpoints_max|intval}">
              <table class="table m4p-core-bp__table">
                <thead>
                  <tr>
                    <th>{l s='Name' d='Modules.M4pcore.Admin'}</th>
                    <th>{l s='From width' d='Modules.M4pcore.Admin'}</th>
                    <th><span class="sr-only">{l s='Delete' d='Modules.M4pcore.Admin'}</span></th>
                  </tr>
                </thead>
                <tbody data-m4p-bp-rows>
                  {foreach from=$value key=rowIndex item=row}
                    <tr data-m4p-bp-row>
                      <td>
                        <input type="hidden" name="{$field.key|escape:'html':'UTF-8'}[{$rowIndex|escape:'html':'UTF-8'}][key]" value="{$row.key|default:''|escape:'html':'UTF-8'}">
                        <input type="text" class="form-control" name="{$field.key|escape:'html':'UTF-8'}[{$rowIndex|escape:'html':'UTF-8'}][label]"
                          value="{$row.label|default:''|escape:'html':'UTF-8'}" maxlength="32" aria-label="{l s='Name' d='Modules.M4pcore.Admin'}"{if !$m4p_can_edit} readonly{/if}>
                      </td>
                      <td>
                        <div class="input-group m4p-core-bp__width">
                          <input type="number" class="form-control" name="{$field.key|escape:'html':'UTF-8'}[{$rowIndex|escape:'html':'UTF-8'}][min]"
                            value="{$row.min|default:''|escape:'html':'UTF-8'}" min="0" max="3840" aria-label="{l s='From width' d='Modules.M4pcore.Admin'}"{if !$m4p_can_edit} readonly{/if}>
                          <span class="input-group-addon">px</span>
                        </div>
                      </td>
                      <td class="text-right">{if $m4p_can_edit}<button type="button" class="btn btn-default" data-m4p-bp-remove>{l s='Delete' d='Modules.M4pcore.Admin'}</button>{/if}</td>
                    </tr>
                  {/foreach}
                </tbody>
              </table>
              <input type="hidden" name="{$field.key|escape:'html':'UTF-8'}[_sent]" value="1">
              {if $m4p_can_edit}
                <template data-m4p-bp-template>{$smarty.capture.m4p_bp_row nofilter}</template>
                <button type="button" class="btn btn-default" data-m4p-bp-add>{l s='Add a width' d='Modules.M4pcore.Admin'}</button>
              {/if}
            </div>
          {elseif $field.type == 'days'}
            <div>
              {foreach from=$field.options key=optionValue item=optionLabel}
                <label class="m4p-core-check" for="f-{$field.key|escape:'html':'UTF-8'}-{$optionValue|escape:'html':'UTF-8'}">
                  <input type="checkbox" id="f-{$field.key|escape:'html':'UTF-8'}-{$optionValue|escape:'html':'UTF-8'}" name="{$field.key|escape:'html':'UTF-8'}[]"
                    value="{$optionValue|escape:'html':'UTF-8'}"{if "$optionValue"|in_array:$m4p_ticked[$field.key]} checked{/if}{if !$m4p_can_edit} disabled{/if}>
                  <span>{$optionLabel|escape:'html':'UTF-8'}</span>
                </label>
              {/foreach}
            </div>
          {elseif !empty($field.lang)}
            {foreach from=$m4p_languages item=language}
              <div class="input-group m4p-core-lang">
                <span class="input-group-addon" lang="{$language.iso_code|escape:'html':'UTF-8'}">{$language.iso_code|upper|escape:'html':'UTF-8'}</span>
                {if $field.type == 'file'}
                  <input type="file" class="form-control" id="f-{$field.key|escape:'html':'UTF-8'}{if !$language@first}-{$language.id_lang|intval}{/if}"
                    name="{$field.key|escape:'html':'UTF-8'}[{$language.id_lang|intval}]"{if isset($field.accept)} accept="{$field.accept|escape:'html':'UTF-8'}"{/if}{if !$m4p_can_edit} disabled{/if}>
                  {if !empty($value[$language.id_lang])}
                    <span class="input-group-addon">
                      <code>{$value[$language.id_lang]|escape:'html':'UTF-8'}</code>
                      <label class="m4p-core-check"><input type="checkbox" name="{$field.key|escape:'html':'UTF-8'}_REMOVE[{$language.id_lang|intval}]" value="1"{if !$m4p_can_edit} disabled{/if}> {l s='Remove' d='Modules.M4pcore.Admin'}</label>
                    </span>
                  {/if}
                {elseif $field.type == 'textarea'}
                  <textarea class="form-control" id="f-{$field.key|escape:'html':'UTF-8'}{if !$language@first}-{$language.id_lang|intval}{/if}"
                    name="{$field.key|escape:'html':'UTF-8'}[{$language.id_lang|intval}]" rows="3"{if !$m4p_can_edit} readonly{/if}>{$value[$language.id_lang]|default:''|escape:'html':'UTF-8'}</textarea>
                {else}
                  <input type="text" class="form-control" id="f-{$field.key|escape:'html':'UTF-8'}{if !$language@first}-{$language.id_lang|intval}{/if}"
                    name="{$field.key|escape:'html':'UTF-8'}[{$language.id_lang|intval}]" value="{$value[$language.id_lang]|default:''|escape:'html':'UTF-8'}"
                    {if isset($field.placeholder)} placeholder="{$field.placeholder|escape:'html':'UTF-8'}"{/if}{if !$m4p_can_edit} readonly{/if}>
                {/if}
              </div>
            {/foreach}
          {elseif $field.type == 'textarea'}
            <textarea class="form-control" id="f-{$field.key|escape:'html':'UTF-8'}"
              name="{$field.key|escape:'html':'UTF-8'}" rows="3"{if !$m4p_can_edit} readonly{/if}>{$value|escape:'html':'UTF-8'}</textarea>
          {elseif $field.type == 'color'}
            <div class="m4p-core-color">
              <input type="color" class="m4p-core-color__picker" aria-hidden="true" tabindex="-1"
                value="{if isset($m4p_swatches[$field.key])}{$m4p_swatches[$field.key]|escape:'html':'UTF-8'}{else}#000000{/if}"
                data-m4p-color-for="f-{$field.key|escape:'html':'UTF-8'}"{if !$m4p_can_edit} disabled{/if}>
              <input type="text" class="form-control" id="f-{$field.key|escape:'html':'UTF-8'}"
                name="{$field.key|escape:'html':'UTF-8'}" value="{$value|escape:'html':'UTF-8'}"
                {if isset($field.placeholder)} placeholder="{$field.placeholder|escape:'html':'UTF-8'}"{/if}{if !$m4p_can_edit} readonly{/if}>
            </div>
          {elseif $field.type == 'file'}
            <input type="file" class="form-control" id="f-{$field.key|escape:'html':'UTF-8'}" name="{$field.key|escape:'html':'UTF-8'}"
              {if isset($field.accept)} accept="{$field.accept|escape:'html':'UTF-8'}"{/if}{if !$m4p_can_edit} disabled{/if}>
            {if $value}<p class="help-block">{l s='Current file:' d='Modules.M4pcore.Admin'} <code>{$value|escape:'html':'UTF-8'}</code></p>{/if}
          {elseif $field.type == 'select'}
            <select class="form-control fixed-width-xxl" id="f-{$field.key|escape:'html':'UTF-8'}"
              name="{$field.key|escape:'html':'UTF-8'}"{if !$m4p_can_edit} disabled{/if}>
              {foreach from=$field.options key=optionValue item=optionLabel}
                <option value="{$optionValue|escape:'html':'UTF-8'}"{if $value == $optionValue} selected{/if}>
                  {$optionLabel|escape:'html':'UTF-8'}
                </option>
              {/foreach}
            </select>
          {else}
            <input type="{if $field.type == 'number'}number{elseif $field.type == 'email'}email{else}text{/if}"
              class="form-control" id="f-{$field.key|escape:'html':'UTF-8'}"
              name="{$field.key|escape:'html':'UTF-8'}" value="{$value|escape:'html':'UTF-8'}"
              {if isset($field.placeholder)} placeholder="{$field.placeholder|escape:'html':'UTF-8'}"{/if}
              {if isset($field.min)} min="{$field.min|intval}"{/if}
              {if isset($field.max)} max="{$field.max|intval}"{/if}{if !$m4p_can_edit} readonly{/if}>
          {/if}

          {if isset($m4p_field_errors[$field.key])}
            <p class="help-block">{$m4p_field_errors[$field.key]|escape:'html':'UTF-8'} {l s='Nothing in this list was saved.' d='Modules.M4pcore.Admin'}</p>
          {elseif $field.key|in_array:$m4p_refused}
            <p class="help-block">{l s='This value does not fit the field, so the previous one was kept.' d='Modules.M4pcore.Admin'}</p>
          {/if}
          {if isset($field.hint)}<p class="help-block">{$field.hint|escape:'html':'UTF-8'}</p>{/if}
          <p class="help-block"><code>{if isset($field.token)}--{$field.token|escape:'html':'UTF-8'} · {/if}{if !empty($field.core)}{$field.core|escape:'html':'UTF-8'}{else}{'M4P_CORE_'|cat:$field.key|escape:'html':'UTF-8'}{/if}</code></p>
        </div>
      {/foreach}

      {if $m4p_can_edit}
        <div class="panel-footer">
          <button type="submit" name="m4p_core_save" value="1" class="btn btn-default pull-right">
            <i class="process-icon-save"></i> {l s='Save' d='Modules.M4pcore.Admin'}
          </button>
        </div>
      {else}
        <p class="alert alert-info">{l s='This account may read these settings but not change them.' d='Modules.M4pcore.Admin'}</p>
      {/if}
    </form>
  </div>
</div>
