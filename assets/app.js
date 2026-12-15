// Aivexa Tasks — small progressive enhancements (the app works without JS)
(function () {
  'use strict';

  // Confirm before destructive form submits
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
      if (!window.confirm(f.getAttribute('data-confirm'))) ev.preventDefault();
    });
  });

  // Three-dot menus
  function closeMenus(except) {
    document.querySelectorAll('.menu-pop').forEach(function (p) { if (p !== except) p.hidden = true; });
  }
  document.querySelectorAll('[data-menu]').forEach(function (btn) {
    btn.addEventListener('click', function (ev) {
      ev.stopPropagation();
      var pop = btn.nextElementSibling;
      closeMenus(pop);
      pop.hidden = !pop.hidden;
    });
  });
  document.addEventListener('click', function (ev) {
    if (!ev.target.closest('.menu-pop')) closeMenus(null);
  });
  document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') closeMenus(null); });

  // Show / hide password
  document.querySelectorAll('[data-pw-toggle]').forEach(function (b) {
    b.addEventListener('click', function () {
      var input = b.parentElement.querySelector('input');
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      b.textContent = show ? 'Hide' : 'Show';
    });
  });

  // Auto-hide toasts
  var toasts = document.getElementById('toasts');
  if (toasts) {
    setTimeout(function () {
      toasts.querySelectorAll('.toast').forEach(function (t) { t.classList.add('hide'); });
      setTimeout(function () { toasts.remove(); }, 400);
    }, 3200);
    toasts.addEventListener('click', function () { toasts.remove(); });
  }

  // Auto-grow update textareas
  document.querySelectorAll('.update-form textarea').forEach(function (ta) {
    ta.addEventListener('input', function () {
      ta.style.height = 'auto';
      ta.style.height = Math.min(ta.scrollHeight, 240) + 'px';
    });
  });

  // Prevent double submits
  document.querySelectorAll('form').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
      if (ev.defaultPrevented) return;
      if (f.dataset.sent) { ev.preventDefault(); return; }
      f.dataset.sent = '1';
      setTimeout(function () { delete f.dataset.sent; }, 4000);
    });
  });
})();
