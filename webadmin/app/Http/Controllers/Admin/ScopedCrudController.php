<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

abstract class ScopedCrudController extends Controller
{
    protected string $module;
    protected string $modelClass;
    protected array $fields = [];

    protected function clientId(Request $request): ?string
    {
        return $request->user()->user_type === 'superadmin'
            ? $request->session()->get('app_client_id')
            : $request->user()->app_client_id;
    }

    protected function query(Request $request)
    {
        $class=$this->modelClass;
        $query = $class::query();
        if (in_array('app_client_id', (new $class)->getFillable(), true)) {
            $id = $this->clientId($request);
            if ($id) $query->where('app_client_id', $id);
            elseif ($request->user()->user_type !== 'superadmin') $query->whereRaw('1 = 0');
        }
        return $query;
    }

    protected function viewData(Request $request, ?Model $record = null): array
    {
        $clientId = $record?->app_client_id ?? $this->clientId($request);
        return [
            'module' => $this->module,
            'fields' => $this->fields,
            'record' => $record,
            'clients' => $request->user()->user_type === 'superadmin' ? Client::where('is_active', true)->orderBy('name')->get(['app_client_id', 'name']) : collect(),
            'clientId' => $clientId,
        ];
    }

    public function index(Request $request)
    {
        $records = $this->query($request)->latest()->paginate(25);
        return view("admin.{$this->module}-index", $this->viewData($request) + compact('records'));
    }

    public function create(Request $request)
    {
        return view("admin.{$this->module}-form", $this->viewData($request));
    }

    public function store(Request $request)
    {
        $clientId = $this->clientId($request) ?? ($request->user()->user_type === 'superadmin' ? $request->input('app_client_id') : null);
        $data = $request->validate($this->rules($request, $clientId));
        $class=$this->modelClass;
        if (in_array('app_client_id', (new $class)->getFillable(), true)) {
            abort_unless($clientId, 422, 'Choose a client before creating this record.');
            $data['app_client_id'] = $clientId;
        }
        $this->storeRecord($request, $data, null, $clientId);
        return redirect()->route("admin.{$this->module}.index")->with('success', ucfirst($this->module).' record created.');
    }

    public function edit(Request $request, int $record)
    {
        $item = $this->query($request)->findOrFail($record);
        return view("admin.{$this->module}-form", $this->viewData($request, $item));
    }

    public function update(Request $request, int $record)
    {
        $item = $this->query($request)->findOrFail($record);
        $clientId = $item->app_client_id ?? $this->clientId($request);
        $data = $request->validate($this->rules($request, $clientId, true));
        $this->storeRecord($request, $data, $item, $clientId);
        return redirect()->route("admin.{$this->module}.index")->with('success', ucfirst($this->module).' record updated.');
    }

    public function destroy(Request $request, int $record)
    {
        $this->query($request)->findOrFail($record)->delete();
        return back()->with('success', ucfirst($this->module).' record deleted.');
    }

    protected function storeRecord(Request $request, array $data, ?Model $item, ?string $clientId): void
    {
        $class=$this->modelClass;
        if ($item) $item->update($data); else $class::create($data);
    }

    abstract protected function rules(Request $request, ?string $clientId, bool $update = false): array;
}
