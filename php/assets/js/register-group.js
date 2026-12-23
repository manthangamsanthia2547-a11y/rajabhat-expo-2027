/* Group registration form: add / remove member rows. */
(function () {
  var list = document.querySelector('[data-member-list]');
  var tpl = document.querySelector('[data-member-template]');
  var addBtn = document.querySelector('[data-member-add]');
  var count = document.querySelector('[data-member-count]');
  if (!list || !tpl || !addBtn) return;
  function refresh() {
    var rows = list.querySelectorAll('.reg-member-row');
    if (count) count.textContent = rows.length;
    rows.forEach(function (r) {
      var b = r.querySelector('.reg-member-remove');
      if (b) b.disabled = rows.length === 1;
    });
  }
  addBtn.addEventListener('click', function () {
    list.appendChild(tpl.content.cloneNode(true));
    refresh();
    var last = list.lastElementChild;
    if (last) { var input = last.querySelector('input'); if (input) input.focus(); }
  });
  list.addEventListener('click', function (ev) {
    var btn = ev.target.closest('.reg-member-remove');
    if (!btn || btn.disabled) return;
    btn.closest('.reg-member-row').remove();
    refresh();
  });
  var form = list.closest('form');
  if (form) form.addEventListener('reset', function () {
    setTimeout(function () {
      var rows = list.querySelectorAll('.reg-member-row');
      for (var i = rows.length - 1; i > 0; i--) rows[i].remove();
      refresh();
    }, 0);
  });
  refresh();
})();
