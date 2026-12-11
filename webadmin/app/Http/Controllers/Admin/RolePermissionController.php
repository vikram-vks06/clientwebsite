<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;use App\Models\{Module,Permission,Role};use Illuminate\Http\Request;
class RolePermissionController extends Controller
{
    private function selectedClient(Request $request): ?string
    {
        return $request->user()->user_type==='superadmin' ? $request->session()->get('app_client_id') : $request->user()->app_client_id;
    }
    private function role(Request $request,int $record): Role
    {
        $query=Role::query();
        if($clientId=$this->selectedClient($request))$query->where('app_client_id',$clientId);
        return $query->findOrFail($record);
    }
    public function edit(Request $request,int $record)
    {
        $role=$this->role($request,$record);$id=$role->app_client_id;
        $permissions=Permission::where('app_client_id',$id)->orderBy('module')->get();
        $grants=$role->permissions()->wherePivot('app_client_id',$id)->where('permissions.app_client_id',$id)->get()->keyBy('id');
        $modules=Module::with('parent')->get()->keyBy('slug');
        return view('admin.role-permissions-new',compact('role','permissions','grants','modules'));
    }
    public function update(Request $request,int $record)
    {
        $role=$this->role($request,$record);$id=$role->app_client_id;
        $allowed=Permission::where('app_client_id',$id)->pluck('id')->all();
        $data=$request->validate(['permissions'=>'array','permissions.*'=>'integer|in:'.implode(',',$allowed?:[0])]);
        $role->permissions()->syncWithPivotValues($data['permissions']??[],['app_client_id'=>$id]);
        return back()->with('success','Role module access updated.');
    }
}


