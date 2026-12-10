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

  function prepareImage(file) {
    return new Promise(function (resolve, reject) {
      var reader = new FileReader();
      reader.onerror = function () { reject(new Error('Picture read nahi ho saki — dobara try karein.')); };
      reader.onload = function () {
        var image = new Image();
        image.onerror = function () {
          reject(new Error('Ye picture format support nahi hota (maslan iPhone ki HEIC photo). JPG ya PNG picture choose karein.'));
        };
        image.onload = function () {
          if (!image.width || !image.height) {
            reject(new Error('Ye picture format support nahi hota. JPG ya PNG picture choose karein.'));
            return;
          }
          // Always re-encode through canvas and upload as a real file
          // (multipart), never as base64 inside JSON: the original bytes
          // cannot reach the server, the request stays small, and shared
          // hosting POST limits / body filtering cannot mangle it.
          // JPEG because every browser can export it from canvas; WebP
          // export silently falls back to a huge PNG on older Safari.
          var max = 1200;
          var scale = Math.min(1, max / Math.max(image.width, image.height));
          var canvas = document.createElement('canvas');
          canvas.width = Math.max(1, Math.round(image.width * scale));
          canvas.height = Math.max(1, Math.round(image.height * scale));
          var ctx = canvas.getContext('2d');
          var isPng = file.type === 'image/png';
          if (!isPng) {
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, canvas.width, canvas.height);
          }
          ctx.drawImage(image, 0, 0, canvas.width, canvas.height);
          var type = isPng ? 'image/png' : 'image/jpeg';
          var baseName = (file.name || 'image').replace(/\.[^.]*$/, '') || 'image';
          var name = baseName + (isPng ? '.png' : '.jpg');
          if (canvas.toBlob) {
            canvas.toBlob(function (blob) {
              if (!blob) {
                reject(new Error('Picture tayyar nahi ho saki — dobara try karein.'));
                return;
              }
              resolve({ blob: blob, name: name });
            }, type, 0.82);
          } else {
            var dataUrl = canvas.toDataURL(type, 0.82);
            if (dataUrl.indexOf('data:image/') !== 0) {
              reject(new Error('Picture tayyar nahi ho saki — dobara try karein.'));
              return;
            }
            resolve({ dataUrl: dataUrl, name: name });
          }
        };
        image.src = reader.result;
      };
      reader.readAsDataURL(file);
    });
  }

  function upload(file, csrf) {
    return prepareImage(file).then(function (prepared) {
      if (prepared.blob) {
        var form = new FormData();
        form.append('image', prepared.blob, prepared.name);
        form.append('fileName', prepared.name);
        form.append('_csrf', csrf);
        return fetch('/api/admin/upload', {
          method: 'POST',
          headers: { Accept: 'application/json', 'X-CSRF-Token': csrf },
          body: form
        }).then(function (response) { return response.json(); });
      }
      return fetch('/api/admin/upload', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-Token': csrf },
        body: JSON.stringify({ fileName: prepared.name, dataUrl: prepared.dataUrl })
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
      }).catch(function (error) {
        preview.innerHTML = '<span>' + (error && error.message ? error.message : 'Upload failed') + '</span>';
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
      }).catch(function (error) {
        result.textContent = error && error.message ? error.message : 'Upload failed.';
        result.className = 'form-message error';
      });
    });
  }
})();
