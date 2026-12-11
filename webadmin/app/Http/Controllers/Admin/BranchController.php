<?php
namespace App\Http\Controllers\Admin;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BranchController extends ScopedCrudController
{
    protected string $module = 'branches';
    protected string $modelClass = Branch::class;
    protected array $fields = ['name'=>'text','address'=>'textarea','hours'=>'text','phone'=>'text','email'=>'email','map_url'=>'url','is_active'=>'checkbox'];
    protected function rules(Request $request, ?string $clientId, bool $update=false): array
    {
        return ['name'=>[$update?'sometimes':'required','string','max:190'],'address'=>[$update?'sometimes':'required','string','max:5000'],'hours'=>'nullable|string|max:190','phone'=>'nullable|string|max:30','email'=>'nullable|email|max:190','map_url'=>'nullable|url|max:2048','is_active'=>'sometimes|boolean'];
    }
}
