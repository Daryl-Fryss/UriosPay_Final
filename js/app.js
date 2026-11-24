/* =====================================================================
   UriosPay - shared interface behaviour
   No inline JavaScript lives in the PHP pages. Everything is bound here
   with data-* attributes, and every action degrades gracefully.
   ===================================================================== */
(function () {
  'use strict';

  function onReady(fn) {
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', fn);
    } else {
      fn();
    }
  }

  onReady(function () {
    // ---- dismissible alerts ----
    document.querySelectorAll('[data-dismiss-alert]').forEach(function (button) {
      button.addEventListener('click', function () {
        var alert = button.closest('.alert');
        if (alert) {
          alert.remove();
        }
      });
    });

    // ---- show / hide password ----
    document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
      button.addEventListener('click', function () {
        var target = document.getElementById(button.getAttribute('data-target') || '');
        if (!target) {
          return;
        }
        var showing = target.getAttribute('type') === 'text';
        target.setAttribute('type', showing ? 'password' : 'text');
        button.setAttribute('aria-pressed', showing ? 'false' : 'true');
        button.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
        var label = button.querySelector('[data-eye-label]');
        if (label) {
          label.textContent = showing ? 'Show' : 'Hide';
        }
      });
    });

    // ---- refresh the CAPTCHA image ----
    document.querySelectorAll('[data-captcha-refresh]').forEach(function (button) {
      button.addEventListener('click', function () {
        var image = document.getElementById(button.getAttribute('data-target') || 'captchaImage');
        if (!image) {
          return;
        }
        var base = image.getAttribute('data-src') || image.getAttribute('src') || '';
        var clean = base.split('?')[0];
        image.setAttribute('src', clean + '?t=' + Date.now());
        var field = document.getElementById(button.getAttribute('data-field') || 'captcha');
        if (field) {
          field.value = '';
          field.focus();
        }
      });
    });

    // ---- live transfer total (display only; the server recalculates) ----
    var transferAmount = document.getElementById('amount');
    var transferTotal = document.querySelector('[data-transfer-total]');
    if (transferAmount && transferTotal) {
      var updateTotal = function () {
        var value = parseFloat(transferAmount.value);
        if (isNaN(value) || value <= 0) {
          transferTotal.textContent = 'Enter an amount';
          return;
        }
        transferTotal.textContent = '₱' + value.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
      };
      transferAmount.addEventListener('input', updateTotal);
      updateTotal();
    }

    // ---- lockout countdown ----
    document.querySelectorAll('[data-lockout-until]').forEach(function (container) {
      var until = parseInt(container.getAttribute('data-lockout-until') || '0', 10) * 1000;
      var label = container.querySelector('[data-lockout-countdown]');
      var targets = document.querySelectorAll('[data-lockout-disable]');
      var tick = function () {
        var left = Math.ceil((until - Date.now()) / 1000);
        if (left <= 0) {
          window.location.reload();
          return;
        }
        if (label) {
          label.textContent = left + 's';
        }
        window.setTimeout(tick, 1000);
      };
      if (until > Date.now()) {
        targets.forEach(function (target) {
          if (target.tagName === 'A') {
            target.classList.add('is-disabled');
            target.setAttribute('aria-disabled', 'true');
          } else {
            target.disabled = true;
          }
        });
        tick();
      }
    });

    // ---- resend countdown on the OTP page ----
    document.querySelectorAll('[data-resend-button]').forEach(function (button) {
      var wait = parseInt(button.getAttribute('data-wait') || '0', 10);
      if (!wait || wait <= 0) {
        button.disabled = false;
        button.textContent = 'Resend code';
        return;
      }
      button.disabled = true;
      var tick = function () {
        wait -= 1;
        if (wait > 0) {
          button.textContent = 'Resend available in ' + wait + 's';
          window.setTimeout(tick, 1000);
        } else {
          button.disabled = false;
          button.textContent = 'Resend code';
        }
      };
      button.textContent = 'Resend available in ' + wait + 's';
      window.setTimeout(tick, 1000);
    });

    // ---- mobile sidebar ----
    var sidebar = document.getElementById('appSidebar');
    var overlay = document.querySelector('.sidebar-overlay');
    function setSidebar(open) {
      if (!sidebar) {
        return;
      }
      sidebar.classList.toggle('is-open', open);
      if (overlay) {
        overlay.hidden = !open;
      }
      document.body.classList.toggle('sidebar-open', open);
    }
    document.querySelectorAll('[data-sidebar-open]').forEach(function (button) {
      button.addEventListener('click', function () { setSidebar(true); });
    });
    document.querySelectorAll('[data-sidebar-close]').forEach(function (button) {
      button.addEventListener('click', function () { setSidebar(false); });
    });
    if (overlay) {
      overlay.addEventListener('click', function () { setSidebar(false); });
    }
    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape') {
        setSidebar(false);
      }
    });

    // ---- copy buttons ----
    document.querySelectorAll('[data-copy]').forEach(function (button) {
      button.addEventListener('click', function () {
        var text = button.getAttribute('data-copy') || '';
        if (!text) {
          return;
        }
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(text).then(function () {
            var old = button.getAttribute('aria-label') || '';
            button.setAttribute('aria-label', 'Copied');
            setTimeout(function () { button.setAttribute('aria-label', old); }, 1400);
          });
        }
      });
    });

    // ---- confirmation prompts for destructive actions ----
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
      form.addEventListener('submit', function (event) {
        var message = form.getAttribute('data-confirm') || 'Are you sure?';
        if (!window.confirm(message)) {
          event.preventDefault();
        }
      });
    });

    // ---- name extension "Other" ----
    document.querySelectorAll('[data-extension-select]').forEach(function (select) {
      var targetId = select.getAttribute('data-extension-other') || '';
      var other = document.getElementById(targetId);
      function refresh() {
        if (!other) {
          return;
        }
        var isOther = select.value === 'Other';
        other.disabled = !isOther;
        var wrapper = other.closest('[data-extension-other-wrap]');
        if (wrapper) {
          wrapper.hidden = !isOther;
        }
        if (!isOther) {
          other.value = '';
        }
      }
      select.addEventListener('change', refresh);
      refresh();
    });

    // ---- block accidental double submission ----
    document.querySelectorAll('form').forEach(function (form) {
      if (form.hasAttribute('data-allow-resubmit')) {
        return;
      }
      form.addEventListener('submit', function (event) {
        if (form.getAttribute('data-confirm') && event.defaultPrevented) {
          return;
        }
        var submitter = event.submitter;
        if (submitter && submitter.tagName === 'BUTTON') {
          window.setTimeout(function () {
            submitter.disabled = true;
            submitter.classList.add('is-busy');
          }, 30);
        }
      });
    });

    // ---- force a server check when Chrome restores a page from cache ----
    window.addEventListener('pageshow', function (event) {
      if (event.persisted) {
        window.location.reload();
      }
    });
  });
}());
