/**
 * TheTechCraft Project Image Management Engine
 * Handles live image previews, removal before upload, replacement previews,
 * and gallery interactions for project admin views.
 */
(function () {
  'use strict';

  function initProjectImageManager() {
    const fileInput = document.getElementById('project-images-input');
    const previewContainer = document.getElementById('new-images-previews');
    const dropzone = document.getElementById('image-upload-dropzone');
    const existingCardsContainer = document.getElementById('existing-images-grid');

    let dt = new DataTransfer();

    // 1. Drag & Drop interactions on dropzone
    if (dropzone && fileInput) {
      ['dragenter', 'dragover'].forEach(eventName => {
        dropzone.addEventListener(eventName, (e) => {
          e.preventDefault();
          e.stopPropagation();
          dropzone.classList.add('dropzone--active');
        }, false);
      });

      ['dragleave', 'drop'].forEach(eventName => {
        dropzone.addEventListener(eventName, (e) => {
          e.preventDefault();
          e.stopPropagation();
          dropzone.classList.remove('dropzone--active');
        }, false);
      });

      dropzone.addEventListener('drop', (e) => {
        const droppedFiles = e.dataTransfer.files;
        if (droppedFiles && droppedFiles.length > 0) {
          handleNewFiles(droppedFiles);
        }
      });
    }

    // 2. File input change listener
    if (fileInput) {
      fileInput.addEventListener('change', function () {
        if (this.files && this.files.length > 0) {
          handleNewFiles(this.files);
        }
      });
    }

    function handleNewFiles(files) {
      const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
      const maxSizeBytes = 10 * 1024 * 1024; // 10MB

      Array.from(files).forEach((file) => {
        if (!allowedTypes.includes(file.type)) {
          alert(`File "${file.name}" is not a supported format. Please select JPEG, PNG, or WebP.`);
          return;
        }

        if (file.size > maxSizeBytes) {
          alert(`File "${file.name}" exceeds the 10 MB limit (${(file.size / (1024 * 1024)).toFixed(1)} MB).`);
          return;
        }

        // Add to internal DataTransfer
        dt.items.add(file);
      });

      fileInput.files = dt.files;
      renderNewPreviews();
    }

    function renderNewPreviews() {
      if (!previewContainer) return;
      previewContainer.innerHTML = '';

      if (dt.files.length === 0) {
        previewContainer.style.display = 'none';
        return;
      }

      previewContainer.style.display = 'grid';

      Array.from(dt.files).forEach((file, index) => {
        const card = document.createElement('div');
        card.className = 'image-preview-card';
        card.dataset.index = index;

        const thumbWrap = document.createElement('div');
        thumbWrap.className = 'image-preview-card__thumb';

        const img = document.createElement('img');
        img.alt = file.name;
        const reader = new FileReader();
        reader.onload = function (e) {
          img.src = e.target.result;
        };
        reader.readAsDataURL(file);
        thumbWrap.appendChild(img);

        const badge = document.createElement('span');
        badge.className = 'image-preview-card__badge';
        badge.textContent = `New Image #${index + 1}`;
        thumbWrap.appendChild(badge);

        const removeBtn = document.createElement('button');
        removeBtn.type = 'button';
        removeBtn.className = 'image-preview-card__remove-btn';
        removeBtn.title = 'Remove image';
        removeBtn.innerHTML = '&times;';
        removeBtn.setAttribute('aria-label', `Remove ${file.name}`);
        removeBtn.addEventListener('click', function () {
          removeNewFile(index);
        });
        thumbWrap.appendChild(removeBtn);

        const details = document.createElement('div');
        details.className = 'image-preview-card__details';

        const meta = document.createElement('div');
        meta.className = 'image-preview-card__meta';
        meta.textContent = `${file.name} (${(file.size / 1024).toFixed(0)} KB)`;
        details.appendChild(meta);

        // Alt text input
        const altGroup = document.createElement('div');
        altGroup.className = 'form-group form-group--compact';
        altGroup.innerHTML = `
          <label class="form-label form-label--small">Alt Text (Accessibility):</label>
          <input type="text" name="images_alt[${index}]" class="form-input form-input--small" placeholder="Describe this project screenshot..." />
        `;
        details.appendChild(altGroup);

        // Featured radio button
        const featGroup = document.createElement('div');
        featGroup.className = 'form-group form-group--compact';
        const isFirst = index === 0 && !hasExistingFeatured();
        featGroup.innerHTML = `
          <label style="display: flex; align-items: center; gap: 0.4rem; font-size: 0.82rem; cursor: pointer;">
            <input type="radio" name="featured_image_index" value="${index}" ${isFirst ? 'checked' : ''} />
            <span>Mark as Featured Image</span>
          </label>
        `;
        details.appendChild(featGroup);

        card.appendChild(thumbWrap);
        card.appendChild(details);
        previewContainer.appendChild(card);
      });
    }

    function removeNewFile(indexToRemove) {
      const newDt = new DataTransfer();
      Array.from(dt.files).forEach((file, idx) => {
        if (idx !== indexToRemove) {
          newDt.items.add(file);
        }
      });
      dt = newDt;
      fileInput.files = dt.files;
      renderNewPreviews();
    }

    function hasExistingFeatured() {
      const existingFeatured = document.querySelector('input[name="featured_image_id"]:checked');
      return !!existingFeatured;
    }

    // 3. Existing Images Management in Edit View
    if (existingCardsContainer) {
      // Handle "Set as Featured" radio styling
      existingCardsContainer.addEventListener('change', function (e) {
        if (e.target.name === 'featured_image_id') {
          const allCards = existingCardsContainer.querySelectorAll('.image-manage-card');
          allCards.forEach(c => c.classList.remove('image-manage-card--featured'));
          const parentCard = e.target.closest('.image-manage-card');
          if (parentCard) {
            parentCard.classList.add('image-manage-card--featured');
          }
        }
      });

      // Handle "Replace" file selection preview
      const replaceInputs = existingCardsContainer.querySelectorAll('.replace-file-input');
      replaceInputs.forEach(input => {
        input.addEventListener('change', function () {
          if (this.files && this.files[0]) {
            const card = this.closest('.image-manage-card');
            const thumbImg = card.querySelector('.image-manage-card__img');
            const badge = card.querySelector('.image-manage-card__badge');
            const reader = new FileReader();
            reader.onload = function (e) {
              if (thumbImg) thumbImg.src = e.target.result;
            };
            reader.readAsDataURL(this.files[0]);

            if (badge) {
              badge.textContent = 'Pending Replacement';
              badge.classList.add('badge--warning');
            }
          }
        });
      });

      // Handle Delete button marking or AJAX
      const deleteButtons = existingCardsContainer.querySelectorAll('.delete-image-btn');
      deleteButtons.forEach(btn => {
        btn.addEventListener('click', function () {
          const imageId = this.dataset.imageId;
          const card = this.closest('.image-manage-card');
          if (!confirm('Are you sure you want to delete this image? It will be permanently removed upon saving.')) {
            return;
          }

          // Check the hidden delete checkbox and visually mark card
          const deleteCheckbox = card.querySelector(`input[name="delete_images[]"][value="${imageId}"]`);
          if (deleteCheckbox) {
            deleteCheckbox.checked = true;
          }
          card.classList.add('image-manage-card--deleted');
          this.disabled = true;
          this.textContent = 'Marked for deletion';
        });
      });
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initProjectImageManager);
  } else {
    initProjectImageManager();
  }
})();
