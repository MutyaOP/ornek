/* ӨРНЕК — Модуль C: интерактивность и проверка форм (jQuery).
   Все сообщения системы об ошибках выводятся на русском языке. */
(function ($) {
  'use strict';

  /* ---------- Общие помощники ---------- */

  function showToast(text) {
    var $t = $('#toast');
    if (!$t.length) {
      $t = $('<div id="toast" class="toast-o" role="status" aria-live="polite"></div>').appendTo('body');
    }
    $t.stop(true, true).text(text).fadeIn(200);
    clearTimeout($t.data('timer'));
    $t.data('timer', setTimeout(function () { $t.fadeOut(300); }, 2600));
  }

  function setError($input, message) {
    var $field = $input.closest('.field');
    $input.removeClass('is-valid').addClass('is-error').attr('aria-invalid', 'true');
    $field.addClass('has-error').find('.error-text').text(message);
  }

  function setValid($input) {
    var $field = $input.closest('.field');
    $input.removeClass('is-error').addClass('is-valid').removeAttr('aria-invalid');
    $field.removeClass('has-error').find('.error-text').text('');
  }

  function clearState($input) {
    var $field = $input.closest('.field');
    $input.removeClass('is-error is-valid').removeAttr('aria-invalid');
    $field.removeClass('has-error').find('.error-text').text('');
  }

  // правила проверки: возвращают текст ошибки или пустую строку
  var rules = {
    required: function (v, p, label) {
      return $.trim(v) === '' ? 'Поле «' + label + '» обязательно для заполнения.' : '';
    },
    min: function (v, n, label) {
      return $.trim(v).length < n ? 'Поле «' + label + '» должно содержать не менее ' + n + ' символов.' : '';
    },
    max: function (v, n, label) {
      return $.trim(v).length > n ? 'Поле «' + label + '» должно содержать не более ' + n + ' символов.' : '';
    },
    login: function (v) {
      return /^[A-Za-z0-9_]+$/.test(v) ? '' : 'Логин может содержать только латинские буквы, цифры и знак «_».';
    },
    name: function (v) {
      return /^[A-Za-zА-Яа-яЁёӘәҒғҚқҢңӨөҰұҮүҺһІі\s\-]+$/.test($.trim(v))
        ? '' : 'Имя может содержать только буквы, пробел и дефис.';
    },
    password: function (v) {
      return /[A-Za-zА-Яа-я]/.test(v) && /\d/.test(v)
        ? '' : 'Пароль должен содержать хотя бы одну букву и одну цифру.';
    },
    nospaces: function (v) {
      return /\s/.test(v) ? 'Пароль не должен содержать пробелов.' : '';
    },
    select: function (v, p, label) {
      return v ? '' : 'Выберите значение в поле «' + label + '».';
    }
  };

  // data-rules="required|min:3|login"
  function validateInput($input) {
    var list = ($input.data('rules') || '').split('|');
    var label = $input.data('label') || $input.attr('name');
    var value = $input.val() || '';
    var isRequired = $.inArray('required', list) !== -1 || $.inArray('select', list) !== -1;

    if (!isRequired && $.trim(value) === '') {
      clearState($input);
      return true;
    }

    for (var i = 0; i < list.length; i++) {
      if (!list[i]) { continue; }
      var parts = list[i].split(':');
      var rule = rules[parts[0]];
      if (!rule) { continue; }
      var message = rule(value, parseInt(parts[1], 10), label);
      if (message) {
        setError($input, message);
        return false;
      }
    }
    setValid($input);
    return true;
  }

  function validateForm($form) {
    var ok = true;
    var $first = null;
    $form.find('[data-rules]').each(function () {
      var $i = $(this);
      if (!validateInput($i)) {
        ok = false;
        if (!$first) { $first = $i; }
      }
    });
    if ($first) { $first.focus(); }
    return ok;
  }

  function bindLiveValidation($form) {
    $form.on('blur', '[data-rules]', function () {
      validateInput($(this));
    });
    $form.on('input change', '[data-rules]', function () {
      var $i = $(this);
      if ($i.hasClass('is-error') || $i.hasClass('is-valid')) { validateInput($i); }
      $form.find('.form-alert').slideUp(150);
    });
  }

  function showAlert($form, text, success) {
    $form.find('.form-alert')
      .toggleClass('success', !!success)
      .text(text)
      .stop(true, true)
      .slideDown(150);
  }

  function getParam(name) {
    var m = new RegExp('[?&]' + name + '=([^&#]*)').exec(window.location.search);
    return m ? decodeURIComponent(m[1]) : null;
  }

  // Отправка формы на сервер после успешной проверки в браузере.
  // Сервер повторяет все проверки, поэтому без JavaScript форма тоже работает.
  function submitWhenValid($form, alertText, extraCheck) {
    $form.on('submit', function (e) {
      var ok = validateForm($form);
      if (extraCheck && !extraCheck()) { ok = false; }
      if (!ok) {
        e.preventDefault();
        showAlert($form, alertText);
        return;
      }
      $form.find('[type=submit]').prop('disabled', true);
    });
  }

  /* ---------- Сообщение после перенаправления ---------- */

  var flashText = $('body').attr('data-flash');
  if (flashText) {
    $(function () { showToast(flashText); });
  }

  // уже выведенные сервером ошибки показываем сразу
  $('.form-alert.is-shown').show();

  /* ---------- Показ / скрытие пароля ---------- */

  $(document).on('click', '.toggle-pass', function () {
    var $btn = $(this);
    var $input = $btn.siblings('input');
    var show = $input.attr('type') === 'password';
    // в IE нельзя менять type у input через jQuery.attr, поэтому меняем свойство
    $input.get(0).type = show ? 'text' : 'password';
    $btn.toggleClass('on', show)
      .attr('aria-label', show ? 'Скрыть пароль' : 'Показать пароль')
      .attr('aria-pressed', show ? 'true' : 'false');
    $input.focus();
  });

  /* ---------- Авторизация ---------- */

  var $auth = $('#auth-form');
  if ($auth.length) {
    bindLiveValidation($auth);
    submitWhenValid($auth, 'Проверьте правильность заполнения полей формы.');
  }

  /* ---------- Регистрация ---------- */

  var $reg = $('#reg-form');
  if ($reg.length) {
    bindLiveValidation($reg);

    $reg.on('input', '#reg-password', function () {
      var len = $(this).val().length;
      $('#pass-hint').text(len ? 'Введено символов: ' + len + ' из минимум 8' : 'Кемінде 8 таңба: әріп пен сан');
    });

    submitWhenValid($reg, 'Регистрация не выполнена: исправьте ошибки в отмеченных полях.');
  }

  /* ---------- Создание / редактирование статьи ---------- */

  var $create = $('#create-form');
  if ($create.length) {
    var MAX_SIZE = 5 * 1024 * 1024;
    var isEdit = $create.attr('data-edit') === '1';
    var isDirty = false;
    var $file = $('#cover');
    var $upload = $('.upload');
    var $uploadField = $upload.closest('.field');
    var defaultFileHint = $('#file-name').text();
    var $preview = $('.upload-preview');
    var defaultPreview = $preview.css('background-image');
    var hadPreview = $preview.is(':visible');

    bindLiveValidation($create);

    var $content = $('#content');
    var updateCounter = function () {
      $('#content-counter').text('Символов: ' + $.trim($content.val()).length + ' (минимум 50)');
    };
    $content.on('input', updateCounter);
    updateCounter();

    $create.on('input change', 'input, select, textarea', function () { isDirty = true; });

    function uploadError(text) {
      $upload.addClass('is-error');
      $uploadField.addClass('has-error').find('.error-text').text(text);
    }

    function uploadOk() {
      $upload.removeClass('is-error');
      $uploadField.removeClass('has-error').find('.error-text').text('');
    }

    function resetUpload() {
      $file.val('');
      $('#file-name').text(defaultFileHint);
      if (hadPreview) {
        $preview.css('background-image', defaultPreview).show();
      } else {
        $preview.hide();
      }
    }

    function checkFile(file) {
      if (!file) {
        if (isEdit) { uploadOk(); return true; }
        uploadError('Загрузите обложку статьи (JPG или PNG).');
        return false;
      }
      if (!/\.(jpe?g|png)$/i.test(file.name) || (file.type && !/^image\/(jpeg|png)$/.test(file.type))) {
        uploadError('Недопустимый формат файла «' + file.name + '». Разрешены только JPG и PNG.');
        return false;
      }
      if (file.size > MAX_SIZE) {
        uploadError('Файл слишком большой (' + (file.size / 1048576).toFixed(1) + ' МБ). Максимальный размер — 5 МБ.');
        return false;
      }
      uploadOk();
      return true;
    }

    function handleFile(file) {
      if (!checkFile(file)) { resetUpload(); return; }
      $('#file-name').text(file.name + ' · ' + (file.size / 1048576).toFixed(2) + ' МБ');
      if (window.FileReader) {
        var reader = new FileReader();
        reader.onload = function (ev) {
          $preview.css('background-image', 'url(' + ev.target.result + ')').show();
        };
        reader.readAsDataURL(file);
      }
    }

    $('#upload-btn').on('click', function () { $file.trigger('click'); });

    $file.on('change', function () {
      handleFile(this.files && this.files[0]);
    });

    // перетаскивание файла в область загрузки
    $upload.on('dragover dragenter', function (e) {
      e.preventDefault();
      $upload.addClass('dragover');
    }).on('dragleave drop', function (e) {
      e.preventDefault();
      $upload.removeClass('dragover');
    }).on('drop', function (e) {
      var dt = e.originalEvent.dataTransfer;
      if (dt && dt.files && dt.files.length) {
        try { $file.get(0).files = dt.files; } catch (err) { /* старые браузеры */ }
        handleFile(dt.files[0]);
      }
    });

    submitWhenValid(
      $create,
      isEdit ? 'Изменения не сохранены: заполните все обязательные поля корректно.'
             : 'Статья не опубликована: заполните все обязательные поля корректно.',
      function () {
        var f = $file.get(0).files && $file.get(0).files[0];
        return checkFile(f);
      }
    );
    $create.on('submit', function (e) {
      if (!e.isDefaultPrevented()) { isDirty = false; }
    });

    $('#cancel-btn').on('click', function (e) {
      if (isDirty && !window.confirm('Отменить изменения? Введённые данные будут потеряны.')) {
        e.preventDefault();
        return;
      }
      isDirty = false;
    });

    $(window).on('beforeunload', function () {
      if (isDirty) { return 'Есть несохранённые изменения.'; }
    });
  }

  /* ---------- Мои статьи: удаление с подтверждением ---------- */

  var $formToDelete = null;

  $(document).on('submit', '.delete-form', function (e) {
    if ($(this).data('confirmed')) { return; }
    e.preventDefault();
    $formToDelete = $(this);
    $('#delete-title').text('«' + $formToDelete.attr('data-title') + '»');
    $('#delete-modal').modal('show');
  });

  $('#confirm-delete').on('click', function () {
    if (!$formToDelete) { return; }
    $(this).prop('disabled', true);
    $formToDelete.data('confirmed', true).trigger('submit');
  });

  $('#delete-modal').on('hidden.bs.modal', function () {
    if ($formToDelete && !$formToDelete.data('confirmed')) { $formToDelete = null; }
  });
}(jQuery));
