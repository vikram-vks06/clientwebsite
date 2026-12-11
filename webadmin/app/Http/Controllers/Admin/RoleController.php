<?php
namespace App\Http\Controllers\Admin;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RoleController extends ScopedCrudController
{
    protected string $module = 'roles';
    protected string $modelClass = Role::class;
    protected array $fields = ['name'=>'text','slug'=>'text'];
    protected function rules(Request $request, ?string $clientId, bool $update=false): array
    {
        return ['name'=>[$update?'sometimes':'required','string','max:190'],'slug'=>['nullable','string','max:190',Rule::unique('roles','slug')->where(fn($q)=>$q->where('app_client_id',$clientId))->ignore($request->route('record'))]];
    }
    protected function storeRecord(Request $request, array $data, ?\Illuminate\Database\Eloquent\Model $item, ?string $clientId): void
    {
        $data['slug'] = Str::slug($data['slug'] ?? $data['name'] ?? $item?->name);
        parent::storeRecord($request, $data, $item, $clientId);
    }
}
