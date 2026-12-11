@extends('layouts.admin')
@section('title',($record?'Edit':'Add').' gallery image')
@section('content')
<div class="mx-auto" style="max-width:980px">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div>
            <div class="small text-uppercase fw-bold text-primary mb-1">Website content</div>
            <h1 class="h3 mb-1">{{ $record?'Edit gallery image':'Add gallery image' }}</h1>
            <p class="text-secondary mb-0">Add an image, a descriptive title, and optional accessibility text.</p>
        </div>
        <a class="btn btn-outline-secondary" href="{{ route('admin.galleries.index') }}"><i class="fa-solid fa-arrow-left me-2"></i>Back to gallery</a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger" role="alert">
            <div class="fw-semibold mb-1">Please review these fields</div>
            <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="post" enctype="multipart/form-data" action="{{ $record?route('admin.galleries.update',$record->id):route('admin.galleries.store') }}">
        @csrf
        @if($record)@method('PUT')@endif
        <div class="card border-0 p-3 p-lg-4 mb-4">
            <div class="d-flex align-items-center gap-3 border-bottom pb-3 mb-4">
                <span class="d-grid place-items-center rounded-3 bg-primary-subtle text-primary" style="width:44px;height:44px"><i class="fa-solid fa-images"></i></span>
                <div><h2 class="h5 fw-bold mb-1">Image details</h2><p class="small text-secondary mb-0">Fields marked with * are required.</p></div>
            </div>

            @if(auth()->user()->user_type==='superadmin'&&!$record&&!$clientId)
                <div class="mb-4">
                    <label class="form-label fw-semibold" for="gallery-client">Company <span class="text-danger">*</span></label>
                    <select class="form-select @error('app_client_id') is-invalid @enderror" name="app_client_id" id="gallery-client" required>
                        <option value="">Choose a company</option>
                        @foreach($clients as $client)
                            <option value="{{ $client->app_client_id }}" @selected(old('app_client_id')===$client->app_client_id)>{{ $client->name }}</option>
                        @endforeach
                    </select>
                    @error('app_client_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            @elseif($clientId&&auth()->user()->user_type==='superadmin')
                <div class="alert alert-light border"><i class="fa-solid fa-building text-primary me-2"></i>Company: <strong>{{ $clients->firstWhere('app_client_id',$clientId)?->name ?? 'Assigned company' }}</strong></div>
            @endif

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="gallery-title">Title <span class="text-danger">*</span></label>
                    <input class="form-control @error('title') is-invalid @enderror" type="text" name="title" id="gallery-title" value="{{ old('title',$record->title??'') }}" maxlength="190" required placeholder="e.g. Bridal collection">
                    @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="gallery-alt-text">Alt text</label>
                    <input class="form-control @error('alt_text') is-invalid @enderror" type="text" name="alt_text" id="gallery-alt-text" value="{{ old('alt_text',$record->alt_text??'') }}" maxlength="190" placeholder="Briefly describe the image">
                    @error('alt_text')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">Helps visitors using screen readers understand the image.</div>
                </div>
                <div class="col-12">
                    @include('admin.image-input',['required'=>true])
                    @error('image_mode')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="gallery-sort-order">Display order</label>
                    <input class="form-control @error('sort_order') is-invalid @enderror" type="number" min="0" max="65535" name="sort_order" id="gallery-sort-order" value="{{ old('sort_order',$record->sort_order??0) }}">
                    @error('sort_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6 d-flex align-items-end">
                    <div class="form-check form-switch border rounded-3 p-3 ps-5 w-100">
                        <input type="hidden" name="is_active" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" name="is_active" id="gallery-active" value="1" @checked(old('is_active',$record->is_active??true))>
                        <label class="form-check-label fw-semibold" for="gallery-active">Visible on website</label>
                    </div>
                </div>
            </div>
        </div>
        <div class="d-flex justify-content-end gap-2">
            <a class="btn btn-light px-4" href="{{ route('admin.galleries.index') }}">Cancel</a>
            <button class="btn btn-primary px-4" type="submit"><i class="fa-solid fa-floppy-disk me-2"></i>{{ $record?'Save changes':'Add image' }}</button>
        </div>
    </form>
</div>
@endsection
