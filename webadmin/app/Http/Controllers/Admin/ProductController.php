<?php
namespace App\Http\Controllers\Admin;

use App\Models\{Category,Product};
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductController extends ScopedCrudController
{
    use ImageUploads;
    protected string $module = 'products';
    protected string $modelClass = Product::class;
    protected array $fields = ['name'=>'text','slug'=>'text','category_id'=>'category','price'=>'number','unit'=>'text','description'=>'textarea','is_published'=>'checkbox','is_active'=>'checkbox','is_featured'=>'checkbox'];

    protected function viewData(Request $request, ?\Illuminate\Database\Eloquent\Model $record=null): array
    {
        return parent::viewData($request,$record)+['categories'=>Category::query()->when($record?->app_client_id,fn($q,$id)=>$q->where('app_client_id',$id),fn($q)=>$q->where('app_client_id',$this->clientId($request)))->orderBy('name')->get(['id','name'])];
    }

    public function index(Request $request)
    {
        $records=$this->query($request)->with('category:id,name')->latest()->paginate(25);
        return view('admin.products-index',$this->viewData($request)+compact('records'));
    }

    protected function rules(Request $request, ?string $clientId, bool $update=false): array
    {
        if (!$request->filled('slug') && $request->filled('name')) $request->merge(['slug'=>Str::slug($request->input('name'))]);
        return array_merge(['name'=>$update?['sometimes','required','string','max:190']:['required','string','max:190'],'slug'=>['required','string','max:190',Rule::unique('products','slug')->where(fn($q)=>$q->where('app_client_id',$clientId))->ignore($request->route('record'))],'category_id'=>['nullable','integer',Rule::exists('categories','id')->where(fn($q)=>$q->where('app_client_id',$clientId))],'description'=>'nullable|string','price'=>'nullable|numeric|min:0','unit'=>'nullable|string|max:40','is_active'=>'sometimes|boolean','is_published'=>'sometimes|boolean','is_featured'=>'sometimes|boolean'],$this->imageInputRules(false,$update));
    }

    protected function storeRecord(Request $request, array $data, ?\Illuminate\Database\Eloquent\Model $item, ?string $clientId): void
    {
        $data=$this->storeImageInput($request,$data,$item);
        if (empty($data['slug'])) $data['slug']=Str::slug($data['name'] ?? $item?->name ?? 'product');
        foreach(['is_active','is_published','is_featured'] as $flag) $data[$flag]=$request->boolean($flag);
        parent::storeRecord($request,$data,$item,$clientId);
    }
}
