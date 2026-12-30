/* PharmaCare - shared JavaScript */
document.addEventListener('DOMContentLoaded', function () {

  /* ---- Auto-hide flash messages ---- */
  document.querySelectorAll('[data-autohide]').forEach(function (el) {
    setTimeout(function () { el.style.transition = '.5s'; el.style.opacity = 0; setTimeout(function(){ el.remove(); }, 500); }, 5000);
  });

  /* ---- Show / hide password ---- */
  document.querySelectorAll('.toggle-pw').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = btn.parentElement.querySelector('input');
      input.type = input.type === 'password' ? 'text' : 'password';
    });
  });

  /* ---- Modal helpers ---- */
  function openModal(id) { var m = document.getElementById(id); if (m) m.classList.add('open'); }
  function closeModal(m) { m.classList.remove('open'); }
  window.openModal = openModal;

  document.querySelectorAll('[data-open]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var modal = document.getElementById(btn.dataset.open);
      var form = modal.querySelector('form');
      if (btn.classList.contains('js-add')) {           // ADD mode
        form.reset();
        if (form.elements['id']) form.elements['id'].value = '';
        modal.querySelector('.modal-title').textContent = btn.dataset.title || 'Add';
        var pw = form.querySelector('[data-pw-required]'); if (pw) pw.required = true;
      }
      if (btn.classList.contains('js-edit')) {          // EDIT mode: fill fields from data-item JSON
        form.reset();
        var item = JSON.parse(btn.dataset.item);
        Object.keys(item).forEach(function (k) {
          if (form.elements[k] && form.elements[k].type !== 'file' && form.elements[k].type !== 'password') {
            form.elements[k].value = item[k] === null ? '' : item[k];
          }
        });
        modal.querySelector('.modal-title').textContent = btn.dataset.title || 'Edit';
        var pw2 = form.querySelector('[data-pw-required]'); if (pw2) pw2.required = false;
      }
      openModal(btn.dataset.open);
    });
  });
  document.querySelectorAll('.modal').forEach(function (m) {
    m.addEventListener('mousedown', function (e) { if (e.target === m && !m.dataset.locked) closeModal(m); });
    m.querySelectorAll('[data-close]').forEach(function (b) { b.addEventListener('click', function () { closeModal(m); }); });
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') document.querySelectorAll('.modal.open').forEach(function (m) { if (!m.dataset.locked) closeModal(m); });
  });

  /* ---- Confirm before delete ---- */
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) { if (!confirm(f.dataset.confirm)) e.preventDefault(); });
  });

  /* ---- Live table search ---- */
  document.querySelectorAll('.table-search').forEach(function (input) {
    input.addEventListener('input', function () {
      var q = input.value.toLowerCase();
      document.querySelectorAll(input.dataset.table + ' tbody tr').forEach(function (tr) {
        tr.style.display = tr.textContent.toLowerCase().indexOf(q) > -1 ? '' : 'none';
      });
    });
  });

  /* ---- Mobile sidebar ---- */
  var menuBtn = document.getElementById('menuBtn'), side = document.querySelector('.dash-side'), dash = document.getElementById('dash');
  if (menuBtn && side) menuBtn.addEventListener('click', function () {
    if (window.innerWidth > 860) dash.classList.toggle('collapsed'); else side.classList.toggle('open');
  });

  /* ---- Move the page's main action button next to the page title ---- */
  var pa = document.getElementById('pageActions'), act = document.querySelectorAll('[data-page-action]');
  if (pa) act.forEach(function (a) { pa.appendChild(a); });

  /* ---- Avatar / image preview ---- */
  document.querySelectorAll('input[type=file][data-preview]').forEach(function (inp) {
    inp.addEventListener('change', function () {
      var box = document.getElementById(inp.dataset.preview);
      if (inp.files && inp.files[0] && box) {
        var r = new FileReader();
        r.onload = function (ev) { box.innerHTML = '<img src="' + ev.target.result + '" alt="preview">'; };
        r.readAsDataURL(inp.files[0]);
      }
    });
  });

  /* ---- Session countdown (dashboard) ---- */
  var chip = document.getElementById('sessionChip');
  if (chip) {
    var remaining = parseInt(chip.dataset.remaining, 10);
    var label = document.getElementById('sessionTime');
    var tick = setInterval(function () {
      remaining--;
      if (remaining <= 0) {
        clearInterval(tick);
        label.textContent = '00:00';
        var m = document.getElementById('expiredModal');
        m.dataset.locked = '1'; m.classList.add('open');
        return;
      }
      var mm = String(Math.floor(remaining / 60)).padStart(2, '0'), ss = String(remaining % 60).padStart(2, '0');
      label.textContent = mm + ':' + ss;
      if (remaining <= 60) chip.classList.add('warn');
    }, 1000);
  }

  /* ---- POS cart (sales page) ---- */
  var posBody = document.getElementById('posBody');
  if (posBody) {
    var cart = [], med = document.getElementById('posMed'), qty = document.getElementById('posQty');
    var totalEl = document.getElementById('posTotal'), err = document.getElementById('posErr');
    var trashSvg = posBody.dataset.trash || '✕';
    function render() {
      posBody.innerHTML = '';
      var total = 0;
      cart.forEach(function (it, i) {
        var sub = it.price * it.qty; total += sub;
        var tr = document.createElement('tr');
        [i + 1, it.name, '$' + it.price.toFixed(2), it.qty, '$' + sub.toFixed(2)].forEach(function (v, c) {
          var td = document.createElement('td'); if (c === 4) { var b = document.createElement('b'); b.textContent = v; td.appendChild(b); } else td.textContent = v; tr.appendChild(td);
        });
        var td = document.createElement('td');
        [['medicine_id[]', it.id], ['qty[]', it.qty]].forEach(function (h) {
          var inp = document.createElement('input'); inp.type = 'hidden'; inp.name = h[0]; inp.value = h[1]; td.appendChild(inp);
        });
        var rm = document.createElement('button'); rm.type = 'button'; rm.className = 'ibtn ibtn-red'; rm.innerHTML = trashSvg;
        rm.addEventListener('click', function () { cart.splice(i, 1); render(); });
        td.appendChild(rm); tr.appendChild(td); posBody.appendChild(tr);
      });
      totalEl.textContent = '$' + total.toFixed(2);
    }
    document.getElementById('posAdd').addEventListener('click', function () {
      err.textContent = '';
      var opt = med.options[med.selectedIndex], q = parseInt(qty.value, 10);
      if (!opt.value) { err.textContent = 'Select a medicine first.'; return; }
      if (!q || q < 1) { err.textContent = 'Enter a quantity of 1 or more.'; return; }
      var stock = parseInt(opt.dataset.stock, 10), found = cart.filter(function (c) { return c.id === opt.value; })[0];
      var already = found ? found.qty : 0;
      if (already + q > stock) { err.textContent = 'Only ' + stock + ' of ' + opt.dataset.name + ' in stock.'; return; }
      if (found) found.qty += q; else cart.push({ id: opt.value, name: opt.dataset.name, price: parseFloat(opt.dataset.price), qty: q });
      med.selectedIndex = 0; qty.value = 1; render();
    });
    document.getElementById('posNew').addEventListener('click', function () { cart = []; render(); err.textContent = ''; });
    document.getElementById('posForm').addEventListener('submit', function (e) {
      if (!cart.length) { e.preventDefault(); err.textContent = 'Add at least one medicine to the sale.'; }
    });
  }
});
