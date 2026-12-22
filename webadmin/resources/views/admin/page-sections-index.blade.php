@extends('layouts.admin')
@section('title','Page sections')
@push('styles')
<style>
.sections-page{--sections-accent:#2864a8;--sections-ink:#182b43;--sections-muted:#74839a}
.sections-page .page-heading{color:var(--sections-ink);letter-spacing:-.035em}
.sections-page .eyebrow{color:var(--sections-accent);font-size:.72rem;font-weight:800;letter-spacing:.14em;text-transform:uppercase}
.sections-page .surface{border:1px solid #e8edf4;border-radius:1rem;background:#fff;box-shadow:0 8px 30px #10284a0a}
.sections-page .page-picker{background:linear-gradient(135deg,#fff 55%,#f2f7ff)}
.sections-page .page-picker-icon,.sections-page .panel-icon{display:grid;place-items:center;flex:0 0 42px;width:42px;height:42px;border-radius:.85rem;background:#edf4ff;color:var(--sections-accent)}
.sections-page .layout-status{border:1px solid #e5ecf5;border-radius:.85rem;background:#f8fafd}
.sections-page .section-row{border:1px solid #e7edf5!important;border-radius:.85rem!important;background:#fff;transition:border-color .18s,box-shadow .18s,transform .18s}
.sections-page .section-row:hover{border-color:#bfd2ec!important;box-shadow:0 8px 20px #10284a0c;transform:translateY(-1px)}
.sections-page .drag-grip{color:#91a1b5;cursor:grab}
.sections-page .section-row:active .drag-grip{cursor:grabbing}
.sections-page .settings-group{height:100%;padding:1rem;border:1px solid #e8edf4;border-radius:.85rem;background:#fbfcfe}
.sections-page .settings-group-title{font-size:.88rem;font-weight:750;color:var(--sections-ink)}
.sections-page .form-label{font-size:.84rem;font-weight:650;color:#354b65}
.sections-page .form-control,.sections-page .form-select{border-color:#dfe7f0;border-radius:.65rem}
.sections-page .form-control:focus,.sections-page .form-select:focus{border-color:#8eb1df;box-shadow:0 0 0 .2rem #2864a81a}
.sections-page .section-help{color:var(--sections-muted)}
@media(max-width:575.98px){.sections-page .section-actions{width:100%;justify-content:flex-end}.sections-page .section-name{max-width:100%}}
</style>
@endpush
@section('content')
<div class="sections-page">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div>
            <div class="eyebrow mb-2"><i class="fa-solid fa-layer-group me-1"></i> Website content</div>
            <h1 class="page-heading h2 fw-bold mb-2">Page sections</h1>
            <p class="text-secondary mb-0">Manage page content, arrange sections, and update your shared site details.</p>
        </div>
        @if($page)
            <a class="btn btn-primary px-3 py-2" href="{{ route('admin.page-sections.create',['page_id'=>$page->id]) }}">
                <i class="fa-solid fa-plus me-2"></i>Add section
            </a>
        @endif
    </div>

    <form method="get" class="surface page-picker p-3 p-lg-4 mb-4">
        <div class="d-flex flex-wrap align-items-center gap-3">
            <div class="page-picker-icon"><i class="fa-regular fa-file-lines"></i></div>
            <div class="flex-grow-1">
                <label class="form-label mb-1" for="page_id">Choose a page to manage</label>
                <div class="small text-secondary">Select a page to view and edit its sections and settings.</div>
            </div>
            <div class="d-flex gap-2 flex-grow-1" style="min-width:min(100%,320px);max-width:560px">
                <select class="form-select" name="page_id" id="page_id" required>
                    <option value="">Choose a page</option>
                    @foreach($pages as $item)
                        <option value="{{ $item->id }}" @selected($page?->id===$item->id)>
                            {{ $item->title }} @if(auth()->user()->user_type==='superadmin'&&!session('app_client_id')) ({{ \App\Models\Client::where('app_client_id',$item->app_client_id)->value('name') }}) @endif
                        </option>
                    @endforeach
                </select>
                <button class="btn btn-outline-primary px-3" type="submit"><i class="fa-solid fa-arrow-right me-1"></i>Open</button>
            </div>
        </div>
    </form>

    @if($page)
        <div class="layout-status d-flex flex-wrap justify-content-between align-items-center gap-3 p-3 p-lg-4 mb-4">
            <div class="d-flex align-items-center gap-3">
                <div class="panel-icon"><i class="fa-solid fa-display"></i></div>
                <div>
                    <div class="small text-secondary">Current page</div>
                    <h2 class="h5 fw-bold mb-1">{{ $page->title }}</h2>
                    <span class="badge rounded-pill {{ $page->use_sections?'text-bg-success':'text-bg-warning' }}">
                        <i class="fa-solid {{ $page->use_sections?'fa-circle-check':'fa-pen-to-square' }} me-1"></i>
                        {{ $page->use_sections?'Structured layout active':'Draft layout' }}
                    </span>
                </div>
            </div>
            @if(!$page->use_sections)
                <form method="post" action="{{ route('admin.page-sections.activate',$page->id) }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="use_sections" value="1">
                    <button class="btn btn-outline-primary"><i class="fa-solid fa-wand-magic-sparkles me-2"></i>Activate layout</button>
                </form>
            @endif
        </div>

        <div id="order-message" class="alert d-none" role="status" aria-live="polite"></div>
        <section class="surface p-3 p-lg-4 mb-4" aria-labelledby="sections-heading">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="panel-icon"><i class="fa-solid fa-grip"></i></div>
                    <div>
                        <h2 class="h5 fw-bold mb-1" id="sections-heading">Sections</h2>
                        <p class="section-help small mb-0">Drag a section or use the arrows to change its position.</p>
                    </div>
                </div>
                <button id="save-order" type="button" class="btn btn-outline-primary">
                    <i class="fa-regular fa-floppy-disk me-2"></i>Save order
                </button>
            </div>
            <div id="section-list" class="d-grid gap-2">
                @forelse($sections as $section)
                    <div class="section-row p-3 d-flex flex-wrap align-items-center gap-3" draggable="true" data-id="{{ $section->id }}">
                        <span class="drag-grip px-1" aria-hidden="true"><i class="fa-solid fa-grip-vertical"></i></span>
                        <div class="flex-grow-1 section-name">
                            <strong class="d-block text-dark">{{ $section->name }}</strong>
                            <div class="small text-secondary mt-1">
                                <span>{{ $section->type->name }}</span>
                                <span class="mx-1">·</span>
                                <span class="badge rounded-pill {{ $section->is_published?'text-bg-success':'text-bg-light border text-secondary' }}">
                                    {{ $section->is_published?'Published':'Draft' }}
                                </span>
                            </div>
                        </div>
                        <div class="section-actions d-flex align-items-center gap-2">
                            <div class="btn-group btn-group-sm" role="group" aria-label="Reorder {{ $section->name }}">
                                <button type="button" class="btn btn-light move-up" aria-label="Move {{ $section->name }} up"><i class="fa-solid fa-chevron-up"></i></button>
                                <button type="button" class="btn btn-light move-down" aria-label="Move {{ $section->name }} down"><i class="fa-solid fa-chevron-down"></i></button>
                            </div>
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.page-sections.edit',$section->id) }}"><i class="fa-regular fa-pen-to-square me-1"></i>Edit</a>
                            <form method="post" action="{{ route('admin.page-sections.destroy',$section->id) }}" onsubmit="return confirm('Delete this section?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger" type="submit"><i class="fa-regular fa-trash-can me-1"></i>Delete</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="text-center rounded-3 border border-dashed p-4 p-lg-5">
                        <div class="page-picker-icon mx-auto mb-3"><i class="fa-regular fa-folder-open"></i></div>
                        <h3 class="h6 fw-bold">No sections yet</h3>
                        <p class="small text-secondary mb-3">Add the first section to start building this page.</p>
                        <a class="btn btn-primary btn-sm" href="{{ route('admin.page-sections.create',['page_id'=>$page->id]) }}"><i class="fa-solid fa-plus me-1"></i>Add section</a>
                    </div>
                @endforelse
            </div>
        </section>

        <form method="post" action="{{ route('admin.page-sections.seo',$page->id) }}" class="surface p-3 p-lg-4 mb-4">
            @csrf
            @method('PUT')
            <div class="d-flex align-items-center gap-3 mb-4">
                <div class="panel-icon"><i class="fa-solid fa-magnifying-glass"></i></div>
                <div>
                    <h2 class="h5 fw-bold mb-1">Page SEO</h2>
                    <p class="small text-secondary mb-0">Set how this page appears in search results.</p>
                </div>
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="seo_title">SEO title</label>
                    <input id="seo_title" name="seo_title" class="form-control" maxlength="190" value="{{ old('seo_title',$page->seo_title) }}" placeholder="Page title for search engines">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="seo_description">SEO description</label>
                    <textarea id="seo_description" name="seo_description" class="form-control" maxlength="500" rows="2" placeholder="Briefly describe this page">{{ old('seo_description',$page->seo_description) }}</textarea>
                </div>
            </div>
            <button class="btn btn-primary mt-3"><i class="fa-regular fa-floppy-disk me-2"></i>Save SEO</button>
        </form>

        <form method="post" enctype="multipart/form-data" action="{{ route('admin.page-sections.site-settings',$page->id) }}" class="surface p-3 p-lg-4">
            @csrf
            @method('PUT')
            <div class="d-flex align-items-center gap-3 mb-4">
                <div class="panel-icon"><i class="fa-solid fa-window-maximize"></i></div>
                <div>
                    <h2 class="h5 fw-bold mb-1">Shared header and footer</h2>
                    <p class="small text-secondary mb-0">These settings apply across all pages for this client.</p>
                </div>
            </div>
            <div class="row g-3">
                @foreach([
                    'Top bar'=>['location_label'=>'Location label','location_url'=>'Location link','phone'=>'Phone label','phone_url'=>'Phone link','email'=>'Email label','email_url'=>'Email link','top_button'=>'Top bar button','top_button_url'=>'Top bar button URL'],
                    'Navigation'=>['nav_button'=>'Navigation button','nav_button_url'=>'Navigation button URL','mobile_button'=>'Mobile menu button','mobile_button_url'=>'Mobile menu button URL','logo'=>'Logo URL','logo_alt'=>'Logo description'],
                    'Footer'=>['footer_description'=>'Footer description','footer_links_title'=>'Footer links heading','footer_categories_title'=>'Footer categories heading','footer_contact_title'=>'Footer contact heading','footer_address'=>'Footer address','copyright'=>'Copyright text'],
                    'Social links'=>['facebook_url'=>'Facebook URL','instagram_url'=>'Instagram URL','whatsapp_url'=>'WhatsApp URL','youtube_url'=>'YouTube URL'],
                ] as $group=>$settings)
                    <div class="col-xl-6">
                        <div class="settings-group">
                            <h3 class="settings-group-title mb-3"><i class="fa-solid {{ $group==='Top bar'?'fa-bullhorn':($group==='Navigation'?'fa-compass':($group==='Footer'?'fa-shoe-prints':'fa-share-nodes')) }} text-primary me-2"></i>{{ $group }}</h3>
                            <div class="row g-3">
                                @foreach($settings as $key=>$label)
                                    <div class="col-md-6">
                                        <label class="form-label" for="site-{{ $key }}">{{ $label }}</label>
                                        <input class="form-control" id="site-{{ $key }}" name="settings[{{ $key }}]" value="{{ old('settings.'.$key,$siteSettings[$key]??'') }}">
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            <fieldset class="border rounded-3 p-3 mt-3">
                <legend class="float-none w-auto px-2 fs-6 fw-semibold">Logo image source</legend>
                @php($logoMode=old('logo_mode',($siteSettings['logo_link_type']??1)==2?'upload':'link'))
                <div class="d-flex flex-wrap gap-3 mb-2">
                    <label class="form-check-label"><input class="form-check-input me-1" type="radio" name="logo_mode" value="link" @checked($logoMode==='link')> Image link</label>
                    <label class="form-check-label"><input class="form-check-input me-1" type="radio" name="logo_mode" value="upload" @checked($logoMode==='upload')> Upload file</label>
                </div>
                <input class="form-control" type="file" name="logo_file" accept="image/jpeg,image/png,image/webp,image/gif" aria-label="Upload logo image">
                <div class="form-text">Accepted formats: JPG, PNG, WebP, or GIF.</div>
            </fieldset>
            <button class="btn btn-primary mt-3"><i class="fa-regular fa-floppy-disk me-2"></i>Save shared settings</button>
        </form>
    @endif
</div>
@endsection
@if($page)@push('scripts')<script>
(()=>{const list=document.getElementById('section-list'),msg=document.getElementById('order-message');let dragged=null;list.addEventListener('dragstart',e=>{dragged=e.target.closest('[data-id]')});list.addEventListener('dragover',e=>{e.preventDefault();const target=e.target.closest('[data-id]');if(target&&dragged&&target!==dragged){const after=e.clientY>target.getBoundingClientRect().top+target.offsetHeight/2;list.insertBefore(dragged,after?target.nextSibling:target)}});list.addEventListener('click',e=>{const row=e.target.closest('[data-id]');if(!row)return;if(e.target.closest('.move-up')&&row.previousElementSibling)list.insertBefore(row,row.previousElementSibling);if(e.target.closest('.move-down')&&row.nextElementSibling)list.insertBefore(row.nextElementSibling,row)});document.getElementById('save-order').onclick=async()=>{try{const res=await fetch(@json(route('admin.page-sections.reorder')),{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},body:JSON.stringify({page_id:@json($page->id),sections:[...list.querySelectorAll('[data-id]')].map(row=>Number(row.dataset.id))})});const data=await res.json();if(!res.ok)throw Error(data.message||'Unable to save order');msg.textContent=data.message;msg.className='alert alert-success'}catch(err){msg.textContent=err.message;msg.className='alert alert-danger'}}})();
</script>@endpush @endif
