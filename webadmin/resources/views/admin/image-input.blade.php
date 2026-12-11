@php
    $storedImage=$record->image??null;
    $savedAsUpload=$storedImage && (int)($record->image_link_type??0)===2;
    $selectedImageMode=old('image_mode',$savedAsUpload?'upload':'link');
    $savedImageUrl=$storedImage?($savedAsUpload?route('public-storage',['path'=>$storedImage]):$storedImage):null;
@endphp
<fieldset class="image-source-card" data-image-source data-required="{{ ($required??false)?'true':'false' }}" data-has-upload="{{ $savedAsUpload?'true':'false' }}">
    <legend class="form-label fw-bold mb-2">Image</legend>
    <div class="d-flex flex-wrap gap-2 mb-3" role="radiogroup" aria-label="Image source">
        <label class="image-mode-choice"><input class="form-check-input" type="radio" name="image_mode" value="link" @checked($selectedImageMode==='link')><span><i class="fa-solid fa-link me-2"></i>Image link</span></label>
        <label class="image-mode-choice"><input class="form-check-input" type="radio" name="image_mode" value="upload" @checked($selectedImageMode==='upload')><span><i class="fa-solid fa-cloud-arrow-up me-2"></i>Upload file</span></label>
    </div>
    <div class="image-link-panel" data-image-link-panel>
        <label class="form-label" for="image_link">Public image URL</label>
        <input class="form-control" id="image_link" name="image_link" type="url" value="{{ old('image_link',!$savedAsUpload?$storedImage:'') }}" placeholder="https://example.com/image.jpg" data-image-link>
        @error('image_link')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="image-upload-panel" data-image-upload-panel>
        <label class="form-label" for="image_file">Choose an image file</label>
        <input class="form-control" id="image_file" name="image_file" type="file" accept="image/jpeg,image/png,image/webp,image/gif" data-image-file>
        <div class="form-text">JPG, PNG, WEBP or GIF · maximum 5 MB.</div>
        @error('image_file')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <img class="image-preview {{ $savedImageUrl?'is-visible':'' }}" data-image-preview src="{{ $savedImageUrl??'' }}" alt="Current image preview" @if(!$savedImageUrl)hidden @endif>
    <div class="form-text mt-2">{{ ($required??false)?'An image is required.':'An image is optional.' }} Choose either a web link or upload a file.</div>
</fieldset>
@push('styles')
<style>.image-source-card{min-width:0;border:1px solid #e7edf4;border-radius:1rem;padding:1rem;background:#fbfcfe}.image-mode-choice{display:flex;align-items:center;gap:.55rem;padding:.65rem .85rem;border:1px solid #e0e7ef;border-radius:.7rem;background:#fff;cursor:pointer;font-weight:600;color:#344960}.image-mode-choice:has(input:checked){border-color:#2864a8;background:#f1f7ff;color:#174b85}.image-mode-choice input{margin:0}.image-source-card .image-upload-panel{display:none}.image-source-card[data-mode="upload"] .image-upload-panel{display:block}.image-source-card[data-mode="upload"] .image-link-panel{display:none}.image-preview{display:block;width:min(100%,360px);max-height:220px;object-fit:contain;object-position:left center;border:1px solid #e6ecf3;border-radius:.85rem;margin-top:1rem;background:#f4f7fb}.image-preview[hidden]{display:none!important}</style>
@endpush
@push('scripts')
<script>
document.querySelectorAll('[data-image-source]').forEach(box=>{
  const radios=box.querySelectorAll('input[name="image_mode"]');
  const link=box.querySelector('[data-image-link]');
  const file=box.querySelector('[data-image-file]');
  const preview=box.querySelector('[data-image-preview]');
  const required=box.dataset.required==='true';
  const sync=()=>{const mode=box.querySelector('input[name="image_mode"]:checked')?.value||'link';box.dataset.mode=mode;if(link)link.required=required&&mode==='link';if(file)file.required=required&&mode==='upload'&&box.dataset.hasUpload!=='true';};
  radios.forEach(radio=>radio.addEventListener('change',sync));sync();
  link?.addEventListener('input',()=>{if(!file.files.length){preview.src=link.value;preview.hidden=!link.value;}});
  file?.addEventListener('change',()=>{if(file.files[0]){preview.src=URL.createObjectURL(file.files[0]);preview.hidden=false;}});
  preview?.addEventListener('error',()=>{preview.hidden=true;});
});
</script>
@endpush
