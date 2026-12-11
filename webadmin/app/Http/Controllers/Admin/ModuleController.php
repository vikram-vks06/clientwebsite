<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Module;
use App\Models\Permission;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ModuleController extends Controller
{
    public function index(Request $request)
    {
        $modules = Module::with('children.children')
            ->whereNull('parent_id')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        if ($request->expectsJson()) {
            return response()->json(['data' => $modules]);
        }

        return view('admin.module-management');
    }

    public function create()
    {
        return response()->json(['parents' => $this->parentOptions()]);
    }

    public function store(Request $request)
    {
        $data = $this->validatedData($request);
        $module = Module::create($data);
        $this->seedPermissions($module);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Module created.', 'data' => $module], 201);
        }

        return redirect()->route('admin.modules.index')->with('success', 'Module created.');
    }

    public function edit(Request $request, int $record)
    {
        $module = Module::findOrFail($record);

        if ($request->expectsJson()) {
            return response()->json(['data' => $module, 'parents' => $this->parentOptions($module)]);
        }

        return redirect()->route('admin.modules.index');
    }

    public function update(Request $request, int $record)
    {
        $module = Module::findOrFail($record);
        $data = $this->validatedData($request, $module);
        $module->update($data);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Module updated.', 'data' => $module->fresh()]);
        }

        return redirect()->route('admin.modules.index')->with('success', 'Module updated.');
    }

    public function destroy(Request $request, int $record)
    {
        $module = Module::findOrFail($record);

        if ($module->children()->exists()) {
            return response()->json(['message' => 'Move or delete its submodules before deleting this module.'], 409);
        }

        $module->delete();

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Module deleted.']);
        }

        return redirect()->route('admin.modules.index')->with('success', 'Module deleted.');
    }

    private function parentOptions(?Module $current = null)
    {
        $excluded = $current ? array_merge([$current->id], $this->descendantIds($current)) : [];
        $modules = Module::with('parent')->when($excluded, fn ($query) => $query->whereNotIn('id', $excluded))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'parent_id']);
        return $modules->map(function ($item) {
            $depth=0; $parent=$item->parent;
            while($parent){$depth++;$parent=$parent->parent;}
            return ['id'=>$item->id,'name'=>$item->name,'parent_id'=>$item->parent_id,'depth'=>$depth];
        });
    }

    private function validatedData(Request $request, ?Module $module = null): array
    {
        $slug = Str::slug((string) ($request->input('slug') ?: $request->input('name')));
        $request->merge(['slug' => $slug]);
        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:120', Rule::unique('modules', 'slug')->ignore($module?->id)],
            'parent_id' => ['nullable', 'integer', Rule::exists('modules', 'id')],
            'route_name' => ['nullable','string','max:190'],
            'icon' => ['nullable','string','max:80'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ];
        $data = $request->validate($rules);

        if ($module && (int) ($data['parent_id'] ?? 0) === $module->id) {
            abort(422, 'A module cannot be its own parent.');
        }

        if ($module && $slug !== $module->slug && Permission::where('module_id', $module->id)->exists()) {
            abort(422, 'The module key cannot change while company permissions use it.');
        }

        $data['slug'] = $slug;
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['parent_id'] = $data['parent_id'] ?? null;
        if ($module && (int)$data['parent_id'] === $module->id) abort(422, 'A module cannot be its own parent.');
        if ($module && in_array((int)$data['parent_id'], $this->descendantIds($module), true)) abort(422, 'A module cannot be moved under its own submodule.');
        $parent = $data['parent_id'] ? Module::find($data['parent_id']) : null;
        if ($parent && $this->depth($parent) >= 2) abort(422, 'Modules support up to three levels.');
        if ($module && $this->subtreeDepth($module) + ($parent ? $this->depth($parent) + 1 : 1) > 3) abort(422, 'This move would make the module tree deeper than three levels.');

        return $data;
    }

    private function seedPermissions(Module $module): void
    {
        foreach (['view'=>'View records','create'=>'Create records','update'=>'Update records','delete'=>'Delete records'] as $action=>$name) {
            Permission::firstOrCreate(['permission'=>$module->slug.'.'.$action],['module_id'=>$module->id,'name'=>$name]);
        }
    }

    private function descendantIds(Module $module): array
    {
        $ids=[]; foreach($module->children as $child){$ids[]=$child->id;$ids=array_merge($ids,$this->descendantIds($child));} return $ids;
    }

    private function depth(Module $module): int
    {
        $depth=0; while($module->parent_id){$depth++;$module=Module::find($module->parent_id);if(!$module||$depth>3)break;} return $depth;
    }

    private function subtreeDepth(Module $module): int
    {
        $children=$module->children; if($children->isEmpty())return 0; return 1+$children->map(fn($child)=>$this->subtreeDepth($child))->max();
    }
}
