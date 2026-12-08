@php
    $currentThumbnail = old('featured_image', $package?->featured_image ?? '');
@endphp

<div style="margin-bottom: 20px; padding: 16px; border: 1px solid var(--border-light); border-radius: 10px; background: var(--bg-subtle);">
    <label class="form-label" for="thumbnail_image" style="font-weight: 700;">Package Thumbnail Image</label>
    <p class="muted" style="font-size: 12px; margin: 0 0 12px;">Upload a JPG, PNG, or WEBP thumbnail (max {{ min(5, (int) ini_get('upload_max_filesize') ?: 5) }} MB) or enter an image URL.</p>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; align-items: start;">
        <div>
            <label class="form-label" for="thumbnail_image" style="font-size: 12px;">Upload Thumbnail File</label>
            <input type="file" name="thumbnail_image" id="thumbnail_image" class="form-control" accept="image/jpeg,image/png,image/webp">
        </div>

        <div>
            <label class="form-label" for="featured_image" style="font-size: 12px;">Or Image URL / Path</label>
            <input type="text" name="featured_image" id="featured_image" class="form-control" value="{{ $currentThumbnail }}" placeholder="https://... or /storage/package-thumbnails/...">
        </div>
    </div>

    <div id="thumbnail-preview-wrap" style="margin-top: 12px; display: {{ $currentThumbnail ? 'flex' : 'none' }}; align-items: center; gap: 14px; flex-wrap: wrap;">
        <img id="thumbnail-preview-img" src="{{ $currentThumbnail }}" alt="Package thumbnail preview" style="width: 140px; height: 90px; object-fit: cover; border-radius: 8px; border: 1px solid var(--border-light); background: #fff;">
        @if(!empty($package?->featured_image))
            <label style="display: inline-flex; align-items: center; gap: 6px; font-size: 12.5px; color: #b91c1c; cursor: pointer;">
                <input type="checkbox" name="remove_thumbnail" value="1" style="width: auto;">
                <span>Remove current thumbnail</span>
            </label>
        @endif
    </div>
</div>

@push('scripts')
<script>
    (() => {
        const fileInput = document.getElementById('thumbnail_image');
        const urlInput = document.getElementById('featured_image');
        const wrap = document.getElementById('thumbnail-preview-wrap');
        const img = document.getElementById('thumbnail-preview-img');
        const maxMb = {{ min(5, (int) ini_get('upload_max_filesize') ?: 5) }};
        const maxBytes = maxMb * 1024 * 1024;

        fileInput?.addEventListener('change', () => {
            const file = fileInput.files?.[0];
            if (!file) return;
            if (file.size > maxBytes) {
                alert('This image is larger than ' + maxMb + ' MB. Please choose a smaller image.');
                fileInput.value = '';
                return;
            }
            const reader = new FileReader();
            reader.onload = (e) => {
                img.src = e.target.result;
                wrap.style.display = 'flex';
            };
            reader.readAsDataURL(file);
        });

        urlInput?.addEventListener('input', () => {
            const val = urlInput.value.trim();
            if (val) {
                img.src = val;
                wrap.style.display = 'flex';
            } else if (!fileInput?.files?.length) {
                wrap.style.display = 'none';
            }
        });
    })();
</script>
@endpush
