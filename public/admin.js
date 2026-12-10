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
  // Pro admin: instant list search. Injected here so list templates and
  // their form contracts stay untouched.
  function searchableText(item) {
    var parts = [item.textContent || ''];
    item.querySelectorAll('input, select, textarea').forEach(function (field) {
      if (field.type === 'hidden' || field.type === 'file') return;
      parts.push(field.value || '');
      if (field.tagName === 'SELECT' && field.selectedOptions && field.selectedOptions[0]) {
        parts.push(field.selectedOptions[0].textContent || '');
      }
    });
    item.querySelectorAll('img[alt], [data-copy]').forEach(function (node) {
      parts.push(node.getAttribute('alt') || '');
      parts.push(node.getAttribute('data-copy') || '');
    });
    return parts.join(' ').toLowerCase().replace(/\s+/g, ' ').trim();
  }

  function addListSearch(container, items, label) {
    if (!container || items.length < 2 || container.dataset.searchReady) return;
    container.dataset.searchReady = '1';
    var toolbar = document.createElement('div');
    toolbar.className = 'admin-list-toolbar';
    toolbar.innerHTML = '<label class="admin-search"><span class="admin-search-icon" aria-hidden="true">⌕</span>' +
      '<input type="search" autocomplete="off" aria-label="' + label + '" placeholder="' + label + '">' +
      '<button type="button" class="admin-search-clear" aria-label="Clear search" hidden>×</button></label>' +
      '<span class="admin-search-count" aria-live="polite"></span>';
    container.parentNode.insertBefore(toolbar, container);

    var empty = document.createElement('p');
    empty.className = 'admin-search-empty muted';
    empty.textContent = 'No matching records found.';
    empty.hidden = true;
    container.parentNode.insertBefore(empty, container.nextSibling);

    var input = toolbar.querySelector('input');
    var clear = toolbar.querySelector('.admin-search-clear');
    var count = toolbar.querySelector('.admin-search-count');
    var index = items.map(searchableText);

    function applySearch() {
      var terms = input.value.toLowerCase().trim().split(/\s+/).filter(Boolean);
      var shown = 0;
      items.forEach(function (item, i) {
        var match = terms.every(function (term) { return index[i].indexOf(term) !== -1; });
        item.hidden = !match;
        if (match) shown++;
      });
      clear.hidden = input.value === '';
      empty.hidden = shown !== 0;
      count.textContent = terms.length ? shown + ' of ' + items.length + ' shown' : items.length + ' records';
    }

    input.addEventListener('input', applySearch);
    input.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && input.value) {
        input.value = '';
        applySearch();
      }
    });
    clear.addEventListener('click', function () {
      input.value = '';
      applySearch();
      input.focus();
    });
    applySearch();
  }

  document.querySelectorAll('.admin-content .data-table').forEach(function (table) {
    var rows = Array.prototype.slice.call(table.querySelectorAll('tbody tr'));
    addListSearch(table.closest('.table-wrap') || table, rows, 'Search records…');
  });
  document.querySelectorAll('.admin-content .schedule-list').forEach(function (list) {
    addListSearch(list, Array.prototype.slice.call(list.querySelectorAll(':scope > .schedule-item')), 'Search records…');
  });
  document.querySelectorAll('.admin-content .media-grid').forEach(function (grid) {
    addListSearch(grid, Array.prototype.slice.call(grid.querySelectorAll(':scope > .media-item')), 'Search media files…');
  });
  document.querySelectorAll('.admin-content .message-list').forEach(function (list) {
    addListSearch(list, Array.prototype.slice.call(list.querySelectorAll(':scope > .message-card')), 'Search messages…');
  });

  // Pro admin: flash alerts become dismissible toasts. Without JavaScript,
  // the original alert remains in the page exactly as rendered.
  var flashAlerts = document.querySelectorAll('.admin-content > .alert');
  if (flashAlerts.length) {
    var toastRegion = document.createElement('div');
    toastRegion.className = 'toast-region';
    toastRegion.setAttribute('aria-live', 'polite');
    toastRegion.setAttribute('aria-atomic', 'false');
    document.body.appendChild(toastRegion);

    flashAlerts.forEach(function (alert) {
      var isError = alert.classList.contains('error');
      alert.classList.add('toast');
      alert.setAttribute('role', isError ? 'alert' : 'status');
      var close = document.createElement('button');
      close.type = 'button';
      close.className = 'toast-close';
      close.setAttribute('aria-label', 'Dismiss notification');
      close.textContent = '×';
      alert.appendChild(close);
      toastRegion.appendChild(alert);
      requestAnimationFrame(function () { alert.classList.add('show'); });

      var timer = null;
      function dismiss() {
        window.clearTimeout(timer);
        alert.classList.remove('show');
        alert.classList.add('leaving');
        window.setTimeout(function () { alert.remove(); }, 240);
      }
      function schedule() {
        window.clearTimeout(timer);
        timer = window.setTimeout(dismiss, isError ? 8000 : 5000);
      }
      close.addEventListener('click', dismiss);
      alert.addEventListener('mouseenter', function () { window.clearTimeout(timer); });
      alert.addEventListener('mouseleave', schedule);
      alert.addEventListener('focusin', function () { window.clearTimeout(timer); });
      alert.addEventListener('focusout', schedule);
      schedule();
    });

    if (window.history && window.history.replaceState) {
      var url = new URL(window.location.href);
      ['saved', 'deleted', 'status', 'error'].forEach(function (key) { url.searchParams.delete(key); });
      window.history.replaceState(null, '', url.pathname + url.search + url.hash);
    }
  }
})();