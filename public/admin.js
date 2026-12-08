(function () {
  var toggle = document.querySelector('[data-admin-toggle]');
  var sidebar = document.querySelector('.admin-sidebar');
  if (toggle && sidebar) {
    toggle.addEventListener('click', function () { sidebar.classList.toggle('open'); });
  }

  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (!window.confirm(form.getAttribute('data-confirm') || 'Are you sure?')) event.preventDefault();
    });
  });

  document.querySelectorAll('button[data-confirm]').forEach(function (button) {
    button.addEventListener('click', function (event) {
      if (!window.confirm(button.getAttribute('data-confirm') || 'Are you sure?')) event.preventDefault();
    });
  });

  document.querySelectorAll('[data-copy]').forEach(function (button) {
    button.addEventListener('click', function () {
      if (navigator.clipboard) navigator.clipboard.writeText(button.getAttribute('data-copy'));
      button.textContent = 'Copied';
      setTimeout(function () { button.textContent = 'Copy URL'; }, 1400);
    });
  });

  function readFile(file) {
    return new Promise(function (resolve, reject) {
      var reader = new FileReader();
      reader.onerror = reject;
      reader.onload = function () {
        var image = new Image();
        image.onerror = function () { resolve(reader.result); };
        image.onload = function () {
          var max = 1600;
          var scale = Math.min(1, max / Math.max(image.width, image.height));
          if (scale === 1 || !image.width || !image.height) {
            resolve(reader.result);
            return;
          }
          var canvas = document.createElement('canvas');
          canvas.width = Math.round(image.width * scale);
          canvas.height = Math.round(image.height * scale);
          canvas.getContext('2d').drawImage(image, 0, 0, canvas.width, canvas.height);
          var optimized = canvas.toDataURL('image/webp', 0.82);
          resolve(optimized.indexOf('data:image/') === 0 ? optimized : reader.result);
        };
        image.src = reader.result;
      };
      reader.readAsDataURL(file);
    });
  }

  function upload(file, csrf) {
    return readFile(file).then(function (dataUrl) {
      return fetch('/api/admin/upload', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-Token': csrf },
        body: JSON.stringify({ fileName: file.name, dataUrl: dataUrl })
      }).then(function (response) { return response.json(); });
    });
  }

  document.querySelectorAll('[data-upload]').forEach(function (field) {
    var fileInput = field.querySelector('[data-upload-file]');
    var hidden = field.querySelector('[data-upload-input]');
    var preview = field.querySelector('.upload-preview');
    var form = field.closest('form');
    var csrfField = field.querySelector('input[name="_csrf"]') || (form && form.querySelector('input[name="_csrf"]'));
    var csrf = csrfField ? csrfField.value : '';
    if (!fileInput || !hidden || !preview) return;

    fileInput.addEventListener('change', function () {
      var file = fileInput.files && fileInput.files[0];
      if (!file) return;
      if (file.size > 8 * 1024 * 1024) {
        window.alert('Image must be smaller than 8 MB.');
        fileInput.value = '';
        return;
      }
      preview.innerHTML = '<span>Uploading…</span>';
      upload(file, csrf).then(function (data) {
        if (!data.ok) {
          preview.innerHTML = '<span>' + (data.error || 'Upload failed') + '</span>';
          return;
        }
        hidden.value = data.url;
        preview.innerHTML = '<img src="' + data.url + '" alt="Preview">';
      }).catch(function () {
        preview.innerHTML = '<span>Upload failed</span>';
      });
    });
  });

  var mediaForm = document.querySelector('[data-media-upload]');
  if (mediaForm) {
    mediaForm.addEventListener('submit', function (event) {
      event.preventDefault();
      var fileInput = mediaForm.querySelector('[data-upload-file]');
      var csrf = mediaForm.querySelector('input[name="_csrf"]').value;
      var file = fileInput && fileInput.files && fileInput.files[0];
      var result = document.getElementById('uploadResult');
      if (!file) {
        result.textContent = 'Please select an image.';
        result.className = 'form-message error';
        return;
      }
      result.textContent = 'Uploading…';
      result.className = 'form-message';
      upload(file, csrf).then(function (data) {
        if (!data.ok) {
          result.textContent = data.error || 'Upload failed.';
          result.className = 'form-message error';
          return;
        }
        result.textContent = 'Image uploaded.';
        result.className = 'form-message success';
        setTimeout(function () { window.location.reload(); }, 500);
      }).catch(function () {
        result.textContent = 'Upload failed.';
        result.className = 'form-message error';
      });
    });
  }
})();
