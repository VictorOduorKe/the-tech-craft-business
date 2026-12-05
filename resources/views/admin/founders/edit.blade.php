@extends('layouts.admin')

@section('title', 'Edit Founder - ' . $founder->name)

@section('content')
<x-admin.edit-header
  :title="'Edit Founder: ' . $founder->name"
  subtitle="Update executive leadership biography, professional credentials, social profiles, and public showcase status."
  :breadcrumbs="[
    ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
    ['label' => 'Founders & Leadership', 'url' => route('admin.founders.index')],
    ['label' => $founder->name],
    ['label' => 'Edit'],
  ]"
  :back-url="route('admin.founders.index')"
  back-label="Back to Founders"
/>

<div class="content-panel edit-page-panel">
  <div class="panel-body">
    @if ($errors->any())
      <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; padding: 1rem; margin-bottom: 1.5rem; color: #991b1b;">
        <strong style="display: block; margin-bottom: 0.5rem;">Please correct the errors below:</strong>
        <ul style="margin: 0; padding-left: 1.25rem;">
          @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    <form method="POST" action="{{ route('admin.founders.update', $founder) }}" enctype="multipart/form-data">
      @csrf
      @method('PUT')

      <div class="form-row--2col">
        <div class="form-group">
          <label class="form-label" for="name">Full Name <span class="required-indicator">*</span></label>
          <input type="text" id="name" name="name" class="form-input" value="{{ old('name', $founder->name) }}" placeholder="e.g. Alex Ndegwa" required />
        </div>

        <div class="form-group">
          <label class="form-label" for="role">Role / Designation <span class="required-indicator">*</span></label>
          <input type="text" id="role" name="role" class="form-input" value="{{ old('role', $founder->role) }}" placeholder="e.g. Founder & Managing Director" required />
        </div>

         <div class="form-group">
          <label class="form-label" for="role">Phone Number <span class="required-indicator">*</span></label>
          <input type="text" id="phone" name="phone" class="form-input" value="{{ old('role', $founder->phone) }}" placeholder="e.g. Founder & Managing Director" required />
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="short_description">Professional Biography / Description <span class="required-indicator">*</span></label>
        <textarea id="short_description" name="short_description" class="form-input" rows="4" placeholder="Brief professional background, engineering leadership philosophy, or domain focus..." required>{{ old('short_description', $founder->short_description) }}</textarea>
      </div>

      <div class="form-row--2col">
        <div class="form-group">
          <label class="form-label" for="profile_image">Profile Photograph (JPG, PNG, WebP &bull; Max 5MB)</label>
          
          @if ($founder->image_url)
            <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 0.75rem; background: #f8fafc; padding: 0.75rem; border-radius: 8px; border: 1px solid #e2e8f0;">
              <img src="{{ $founder->image_url }}" alt="{{ $founder->name }}" style="width: 60px; height: 60px; border-radius: 50%; object-fit: cover; border: 2px solid #141a70;" />
              <div>
                <span style="font-size: 0.85rem; font-weight: 600; color: #334155; display: block;">Current Photo Loaded</span>
                <label style="display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.82rem; color: #dc2626; cursor: pointer; margin-top: 0.25rem;">
                  <input type="checkbox" name="remove_image" value="1" />
                  <span>Remove photo (revert to initials avatar)</span>
                </label>
              </div>
            </div>
          @endif

          <x-file-upload
            id="profile_image"
            name="profile_image"
            subhint="Choose a new photo (JPG, PNG, WebP &bull; Max 5MB)"
            accept="image/jpeg,image/png,image/webp"
          />
          <div id="image_preview_container" style="margin-top: 0.75rem; display: none;">
            <span style="font-size: 0.75rem; color: #64748b; display: block; margin-bottom: 0.25rem;">New Photo Preview:</span>
            <img id="image_preview" src="" alt="Preview" style="width: 70px; height: 70px; border-radius: 50%; object-fit: cover; border: 2px solid #141a70;" />
          </div>
        </div>

        <div class="form-row--2col">
          <div class="form-group">
            <label class="form-label" for="display_order">Display Sequence</label>
            <input type="number" id="display_order" name="display_order" class="form-input" value="{{ old('display_order', $founder->display_order) }}" min="0" />
          </div>
          <div class="form-group" style="justify-content: flex-end;">
            <label class="form-check" style="margin-bottom: 0.6rem;">
              <input type="checkbox" name="is_active" value="1" {{ old('is_active', $founder->is_active) ? 'checked' : '' }} />
              <span>Visible on public About page</span>
            </label>
          </div>
        </div>
      </div>

      <hr style="border: 0; border-top: 1px solid #e2e8f0; margin: 2rem 0;" />

      {{-- Dynamic Social Links Repeater --}}
      <div style="margin-bottom: 2rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
          <div>
            <h3 style="margin: 0; font-size: 1.1rem; color: #141a70;">Social Media Profiles</h3>
            <p style="margin: 0.2rem 0 0 0; font-size: 0.85rem; color: #64748b;">Add professional networks like LinkedIn, GitHub, X (Twitter), etc.</p>
          </div>
          <button type="button" id="add_social_link_btn" class="secondary-button" style="padding: 0.4rem 0.8rem; font-size: 0.85rem;">
            <x-icon name="add" class="btn-icon" />
            <span>Add Social Link</span>
          </button>
        </div>

        <div id="social_links_container" style="display: flex; flex-direction: column; gap: 0.8rem;">
          {{-- Dynamic rows will be inserted here --}}
        </div>
      </div>

      <hr style="border: 0; border-top: 1px solid #e2e8f0; margin: 2rem 0;" />

      {{-- Dynamic Portfolio Links Repeater --}}
      <div style="margin-bottom: 2rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
          <div>
            <h3 style="margin: 0; font-size: 1.1rem; color: #141a70;">Portfolio & Reference Links</h3>
            <p style="margin: 0.2rem 0 0 0; font-size: 0.85rem; color: #64748b;">Add notable projects, articles, talks, or open source repositories.</p>
          </div>
          <button type="button" id="add_portfolio_link_btn" class="secondary-button" style="padding: 0.4rem 0.8rem; font-size: 0.85rem;">
            <x-icon name="add" class="btn-icon" />
            <span>Add Portfolio Link</span>
          </button>
        </div>

        <div id="portfolio_links_container" style="display: flex; flex-direction: column; gap: 0.8rem;">
          {{-- Dynamic rows will be inserted here --}}
        </div>
      </div>

      <div class="edit-form-actions">
        <button type="submit" class="primary-button">
          <x-icon name="check" class="btn-icon" />
          <span>Save Changes</span>
        </button>
        <a href="{{ route('admin.founders.index') }}" class="secondary-button">Cancel</a>
      </div>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  // Image preview
  const imageInput = document.getElementById('profile_image');
  const previewContainer = document.getElementById('image_preview_container');
  const previewImg = document.getElementById('image_preview');

  if (imageInput) {
    imageInput.addEventListener('change', function (e) {
      const file = e.target.files[0];
      if (file) {
        const reader = new FileReader();
        reader.onload = function (evt) {
          previewImg.src = evt.target.result;
          previewContainer.style.display = 'block';
        };
        reader.readAsDataURL(file);
      } else {
        previewContainer.style.display = 'none';
      }
    });
  }

  // Pre-loaded social links
  const initialSocialLinks = @json($founder->socialLinks);
  let socialIndex = 0;
  const socialContainer = document.getElementById('social_links_container');
  const addSocialBtn = document.getElementById('add_social_link_btn');

  function addSocialRow(platform = 'LinkedIn', url = '', icon = '', label = '') {
    const idx = socialIndex++;
    const row = document.createElement('div');
    row.className = 'social-link-row';
    row.style.cssText = 'background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.85rem; display: grid; grid-template-columns: 140px 1fr 140px 1fr 40px; gap: 0.6rem; align-items: center;';

    row.innerHTML = `
      <div>
        <label style="display: block; font-size: 0.75rem; font-weight: 600; color: #475569; margin-bottom: 0.2rem;">Platform</label>
        <select name="social_links[${idx}][platform_name]" class="form-input" style="padding: 0.4rem 0.6rem; font-size: 0.85rem;" onchange="this.closest('.social-link-row').querySelector('.icon-input').value = this.value.toLowerCase()">
          <option value="LinkedIn" ${platform === 'LinkedIn' ? 'selected' : ''}>LinkedIn</option>
          <option value="GitHub" ${platform === 'GitHub' ? 'selected' : ''}>GitHub</option>
          <option value="X" ${platform === 'X' ? 'selected' : ''}>X (Twitter)</option>
          <option value="Facebook" ${platform === 'Facebook' ? 'selected' : ''}>Facebook</option>
          <option value="Instagram" ${platform === 'Instagram' ? 'selected' : ''}>Instagram</option>
          <option value="YouTube" ${platform === 'YouTube' ? 'selected' : ''}>YouTube</option>
          <option value="Website" ${platform === 'Website' ? 'selected' : ''}>Website</option>
        </select>
      </div>
      <div>
        <label style="display: block; font-size: 0.75rem; font-weight: 600; color: #475569; margin-bottom: 0.2rem;">URL (https://...)</label>
        <input type="url" name="social_links[${idx}][profile_url]" class="form-input" style="padding: 0.4rem 0.6rem; font-size: 0.85rem;" placeholder="https://..." value="${url}" required />
      </div>
      <div>
        <label style="display: block; font-size: 0.75rem; font-weight: 600; color: #475569; margin-bottom: 0.2rem;">Icon</label>
        <input type="text" name="social_links[${idx}][icon_identifier]" class="form-input icon-input" style="padding: 0.4rem 0.6rem; font-size: 0.85rem;" placeholder="e.g. linkedin" value="${icon || (platform ? platform.toLowerCase() : 'linkedin')}" />
      </div>
      <div>
        <label style="display: block; font-size: 0.75rem; font-weight: 600; color: #475569; margin-bottom: 0.2rem;">Accessible Label</label>
        <input type="text" name="social_links[${idx}][accessible_label]" class="form-input" style="padding: 0.4rem 0.6rem; font-size: 0.85rem;" placeholder="e.g. John on LinkedIn" value="${label}" />
      </div>
      <div style="padding-top: 1.1rem;">
        <button type="button" class="remove-row-btn" style="background: none; border: 1px solid #fca5a5; color: #dc2626; border-radius: 6px; width: 34px; height: 34px; cursor: pointer; display: flex; align-items: center; justify-content: center; font-weight: bold;" title="Remove link">&times;</button>
      </div>
    `;

    row.querySelector('.remove-row-btn').addEventListener('click', function () {
      row.remove();
    });

    socialContainer.appendChild(row);
  }

  if (initialSocialLinks && initialSocialLinks.length > 0) {
    initialSocialLinks.forEach(item => {
      addSocialRow(item.platform_name, item.profile_url, item.icon_identifier, item.accessible_label);
    });
  }

  if (addSocialBtn) {
    addSocialBtn.addEventListener('click', function () {
      addSocialRow();
    });
  }

  // Pre-loaded portfolio links
  const initialPortfolioLinks = @json($founder->portfolioLinks);
  let portfolioIndex = 0;
  const portfolioContainer = document.getElementById('portfolio_links_container');
  const addPortfolioBtn = document.getElementById('add_portfolio_link_btn');

  function addPortfolioRow(title = '', url = '', description = '') {
    const idx = portfolioIndex++;
    const row = document.createElement('div');
    row.className = 'portfolio-link-row';
    row.style.cssText = 'background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.85rem; display: grid; grid-template-columns: 200px 1fr 1fr 40px; gap: 0.6rem; align-items: center;';

    row.innerHTML = `
      <div>
        <label style="display: block; font-size: 0.75rem; font-weight: 600; color: #475569; margin-bottom: 0.2rem;">Title / Name</label>
        <input type="text" name="portfolio_links[${idx}][title]" class="form-input" style="padding: 0.4rem 0.6rem; font-size: 0.85rem;" placeholder="e.g. Open Source Project" value="${title}" required />
      </div>
      <div>
        <label style="display: block; font-size: 0.75rem; font-weight: 600; color: #475569; margin-bottom: 0.2rem;">URL (https://...)</label>
        <input type="url" name="portfolio_links[${idx}][url]" class="form-input" style="padding: 0.4rem 0.6rem; font-size: 0.85rem;" placeholder="https://..." value="${url}" required />
      </div>
      <div>
        <label style="display: block; font-size: 0.75rem; font-weight: 600; color: #475569; margin-bottom: 0.2rem;">Short Description (optional)</label>
        <input type="text" name="portfolio_links[${idx}][description]" class="form-input" style="padding: 0.4rem 0.6rem; font-size: 0.85rem;" placeholder="e.g. Distributed fintech engine architecture" value="${description || ''}" />
      </div>
      <div style="padding-top: 1.1rem;">
        <button type="button" class="remove-row-btn" style="background: none; border: 1px solid #fca5a5; color: #dc2626; border-radius: 6px; width: 34px; height: 34px; cursor: pointer; display: flex; align-items: center; justify-content: center; font-weight: bold;" title="Remove link">&times;</button>
      </div>
    `;

    row.querySelector('.remove-row-btn').addEventListener('click', function () {
      row.remove();
    });

    portfolioContainer.appendChild(row);
  }

  if (initialPortfolioLinks && initialPortfolioLinks.length > 0) {
    initialPortfolioLinks.forEach(item => {
      addPortfolioRow(item.title, item.url, item.description);
    });
  }

  if (addPortfolioBtn) {
    addPortfolioBtn.addEventListener('click', function () {
      addPortfolioRow();
    });
  }
});
</script>
@endsection

