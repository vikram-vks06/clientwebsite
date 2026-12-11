<?php
namespace App\Http\Controllers\Admin;

use App\Models\Gallery;
use Illuminate\Http\Request;

class GalleryController extends ScopedCrudController
{
    use ImageUploads;
    protected string $module='galleries';
    protected string $modelClass=Gallery::class;
    protected array $fields=['title'=>'text','alt_text'=>'text','sort_order'=>'number','is_active'=>'checkbox'];

    protected function rules(Request $request,?string $clientId,bool $update=false): array
    {
        return array_merge([
            'title'=>$update?['sometimes','required','string','max:190']:['required','string','max:190'],
            'alt_text'=>'nullable|string|max:190',
            'sort_order'=>'nullable|integer|min:0|max:65535',
            'is_active'=>'sometimes|boolean',
        ],$this->imageInputRules(true,$update));
    }

    protected function storeRecord(Request $request,array $data,?\Illuminate\Database\Eloquent\Model $item,?string $clientId): void
    {
        $data=$this->storeImageInput($request,$data,$item);
        $data['is_active']=$request->boolean('is_active');
        parent::storeRecord($request,$data,$item,$clientId);
    }

    public function index(Request $request)
    {
        $records=$this->query($request)->with('client')->orderBy('sort_order')->latest('updated_at')->paginate(24);
        return view('admin.galleries-index',$this->viewData($request)+compact('records'));
    }
}
