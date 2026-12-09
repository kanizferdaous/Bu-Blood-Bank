// BU Blood Bank: small progressive enhancements. Everything works without JS.
document.addEventListener('DOMContentLoaded', () => {
  // Mobile sidebar
  const menu = document.querySelector('[data-menu]');
  const side = document.getElementById('side');
  if (menu && side) {
    menu.addEventListener('click', () => {
      const open = side.classList.toggle('open');
      menu.setAttribute('aria-expanded', open);
    });
  }

  // Confirm before destructive submits
  document.querySelectorAll('form[data-confirm]').forEach(f =>
    f.addEventListener('submit', e => { if (!confirm(f.dataset.confirm)) e.preventDefault(); }));
  document.querySelectorAll('[data-confirm-btn]').forEach(b =>
    b.addEventListener('click', e => { if (!confirm(b.dataset.confirmBtn)) e.preventDefault(); }));

  // Select-all checkbox
  document.querySelectorAll('[data-check-all]').forEach(all =>
    all.addEventListener('change', () =>
      all.closest('table').querySelectorAll('tbody input[type=checkbox]').forEach(c => c.checked = all.checked)));

  document.querySelectorAll('[data-autosubmit]').forEach(s => s.addEventListener('change', () => s.form.submit()));
  document.querySelectorAll('[data-print]').forEach(b => b.addEventListener('click', () => window.print()));

  // Client-side validation with inline messages (server validates again)
  document.querySelectorAll('form[data-validate]').forEach(form => {
    form.addEventListener('submit', e => {
      let first = null;
      form.querySelectorAll('input, select, textarea').forEach(el => {
        let msg = '';
        if (el.dataset.match) {
          const other = form.querySelector(`[name="${el.dataset.match}"]`);
          if (other && other.value !== el.value) msg = "Passwords don't match.";
        }
        if (!msg && !el.checkValidity()) {
          if (el.validity.valueMissing) msg = 'This field is required.';
          else if (el.validity.typeMismatch && el.type === 'email') msg = 'Enter a valid email address.';
          else if (el.validity.tooShort) msg = `Use at least ${el.minLength} characters.`;
          else if (el.validity.rangeUnderflow || el.validity.rangeOverflow) msg = `Enter a value between ${el.min || '…'} and ${el.max || '…'}.`;
          else msg = el.validationMessage;
        }
        setError(el, msg);
        if (msg && !first) first = el;
      });
      if (first) { e.preventDefault(); first.focus(); }
    });
  });

  function setError(el, msg) {
    const label = el.closest('label') || el.parentElement;
    let span = label.querySelector('.err');
    if (!msg) {
      if (span && span.dataset.js) span.remove();
      el.removeAttribute('aria-invalid');
      return;
    }
    if (!span) {
      span = document.createElement('span');
      span.className = 'err';
      span.dataset.js = '1';
      span.id = 'err-js-' + el.name;
      label.appendChild(span);
    }
    span.textContent = msg;
    el.setAttribute('aria-invalid', 'true');
    el.setAttribute('aria-describedby', span.id);
  }

  // Patient request form: live availability for the chosen group (<<include>> Check Blood Availability)
  const live = document.getElementById('live-avail');
  if (live) {
    const stock = JSON.parse(live.dataset.stock);
    const compat = JSON.parse(live.dataset.compat);
    const msg = live.querySelector('[data-avail-msg]');
    const groupSel = document.querySelector('select[name=blood_group]');
    const units = document.querySelector('input[name=units_required]');
    const render = () => {
      const g = groupSel.value;
      if (!g) { msg.textContent = "Choose a blood group to see what's available."; msg.className = 'muted'; return; }
      const need = parseInt(units.value, 10) || 1;
      const exact = stock[g];
      const total = compat[g].reduce((s, x) => s + stock[x], 0);
      const others = compat[g].filter(x => x !== g && stock[x] > 0).map(x => `${x}: ${stock[x]}`).join(', ');
      let text, cls;
      if (exact >= need) { text = `${exact} bags of ${g} on the shelf. Your request can be filled.`; cls = 'ok'; }
      else if (total >= need) { text = `${exact} bags of ${g}, plus compatible groups (${others}). Staff can fill it with compatible blood.`; cls = 'mid'; }
      else { text = `Only ${total} compatible bags right now. Send the request anyway; staff will reach donors.`; cls = 'bad'; }
      msg.textContent = text;
      msg.className = 'avail-' + cls;
    };
    groupSel.addEventListener('change', render);
    units.addEventListener('input', render);
    render();
  }
});
