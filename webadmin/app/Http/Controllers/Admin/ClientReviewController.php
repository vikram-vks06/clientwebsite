<?php

namespace App\Http\Controllers\Admin;

use App\Models\ClientReview;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ClientReviewController extends ScopedCrudController
{
    use ImageUploads;
    protected string $module = 'reviews';
    protected string $modelClass = ClientReview::class;

    public function index(Request $request)
    {
        $query = $this->query($request)->with('client');
        $filter = null;
        if ($request->user()->user_type === 'superadmin' && !$this->clientId($request)) {
            $filter = $request->validate(['client_filter'=>['nullable','uuid',Rule::exists('app_clients','app_client_id')]])['client_filter'] ?? null;
            if ($filter) $query->where('app_client_id', $filter);
        }
        $records = $query->orderBy('sort_order')->orderByDesc('id')->paginate(25)->withQueryString();
        return view('admin.reviews-index', $this->viewData($request) + compact('records','filter'));
    }

    public function store(Request $request)
    {
        if ($request->user()->user_type === 'superadmin' && !$this->clientId($request)) {
            $request->validate(['app_client_id'=>['required','uuid',Rule::exists('app_clients','app_client_id')->where('is_active',true)]]);
        }
        return parent::store($request);
    }

    protected function rules(Request $request, ?string $clientId, bool $update = false): array
    {
        return array_merge([
            'name'=>'required|string|max:190', 'role'=>'nullable|string|max:190',
            'review'=>'required|string|max:5000', 'rating'=>'required|integer|min:1|max:5',
            'sort_order'=>'nullable|integer|min:0|max:65535', 'is_active'=>'sometimes|boolean', 'is_published'=>'sometimes|boolean',
        ], $this->imageInputRules(false, $update));
    }

    protected function storeRecord(Request $request, array $data, ?Model $item, ?string $clientId): void
    {
        $data = $this->storeImageInput($request, $data, $item);
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['is_active'] = $request->boolean('is_active');
        $data['is_published'] = $request->boolean('is_published');
        parent::storeRecord($request, $data, $item, $clientId);
    }
}
