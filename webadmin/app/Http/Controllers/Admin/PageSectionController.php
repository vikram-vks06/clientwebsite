<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{
    Content,
    PageSection,
    SectionType,
    SiteSetting,
    HeroSlide,
    Category,
    Product,
    ClientReview,
    Video,
    Branch,
    Gallery
};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PageSectionController extends Controller
{
    private function pages(Request $request)
    {
        $id = $request->user()->user_type === 'superadmin'
            ? $request->session()->get('app_client_id')
            : $request->user()->app_client_id;

        $query = Content::where('type', 'page');

        if ($id) {
            $query->where('app_client_id', $id);
        } elseif ($request->user()->user_type !== 'superadmin') {
            $query->whereRaw('1 = 0');
        }

        return $query;
    }

    private function page(Request $request, int $id)
    {
        return $this->pages($request)->findOrFail($id);
    }

    private function section(Request $request, int $id)
    {
        $section = PageSection::with('type')->findOrFail($id);
        $this->page($request, $section->page_id);

        abort_unless(
            $section->app_client_id === $section->page->app_client_id,
            404
        );

        return $section;
    }

    private function fields(string $type): array
    {
        $heading = [
            'eyebrow'     => 'Subtitle',
            'title'       => 'Heading',
            'description' => 'Description',
        ];

        return match ($type) {
            'hero' => [],

            'categories' => $heading + [
                'button_label' => 'Button label',
                'button_url'   => 'Button URL',
            ],

            'products' => $heading + [
                'detail_label'  => 'Product detail button label',
                'inquiry_label' => 'Inquiry button label',
                'inquiry_url'   => 'Inquiry button URL',
                'button_label'  => 'Button label',
                'button_url'    => 'Button URL',
            ],

            'reviews', 'team', 'shorts' => $heading,

            'youtube' => $heading + [
                'video_url'   => 'YouTube embed URL',
                'video_title' => 'Video title',
            ],

            'cta' => [
                'title'        => 'Heading',
                'description'  => 'Description',
                'button_label' => 'Button label',
                'button_url'   => 'Button URL',
            ],

            'story' => [
                'eyebrow'      => 'Subtitle',
                'title'        => 'Heading',
                'image_alt'    => 'Image description',
                'badge_number' => 'Badge number',
                'badge_label'  => 'Badge label',
                'paragraphs'   => 'Paragraphs (one per line)',
            ],

            'page-banner' => [
                'title' => 'Page heading',
            ],

            'category-list' => $heading + [
                'detail_label' => 'Category link label',
            ],

            'product-list' => $heading + [
                'all_label'     => 'All categories label',
                'detail_label'  => 'Product detail label',
                'inquiry_label' => 'Inquiry button label',
                'inquiry_url'   => 'Inquiry button URL',
                'button_label'  => 'Button label',
                'button_url'    => 'Button URL',
            ],

            'branch-list' => $heading + [
                'detail_label' => 'Directions label',
            ],

            'gallery-list' => $heading + [
                'button_label' => 'Button label',
                'button_url'   => 'Button URL',
            ],

            'contact-form' => [
                'eyebrow'          => 'Subtitle',
                'title'            => 'Heading',
                'description'      => 'Description',
                'form_title'       => 'Form title',
                'name_label'       => 'Name label',
                'phone_label'      => 'Phone label',
                'email_label'      => 'Email label',
                'subject_label'    => 'Subject label',
                'message_label'    => 'Message label',
                'button_label'     => 'Submit label',
                'success_message'  => 'Success message',
                'subject_options'  => 'Subject options (one per line)',
            ],

            'product-detail' => [
                'button_label'  => 'Inquiry button label',
                'back_label'    => 'Back button label',
                'related_title' => 'Related products heading',
                'detail_label'  => 'Product detail label',
                'empty_message' => 'Missing product message',
            ],

            default => [],
        };
    }

    private function repeatFields(string $type): array
    {
        return match ($type) {
            'story' => [
                'features' => [
                    'title'       => 'Title',
                    'description' => 'Description',
                    'icon'        => 'Font Awesome classes',
                ],
            ],
            'team' => [
                'members' => [
                    'name'          => 'Name',
                    'role'          => 'Role',
                    'description'   => 'Description',
                    'linkedin_url'  => 'LinkedIn URL',
                    'instagram_url' => 'Instagram URL',
                    'whatsapp_url'  => 'WhatsApp URL',
                ],
            ],
            default => [],
        };
    }

    private function itemModel(string $type): ?string
    {
        return match ($type) {
            'hero'                        => HeroSlide::class,
            'categories', 'category-list' => Category::class,
            'products', 'product-list'    => Product::class,
            'reviews'                     => ClientReview::class,
            'shorts'                      => Video::class,
            'branch-list'                 => Branch::class,
            'gallery-list'                => Gallery::class,
            default                       => null,
        };
    }

    public function index(Request $request)
    {
        $pages = $this->pages($request)->orderBy('title')->get(['id', 'title', 'app_client_id']);
        $page = null;
        $sections = collect();

        if ($request->filled('page_id')) {
            $page = $this->page($request, (int) $request->input('page_id'));
            $sections = PageSection::where('page_id', $page->id)
                ->where('app_client_id', $page->app_client_id)
                ->with('type')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();
        }

        $siteSettings = $page
            ? SiteSetting::where('app_client_id', $page->app_client_id)->first()?->data
            : [];

        return view('admin.page-sections-index', compact('pages', 'page', 'sections', 'siteSettings'));
    }

    public function create(Request $request)
    {
        $page = $this->page($request, (int) $request->input('page_id'));
        $types = SectionType::orderBy('name')->get();

        return view('admin.page-sections-create', compact('page', 'types'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'page_id'         => 'required|integer',
            'section_type_id' => ['required', 'integer', Rule::exists('section_types', 'id')],
            'name'            => 'required|string|max:190',
        ]);

        $page = $this->page($request, $data['page_id']);
        $type = SectionType::findOrFail($data['section_type_id']);

        PageSection::create([
            'app_client_id'   => $page->app_client_id,
            'page_id'         => $page->id,
            'section_type_id' => $type->id,
            'name'            => $data['name'],
            'data'            => [],
            'sort_order'      => (PageSection::where('page_id', $page->id)->max('sort_order') ?? -1) + 1,
            'is_published'    => false,
        ]);

        $page->touch();

        return redirect()
            ->route('admin.page-sections.index', ['page_id' => $page->id])
            ->with('success', 'Section created as a draft. Edit its content and publish it.');
    }

    public function edit(Request $request, int $record)
    {
        $section = $this->section($request, $record);
        $page = $section->page;

        if (
            $section->source
            && $section->source->app_client_id === $section->app_client_id
            && $section->source->section_type_id === $section->section_type_id
        ) {
            $section->data = $section->source->data;
        }

        $fields = $this->fields($section->type->key);
        $repeatFields = $this->repeatFields($section->type->key);
        $model = $this->itemModel($section->type->key);
        $items = $model
            ? $model::where('app_client_id', $page->app_client_id)->orderBy('id')->get()
            : collect();

        return view('admin.page-sections-edit', compact(
            'section',
            'page',
            'fields',
            'repeatFields',
            'items',
            'model'
        ));
    }

    public function update(Request $request, int $record)
    {
        $section = $this->section($request, $record);
        $model = $this->itemModel($section->type->key);

        $rules = [
            'name'                  => 'required|string|max:190',
            'is_published'          => 'sometimes|boolean',
            'data'                  => 'nullable|array',
            'data.*'                => 'nullable',
            'data.*.*'              => 'nullable',
            'data.*.*.*'            => 'nullable|string|max:5000',
            'story_image_mode'      => 'nullable|in:link,upload',
            'story_image_link'      => 'nullable|string|max:2048',
            'story_image_file'      => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:5120',
            'member_image_mode'     => 'nullable|array',
            'member_image_mode.*'   => 'in:link,upload',
            'member_image_link'     => 'nullable|array',
            'member_image_link.*'   => 'nullable|string|max:2048',
            'member_images'         => 'nullable|array',
            'member_images.*'       => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:5120',
        ];

        if ($model) {
            $rules['item_ids'] = 'nullable|array';
            $rules['item_ids.*'] = [
                'integer',
                'distinct',
                Rule::exists((new $model)->getTable(), 'id')
                    ->where('app_client_id', $section->app_client_id),
            ];
        }

        $validated = $request->validate($rules);

        $original = (
            $section->source
            && $section->source->app_client_id === $section->app_client_id
            && $section->source->section_type_id === $section->section_type_id
        )
            ? $section->source->data
            : ($section->data ?? []);

        $input = $validated['data'] ?? [];
        $data = [];

        foreach ($this->fields($section->type->key) as $key => $label) {
            $value = $input[$key] ?? '';

            if (!is_string($value)) {
                abort(422, 'Invalid section field.');
            }

            $value = trim(strip_tags($value));

            if (mb_strlen($value) > 5000) {
                abort(422, 'Section field is too long.');
            }

            $data[$key] = in_array($key, ['paragraphs', 'subject_options'], true)
                ? array_values(array_filter(array_map('trim', preg_split('/\R/', $value))))
                : $value;
        }

        if ($section->type->key === 'story') {
            $data += $this->sectionImage(
                $request->input('story_image_mode', 'link'),
                $request->input('story_image_link', ''),
                $request->file('story_image_file'),
                $original,
                'story_image_file'
            );
        }

        foreach ($this->repeatFields($section->type->key) as $key => $fields) {
            $data[$key] = [];

            foreach (
                array_slice(
                    is_array($input[$key] ?? null) ? $input[$key] : [],
                    0,
                    50,
                    true
                ) as $index => $row
            ) {
                if (!is_array($row)) {
                    continue;
                }

                $clean = [];

                foreach ($fields as $field => $label) {
                    $value = $row[$field] ?? '';

                    if (!is_string($value) || mb_strlen($value) > 5000) {
                        abort(422);
                    }

                    $clean[$field] = trim(strip_tags($value));
                }

                if ($key === 'members') {
                    $clean += $this->sectionImage(
                        $request->input('member_image_mode.' . $index, 'link'),
                        $request->input('member_image_link.' . $index, ''),
                        $request->file('member_images.' . $index),
                        $original['members'][$index] ?? [],
                        'member_images.' . $index
                    );
                }

                if (count(array_filter($clean, fn ($v) => $v !== '' && $v !== null))) {
                    $data[$key][] = $clean;
                }
            }
        }

        if ($model) {
            $data['item_ids'] = array_map('intval', $validated['item_ids'] ?? []);
        }

        DB::transaction(function () use ($section, $data, $validated, $request) {
            if (
                $section->source
                && $section->source->app_client_id === $section->app_client_id
                && $section->source->section_type_id === $section->section_type_id
            ) {
                $section->source->update(['data' => $data]);
                $section->source->page?->touch();
            }

            $section->update([
                'name'         => $validated['name'],
                'data'         => $data,
                'is_published' => $request->boolean('is_published'),
            ]);

            $section->page?->touch();
        });

        return redirect()
            ->route('admin.page-sections.index', ['page_id' => $section->page_id])
            ->with('success', 'Section updated.');
    }

    public function destroy(Request $request, int $record)
    {
        $section = $this->section($request, $record);
        $page = $section->page;
        $id = $section->page_id;

        $section->delete();
        $page?->touch();

        return redirect()
            ->route('admin.page-sections.index', ['page_id' => $id])
            ->with('success', 'Section deleted.');
    }

    public function reorder(Request $request)
    {
        abort_unless($request->user()->hasPermission('page-sections', 'update'), 403);

        $data = $request->validate([
            'page_id'    => 'required|integer',
            'sections'   => 'required|array',
            'sections.*' => 'required|integer|distinct',
        ]);

        $page = $this->page($request, $data['page_id']);

        DB::transaction(function () use ($page, $data) {
            $existing = PageSection::where('page_id', $page->id)
                ->where('app_client_id', $page->app_client_id)
                ->lockForUpdate()
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->sort()
                ->values()
                ->all();

            $provided = collect($data['sections'])
                ->map(fn ($id) => (int) $id)
                ->sort()
                ->values()
                ->all();

            abort_unless($existing === $provided, 422, 'The section list changed. Refresh the page.');

            foreach ($data['sections'] as $order => $id) {
                PageSection::where('page_id', $page->id)
                    ->where('app_client_id', $page->app_client_id)
                    ->where('id', $id)
                    ->update(['sort_order' => $order]);
            }

            $page->touch();
        });

        return response()->json(['message' => 'Section order saved.']);
    }

    public function seo(Request $request, int $pageId)
    {
        abort_unless($request->user()->hasPermission('page-sections', 'update'), 403);

        $page = $this->page($request, $pageId);

        $data = $request->validate([
            'seo_title'       => 'nullable|string|max:190',
            'seo_description' => 'nullable|string|max:500',
        ]);

        $page->forceFill($data)->save();

        return back()->with('success', 'Page SEO updated.');
    }

    public function siteSettings(Request $request, int $pageId)
    {
        abort_unless($request->user()->hasPermission('page-sections', 'update'), 403);

        $page = $this->page($request, $pageId);

        $keys = [
            'location_label',
            'location_url',
            'phone',
            'phone_url',
            'email',
            'email_url',
            'top_button',
            'top_button_url',
            'nav_button',
            'nav_button_url',
            'mobile_button',
            'mobile_button_url',
            'logo',
            'logo_alt',
            'footer_description',
            'footer_links_title',
            'footer_categories_title',
            'footer_contact_title',
            'footer_address',
            'copyright',
            'facebook_url',
            'instagram_url',
            'whatsapp_url',
            'youtube_url',
        ];

        $validated = $request->validate([
            'settings'   => 'required|array',
            'settings.*' => 'nullable|string|max:3000',
            'logo_mode'  => 'nullable|in:link,upload',
            'logo_file'  => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:5120',
        ]);

        $data = $validated['settings'];
        $clean = [];

        foreach ($keys as $key) {
            $clean[$key] = trim(strip_tags($data[$key] ?? ''));
        }

        $previous = SiteSetting::where('app_client_id', $page->app_client_id)->first()?->data ?? [];
        $link = $clean['logo'];

        if (str_starts_with($link, 'assets/')) {
            $link = '/' . $link;
        }

        $image = $this->sectionImage(
            $request->input('logo_mode', 'link'),
            $link,
            $request->file('logo_file'),
            [
                'image'           => $previous['logo'] ?? null,
                'image_link_type' => $previous['logo_link_type'] ?? 1,
            ],
            'logo_file'
        );

        $clean['logo'] = $image['image'];
        $clean['logo_link_type'] = $image['image_link_type'];

        SiteSetting::updateOrCreate(
            ['app_client_id' => $page->app_client_id],
            ['data' => $clean]
        );

        return back()->with('success', 'Shared header and footer updated.');
    }

    public function activate(Request $request, int $pageId)
    {
        abort_unless($request->user()->hasPermission('page-sections', 'update'), 403);

        $page = $this->page($request, $pageId);

        $request->validate(['use_sections' => 'required|accepted']);

        abort_unless(
            PageSection::where('page_id', $page->id)
                ->where('app_client_id', $page->app_client_id)
                ->where('is_published', true)
                ->exists(),
            422,
            'Publish at least one section before activating this layout.'
        );

        $page->forceFill(['use_sections' => true])->save();

        return back()->with('success', 'Page layout updated.');
    }

    private function sectionImage(
        string $mode,
        ?string $url,
        ?\Illuminate\Http\UploadedFile $file,
        array $previous,
        string $field
    ): array {
        if ($mode === 'upload') {
            if ($file) {
                $path = $file->store('images', 'public');

                if (!$path) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        $field => 'The image could not be saved. Please try again.',
                    ]);
                }

                return [
                    'image'           => $path,
                    'image_link_type' => 2,
                ];
            }

            if (($previous['image_link_type'] ?? null) == 2 && !empty($previous['image'])) {
                return [
                    'image'           => $previous['image'],
                    'image_link_type' => 2,
                ];
            }

            throw \Illuminate\Validation\ValidationException::withMessages([
                $field => 'Choose an image file to upload.',
            ]);
        }

        $url = trim((string) $url);

        if (
            $url !== ''
            && !preg_match('~^https?://~i', $url)
            && !(str_starts_with($url, '/') && !str_starts_with($url, '//'))
        ) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                $field => 'Enter a valid image URL.',
            ]);
        }

        return [
            'image'           => $url ?: null,
            'image_link_type' => $url !== '' ? 1 : null,
        ];
    }
}