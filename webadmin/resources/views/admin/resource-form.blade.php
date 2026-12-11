@extends('layouts.admin')
@section('title', ($record ? 'Edit ' : 'New ') . ucfirst($module))

@push('styles')
<style>
.resource-editor{max-width:1180px;margin-inline:auto}
.resource-editor .page-kicker{color:#2864a8;font-size:.72rem;font-weight:800;letter-spacing:.14em;text-transform:uppercase}
.resource-editor .page-title{color:#10284a;font-weight:800;letter-spacing:-.02em}
.resource-editor .editor-card{overflow:hidden;border:1px solid #edf1f6;border-radius:1.25rem;box-shadow:0 12px 36px rgba(16,40,74,.08)}
.resource-editor .editor-heading{padding:1.25rem 1.5rem;border-bottom:1px solid #edf1f6;background:linear-gradient(135deg,#fff 60%,#f8fafc)}
.resource-editor .heading-icon{width:44px;height:44px;border-radius:.9rem;display:grid;place-items:center;color:#2864a8;background:#edf4fb}
.resource-editor .editor-body{padding:1.5rem}
.resource-editor .form-label{color:#263b55;font-size:.84rem;margin-bottom:.5rem}
.resource-editor .form-control,.resource-editor .form-select{min-height:48px;border:1px solid #dde5ef;border-radius:.75rem;padding:.72rem .9rem;color:#182b43;background-color:#fff;box-shadow:none}
.resource-editor textarea.form-control{min-height:unset}
.resource-editor .form-control:focus,.resource-editor .form-select:focus{border-color:#86a8cf;box-shadow:0 0 0 .25rem rgba(40,100,168,.11)}
.resource-editor .form-control::placeholder{color:#a1abb8}
.resource-editor .field-shell{height:100%;padding:1rem;border:1px solid #eef2f6;border-radius:.9rem;background:#fbfcfe}
.resource-editor .field-shell:focus-within{border-color:#c9d8e9;background:#fff}
.resource-editor .form-text{color:#7c8999}
.resource-editor .role-box{border:1px solid #e8edf4;border-radius:.9rem;padding:1rem;background:#fbfcfe}
.resource-editor .role-box legend{font-size:.82rem;color:#344960}
.resource-editor .form-check-input{width:2.6em;height:1.35em;cursor:pointer}
.resource-editor .form-check-input:not(.form-switch .form-check-input){width:1.05em;height:1.05em}
.resource-editor .form-check-label{cursor:pointer}
.resource-editor .status-panel{border:1px solid #edf1f6;border-radius:.9rem;padding:1rem 1.1rem;background:#fbfcfe}
.resource-editor .action-bar{position:sticky;bottom:1rem;z-index:10;margin-top:1.25rem;padding:.85rem;border:1px solid #edf1f6;border-radius:1rem;background:rgba(255,255,255,.94);box-shadow:0 14px 36px rgba(16,40,74,.12);backdrop-filter:blur(10px)}
.resource-editor .action-bar .btn{min-height:46px;border-radius:.75rem;font-weight:700}
.resource-editor .image-preview{display:none;width:100%;max-height:220px;object-fit:cover;border:1px solid #e6ecf3;border-radius:.9rem;margin-top:.75rem;background:#f4f7fb}
.resource-editor .validation-alert{border:0;border-left:4px solid #dc3545;border-radius:.85rem;background:#fff5f5;box-shadow:none}
@media(max-width:767px){.resource-editor .editor-heading,.resource-editor .editor-body{padding:1rem}.resource-editor .action-bar{bottom:.5rem}.resource-editor .action-bar .btn{width:100%}.resource-editor .action-bar>.btn{flex:1}}
</style>
@endpush

@php
$fields = $module==='sections'
    ? ['slug','title','sort_order']
    : ($module==='pages'
        ? ['slug','title']
        : ($module==='categories'
            ? ['name','slug','description']
            : ($module==='products'
                ? ['name','slug','category_id','description','price','unit']
                : ($module==='users'
                    ? ['name','email','password']
                    : ['name','title','type','slug','description','body','price','unit','category_id','address','hours','map_url','email','phone','message','status','password']))));
$wideFields = ['body','description','message'];
$categoryOptions = $clientId
    ? \App\Models\Category::where('app_client_id',$clientId)->orderBy('name')->get()
    : collect();
@endphp

@section('content')
<div class="resource-editor">
    @if($module==='pages' && $record)<div class="alert alert-info">Page content is managed in <a href="{{ route('admin.page-sections.index',['page_id'=>$record->id]) }}">Page sections</a>.</div>@endif
    @if($module==='sections')<div class="alert alert-info">Website layouts and shared content are managed in Page sections. These legacy records are retained for migration.</div>@endif
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
        <div>
            <div class="page-kicker mb-1">{{ ucfirst($module) }} management</div>
            <h1 class="h3 page-title mb-1">{{ $record ? 'Edit record' : 'Create new record' }}</h1>
            <p class="text-secondary mb-0">
                {{ $record ? 'Review and update the details below.' : 'Complete the details for this '.$module.' record.' }}
            </p>
        </div>
        <a class="btn btn-outline-secondary px-3" href="{{ route('admin.'.$module.'.index') }}">
            <i class="fa-solid fa-arrow-left me-2"></i>Back
        </a>
    </div>

    @if($errors->any())
        <div class="alert validation-alert mb-4" role="alert">
            <div class="fw-bold mb-1"><i class="fa-solid fa-circle-exclamation me-2"></i>Please review the highlighted details</div>
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="post" enctype="multipart/form-data" action="{{ $record ? route('admin.'.$module.'.update',$record->id) : route('admin.'.$module.'.store') }}">
        @csrf
        @if($record)
            @method('PUT')
        @endif

        <div class="card editor-card mb-0">
            <div class="editor-heading d-flex align-items-center gap-3">
                <div class="heading-icon"><i class="fa-solid fa-pen-to-square"></i></div>
                <div>
                    <h2 class="h5 mb-0 fw-bold">Record details</h2>
                    <div class="small text-secondary mt-1">Fields marked with <span class="text-danger">*</span> are required</div>
                </div>

                @if($module==='sections')
                    @include('admin.image-input',['required'=>false])
                @endif
            </div>

            <div class="editor-body">
                @if(auth()->user()->user_type==='superadmin'&&!$record&&!$clientId)
                    <div class="field-shell mb-4">
                        <label class="form-label fw-bold" for="app-client">Client <span class="text-danger">*</span></label>
                        <select class="form-select @error('app_client_id') is-invalid @enderror" id="app-client" name="app_client_id" required>
                            <option value="">Choose the client for this record</option>
                            @foreach($clients as $client)
                                <option value="{{ $client->app_client_id }}" @selected(old('app_client_id')===$client->app_client_id)>
                                    {{ $client->name }}
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text mt-2">This record will belong to the selected website.</div>
                    </div>
                @elseif($record&&auth()->user()->user_type==='superadmin')
                    <div class="status-panel d-flex align-items-center gap-3 mb-4">
                        <div class="heading-icon flex-shrink-0" style="width:38px;height:38px;border-radius:.75rem">
                            <i class="fa-solid fa-building"></i>
                        </div>
                        <div>
                            <div class="small text-secondary">Assigned client</div>
                            <strong>{{ $clients->firstWhere('app_client_id',$clientId)?->name ?? 'Assigned client' }}</strong>
                        </div>
                    </div>
                @endif

                @if($module==='users')
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <div class="field-shell">
                                <label class="form-label fw-bold">Account type</label>
                                <select class="form-select" name="user_type">
                                    <option value="admin" @selected(old('user_type',$record->user_type??'admin')==='admin')>Admin</option>
                                    @if(auth()->user()->user_type==='superadmin')
                                        <option value="superadmin" @selected(old('user_type',$record->user_type??'')==='superadmin')>Superadmin</option>
                                    @endif
                                </select>
                            </div>
                        </div>
                    </div>

                    <input type="hidden" name="roles_submitted" value="1">
                    <fieldset class="role-box mb-4">
                        <legend class="float-none w-auto px-2 mb-1 fw-bold">Roles for this client</legend>
                        <div class="row g-2">
                            @forelse($roles as $role)
                                <div class="col-sm-6 col-lg-4">
                                    <div class="form-check py-1">
                                        <input class="form-check-input" type="checkbox" name="roles[]" value="{{ $role->id }}" @checked(in_array($role->id,$selectedRoles??[])) id="role-{{ $role->id }}">
                                        <label class="form-check-label" for="role-{{ $role->id }}">{{ $role->name }}</label>
                                    </div>
                                </div>
                            @empty
                                <p class="text-secondary mb-0">Create a role for this client first.</p>
                            @endforelse
                        </div>
                    </fieldset>
                @endif

                <div class="row g-3">
                    @foreach($fields as $field)
                        @php
                            $fullWidth = in_array($field,$wideFields);
                            $label = ucfirst(str_replace('_',' ',$field));
                            $required = in_array($field,['name','title','slug','address']) &&
                                in_array($module,['categories','products','pages','sections','branches','galleries','roles','users']);
                        @endphp
                        <div class="col-12 {{ $fullWidth ? '' : 'col-md-6' }}">
                            <div class="field-shell">
                                <label class="form-label fw-bold" for="field-{{ $field }}">
                                    {{ $label }}
                                    @if($required)<span class="text-danger">*</span>@endif
                                </label>

                                @if($field==='category_id')
                                    <select class="form-select @error('category_id') is-invalid @enderror" name="category_id" id="field-category_id">
                                        <option value="">No category</option>
                                        @foreach($categoryOptions as $category)
                                            <option value="{{ $category->id }}" @selected((string)old('category_id',$record->category_id??'')===(string)$category->id)>
                                                {{ $category->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                @elseif(in_array($field,$wideFields))
                                    <textarea class="form-control @error($field) is-invalid @enderror" name="{{ $field }}" id="field-{{ $field }}" rows="{{ $field==='body'?12:5 }}" placeholder="Enter {{ strtolower($label) }}">{{ old($field,$record->$field??'') }}</textarea>
                                @else
                                    <input
                                        class="form-control @error($field) is-invalid @enderror"
                                        id="field-{{ $field }}"
                                        name="{{ $field }}"
                                        value="{{ $field==='password'?'':old($field,$record->$field??'') }}"
                                        @if($field==='password')
                                            type="password" autocomplete="new-password"
                                            placeholder="{{ $record ? 'Leave blank to keep current password' : 'At least 12 characters' }}"
                                        @elseif($field==='price')
                                            type="number" step="0.01" min="0" placeholder="0.00"
                                        @elseif($field==='sort_order')
                                            type="number" min="0" placeholder="0"
                                        @elseif($field==='email')
                                            type="email" placeholder="name@example.com"
                                        @elseif($field==='image')
                                            type="url" placeholder="https://example.com/image.jpg"
                                        @elseif($field==='map_url')
                                            type="url" placeholder="https://maps.google.com..."
                                        @else
                                            type="text" placeholder="Enter {{ strtolower($label) }}"
                                        @endif
                                    >
                                @endif

                                @error($field)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                @if($field==='image')
                                    <img class="image-preview" id="image-preview" alt="Image preview">
                                    <div class="form-text">Add a public image URL to preview it here.</div>
                                @endif
                                @if($field==='password')
                                    <div class="form-text">Passwords are securely stored as hashes.</div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                @if(in_array($module,['pages','sections','categories','products']))
                    <div class="status-panel mt-4">
                        <input type="hidden" name="is_published" value="0">
                        <div class="form-check form-switch d-flex align-items-center justify-content-between ps-0">
                            <label class="form-check-label fw-bold" for="is-published">
                                <i class="fa-solid fa-globe me-2 text-primary"></i>Published on website
                            </label>
                            <input class="form-check-input ms-3" type="checkbox" role="switch" id="is-published" name="is_published" value="1" @checked(old('is_published',$record->is_published??false))>
                        </div>
                    </div>
                @endif

                @if(!in_array($module,['pages','sections','roles','users','inquiries']))
                    <div class="status-panel {{ in_array($module,['pages','sections','categories','products'])?'mt-3':'mt-4' }}">
                        <input type="hidden" name="is_active" value="0">
                        <div class="form-check form-switch d-flex align-items-center justify-content-between ps-0">
                            <label class="form-check-label fw-bold" for="is-active">
                                <i class="fa-solid fa-circle-check me-2 text-primary"></i>Active
                            </label>
                            <input class="form-check-input ms-3" type="checkbox" role="switch" id="is-active" name="is_active" value="1" @checked(old('is_active',$record->is_active??true))>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <div class="action-bar d-flex flex-wrap justify-content-end gap-2">
            <a class="btn btn-light px-4" href="{{ route('admin.'.$module.'.index') }}">Cancel</a>
            <button class="btn btn-primary px-4" type="submit">
                <i class="fa-solid fa-floppy-disk me-2"></i>{{ $record ? 'Save changes' : 'Create '.ucfirst($module) }}
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
const imageInput=document.getElementById('field-image');
const imagePreview=document.getElementById('image-preview');
if(imageInput&&imagePreview){
  const updatePreview=()=>{
    const url=imageInput.value.trim();
    if(!url){imagePreview.style.display='none';imagePreview.removeAttribute('src');return;}
    imagePreview.src=url;
  };
  imageInput.addEventListener('input',updatePreview);
  imagePreview.addEventListener('error',()=>{imagePreview.style.display='none';});
  imagePreview.addEventListener('load',()=>{imagePreview.style.display='block';});
  updatePreview();
}
</script>
@endpush
