/* =====================================================================
   UriosPay - idle session timer
   The server enforces the timeout on every request. This script adds the
   visible countdown, the warning dialog and activity pings.
   Normal users default to 15 seconds; administrators use 15 minutes.
   Activity in any tab is shared through localStorage, but the timer is
   never reset by a background interval or by mouse movement alone: only
   real actions (click, key, scroll, touch) count.
   ===================================================================== */
(function () {
  'use strict';

  var body = document.body;
  if (!body || body.getAttribute('data-auth') !== '1') {
    return;
  }

  var idleSeconds = parseInt(body.getAttribute('data-idle-seconds') || '15', 10);
  var warningSeconds = parseInt(body.getAttribute('data-idle-warning') || '60', 10);
  var pingUrl = body.getAttribute('data-ping-url') || '';
  var loginUrl = body.getAttribute('data-login-url') || 'login.php';
  var csrf = body.getAttribute('data-csrf') || '';
  var storageKey = 'uriospay:lastActivity';

  if (!idleSeconds || idleSeconds <= 0) {
    return;
  }

  var lastActivity = Date.now();
  var lastStored = 0;
  var lastPing = 0;
  var pingInFlight = false;
  var pingQueued = false;
  var redirected = false;
  var warningShown = false;
  var chip = document.getElementById('sessionChip');
  var chipLabel = chip ? chip.querySelector('[data-session-label]') : null;

  var modal = document.getElementById('sessionWarningModal');
  var modalTimer = modal ? modal.querySelector('[data-session-warning-timer]') : null;
  var continueButton = modal ? modal.querySelector('[data-session-continue]') : null;

  function expireNow() {
    if (redirected) {
      return;
    }
    redirected = true;
    try { localStorage.removeItem(storageKey); } catch (error) { /* storage may be disabled */ }
    window.location.replace(loginUrl + '?expired=1&idle=' + idleSeconds);
  }

  function remainingSeconds() {
    return idleSeconds - (Date.now() - lastActivity) / 1000;
  }

  function format(seconds) {
    var safe = Math.max(0, Math.ceil(seconds));
    var minutes = Math.floor(safe / 60);
    var secs = safe % 60;
    if (minutes > 0) {
      return minutes + ':' + (secs < 10 ? '0' : '') + secs;
    }
    return '0:' + (secs < 10 ? '0' : '') + secs;
  }

  function paint() {
    var remaining = remainingSeconds();
    if (chipLabel) {
      chipLabel.textContent = format(remaining) + ' left';
    }
    if (chip) {
      chip.classList.toggle('is-low', remaining <= Math.max(30, idleSeconds * 0.35));
      chip.classList.toggle('is-critical', remaining <= 10);
    }
    if (modalTimer) {
      modalTimer.textContent = format(remaining);
    }

    if (idleSeconds > warningSeconds && remaining <= warningSeconds && remaining > 0) {
      if (!warningShown && modal) {
        warningShown = true;
        modal.hidden = false;
        if (continueButton) {
          continueButton.focus();
        }
      }
    }

    if (remaining <= 0) {
      expireNow();
    }
  }

  function ping() {
    if (redirected || pingInFlight || !pingUrl) {
      return;
    }
    if (pingQueued) {
      return;
    }
    pingInFlight = true;
    lastPing = Date.now();

    var payload = new URLSearchParams();
    payload.set('csrf_token', csrf);

    fetch(pingUrl, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: payload
    }).then(function (response) {
      return response.json().then(function (data) {
        return { status: response.status, ok: response.ok, data: data };
      });
    }).then(function (result) {
      if (result.status === 400) {
        // A stale CSRF token (for example after another tab signed in again)
        // is not a session expiry. Reload once to pick up the current token.
        window.location.reload();
        return;
      }
      if (!result.ok || !result.data || result.data.ok === false) {
        if (result.data && result.data.redirect) {
          window.location.replace(result.data.redirect);
          redirected = true;
        } else {
          expireNow();
        }
      }
    }).catch(function () {
      // A network hiccup must not log the user out immediately; the server
      // will still enforce the timeout on the next real request.
    }).finally(function () {
      pingInFlight = false;
      if (pingQueued) {
        pingQueued = false;
        ping();
      }
    });
  }

  function registerActivity() {
    if (document.visibilityState === 'hidden') {
      return;
    }
    if (warningShown && modal && !modal.hidden) {
      return;
    }
    var now = Date.now();
    lastActivity = now;

    if (now - lastStored > 600) {
      lastStored = now;
      try { localStorage.setItem(storageKey, String(now)); } catch (error) { /* ignore */ }
    }

    if (now - lastPing > 2000) {
      ping();
    } else {
      pingQueued = true;
    }
  }

  ['click', 'keydown', 'scroll', 'touchstart'].forEach(function (eventName) {
    document.addEventListener(eventName, registerActivity, { passive: true });
  });

  document.addEventListener('visibilitychange', function () {
    if (document.visibilityState === 'visible') {
      // Do not reset the timer when the tab becomes visible again. If the
      // user was away longer than the timeout, paint() expires immediately.
      paint();
    }
  });

  window.addEventListener('storage', function (event) {
    if (event.key !== storageKey || !event.newValue) {
      return;
    }
    var shared = parseInt(event.newValue, 10);
    if (!isNaN(shared) && shared > lastActivity) {
      lastActivity = shared;
    }
  });

  if (continueButton) {
    continueButton.addEventListener('click', function () {
      warningShown = false;
      if (modal) {
        modal.hidden = true;
      }
      lastActivity = Date.now();
      try { localStorage.setItem(storageKey, String(lastActivity)); } catch (error) { /* ignore */ }
      ping();
      paint();
    });
  }

  // A page load is itself a server-side activity (the request updated the
  // session), so start the local timer now instead of adopting an older
  // timestamp from another tab. Background tabs still sync through 'storage'.
  try {
    lastActivity = Date.now();
    localStorage.setItem(storageKey, String(lastActivity));
  } catch (error) {
    lastActivity = Date.now();
  }

  paint();
  window.setInterval(paint, 250);
}());
