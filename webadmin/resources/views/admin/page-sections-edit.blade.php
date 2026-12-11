@extends('layouts.admin')
@section('title','Edit page section')
@section('content')
<div class="mx-auto" style="max-width:1000px">
<h1 class="h3">Edit {{ $section->name }}</h1>
<p class="text-secondary">{{ $page->title }} - {{ $section->type->name }}</p>
@if($section->shared_section_id)
<div class="alert alert-info">This content is shared with the home page. Changes apply to both pages.</div>
@endif
@if($errors->any())
<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif
<form method="post" enctype="multipart/form-data" action="{{ route('admin.page-sections.update',$section->id) }}">@csrf @method('PUT')
<div class="card p-4 mb-3"><label class="form-label fw-semibold">Section name</label><input name="name" class="form-control mb-3" value="{{ old('name',$section->name) }}" required maxlength="190">
<div class="row g-3">
@foreach($fields as $key=>$label)
<div class="col-md-6"><label class="form-label" for="data-{{ $key }}">{{ $label }}</label>@php($value=old('data.'.$key,$section->data[$key]??''))
@if(in_array($key,['paragraphs','subject_options'],true))
<textarea class="form-control" id="data-{{ $key }}" name="data[{{ $key }}]" rows="5">{{ is_array($value)?implode("\n",$value):$value }}</textarea>
@elseif($key==='description')
<textarea class="form-control" id="data-{{ $key }}" name="data[{{ $key }}]" rows="3">{{ $value }}</textarea>
@else
<input class="form-control" id="data-{{ $key }}" name="data[{{ $key }}]" value="{{ $value }}">
@endif
</div>
@endforeach
</div>
@if($model)
<div class="border rounded p-3 mt-4"><label class="form-label fw-semibold" for="item_ids">Items for this section</label><select class="form-select" id="item_ids" name="item_ids[]" multiple size="8">@foreach($items as $item)<option value="{{ $item->id }}" @selected(in_array($item->id,old('item_ids',$section->data['item_ids']??[])))>{{ $item->title ?? $item->name ?? ('#'.$item->id) }}</option>@endforeach</select><div class="form-text">Select items for this section. Leave all unselected to show all published items for this client.</div></div>
@endif
@if($section->type->key==='story')
@php($storyImage=$section->data['image']??'')
@php($storyMode=old('story_image_mode',($section->data['image_link_type']??1)==2?'upload':'link'))
<fieldset class="border rounded p-3 mt-4"><legend class="float-none w-auto px-2 fs-6">Story image</legend>
<label class="me-3"><input type="radio" name="story_image_mode" value="link" @checked($storyMode==='link')> Image link</label><label><input type="radio" name="story_image_mode" value="upload" @checked($storyMode==='upload')> Upload file</label>
<label class="form-label d-block mt-2">Image URL</label><input class="form-control" name="story_image_link" value="{{ old('story_image_link',$storyMode==='link'?$storyImage:'') }}" placeholder="https://example.com/image.jpg">
<label class="form-label d-block mt-2">Upload image</label><input class="form-control" name="story_image_file" type="file" accept="image/jpeg,image/png,image/webp,image/gif">
@if($storyImage)<img class="mt-3 rounded" src="{{ ($section->data['image_link_type']??1)==2?route('public-storage',['path'=>$storyImage]):$storyImage }}" alt="" style="max-width:200px;max-height:130px;object-fit:cover">@endif
</fieldset>
@endif
@foreach($repeatFields as $group=>$repeat)
<div class="border rounded p-3 mt-4"><div class="d-flex justify-content-between align-items-center"><h2 class="h5 mb-0">{{ ucfirst($group) }}</h2><button type="button" class="btn btn-sm btn-outline-primary" data-add="{{ $group }}">Add item</button></div><div data-items="{{ $group }}">
@foreach(old('data.'.$group,$section->data[$group]??[]) as $index=>$row)
<div class="border rounded p-3 mt-3" data-row><div class="row g-2">
@foreach($repeat as $key=>$label)
<div class="col-md-6"><label class="form-label">{{ $label }}</label><input class="form-control" name="data[{{ $group }}][{{ $index }}][{{ $key }}]" value="{{ $row[$key]??'' }}"></div>
@endforeach
</div>
@if($group==='members')
@php($memberMode=old('member_image_mode.'.$index,($row['image_link_type']??1)==2?'upload':'link'))
<div class="mt-3"><label class="me-3"><input type="radio" name="member_image_mode[{{ $index }}]" value="link" @checked($memberMode==='link')> Image link</label><label><input type="radio" name="member_image_mode[{{ $index }}]" value="upload" @checked($memberMode==='upload')> Upload file</label><input class="form-control mt-2" name="member_image_link[{{ $index }}]" value="{{ old('member_image_link.'.$index,$memberMode==='link'?($row['image']??''):'') }}" placeholder="Image URL"><input class="form-control mt-2" type="file" name="member_images[{{ $index }}]" accept="image/jpeg,image/png,image/webp,image/gif">
@if(!empty($row['image']))<img class="mt-2 rounded" src="{{ ($row['image_link_type']??1)==2?route('public-storage',['path'=>$row['image']]):$row['image'] }}" alt="" style="width:80px;height:80px;object-fit:cover">@endif</div>
@endif
<button type="button" class="btn btn-sm btn-outline-danger mt-2" data-remove>Remove</button></div>
@endforeach
</div><template data-template="{{ $group }}"><div class="border rounded p-3 mt-3" data-row><div class="row g-2">
@foreach($repeat as $key=>$label)<div class="col-md-6"><label class="form-label">{{ $label }}</label><input class="form-control" name="data[{{ $group }}][__INDEX__][{{ $key }}]"></div>@endforeach
</div>
@if($group==='members')
<div class="mt-3"><label class="me-3"><input type="radio" name="member_image_mode[__INDEX__]" value="link" checked> Image link</label><label><input type="radio" name="member_image_mode[__INDEX__]" value="upload"> Upload file</label><input class="form-control mt-2" name="member_image_link[__INDEX__]" placeholder="Image URL"><input class="form-control mt-2" type="file" name="member_images[__INDEX__]" accept="image/jpeg,image/png,image/webp,image/gif"></div>
@endif
<button type="button" class="btn btn-sm btn-outline-danger mt-2" data-remove>Remove</button></div></template></div>
@endforeach
@if($section->type->key==='hero')<p class="text-secondary mt-3">Manage slide content in the Hero slider module.</p>@elseif($section->type->key==='reviews')<p class="text-secondary mt-3">Manage reviews in the Client reviews module.</p>@elseif($section->type->key==='shorts')<p class="text-secondary mt-3">Manage videos in the Videos module.</p>@endif
<div class="form-check form-switch mt-4"><input type="hidden" name="is_published" value="0"><input class="form-check-input" type="checkbox" id="is_published" name="is_published" value="1" @checked(old('is_published',$section->is_published))><label class="form-check-label" for="is_published">Published on website</label></div>
</div><a href="{{ route('admin.page-sections.index',['page_id'=>$page->id]) }}" class="btn btn-light">Cancel</a><button class="btn btn-primary">Save section</button></form></div>
@endsection
@push('scripts')
<script>document.querySelectorAll('[data-add]').forEach(button=>button.addEventListener('click',()=>{const group=button.dataset.add,container=document.querySelector('[data-items="'+group+'"]'),template=document.querySelector('[data-template="'+group+'"]');const index=Date.now()+Math.floor(Math.random()*1000);container.insertAdjacentHTML('beforeend',template.innerHTML.replaceAll('__INDEX__',index));}));document.addEventListener('click',event=>{const button=event.target.closest('[data-remove]');if(button)button.closest('[data-row]').remove()});</script>
@endpush
