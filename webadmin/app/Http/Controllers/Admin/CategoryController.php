<?php
namespace App\Http\Controllers\Admin;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryController extends ScopedCrudController
{
    use ImageUploads;
    protected string $module = 'categories';
    protected string $modelClass = Category::class;
    protected array $fields = ['name'=>'text','slug'=>'text','description'=>'textarea','is_published'=>'checkbox','is_active'=>'checkbox'];

    public function index(Request $request)
    {
        $records=$this->query($request)->withCount('products')->latest()->paginate(25);
        return view('admin.categories-index',$this->viewData($request)+compact('records'));
    }

    protected function rules(Request $request, ?string $clientId, bool $update=false): array
    {
        if (!$request->filled('slug') && $request->filled('name')) $request->merge(['slug'=>Str::slug($request->input('name'))]);
        return array_merge(['name'=>$update?['sometimes','required','string','max:190']:['required','string','max:190'],'slug'=>['required','string','max:190',Rule::unique('categories','slug')->where(fn($q)=>$q->where('app_client_id',$clientId))->ignore($request->route('record'))],'description'=>'nullable|string','is_active'=>'sometimes|boolean','is_published'=>'sometimes|boolean'],$this->imageInputRules(false,$update));
    }

    protected function storeRecord(Request $request, array $data, ?\Illuminate\Database\Eloquent\Model $item, ?string $clientId): void
    {
        $data=$this->storeImageInput($request,$data,$item);
        if (empty($data['slug'])) $data['slug']=Str::slug($data['name'] ?? $item?->name ?? 'category');
        foreach(['is_active','is_published'] as $flag) $data[$flag]=$request->boolean($flag);
        parent::storeRecord($request,$data,$item,$clientId);
    }
}
