<?php
namespace App\Http\Controllers\Admin;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends ScopedCrudController
{
    protected string $module = 'users';
    protected string $modelClass = User::class;
    protected array $fields = ['name'=>'text','email'=>'email','password'=>'password','user_type'=>'user_type','permissions'=>'permissions','is_active'=>'checkbox'];
    protected function query(Request $request)
    {
        $query=parent::query($request);
        if($request->user()->user_type!=='superadmin')$query->where('user_type','admin');
        return $query;
    }
    protected function viewData(Request $request, ?\Illuminate\Database\Eloquent\Model $record=null): array
    {
        $data=parent::viewData($request,$record);
        if(!$record && $request->user()->user_type==='superadmin' && $request->query('app_client_id'))$data['clientId']=$request->query('app_client_id');
        $data['permissions']=Permission::with('module.parent')->orderBy('module_id')->orderBy('name')->get();
        $data['selectedPermissionIds']=$record instanceof User?$record->permissions()->wherePivot('app_client_id',$data['clientId'])->pluck('permissions.id')->all():[];
        return $data;
    }
    protected function rules(Request $request, ?string $clientId, bool $update=false): array
    {
        $permissionQuery = Permission::query();
        if ($request->user()->user_type !== 'superadmin') {
            $permissionQuery->whereIn('id', $request->user()->permissions()->wherePivot('app_client_id', $clientId)->select('permissions.id'));
        }
        $permissions=$clientId?$permissionQuery->pluck('id')->all():[];
        return ['name'=>[$update?'sometimes':'required','string','max:190'],'email'=>[$update?'sometimes':'required','email','max:190',Rule::unique('users','email')->ignore($request->route('record'))],'password'=>[$update?'nullable':'required','string','min:12'],'user_type'=>['nullable',Rule::in($request->user()->user_type==='superadmin'?['admin','superadmin']:['admin'])],'permissions'=>'nullable|array','permissions.*'=>['integer',Rule::in($permissions?:[0])],'is_active'=>'sometimes|boolean'];
    }
    protected function storeRecord(Request $request, array $data, ?\Illuminate\Database\Eloquent\Model $item, ?string $clientId): void
    {
        $permissionIds=$request->user()->user_type === 'superadmin' && $request->has('permissions_submitted')?($data['permissions']??[]):($item?->permissions()->wherePivot('app_client_id',$clientId)->pluck('permissions.id')->all()??[]);
        unset($data['permissions']);
        if(empty($data['password']))unset($data['password']);
        if($request->user()->user_type!=='superadmin')$data['user_type']='admin';
        if($item)$item->update($data);else $item=User::create($data);
        if($clientId)$item->permissions()->syncWithPivotValues($permissionIds,['app_client_id'=>$clientId]);
    }
}
