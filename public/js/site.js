/*
 * Small behaviour shared by every page: the theme switch, toasts, the date chips of the cart, the print button and
 * the short addresses of the filters. Every page works without it.
 */
(function () {
  var root = document.documentElement;

  function setTheme(theme) {
    root.dataset.theme = theme;
    var meta = document.querySelector('meta[name="theme-color"]');
    if (meta) meta.content = theme === 'dark' ? '#11142A' : '#FAFBFF';
    document.querySelectorAll('[data-theme-switch]').forEach(function (button) {
      button.setAttribute('aria-pressed', String(theme === 'dark'));
    });
  }

  function savedTheme() {
    try {
      return localStorage.getItem('lc-theme');
    } catch (e) {
      return null;
    }
  }

  document.querySelectorAll('[data-theme-switch]').forEach(function (button) {
    button.hidden = false;
    button.addEventListener('click', function () {
      var next = root.dataset.theme === 'dark' ? 'light' : 'dark';
      try {
        localStorage.setItem('lc-theme', next);
      } catch (e) {
        /* A blocked store only means the choice lasts for this page. */
      }
      setTheme(next);
    });
  });
  setTheme(root.dataset.theme || 'light');
  matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function (event) {
    if (!savedTheme()) setTheme(event.matches ? 'dark' : 'light');
  });

  if (typeof bootstrap !== 'undefined') {
    document.querySelectorAll('.toast').forEach(function (toast) {
      new bootstrap.Toast(toast).show();
    });
  }

  document.querySelectorAll('[data-set-date]').forEach(function (chip) {
    chip.hidden = false;
    chip.addEventListener('click', function () {
      var input = document.getElementById(chip.getAttribute('aria-controls'));
      input.value = chip.dataset.setDate;
      input.dispatchEvent(new Event('change', { bubbles: true }));
    });
  });

  document.querySelectorAll('[data-print]').forEach(function (button) {
    button.hidden = false;
    button.addEventListener('click', function () {
      window.print();
    });
  });

  /* Fields left empty stay out of the address, so a filtered list has a short one. */
  document.querySelectorAll('form[data-skip-empty]').forEach(function (form) {
    form.addEventListener('formdata', function (event) {
      Array.from(event.formData.entries()).forEach(function (entry) {
        if (entry[1] === '' || (entry[0] === 'sort' && entry[1] === 'name')) event.formData.delete(entry[0]);
      });
    });
  });

  /* The filters start open where there is room for them and closed on a phone. */
  var filters = document.querySelector('details[data-open-wide]');
  if (filters && matchMedia('(max-width: 991.98px)').matches && !filters.hasAttribute('data-keep-open')) {
    filters.open = false;
  }
})();
