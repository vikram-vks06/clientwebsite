<?php

namespace App\Http\Controllers\Admin;

use App\Models\HeroSlide;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class HeroSlideController extends ScopedCrudController
{
    use ImageUploads;

    protected string $module = 'slides';
    protected string $modelClass = HeroSlide::class;

    protected function rules(Request $request, ?string $clientId, bool $update = false): array
    {
        return array_merge([
            'eyebrow' => 'nullable|string|max:120',
            'title' => ['required', 'string', 'max:190'],
            'highlight' => 'nullable|string|max:190',
            'description' => 'nullable|string|max:5000',
            'image_alt' => 'nullable|string|max:190',
            'primary_label' => 'nullable|string|max:120',
            'primary_url' => 'nullable|string|max:500',
            'secondary_label' => 'nullable|string|max:120',
            'secondary_url' => 'nullable|string|max:500',
            'sort_order' => 'nullable|integer|min:0|max:65535',
            'is_active' => 'nullable|boolean',
            'is_published' => 'nullable|boolean',
        ], $this->imageInputRules(true, $update));
    }

    protected function storeRecord(Request $request, array $data, ?Model $item, ?string $clientId): void
    {
        $data = $this->storeImageInput($request, $data, $item);
        if ($item) $item->update($data); else HeroSlide::create($data);
    }

    public function index(Request $request)
    {
        $records = $this->query($request)->orderBy('sort_order')->orderBy('id')->paginate(25);
        return view('admin.slides-index', $this->viewData($request) + compact('records'));
    }

    public function create(Request $request)
    {
        return view('admin.slides-form', $this->viewData($request));
    }

    public function edit(Request $request, int $record)
    {
        $item = $this->query($request)->findOrFail($record);
        return view('admin.slides-form', $this->viewData($request, $item));
    }
}
