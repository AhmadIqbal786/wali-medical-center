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

  function showMessage(message, type) {
    if (!result) return;
    result.textContent = message;
    result.className = 'form-message ' + type;
  }

  function escape(value) {
    return String(value || '').replace(/[&<>"]/g, function (character) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[character]; });
  }

  function option(message) {
    return '<option value="">' + escape(message) + '</option>';
  }

  function message(key, fallback) {
    return (time && time.dataset[key]) || fallback;
  }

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
      })
      .catch(function () {
        time.innerHTML = option(message('error', 'Could not load times. Please try again.'));
        time.disabled = true;
      });
  }

  if (doctor) doctor.addEventListener('change', loadSlots);
  if (date) date.addEventListener('change', loadSlots);

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    var data = new FormData(form);
    fetch(form.action, {
      method: 'POST',
      headers: { Accept: 'application/json' },
      body: data
    })
      .then(function (response) { return response.json().then(function (body) { return { status: response.status, body: body }; }); })
      .then(function (payload) {
        if (payload.body.ok) {
          showMessage(payload.body.message || 'Appointment requested successfully.', 'success');
          form.reset();
          if (time) { time.disabled = true; time.innerHTML = option(message('choose', 'Choose a doctor')); }
          return;
        }
        showMessage(payload.body.error || 'Please check the form and try again.', 'error');
      })
        .catch(function () { showMessage(message('error', 'Something went wrong. Please try again.'), 'error'); });
  });
})();
