@extends('layouts.admin')
@section('title','Module management')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <div class="small text-uppercase fw-bold text-primary mb-1">Access control setup</div>
<h1 class="h3 mb-1">Modules &amp; submodules</h1>
        <p class="text-secondary mb-0">Manage company permission modules and their submodules.</p>
    </div>
    <button class="btn btn-primary" type="button" id="add-module"><i class="fa-solid fa-plus me-2"></i>Add module</button>
</div>
<div id="module-feedback" class="alert d-none" role="alert"></div>
<div class="card p-3 p-lg-4">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Module</th><th>Module key</th><th>Type</th><th>Order</th><th class="text-end">Actions</th></tr></thead>
            <tbody id="modules-table">
                @forelse($modules as $module)
                    <tr><td class="fw-semibold">{{ $module->name }}</td><td><code>{{ $module->slug }}</code></td><td>{{ $module->is_group?'Group':'Module' }}</td><td>{{ $module->sort_order }}</td><td class="text-end">—</td></tr>
                    @foreach($module->children as $child)
                        <tr><td><span class="text-secondary me-2">↳</span>{{ $child->name }}</td><td><code>{{ $child->slug }}</code></td><td>Submodule</td><td>{{ $child->sort_order }}</td><td class="text-end">—</td></tr>
                    @endforeach
                @empty
                    <tr><td colspan="5" class="text-center text-secondary py-5">No modules have been added.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="module-modal" tabindex="-1" aria-labelledby="module-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="module-form">
            <div class="modal-header">
                <div><div class="small text-uppercase fw-bold text-primary mb-1">Module setup</div><h2 class="modal-title fs-5 fw-bold" id="module-modal-title">Add module</h2></div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="module-form-errors" class="alert alert-danger d-none"></div>
                <div class="mb-3"><label class="form-label fw-semibold" for="module-name">Name</label><input class="form-control" id="module-name" name="name" maxlength="120" required></div>
                <div class="mb-3"><label class="form-label fw-semibold" for="module-slug">Module key</label><input class="form-control" id="module-slug" name="slug" maxlength="120" placeholder="Auto-generated from name"><div class="form-text">Used to connect this permission module with the application.</div></div>
                <div class="mb-3"><label class="form-label fw-semibold" for="module-parent">Parent group</label><select class="form-select" id="module-parent" name="parent_id"><option value="">Top-level group</option></select></div>
                <div class="row align-items-center g-3">
                    <div class="col-7"><label class="form-label fw-semibold mb-0" for="module-order">Display order</label></div>
                    <div class="col-5"><input class="form-control" type="number" min="0" max="65535" id="module-order" name="sort_order" value="0"></div>
                    <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" id="module-is-group" name="is_group" value="1"><label class="form-check-label fw-semibold" for="module-is-group">This is a parent group</label><div class="form-text">Groups organize modules and do not have company permission actions.</div></div></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk me-2"></i>Save module</button></div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(()=>{
  const base=@json(route('admin.modules.index'));
  const table=document.getElementById('modules-table');
  const form=document.getElementById('module-form');
  const modal=bootstrap.Modal.getOrCreateInstance(document.getElementById('module-modal'));
  const errors=document.getElementById('module-form-errors');
  const feedback=document.getElementById('module-feedback');
  const parentSelect=document.getElementById('module-parent');
  const token=document.querySelector('meta[name="csrf-token"]').content;
  let editingId=null;
  const request=async(url,options={})=>{
    const response=await fetch(url,{...options,headers:{'Accept':'application/json','X-CSRF-TOKEN':token,...(options.headers||{})}});
    const payload=await response.json();
    if(!response.ok)throw payload;
    return payload;
  };
  const cell=(value,tag='td')=>{const node=document.createElement(tag);node.textContent=value??'';return node;};
  const actionButton=(label,icon,className,handler)=>{
    const button=document.createElement('button');button.type='button';button.className=`btn btn-sm ${className} me-1`;button.setAttribute('aria-label',label);
    const glyph=document.createElement('i');glyph.className=`fa-solid ${icon}`;button.append(glyph);button.addEventListener('click',handler);return button;
  };
  const setError=(error)=>{
    errors.replaceChildren();
    const messages=error.errors?Object.values(error.errors).flat():[error.message||'Unable to save this module.'];
    messages.forEach(message=>{const line=document.createElement('div');line.textContent=message;errors.append(line);});
    errors.classList.remove('d-none');
  };
  const showFeedback=(message,type='success')=>{
    feedback.textContent=message;feedback.className=`alert alert-${type}`;window.scrollTo({top:0,behavior:'smooth'});
    setTimeout(()=>feedback.classList.add('d-none'),4500);
  };
  const render=async()=>{
    const result=await request(base,{method:'GET'});
    table.replaceChildren();
    result.data.forEach(group=>{
      table.append(row(group,group.is_group?'Group':'Module'));
      (group.children||[]).forEach(module=>table.append(row(module,'Submodule',group.name)));
    });
    if(!result.data.length){const empty=document.createElement('tr');const message=cell('No modules have been added.');message.colSpan=5;message.className='text-center text-secondary py-5';empty.append(message);table.append(empty);}
    parentSelect.replaceChildren(new Option('Top-level group',''));
    result.data.filter(module=>module.is_group).forEach(group=>parentSelect.add(new Option(group.name,group.id)));
  };
  const row=(module,type,parentName='')=>{
    const tr=document.createElement('tr');
    const name=cell(module.name);name.className=type==='Submodule'?'ps-4':'fw-semibold';
    if(parentName){const prefix=document.createElement('span');prefix.className='text-secondary me-2';prefix.textContent='↳';name.prepend(prefix);}
    tr.append(name,cell(module.slug));
    const badge=cell(type);badge.innerHTML='';const span=document.createElement('span');span.className=`badge ${type==='Group'?'text-bg-light text-secondary':'text-bg-primary-subtle text-primary'}`;span.textContent=type;badge.append(span);tr.append(badge,cell(module.sort_order));
    const actions=cell('');actions.className='text-end text-nowrap';
    actions.append(actionButton('Edit module','fa-pen','btn-outline-secondary',()=>edit(module.id)));
    actions.append(actionButton('Delete module','fa-trash','btn-outline-danger',()=>remove(module.id,module.name)));
    tr.append(actions);return tr;
  };
  const reset=()=>{
    editingId=null;form.reset();document.getElementById('module-order').value='0';
    document.getElementById('module-modal-title').textContent='Add module';
    document.getElementById('module-slug').readOnly=false;
    errors.classList.add('d-none');errors.replaceChildren();
  };
  const edit=async(id)=>{
    reset();
    try{
      const result=await request(`${base}/${id}/edit`,{method:'GET'});
      const module=result.data;editingId=module.id;
      document.getElementById('module-modal-title').textContent='Edit module';
      document.getElementById('module-name').value=module.name;
      document.getElementById('module-slug').value=module.slug;
      document.getElementById('module-parent').value=module.parent_id||'';
      document.getElementById('module-order').value=module.sort_order;
      document.getElementById('module-is-group').checked=module.is_group;
      if(module.is_group&&module.children?.length)document.getElementById('module-is-group').disabled=true;
      modal.show();
    }catch(error){showFeedback(error.message||'Could not load this module.','danger');}
  };
  const remove=async(id,name)=>{
    if(!confirm(`Delete "${name}"?`))return;
    try{const result=await request(`${base}/${id}`,{method:'DELETE'});await render();showFeedback(result.message);}
    catch(error){showFeedback(error.message||'Unable to delete this module.','danger');}
  };
  document.getElementById('add-module').addEventListener('click',()=>{reset();document.getElementById('module-is-group').disabled=false;modal.show();});
  document.getElementById('module-is-group').addEventListener('change',event=>{parentSelect.disabled=event.target.checked;if(event.target.checked)parentSelect.value='';});
  form.addEventListener('submit',async event=>{
    event.preventDefault();errors.classList.add('d-none');
    const payload=Object.fromEntries(new FormData(form));payload.is_group=document.getElementById('module-is-group').checked?'1':'0';
    try{
      const result=await request(editingId?`${base}/${editingId}`:base,{method:editingId?'PUT':'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(payload)});
      modal.hide();await render();showFeedback(result.message);
    }catch(error){setError(error);}
  });
  document.getElementById('module-modal').addEventListener('hidden.bs.modal',()=>{reset();document.getElementById('module-is-group').disabled=false;parentSelect.disabled=false;});
  render().catch(error=>showFeedback(error.message||'Could not load modules.','danger'));
})();
</script>
@endpush
