<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Module;
use App\Models\Permission;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ClientPermissionController extends Controller
{
    private function modules()
    {
        return Module::with('parent')->orderBy('sort_order')->orderBy('name')->get()->map(function ($module) {
            $parts = [];
            for ($cursor = $module; $cursor; $cursor = $cursor->parent) array_unshift($parts, $cursor->name);
            return ['id' => $module->id, 'slug' => $module->slug, 'path' => implode(' / ', $parts)];
        });
    }

    public function index(Request $request)
    {
        if (!$request->expectsJson()) return view('admin.permission-master');
        $records = Permission::with('module.parent')->orderBy('module_id')->orderBy('name')->get()->map(function ($permission) {
            $parts = [];
            for ($module = $permission->module; $module; $module = $module->parent) array_unshift($parts, $module->name);
            return ['id' => $permission->id, 'module_id' => $permission->module_id, 'module_name' => implode(' / ', $parts), 'name' => $permission->name, 'permission' => $permission->permission];
        });
        return response()->json(['data' => $records, 'modules' => $this->modules()]);
    }

    public function create() { return response()->json(['modules' => $this->modules()]); }
    public function store(Request $request) { return response()->json(['message' => 'Permission created.', 'data' => Permission::create($this->validated($request))], 201); }
    public function edit(int $record) { return response()->json(['data' => Permission::findOrFail($record), 'modules' => $this->modules()]); }
    public function update(Request $request, int $record) { $permission = Permission::findOrFail($record); $permission->update($this->validated($request, $permission)); return response()->json(['message' => 'Permission updated.', 'data' => $permission->fresh()]); }
    public function destroy(int $record) { Permission::findOrFail($record)->delete(); return response()->json(['message' => 'Permission deleted.']); }

    private function validated(Request $request, ?Permission $record = null): array
    {
        $data = $request->validate([
            'module_id' => ['required', 'integer', Rule::exists('modules', 'id')],
            'name' => ['required', 'string', 'max:120'],
            'permission' => ['nullable', 'string', 'max:190', 'regex:/^[a-zA-Z0-9_.-]+$/'],
        ]);
        $module = Module::findOrFail($data['module_id']);
        $key = trim((string) ($data['permission'] ?? ''));
        if ($key === '') $key = $module->slug.'.'.Str::slug($data['name'], '.');
        validator(['permission' => $key], ['permission' => ['required', 'string', 'max:190', 'regex:/^[a-zA-Z0-9_.-]+$/', Rule::unique('permissions', 'permission')->ignore($record?->id)]])->validate();
        return ['module_id' => $module->id, 'name' => $data['name'], 'permission' => $key];
    }
}
