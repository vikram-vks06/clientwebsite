<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Module;
use App\Models\Permission;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PermissionController extends Controller
{
    private function selectedClient(Request $request): ?string { return $request->session()->get('app_client_id'); }
    private function data(Request $request,?Permission $permission=null): array
    {
        return [
            'record'=>$permission,
            'modules'=>Module::with('children')->orderBy('sort_order')->orderBy('name')->get(),
            'clients'=>Client::where('is_active',true)->orderBy('name')->get(['app_client_id','name']),
            'clientId'=>$permission?->app_client_id??$this->selectedClient($request),
        ];
    }
    public function index(Request $request)
    {
        $query=Permission::query()->with('client')->orderBy('module');
        if($id=$this->selectedClient($request))$query->where('app_client_id',$id);
        $records=$query->paginate(30);
        if($request->expectsJson()){
            $modules=Module::get(['name','slug'])->keyBy('slug');
            $records->getCollection()->transform(function(Permission $permission) use($modules){
                return [
                    'id'=>$permission->id,
                    'app_client_id'=>$permission->app_client_id,
                    'company'=>$permission->client?->name,
                    'module'=>$permission->module,
                    'module_name'=>$modules->get($permission->module)?->name ?? ucfirst($permission->module),
                    'can_view'=>$permission->can_view,
                    'can_create'=>$permission->can_create,
                    'can_update'=>$permission->can_update,
                    'can_delete'=>$permission->can_delete,
                ];
            });
            return response()->json(['data'=>$records]);
        }
        return view('admin.permissions-index',$this->data($request)+['records'=>$records]);
    }
    public function create(Request $request) { return view('admin.permissions-form',$this->data($request)); }
    public function store(Request $request)
    {
        $data=$this->validateData($request);
        $permission=Permission::create($data);
        if($request->expectsJson()){
            return response()->json(['message'=>'Company module permissions created.','data'=>$permission],201);
        }
        return redirect()->route('admin.permissions.index')->with('success','Company module permissions created.');
    }
    public function edit(Request $request,int $record)
    {
        $query=Permission::query(); if($id=$this->selectedClient($request))$query->where('app_client_id',$id);
        $permission=$query->findOrFail($record);
        if($request->expectsJson()){
            return response()->json(['data'=>$permission]);
        }
        return view('admin.permissions-form',$this->data($request,$permission));
    }
    public function update(Request $request,int $record)
    {
        $query=Permission::query(); if($id=$this->selectedClient($request))$query->where('app_client_id',$id);
        $permission=$query->findOrFail($record); $permission->update($this->validateData($request,$permission));
        if($request->expectsJson()){
            return response()->json(['message'=>'Company module permissions updated.','data'=>$permission->fresh()]);
        }
        return redirect()->route('admin.permissions.index')->with('success','Company module permissions updated.');
    }
    public function destroy(Request $request,int $record)
    {
        $query=Permission::query(); if($id=$this->selectedClient($request))$query->where('app_client_id',$id);
        $query->findOrFail($record)->delete();
        if($request->expectsJson()){
            return response()->json(['message'=>'Company module permission removed.']);
        }
        return back()->with('success','Company module permission removed.');
    }
    private function validateData(Request $request,?Permission $record=null): array
    {
        $clientId=$record?->app_client_id??$this->selectedClient($request)??$request->input('app_client_id');
        $data=$request->validate([
            'app_client_id'=>[$record?'nullable':'required','uuid',Rule::exists('app_clients','app_client_id')->where('is_active',true)],
            'module'=>['required','string',Rule::exists('modules','slug')->where('is_group',false),Rule::unique('permissions','module')->where(fn($q)=>$q->where('app_client_id',$clientId))->ignore($record?->id)],
            'can_view'=>'sometimes|boolean','can_create'=>'sometimes|boolean','can_update'=>'sometimes|boolean','can_delete'=>'sometimes|boolean',
        ]);
        $data['app_client_id']=$clientId;
        foreach(['can_view','can_create','can_update','can_delete'] as $field)$data[$field]=$request->boolean($field);
        return $data;
    }
}
