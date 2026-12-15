/**
 * Lumea Cosmetics — Client-side validation & AJAX/Fetch cho đăng ký + toggle mật khẩu.
 */
(function () {
  'use strict';

  // 1. Nút hiện/ẩn mật khẩu dùng chung trên register, login, profile
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-toggle-password]');
    if (!btn) return;
    var inputId = btn.getAttribute('data-toggle-password');
    var input = document.getElementById(inputId);
    if (!input) return;

    if (input.type === 'password') {
      input.type = 'text';
      btn.textContent = 'Ẩn';
    } else {
      input.type = 'password';
      btn.textContent = 'Hiện';
    }
  });

  // 2. Đăng ký AJAX trên register.php
  var form = document.getElementById('registerForm');
  if (!form) return;

  var alertBox = document.getElementById('registerAlert');
  var submitBtn = document.getElementById('registerSubmitBtn');

  function showAlert(message, type) {
    if (!alertBox) return;
    alertBox.textContent = message;
    alertBox.className = 'form-alert ' + (type === 'success' ? 'form-alert-success' : 'form-alert-error');
    alertBox.hidden = false;
  }

  function hideAlert() {
    if (!alertBox) return;
    alertBox.hidden = true;
    alertBox.textContent = '';
  }

  function setFieldError(name, message) {
    var errEl = form.querySelector('[data-error-for="' + name + '"]');
    var inputEl = form.querySelector('[name="' + name + '"]');
    if (errEl) {
      errEl.textContent = message || '';
    }
    if (inputEl) {
      if (message) {
        inputEl.classList.add('is-invalid');
      } else {
        inputEl.classList.remove('is-invalid');
      }
    }
  }

  function clearAllErrors() {
    form.querySelectorAll('.field-error').forEach(function (el) {
      el.textContent = '';
    });
    form.querySelectorAll('.is-invalid').forEach(function (el) {
      el.classList.remove('is-invalid');
    });
  }

  function validateField(name) {
    var input = form.querySelector('[name="' + name + '"]');
    if (!input) return true;
    var val = input.value.trim();
    var err = '';

    if (name === 'full_name') {
      if (val.length < 2 || val.length > 100) {
        err = 'Họ tên phải từ 2 đến 100 ký tự.';
      }
    } else if (name === 'username') {
      if (!/^[a-zA-Z0-9_.-]{3,50}$/.test(val)) {
        err = 'Tên đăng nhập gồm 3–50 ký tự (chữ không dấu, số, _, ., -).';
      }
    } else if (name === 'email') {
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val) || val.length > 100) {
        err = 'Email không đúng định dạng.';
      }
    } else if (name === 'phone') {
      var normalized = val.replace(/[\s.\-()]+/g, '');
      if (!/^(0|\+84)[0-9]{8,10}$/.test(normalized)) {
        err = 'Số điện thoại Việt Nam không hợp lệ (ví dụ: 0908111222).';
      }
    } else if (name === 'password') {
      var rawPass = input.value;
      if (rawPass.length < 6 || rawPass.length > 72) {
        err = 'Mật khẩu phải từ 6 đến 72 ký tự.';
      }
    } else if (name === 'password_confirm') {
      var passInput = form.querySelector('[name="password"]');
      if (!input.value || (passInput && input.value !== passInput.value)) {
        err = 'Mật khẩu nhập lại không khớp.';
      }
    }

    setFieldError(name, err);
    return err === '';
  }

  var fields = ['full_name', 'username', 'phone', 'email', 'password', 'password_confirm'];
  fields.forEach(function (name) {
    var input = form.querySelector('[name="' + name + '"]');
    if (!input) return;

    input.addEventListener('blur', function () {
      validateField(name);
    });

    input.addEventListener('input', function () {
      if (input.classList.contains('is-invalid')) {
        validateField(name);
      }
      if (name === 'password') {
        var confirmInput = form.querySelector('[name="password_confirm"]');
        if (confirmInput && confirmInput.value !== '') {
          validateField('password_confirm');
        }
      }
    });
  });

  form.addEventListener('submit', async function (e) {
    e.preventDefault();
    hideAlert();

    var allValid = true;
    var firstInvalidName = null;
    fields.forEach(function (name) {
      if (!validateField(name)) {
        allValid = false;
        if (!firstInvalidName) firstInvalidName = name;
      }
    });

    if (!allValid) {
      showAlert('Vui lòng kiểm tra lại các trường thông tin được đánh dấu.', 'error');
      var firstEl = form.querySelector('[name="' + firstInvalidName + '"]');
      if (firstEl) firstEl.focus();
      return;
    }

    var formData = new FormData(form);
    var payload = {};
    formData.forEach(function (value, key) {
      payload[key] = value;
    });

    var csrfToken = payload._csrf || '';
    var originalText = submitBtn ? submitBtn.textContent : 'Tạo tài khoản';

    if (submitBtn) {
      submitBtn.disabled = true;
      submitBtn.textContent = 'Đang tạo tài khoản...';
    }

    try {
      var res = await fetch(form.getAttribute('action'), {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-Token': csrfToken
        },
        credentials: 'same-origin',
        body: JSON.stringify(payload)
      });

      var data = await res.json();

      if (!res.ok || !data.ok) {
        clearAllErrors();
        if (data && data.errors && typeof data.errors === 'object') {
          var firstErrField = null;
          Object.keys(data.errors).forEach(function (key) {
            setFieldError(key, data.errors[key]);
            if (!firstErrField) firstErrField = key;
          });
          if (firstErrField) {
            var el = form.querySelector('[name="' + firstErrField + '"]');
            if (el) el.focus();
          }
        }
        showAlert((data && data.message) || 'Đăng ký không thành công. Vui lòng thử lại.', 'error');
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.textContent = originalText;
        }
        return;
      }

      clearAllErrors();
      showAlert(data.message || 'Đăng ký thành công! Đang chuyển hướng...', 'success');
      setTimeout(function () {
        window.location.href = data.redirect || (document.body.dataset.baseUrl || '') + '/index.php';
      }, 800);
    } catch (err) {
      showAlert('Không thể kết nối máy chủ. Vui lòng thử lại sau.', 'error');
      if (submitBtn) {
        submitBtn.disabled = false;
        submitBtn.textContent = originalText;
      }
    }
  });
})();
