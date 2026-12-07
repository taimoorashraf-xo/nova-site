(function () {
  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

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

  // Show-password controls, so a typo is visible before submitting.
  document.querySelectorAll('[data-toggle-password]').forEach(function (box) {
    box.addEventListener('change', function () {
      var field = document.getElementById(box.getAttribute('data-toggle-password'));
      if (field) field.type = box.checked ? 'text' : 'password';
    });
  });

  if (!reduceMotion) {
    // Scroll reveal: only elements that start below the fold are hidden and
    // observed, so nothing visible on load ever flashes.
    if ('IntersectionObserver' in window) {
      var revealTargets = document.querySelectorAll(
        '.product-card, .index-row, .order-card, .panel, .card, .stat, .section-head, .page-intro, .detail-info, .cart-row, .summary-item'
      );
      var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            entry.target.classList.add('is-visible');
            observer.unobserve(entry.target);
          }
        });
      }, { rootMargin: '0px 0px -6% 0px', threshold: 0.06 });

      revealTargets.forEach(function (el) {
        if (el.getBoundingClientRect().top > window.innerHeight * 0.92) {
          el.classList.add('reveal');
          observer.observe(el);
        }
      });
    }

    // Compact the masthead once the page is scrolled.
    var header = document.querySelector('.site-header');
    if (header) {
      var ticking = false;
      var syncHeader = function () {
        if (ticking) return;
        ticking = true;
        window.requestAnimationFrame(function () {
          header.classList.toggle('is-scrolled', window.scrollY > 10);
          ticking = false;
        });
      };
      window.addEventListener('scroll', syncHeader, { passive: true });
      syncHeader();
    }
  }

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
    if (event.target.closest('.main-nav')) return;
    setOpen(false);
  });

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') setOpen(false);
  });
})();
