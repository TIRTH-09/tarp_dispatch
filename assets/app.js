/**
 * ESSEN Dispatch System — Shared App Utilities  v2
 * Loaded with `defer` on all pages. Minimal & cacheable.
 */

(function () {
  'use strict';

  /* ── Auto-dismiss flash alerts after 5s with fade ── */
  document.addEventListener('DOMContentLoaded', function () {
    var flashes = document.querySelectorAll('[data-auto-dismiss]');
    flashes.forEach(function (el) {
      setTimeout(function () {
        el.style.transition = 'opacity 0.5s ease';
        el.style.opacity = '0';
        setTimeout(function () {
          if (el.parentNode) el.parentNode.removeChild(el);
        }, 500);
      }, 5000);
    });
  });

  /* ── Print button placeholder handler ── */
  window.bindPrintPlaceholder = function (btnId) {
    var btn = document.getElementById(btnId);
    if (!btn) return;
    btn.addEventListener('click', function () {
      var orig = btn.textContent;
      btn.textContent = 'Coming soon…';
      btn.disabled = true;
      setTimeout(function () {
        btn.textContent = orig;
        btn.disabled = false;
      }, 2000);
    });
  };

})();
