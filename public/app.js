(function () {
  var toggle = document.querySelector('[data-menu-toggle]');
  var nav = document.getElementById('mainNav');
  if (toggle && nav) {
    toggle.addEventListener('click', function () {
      var open = nav.classList.toggle('open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  var form = document.getElementById('appointmentForm');
  if (!form) return;

  var doctor = document.getElementById('doctorSelect');
  var date = document.getElementById('appointmentDate');
  var time = document.getElementById('appointmentTime');
  var result = document.getElementById('appointmentResult');
  var submit = form.querySelector('button[type="submit"]');
  form.noValidate = true;

  function escape(value) {
    return String(value || '').replace(/[&<>"]/g, function (character) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[character]; });
  }

  function option(message) {
    return '<option value="">' + escape(message) + '</option>';
  }

  function message(key, fallback) {
    return (time && time.dataset[key]) || fallback;
  }

  function formMessage(key, fallback) {
    return form.dataset[key] || fallback;
  }

  function showMessage(text, type) {
    if (!result) return;
    result.textContent = text;
    result.className = 'form-message ' + type;
  }

  function todayValue() {
    var now = new Date();
    var month = String(now.getMonth() + 1).padStart(2, '0');
    var day = String(now.getDate()).padStart(2, '0');
    return now.getFullYear() + '-' + month + '-' + day;
  }

  if (date) date.min = todayValue();

  function errorNode(field) {
    var label = field.closest('label');
    if (!label) return null;
    var node = label.querySelector('.field-error');
    if (!node) {
      node = document.createElement('small');
      node.className = 'field-error';
      node.id = (field.name || 'field') + '-error';
      label.appendChild(node);
    }
    return node;
  }

  function setFieldError(field, text) {
    var node = errorNode(field);
    field.classList.toggle('field-invalid', !!text);
    field.setAttribute('aria-invalid', text ? 'true' : 'false');
    if (node) {
      node.textContent = text || '';
      node.hidden = !text;
      if (text) field.setAttribute('aria-describedby', node.id);
      else field.removeAttribute('aria-describedby');
    }
    return !text;
  }

  function validateField(field) {
    if (!field || field.type === 'hidden') return true;
    var value = String(field.value || '').trim();
    var error = '';
    if (field.required && !value) {
      error = field === time
        ? formMessage('selectTime', 'Select an available time.')
        : formMessage('requiredField', 'This field is required.');
    } else if (field.name === 'phone') {
      var digits = value.replace(/\D/g, '');
      if (digits.length < 10 || digits.length > 15) error = formMessage('invalidPhone', 'Enter a valid phone number.');
    } else if (field.name === 'age') {
      var age = Number(value);
      if (!Number.isInteger(age) || age < 1 || age > 120) error = formMessage('invalidAge', 'Enter an age between 1 and 120.');
    } else if (field.name === 'date' && value < todayValue()) {
      error = formMessage('pastDate', 'Choose today or a future date.');
    }
    return setFieldError(field, error);
  }

  function validateForm() {
    var firstInvalid = null;
    form.querySelectorAll('[required]').forEach(function (field) {
      if (!validateField(field) && !firstInvalid) firstInvalid = field;
    });
    if (firstInvalid) firstInvalid.focus();
    return !firstInvalid;
  }

  form.querySelectorAll('input, select, textarea').forEach(function (field) {
    field.addEventListener('blur', function () { validateField(field); });
    field.addEventListener('input', function () {
      if (field.classList.contains('field-invalid')) validateField(field);
    });
    field.addEventListener('change', function () {
      if (field.classList.contains('field-invalid')) validateField(field);
    });
  });

  function loadSlots() {
    if (!doctor || !date || !time) return;
    if (!doctor.value || !date.value) {
      time.innerHTML = option(message('placeholder', 'Select a doctor and date to see available times.'));
      time.disabled = true;
      return;
    }
    time.disabled = true;
    time.innerHTML = option(message('loading', 'Loading available times…'));
    fetch('/api/availability?doctorId=' + encodeURIComponent(doctor.value) + '&date=' + encodeURIComponent(date.value), { headers: { Accept: 'application/json' } })
      .then(function (response) { return response.json(); })
      .then(function (data) {
        if (!data.ok || !data.slots.length) {
          time.innerHTML = option(message('noSlots', 'No slots available for this date. Please choose another date or doctor.'));
          time.disabled = true;
          return;
        }
        time.innerHTML = data.slots.map(function (slot) { return '<option value="' + escape(slot.value) + '">' + escape(slot.label) + '</option>'; }).join('');
        time.disabled = false;
        setFieldError(time, '');
      })
      .catch(function () {
        time.innerHTML = option(message('error', 'Could not load times. Please try again.'));
        time.disabled = true;
      });
  }

  if (doctor) doctor.addEventListener('change', loadSlots);
  if (date) date.addEventListener('change', loadSlots);
  loadSlots();

  function selectedText(select) {
    return select && select.selectedOptions && select.selectedOptions[0]
      ? select.selectedOptions[0].textContent.trim()
      : '';
  }

  function showSuccess(serverMessage, summary) {
    if (!result) return;
    var whatsappUrl = form.dataset.whatsappUrl || '';
    var details = [
      summary.patientName,
      summary.doctor,
      summary.date + (summary.time ? ' · ' + summary.time : '')
    ].filter(Boolean);
    var whatsapp = '';
    if (whatsappUrl) {
      var text = formMessage('whatsappMessage', 'Assalam-o-Alaikum, I have requested an appointment at Wali Medical Center.') +
        '\n' + details.join('\n');
      whatsapp = '<a class="btn btn-sm btn-whatsapp" href="' + escape(whatsappUrl + '?text=' + encodeURIComponent(text)) + '" target="_blank" rel="noopener">' +
        escape(formMessage('confirmWhatsapp', 'Confirm on WhatsApp')) + '</a>';
    }
    result.className = 'form-message success appointment-success';
    result.innerHTML = '<strong>' + escape(formMessage('requestReceived', 'Request received')) + '</strong>' +
      '<span>' + escape(serverMessage || 'Appointment requested successfully.') + '</span>' +
      (details.length ? '<small>' + escape(details.join(' · ')) + '</small>' : '') + whatsapp;
    result.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    if (!validateForm()) {
      showMessage(formMessage('requiredField', 'Please complete the highlighted fields.'), 'error');
      return;
    }

    var summary = {
      patientName: form.elements.patientName ? form.elements.patientName.value.trim() : '',
      doctor: selectedText(doctor),
      date: date ? date.value : '',
      time: selectedText(time)
    };
    var data = new FormData(form);
    var originalSubmit = submit ? submit.innerHTML : '';
    if (submit) {
      submit.disabled = true;
      submit.classList.add('is-loading');
      submit.textContent = formMessage('sending', 'Sending request…');
    }
    showMessage(formMessage('sending', 'Sending request…'), 'info');

    fetch(form.action, {
      method: 'POST',
      headers: { Accept: 'application/json' },
      body: data
    })
      .then(function (response) { return response.json().then(function (body) { return { status: response.status, body: body }; }); })
      .then(function (payload) {
        if (payload.body.ok) {
          showSuccess(payload.body.message, summary);
          form.reset();
          form.querySelectorAll('.field-invalid').forEach(function (field) { setFieldError(field, ''); });
          if (date) date.min = todayValue();
          if (time) { time.disabled = true; time.innerHTML = option(message('choose', 'Choose a doctor')); }
          return;
        }
        showMessage(payload.body.error || 'Please check the form and try again.', 'error');
      })
      .catch(function () { showMessage(message('error', 'Something went wrong. Please try again.'), 'error'); })
      .finally(function () {
        if (submit) {
          submit.disabled = false;
          submit.classList.remove('is-loading');
          submit.innerHTML = originalSubmit;
        }
      });
  });
})();
