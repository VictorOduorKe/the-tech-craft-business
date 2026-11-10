@props([
    'id',
    'name' => null,
    'accept' => null,
    'label' => null,
    'subhint' => null,
    'required' => false,
])

@php
    $inputName = $name ?? $id;
    $hasError = isset($errors) && $errors->has($inputName);
    $errorMessage = $hasError ? $errors->first($inputName) : null;
@endphp

<div {{ $attributes->merge(['class' => 'file-upload-wrapper']) }} data-file-upload>
    @if ($label)
        <label for="{{ $id }}" class="form-label file-upload-main-label">
            {{ $label }}
            @if ($required)
                <span class="required" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <div class="file-upload-container">
        {{-- Accessible visually-hidden native file input --}}
        <input
            type="file"
            id="{{ $id }}"
            name="{{ $inputName }}"
            class="file-upload-input"
            @if ($accept) accept="{{ $accept }}" @endif
            @if ($required) required @endif
            tabindex="-1"
            aria-hidden="true"
        />

        {{-- Interactive accessible dropzone and upload button --}}
        <label
            for="{{ $id }}"
            class="file-upload-dropzone {{ $hasError ? 'file-upload-dropzone--error' : '' }}"
            tabindex="0"
            role="button"
            aria-controls="{{ $id }}"
            aria-label="{{ $label ?? 'Upload file' }}"
        >
            <div class="file-upload-idle-state">
                <div class="file-upload-icon-wrapper" aria-hidden="true">
                    <x-icon name="upload" class="file-upload-icon" />
                </div>
                <div class="file-upload-text">
                    <span class="file-upload-title">
                        <strong class="file-upload-action">Choose file</strong> or drag &amp; drop
                    </span>
                    @if ($subhint)
                        <span class="file-upload-subhint">{{ $subhint }}</span>
                    @endif
                </div>
            </div>

            <div class="file-upload-selected-state" hidden>
                <div class="file-upload-selected-icon-box" aria-hidden="true">
                    <x-icon name="check-circle" class="file-upload-selected-icon" />
                </div>
                <div class="file-upload-file-details">
                    <span class="file-upload-filename-text" title="Selected file"></span>
                    <span class="file-upload-filesize-text"></span>
                </div>
                <button
                    type="button"
                    class="file-upload-clear-btn"
                    title="Remove selected file"
                    aria-label="Remove selected file"
                >
                    <x-icon name="close" class="file-upload-close-icon" />
                </button>
            </div>
        </label>
    </div>

    @if ($hasError)
        <p class="form-error">{{ $errorMessage }}</p>
    @endif
</div>
