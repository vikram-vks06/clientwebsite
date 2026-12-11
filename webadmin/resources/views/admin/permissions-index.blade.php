@extends('layouts.admin')
@section('title','Company permissions')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <div class="small text-uppercase fw-bold text-primary mb-1">Company access control</div>
        <h1 class="h3 mb-1">Company permissions</h1>
        <p class="text-secondary mb-0">Choose which actions company roles may perform for each module.</p>
    </div>
    <button class="btn btn-primary" type="button" id="add-permission"><i class="fa-solid fa-plus me-2"></i>Add company permission</button>
</div>
<div id="permission-feedback" class="alert d-none" role="alert"></div>
<div class="card p-3 p-lg-4">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Company</th><th>Module</th><th>View</th><th>Create</th><th>Edit</th><th>Delete</th><th class="text-end">Actions</th></tr></thead>
            <tbody id="permissions-table">
                @forelse($records as $permission)
                    <tr><td>{{ $permission->client?->name ?? '—' }}</td><td>{{ $permission->module }}</td><td>—</td><td>—</td><td>—</td><td>—</td><td class="text-end">—</td></tr>
                @empty
                    <tr><td colspan="7" class="text-center text-secondary py-5">No company permissions have been set up.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="permission-modal" tabindex="-1" aria-labelledby="permission-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="permission-form">
            <div class="modal-header">
                <div><div class="small text-uppercase fw-bold text-primary mb-1">Company permission</div><h2 class="modal-title fs-5 fw-bold" id="permission-modal-title">Add permission</h2></div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="permission-form-errors" class="alert alert-danger d-none"></div>
                <div class="mb-3" id="company-select-wrap">
                    @if($clientId)
                        <label class="form-label fw-semibold">Company</label>
                        <div class="form-control bg-light" id="company-fixed-name">{{ $clients->firstWhere('app_client_id',$clientId)?->name ?? 'Selected company' }}</div>
                        <input type="hidden" name="app_client_id" value="{{ $clientId }}">
                    @else
                        <label class="form-label fw-semibold" for="permission-company">Company <span class="text-danger">*</span></label>
                        <select class="form-select" name="app_client_id" id="permission-company" required>
                            <option value="">Choose a company</option>
                            @foreach($clients as $client)
                                <option value="{{ $client->app_client_id }}">{{ $client->name }}</option>
                            @endforeach
                        </select>
                    @endif
                </div>
                <div class="mb-4">
                    <label class="form-label fw-semibold" for="permission-module">Module <span class="text-danger">*</span></label>
                    <select class="form-select" name="module" id="permission-module" required>
                        <option value="">Choose a module</option>
                        @foreach($modules->whereNull('parent_id') as $module)
                            @if($module->is_group)
                                @if($module->children->isNotEmpty())
                                    <optgroup label="{{ $module->name }}">
                                        @foreach($module->children as $child)
                                            @if(!$child->is_group)<option value="{{ $child->slug }}">{{ $child->name }}</option>@endif
                                        @endforeach
                                    </optgroup>
                                @endif
                            @else
                                <option value="{{ $module->slug }}">{{ $module->name }}</option>
                            @endif
                        @endforeach
                    </select>
                </div>
                <div class="border rounded-3 p-3">
                    <div class="fw-semibold mb-3">Company capabilities</div>
                    <div class="row g-3">
                        @foreach(['can_view'=>'View records','can_create'=>'Create records','can_update'=>'Edit records','can_delete'=>'Delete records'] as $field=>$label)
                            <div class="col-sm-6">
                                <input type="hidden" name="{{ $field }}" value="0">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" role="switch" name="{{ $field }}" value="1" id="{{ $field }}">
                                    <label class="form-check-label" for="{{ $field }}">{{ $label }}</label>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk me-2"></i>Save permission</button></div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(()=>{
  const base=@json(route('admin.permissions.index'));
  const table=document.getElementById('permissions-table');
  const form=document.getElementById('permission-form');
  const modal=bootstrap.Modal.getOrCreateInstance(document.getElementById('permission-modal'));
  const errors=document.getElementById('permission-form-errors');
  const feedback=document.getElementById('permission-feedback');
  const token=document.querySelector('meta[name="csrf-token"]').content;
  const selectedClient=@json($clientId);
  let editingId=null;
  const capability=(field)=>form.querySelector(`input[type="checkbox"][name="${field}"]`);
  const request=async(url,options={})=>{
    const response=await fetch(url,{...options,headers:{'Accept':'application/json','X-CSRF-TOKEN':token,...(options.headers||{})}});
    const payload=await response.json();
    if(!response.ok)throw payload;
    return payload;
  };
  const makeCell=(value)=>{const td=document.createElement('td');td.textContent=value??'';return td;};
  const badge=(allowed)=>{const td=document.createElement('td');const span=document.createElement('span');span.className=`badge ${allowed?'text-bg-success':'text-bg-light text-secondary'}`;span.textContent=allowed?'Allowed':'Off';td.append(span);return td;};
  const feedbackMessage=(message,type='success')=>{
    feedback.textContent=message;feedback.className=`alert alert-${type}`;window.scrollTo({top:0,behavior:'smooth'});
    setTimeout(()=>feedback.classList.add('d-none'),4500);
  };
  const displayErrors=(error)=>{
    errors.replaceChildren();
    (error.errors?Object.values(error.errors).flat():[error.message||'Unable to save this permission.']).forEach(message=>{
      const line=document.createElement('div');line.textContent=message;errors.append(line);
    });
    errors.classList.remove('d-none');
  };
  const render=async()=>{
    const result=await request(base,{method:'GET'});
    const rows=result.data.data||result.data;
    table.replaceChildren();
    rows.forEach(permission=>{
      const tr=document.createElement('tr');
      tr.append(makeCell(permission.company||'—'));
      const module=makeCell(permission.module_name||permission.module);module.className='fw-semibold';tr.append(module);
      ['can_view','can_create','can_update','can_delete'].forEach(field=>tr.append(badge(permission[field])));
      const actions=makeCell('');actions.className='text-end text-nowrap';
      const editButton=document.createElement('button');editButton.type='button';editButton.className='btn btn-sm btn-outline-secondary me-1';editButton.setAttribute('aria-label','Edit company permission');editButton.innerHTML='<i class="fa-solid fa-pen"></i>';editButton.addEventListener('click',()=>edit(permission.id));actions.append(editButton);
      const deleteButton=document.createElement('button');deleteButton.type='button';deleteButton.className='btn btn-sm btn-outline-danger';deleteButton.setAttribute('aria-label','Delete company permission');deleteButton.innerHTML='<i class="fa-solid fa-trash"></i>';deleteButton.addEventListener('click',()=>remove(permission.id,permission.module_name||permission.module));actions.append(deleteButton);
      tr.append(actions);table.append(tr);
    });
    if(!rows.length){const tr=document.createElement('tr');const td=makeCell('No company permissions have been set up.');td.colSpan=7;td.className='text-center text-secondary py-5';tr.append(td);table.append(tr);}
  };
  const reset=()=>{
    editingId=null;form.reset();errors.classList.add('d-none');errors.replaceChildren();
    document.getElementById('permission-modal-title').textContent='Add permission';
    const company=form.elements.app_client_id;
    if(company&&selectedClient)company.value=selectedClient;
  };
  const edit=async(id)=>{
    reset();
    try{
      const result=await request(`${base}/${id}/edit`,{method:'GET'});
      const permission=result.data;editingId=permission.id;
      document.getElementById('permission-modal-title').textContent='Edit permission';
      if(form.elements.app_client_id)form.elements.app_client_id.value=permission.app_client_id;
      form.elements.module.value=permission.module;
      ['can_view','can_create','can_update','can_delete'].forEach(field=>{capability(field).checked=Boolean(permission[field]);});
      modal.show();
    }catch(error){feedbackMessage(error.message||'Could not load this permission.','danger');}
  };
  const remove=async(id,moduleName)=>{
    if(!confirm(`Remove company permissions for "${moduleName}"? Roles assigned to this permission will lose that access.`))return;
    try{const result=await request(`${base}/${id}`,{method:'DELETE'});await render();feedbackMessage(result.message);}
    catch(error){feedbackMessage(error.message||'Could not delete this permission.','danger');}
  };
  document.getElementById('add-permission').addEventListener('click',()=>{reset();modal.show();});
  form.addEventListener('submit',async event=>{
    event.preventDefault();errors.classList.add('d-none');
    const payload=Object.fromEntries(new FormData(form));
    ['can_view','can_create','can_update','can_delete'].forEach(field=>{payload[field]=capability(field).checked?'1':'0';});
    try{
      const result=await request(editingId?`${base}/${editingId}`:base,{method:editingId?'PUT':'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(payload)});
      modal.hide();await render();feedbackMessage(result.message);
    }catch(error){displayErrors(error);}
  });
  document.getElementById('permission-modal').addEventListener('hidden.bs.modal',reset);
  render().catch(error=>feedbackMessage(error.message||'Could not load company permissions.','danger'));
})();
</script>
@endpush
