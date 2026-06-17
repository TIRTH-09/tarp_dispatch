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

    /* ── Theme Toggle Logic ── */
    var themeToggle = document.getElementById('theme-toggle');
    if (themeToggle) {
      var iconMoon = themeToggle.querySelector('.icon-moon');
      var iconSun = themeToggle.querySelector('.icon-sun');

      // Set initial icon state based on current theme
      var currentTheme = document.documentElement.getAttribute('data-theme');
      if (currentTheme === 'dark') {
        iconMoon.style.display = 'none';
        iconSun.style.display = 'inline';
      }

      themeToggle.addEventListener('click', function () {
        var isDark = document.documentElement.getAttribute('data-theme') === 'dark';
        if (isDark) {
          document.documentElement.removeAttribute('data-theme');
          localStorage.setItem('theme', 'light');
          iconMoon.style.display = 'inline';
          iconSun.style.display = 'none';
        } else {
          document.documentElement.setAttribute('data-theme', 'dark');
          localStorage.setItem('theme', 'dark');
          iconMoon.style.display = 'none';
          iconSun.style.display = 'inline';
        }
      });
    }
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
