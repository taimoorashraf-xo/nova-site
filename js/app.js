(function () {
  // Destructive forms opt into a confirmation with data-confirm, which keeps
  // inline event handlers (and their CSP exemptions) out of the markup.
  document.addEventListener('submit', function (event) {
    var form = event.target;
    if (!form || typeof form.getAttribute !== 'function') return;
    var message = form.getAttribute('data-confirm');
    if (message && !window.confirm(message)) {
      event.preventDefault();
    }
  });

  var toggles = document.querySelectorAll('[data-nav-toggle]');
  if (!toggles.length) return;

  function setOpen(open) {
    document.body.classList.toggle('nav-open', open);
    toggles.forEach(function (btn) {
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  toggles.forEach(function (btn) {
    btn.addEventListener('click', function (event) {
      event.stopPropagation();
      setOpen(!document.body.classList.contains('nav-open'));
    });
  });

  document.addEventListener('click', function (event) {
    if (!document.body.classList.contains('nav-open')) return;
    if (event.target.closest('[data-nav-toggle]')) return;
    if (event.target.closest('.sidebar')) return;
    if (event.target.closest('.nav nav')) return;
    setOpen(false);
  });

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') setOpen(false);
  });
})();
