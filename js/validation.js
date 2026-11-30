/* =====================================================================
   UriosPay - front-end validation helpers
   These checks make the form friendlier. They are NOT the security
   boundary: the same rules run again in PHP (handout Sec. 4).
   ===================================================================== */
(function () {
  'use strict';

  var COMMON = ['password', 'password1', 'password123', '12345678', '123456789', '1234567890',
    'qwerty123', 'qwertyuiop', 'iloveyou', 'admin123', 'letmein123', 'welcome1',
    'abc12345', 'school123', 'teacher123', 'uriospay', 'juandelacruz'];

  function onReady(fn) {
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', fn);
    } else {
      fn();
    }
  }

  function val(id) {
    var field = document.getElementById(id);
    return field ? field.value : '';
  }

  function setMessage(field, message, kind) {
    if (!field) {
      return;
    }
    var target = document.querySelector('[data-error-for="' + field.name + '"]');
    if (!target) {
      return;
    }
    target.textContent = message || '';
    target.classList.remove('hint--error', 'hint--ok', 'hint--warn');
    if (kind === 'error' && message) {
      target.classList.add('hint--error');
      field.classList.add('is-invalid');
      field.classList.remove('is-valid');
      field.setAttribute('aria-invalid', 'true');
    } else if (kind === 'ok') {
      target.classList.add('hint--ok');
      field.classList.remove('is-invalid');
      field.classList.add('is-valid');
      field.removeAttribute('aria-invalid');
    } else if (kind === 'warn') {
      target.classList.add('hint--warn');
      field.classList.remove('is-invalid', 'is-valid');
    } else {
      field.classList.remove('is-invalid', 'is-valid');
      field.removeAttribute('aria-invalid');
    }
  }

  function nameError(value, label, required) {
    if (!value) {
      return required ? label + ' is required.' : '';
    }
    if (value.length < 2) { return label + ' must be at least 2 characters.'; }
    if (value.length > 50) { return label + ' must be at most 50 characters.'; }
    if (/[0-9]/.test(value)) { return 'Numbers are not allowed in ' + label + '.'; }
    if (/[^A-Za-z ]/.test(value)) { return 'Special characters are not allowed in ' + label + '.'; }
    if (value.indexOf('  ') !== -1) { return 'Double space is not allowed.'; }
    if (/(.)\1\1/.test(value)) { return 'Three consecutive identical letters are not allowed.'; }
    if (value === value.toUpperCase()) { return 'Do not use all capital letters.'; }
    if (!/^[A-Z][a-z]*(?: [A-Z][a-z]*)*$/.test(value)) {
      return /^[a-z]/.test(value) ? 'First letter of your name must be capital.' : 'Only the first letter of each word may be capital.';
    }
    return '';
  }

  function strength(password, username, first, family) {
    var lower = password.toLowerCase();
    var reasons = [];
    if (COMMON.indexOf(lower) !== -1) { reasons.push('common password'); }
    if (password && /^(.)\1+$/.test(password)) { reasons.push('one repeated character'); }
    if (password.length < 8) { reasons.push('too short'); }
    [username, first, family].forEach(function (personal) {
      personal = (personal || '').trim().toLowerCase();
      if (personal.length >= 4 && lower.indexOf(personal) !== -1 && reasons.indexOf('contains your name or username') === -1) {
        reasons.push('contains your name or username');
      }
    });
    var hasLower = /[a-z]/.test(password);
    var hasUpper = /[A-Z]/.test(password);
    var hasDigit = /[0-9]/.test(password);
    var hasSymbol = /[^A-Za-z0-9]/.test(password);
    if (!hasUpper) { reasons.push('needs an uppercase letter'); }
    if (!hasLower) { reasons.push('needs a lowercase letter'); }
    if (!hasDigit) { reasons.push('needs a number'); }
    if (!hasSymbol) { reasons.push('needs a special character'); }
    var label = reasons.length === 0 ? 'Strong' : 'Weak';
    return { label: label, score: 0, reasons: reasons };
  }

  function paintStrength(password) {
    var meter = document.getElementById('strengthMeter');
    if (!meter) {
      return { label: 'Weak', score: 0, reasons: [] };
    }
    var result = strength(password, val('username'), val('firstName'), val('familyName'));
    var labelEl = meter.querySelector('[data-strength-label]');
    meter.classList.remove('strength--weak', 'strength--medium', 'strength--strong');
    meter.classList.add('strength--' + result.label.toLowerCase());
    if (labelEl) {
      var detail = result.reasons.length ? ' · ' + result.reasons.join(', ') : '';
      labelEl.textContent = password ? result.label + detail : 'Use 8+ characters with an uppercase letter, a lowercase letter, a number and a special character.';
    }
    return result;
  }

  onReady(function () {
    // ----- age from birthdate -----
    var birthdate = document.getElementById('birthdate');
    if (birthdate) {
      var updateAge = function () {
        var ageField = document.getElementById('age');
        var target = document.querySelector('[data-error-for="birthdate"]');
        if (!birthdate.value) {
          if (ageField) { ageField.value = ''; }
          if (target) { target.textContent = ''; }
          return;
        }
        var birth = new Date(birthdate.value + 'T00:00:00');
        if (isNaN(birth.getTime())) {
          if (ageField) { ageField.value = ''; }
          return;
        }
        var today = new Date();
        var age = today.getFullYear() - birth.getFullYear();
        var m = today.getMonth() - birth.getMonth();
        if (m < 0 || (m === 0 && today.getDate() < birth.getDate())) { age--; }
        if (ageField) { ageField.value = String(Math.max(0, age)); }
        if (target) {
          if (age < 18) {
            target.textContent = 'You must be at least 18 years old to register.';
            target.className = 'hint hint--error';
            birthdate.classList.add('is-invalid');
          } else {
            target.textContent = '';
            target.className = 'hint';
            birthdate.classList.remove('is-invalid');
            birthdate.classList.add('is-valid');
          }
        }
      };
      birthdate.addEventListener('change', updateAge);
      updateAge();
    }

    // ----- live name validation -----
    document.querySelectorAll('[data-rule="name"]').forEach(function (field) {
      var label = field.getAttribute('data-label') || 'Name';
      var required = field.getAttribute('data-required') !== '0';
      var check = function () {
        var error = nameError(field.value.trim(), label, required);
        setMessage(field, error, error ? 'error' : (field.value ? 'ok' : ''));
      };
      field.addEventListener('blur', check);
      field.addEventListener('input', function () {
        if (field.classList.contains('is-invalid')) { check(); }
      });
    });

    // ----- generic live rules -----
    document.querySelectorAll('[data-rule="email"]').forEach(function (field) {
      field.addEventListener('blur', function () {
        var value = field.value.trim();
        var error = '';
        if (!value) { error = 'Email Address is required.'; }
        else if (value.length > 100) { error = 'Email Address must be at most 100 characters.'; }
        else if (/\s/.test(value)) { error = 'Email Address cannot contain spaces.'; }
        else if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(value)) { error = 'Please enter a valid email address.'; }
        setMessage(field, error, error ? 'error' : 'ok');
      });
    });

    document.querySelectorAll('[data-rule="contact"]').forEach(function (field) {
      field.addEventListener('blur', function () {
        var error = /^09[0-9]{9}$/.test(field.value.trim()) ? '' : 'Contact Number must be 11 digits and start with 09.';
        setMessage(field, error, error ? 'error' : 'ok');
      });
    });

    document.querySelectorAll('[data-rule="place"]').forEach(function (field) {
      field.addEventListener('blur', function () {
        var value = field.value.trim();
        var label = field.getAttribute('data-label') || 'This field';
        var error = '';
        var connectors = ['del', 'de', 'la', 'las', 'los', 'ng', 'of', 'and', 'the', 'upon'];
        var words = value ? value.split(' ') : [];
        var titleOk = words.length > 0 && words.every(function (word, index) {
          return /^[A-Z][a-z]*$/.test(word) || (index > 0 && connectors.indexOf(word) !== -1);
        });
        if (!value) { error = label + ' is required.'; }
        else if (!/^[A-Za-z ]+$/.test(value)) { error = label + ' may contain letters and spaces only.'; }
        else if (!titleOk) { error = label + ' must be in Title Case.'; }
        setMessage(field, error, error ? 'error' : 'ok');
      });
    });

    document.querySelectorAll('[data-rule="answer"]').forEach(function (field) {
      field.addEventListener('blur', function () {
        var value = field.value.trim();
        var label = field.getAttribute('data-label') || 'Answer';
        var error = '';
        if (!value) { error = label + ' is required.'; }
        else if (value.length < 2 || value.length > 50) { error = label + ' must be 2 to 50 characters.'; }
        else if (!/^[A-Za-z ]+$/.test(value)) { error = label + ' may contain letters and spaces only.'; }
        else if (value.indexOf('  ') !== -1) { error = 'Double space is not allowed.'; }
        setMessage(field, error, error ? 'error' : 'ok');
      });
    });

    // ----- username availability -----
    var username = document.getElementById('username');
    var availability = document.querySelector('[data-username-availability]');
    if (username && availability && username.hasAttribute('data-username-check')) {
      var timer = null;
      var controller = null;
      var checkUsername = function () {
        var value = username.value.trim();
        availability.className = 'hint';
        if (!value) {
          availability.textContent = '';
          return;
        }
        if (!/^[A-Za-z][A-Za-z0-9]*$/.test(value)) {
          availability.textContent = 'Username must start with a letter and contain letters and numbers only.';
          availability.className = 'hint hint--error';
          return;
        }
        if (value.length < 6 || value.length > 20) {
          availability.textContent = 'Username must be 6 to 20 characters.';
          availability.className = 'hint hint--error';
          return;
        }
        availability.textContent = 'Checking availability…';
        availability.className = 'hint';
        if (controller) { controller.abort(); }
        controller = new AbortController();
        var endpoint = username.getAttribute('data-username-check');
        fetch(endpoint + '?username=' + encodeURIComponent(value), {
          credentials: 'same-origin',
          headers: { 'Accept': 'application/json' },
          signal: controller.signal
        }).then(function (response) { return response.json(); }).then(function (data) {
          if (username.value.trim() !== value) { return; }
          if (data.available) {
            availability.textContent = 'Username is available.';
            availability.className = 'hint hint--ok';
          } else {
            availability.textContent = 'That username is already taken.';
            availability.className = 'hint hint--error';
          }
        }).catch(function (error) {
          if (error && error.name === 'AbortError') { return; }
          availability.textContent = '';
        });
      };
      username.addEventListener('input', function () {
        window.clearTimeout(timer);
        timer = window.setTimeout(checkUsername, 450);
      });
      username.addEventListener('blur', checkUsername);
    }

    // ----- password strength and confirmation -----
    var password = document.getElementById('password');
    var confirm = document.getElementById('confirmPassword');
    if (password) {
      password.addEventListener('input', function () {
        paintStrength(password.value);
        if (confirm && confirm.value) {
          var match = confirm.value === password.value;
          setMessage(confirm, match ? '' : 'Passwords do not match.', match ? 'ok' : 'error');
        }
        if (password.value) {
          var result = paintStrength(password.value);
          var fieldError = document.querySelector('[data-error-for="password"]');
          if (fieldError && password.classList.contains('is-invalid') && result.label !== 'Weak') {
            fieldError.textContent = '';
            password.classList.remove('is-invalid');
          }
        }
      });
      paintStrength(password.value);
    }
    if (confirm && password) {
      confirm.addEventListener('input', function () {
        var match = confirm.value === password.value;
        setMessage(confirm, match ? '' : 'Passwords do not match.', match ? 'ok' : 'error');
      });
    }

    // ----- answer confirmation (forgot password step 2) -----
    document.querySelectorAll('[data-match]').forEach(function (field) {
      var other = document.getElementById(field.getAttribute('data-match'));
      if (!other) { return; }
      field.addEventListener('input', function () {
        var match = field.value === other.value;
        setMessage(field, match ? '' : 'Answers do not match.', match ? 'ok' : 'error');
      });
    });

    // ----- duplicate security questions -----
    var questionSelects = Array.prototype.slice.call(document.querySelectorAll('[data-question-select]'));
    if (questionSelects.length) {
      var checkQuestions = function () {
        var values = questionSelects.map(function (select) { return select.value; });
        var duplicates = values.some(function (value, index) {
          return value && values.indexOf(value) !== index;
        });
        var hint = document.querySelector('[data-question-hint]');
        if (hint) {
          hint.textContent = duplicates ? 'Please choose three different questions.' : '';
          hint.className = duplicates ? 'hint hint--error' : 'hint';
        }
        questionSelects.forEach(function (select) {
          select.classList.toggle('is-invalid', duplicates && select.value !== '');
        });
      };
      questionSelects.forEach(function (select) {
        select.addEventListener('change', checkQuestions);
      });
      checkQuestions();
    }
  });
}());
