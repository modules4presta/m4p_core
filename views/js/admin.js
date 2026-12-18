/**
 * m4p_core
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */

document.addEventListener('input', function (event) {
  var picker = event.target.closest('[data-m4p-color-for]');
  if (picker) {
    document.getElementById(picker.getAttribute('data-m4p-color-for')).value = picker.value;
    return;
  }

  var text = event.target.closest('.m4p-core-color .form-control');
  if (text && /^#[0-9a-f]{6}$/i.test(text.value)) {
    text.parentNode.querySelector('[data-m4p-color-for]').value = text.value;
  }
});

// Screen widths: rows added from the <template> get a new index, the add button stops at the maximum.
document.addEventListener('click', function (event) {
  var list = event.target.closest('[data-m4p-bp]');
  if (!list) {
    return;
  }
  var rows = list.querySelector('[data-m4p-bp-rows]');
  var add = list.querySelector('[data-m4p-bp-add]');
  var max = parseInt(list.getAttribute('data-max'), 10) || 6;

  if (event.target.closest('[data-m4p-bp-add]')) {
    var template = list.querySelector('[data-m4p-bp-template]');
    rows.insertAdjacentHTML('beforeend', template.innerHTML.split('__ROW__').join('n' + Date.now()));
    rows.lastElementChild.querySelector('input[type="text"]').focus();
  } else if (event.target.closest('[data-m4p-bp-remove]')) {
    event.target.closest('[data-m4p-bp-row]').remove();
    if (add) {
      add.focus();
    }
  } else {
    return;
  }
  if (add) {
    add.disabled = rows.children.length >= max;
  }
});
