/**
 * Accessible, Responsive Custom File Upload Handler
 * TheTechCraft Business Operations
 */
(function () {
  'use strict';

  function formatFileSize(bytes) {
    if (!bytes || bytes <= 0) return '0 B';
    const units = ['B', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(1024));
    return (bytes / Math.pow(1024, i)).toFixed(i === 0 ? 0 : 1) + ' ' + units[i];
  }

  function updateFileUploadDisplay(input) {
    const wrapper = input.closest('[data-file-upload]');
    if (!wrapper) return;

    const idleState = wrapper.querySelector('.file-upload-idle-state');
    const selectedState = wrapper.querySelector('.file-upload-selected-state');
    const dropzone = wrapper.querySelector('.file-upload-dropzone');
    const nameEl = wrapper.querySelector('.file-upload-filename-text');
    const sizeEl = wrapper.querySelector('.file-upload-filesize-text');

    if (input.files && input.files.length > 0) {
      const file = input.files[0];
      if (nameEl) nameEl.textContent = file.name;
      if (sizeEl) sizeEl.textContent = formatFileSize(file.size);

      if (idleState) idleState.hidden = true;
      if (selectedState) selectedState.hidden = false;
      if (dropzone) dropzone.classList.add('file-upload-dropzone--has-file');
    } else {
      if (nameEl) nameEl.textContent = '';
      if (sizeEl) sizeEl.textContent = '';

      if (idleState) idleState.hidden = false;
      if (selectedState) selectedState.hidden = true;
      if (dropzone) dropzone.classList.remove('file-upload-dropzone--has-file');
    }
  }

  function initFileUpload(wrapper) {
    if (!wrapper || wrapper.__fileUploadInitialized) return;
    wrapper.__fileUploadInitialized = true;

    const input = wrapper.querySelector('.file-upload-input');
    const dropzone = wrapper.querySelector('.file-upload-dropzone');
    const clearBtn = wrapper.querySelector('.file-upload-clear-btn');

    if (!input || !dropzone) return;

    // Change event on the file input
    input.addEventListener('change', function () {
      updateFileUploadDisplay(input);
    });

    // Keyboard accessibility: Enter or Space on dropzone activates file picker
    dropzone.addEventListener('keydown', function (e) {
      if (e.target.closest('.file-upload-clear-btn')) return;
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        input.click();
      }
    });

    // Clear / Remove selected file button
    if (clearBtn) {
      clearBtn.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        input.value = '';
        input.dispatchEvent(new Event('change', { bubbles: true }));
      });
    }

    // Drag and Drop functionality
    ['dragenter', 'dragover'].forEach(function (eventName) {
      dropzone.addEventListener(eventName, function (e) {
        e.preventDefault();
        e.stopPropagation();
        dropzone.classList.add('file-upload-dropzone--dragover');
      });
    });

    ['dragleave', 'dragend'].forEach(function (eventName) {
      dropzone.addEventListener(eventName, function (e) {
        e.preventDefault();
        e.stopPropagation();
        dropzone.classList.remove('file-upload-dropzone--dragover');
      });
    });

    dropzone.addEventListener('drop', function (e) {
      e.preventDefault();
      e.stopPropagation();
      dropzone.classList.remove('file-upload-dropzone--dragover');

      if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
        try {
          input.files = e.dataTransfer.files;
          input.dispatchEvent(new Event('change', { bubbles: true }));
        } catch (err) {
          // If browser restricts programmatic DataTransfer assignment, fallback to click
          input.click();
        }
      }
    });

    // Initialize state on load (in case of browser prefill or back-forward cache)
    updateFileUploadDisplay(input);
  }

  function initAll() {
    document.querySelectorAll('[data-file-upload]').forEach(initFileUpload);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAll);
  } else {
    initAll();
  }

  // Export for dynamic SPA or modal usage
  window.initFileUploads = initAll;
})();
