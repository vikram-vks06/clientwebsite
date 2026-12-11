@extends('layouts.admin')
@section('title',($record?'Edit':'Add').' hero slide')
@section('content')
<div class="mx-auto" style="max-width:1080px">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4"><div><span class="small text-uppercase text-primary fw-bold">Home page</span><h1 class="h3 mb-1">{{ $record?'Edit':'Add' }} hero slide</h1><p class="text-secondary mb-0">Slide content, artwork, calls to action and publishing are managed here.</p></div><a class="btn btn-outline-secondary" href="{{ route('admin.slides.index') }}"><i class="fa-solid fa-arrow-left me-2"></i>Back to slides</a></div>
    @if($errors->any())<div class="alert alert-danger"><strong>Please review the form:</strong><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <form method="post" enctype="multipart/form-data" action="{{ $record?route('admin.slides.update',$record->id):route('admin.slides.store') }}">
        @csrf @if($record)@method('PUT')@endif
        @if(auth()->user()->user_type==='superadmin'&&!$clientId)<div class="card p-3 mb-3"><label class="form-label fw-semibold" for="app_client_id">Client</label><select class="form-select" name="app_client_id" id="app_client_id" required><option value="">Select a client</option>@foreach($clients as $client)<option value="{{ $client->app_client_id }}">{{ $client->name }}</option>@endforeach</select></div>@endif
        <div class="card p-4 mb-3"><h2 class="h5 mb-3">Slide content</h2><div class="row g-3">
            @foreach(['eyebrow'=>'Small label','title'=>'Heading','highlight'=>'Highlighted heading','primary_label'=>'Primary button label','primary_url'=>'Primary button URL','secondary_label'=>'Secondary button label','secondary_url'=>'Secondary button URL','sort_order'=>'Display order','image_alt'=>'Image description'] as $field=>$label)
                <div class="col-md-6"><label class="form-label fw-semibold" for="{{ $field }}">{{ $label }}@if($field==='title') <span class="text-danger">*</span>@endif</label><input class="form-control @error($field)is-invalid @enderror" id="{{ $field }}" name="{{ $field }}" value="{{ old($field,$record->$field??($field==='sort_order'?0:'')) }}" @if($field==='title')required maxlength="190"@elseif(str_ends_with($field,'_url'))placeholder="/products or https://..."@elseif($field==='sort_order')type="number" min="0"@endif>@error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            @endforeach
            <div class="col-12"><label class="form-label fw-semibold" for="description">Description</label><textarea class="form-control" id="description" name="description" rows="3">{{ old('description',$record->description??'') }}</textarea></div>
            <div class="col-12">@include('admin.image-input',['required'=>true])</div>
        </div></div>
        <div class="card p-4 mb-3"><h2 class="h5 mb-3">Publishing</h2><div class="row g-3"><div class="col-md-6"><input type="hidden" name="is_active" value="0"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" @checked(old('is_active',$record->is_active??true))><label class="form-check-label fw-semibold" for="is_active">Active</label></div></div><div class="col-md-6"><input type="hidden" name="is_published" value="0"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="is_published" name="is_published" value="1" @checked(old('is_published',$record->is_published??false))><label class="form-check-label fw-semibold" for="is_published">Published on website</label></div></div></div></div>
        <div class="d-flex justify-content-end gap-2"><a class="btn btn-light" href="{{ route('admin.slides.index') }}">Cancel</a><button class="btn btn-primary px-4"><i class="fa-solid fa-floppy-disk me-2"></i>{{ $record?'Save changes':'Create slide' }}</button></div>
    </form>
</div>
@endsection
