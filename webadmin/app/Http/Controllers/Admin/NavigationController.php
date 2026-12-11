<?php
namespace App\Http\Controllers\Admin;

use App\Models\{Client,NavigationItem};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class NavigationController extends ScopedCrudController
{
    protected string $module='navigation';
    protected string $modelClass=NavigationItem::class;
    protected array $fields=['label'=>'text','url'=>'text','parent_id'=>'parent','sort_order'=>'number','is_active'=>'checkbox'];
    protected function clientId(Request $request): ?string { return $request->user()->user_type==='superadmin'?$request->session()->get('app_client_id'):$request->user()->app_client_id; }
    protected function viewData(Request $request,?\Illuminate\Database\Eloquent\Model $record=null): array
    {
        $data=parent::viewData($request,$record);$clientId=$record?->app_client_id??$this->clientId($request);
        $items=$clientId?NavigationItem::forClient($clientId)->with('parent')->orderBy('sort_order')->get():collect();
        return $data+['parents'=>$items->filter(fn($item)=>$item->id!==$record?->id && $this->depth($item,$items)<2)];
    }
    protected function rules(Request $request,?string $clientId,bool $update=false): array
    {
        $rules=['label'=>$update?['sometimes','required','string','max:120']:['required','string','max:120'],'url'=>$update?['sometimes','required','string','max:500']:['required','string','max:500'],'parent_id'=>['nullable','integer',Rule::exists('navigation_items','id')->where(fn($q)=>$q->where('app_client_id',$clientId))],'sort_order'=>'nullable|integer|min:0|max:65535','is_active'=>'sometimes|boolean'];
        $data=$request->validate($rules);
        $parentId=$data['parent_id']??null;
        if($parentId){$items=NavigationItem::forClient($clientId)->with('parent')->get();$parent=$items->firstWhere('id',(int)$parentId);abort_unless($parent&&$this->depth($parent,$items)<2,422,'Navigation supports up to three levels.');$currentId=(int)$request->route('record');$cursor=$parent;$seen=[];while($cursor&&!in_array($cursor->id,$seen,true)){abort_if($currentId&&$cursor->id===$currentId,422,'A menu item cannot be nested beneath its own child.');$seen[]=$cursor->id;$cursor=$items->firstWhere('id',$cursor->parent_id);}}
        return $rules;
    }
    private function depth(NavigationItem $item,$items): int { $depth=0;$seen=[];while($item->parent_id&&!in_array($item->id,$seen,true)){$seen[]=$item->id;$depth++;$item=$items->firstWhere('id',$item->parent_id);if(!$item)break;}return $depth; }
    public function index(Request $request){$records=$this->query($request)->with('parent')->orderBy('sort_order')->paginate(50);return view('admin.navigation-index',$this->viewData($request)+compact('records'));}
}
