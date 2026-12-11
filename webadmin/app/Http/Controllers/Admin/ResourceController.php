<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{
    Content,
    Category,
    Product,
    Branch,
    Inquiry,
    User,
    Role
};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
class ResourceController extends Controller
{
    use ImageUploads;
    private array $models = [
        "pages" => Content::class,
        "sections" => Content::class,
        "categories" => Category::class,
        "products" => Product::class,
    ];
    private function model(Request $r)
    {
        $segments = explode(".", (string) $r->route()->getName());
        $module = $segments[1] ?? "";
        abort_unless(isset($this->models[$module]), 404);
        return [$module, $this->models[$module]];
    }
    private function clientId(Request $r): ?string
    {
        return $r->user()->user_type === "superadmin"
            ? $r->session()->get("app_client_id")
            : $r->user()->app_client_id;
    }
    private function query(Request $r, string $class)
    {
        $query = $class::query();
        $clientId = $this->clientId($r);
        if (
            $clientId &&
            in_array("app_client_id", (new $class())->getFillable(), true)
        ) {
            $query->where("app_client_id", $clientId);
        }
        if ($class === Content::class) {
            $query->where(
                "type",
                str_contains((string) $r->route()->getName(), "sections.")
                    ? "site"
                    : "page"
            );
        }
        return $query;
    }
    private function rules(
        string $class,
        bool $update = false,
        ?string $clientId = null
    ): array {
        $rules = [
            "title" => "nullable|string|max:190",
            "name" => "nullable|string|max:190",
            "slug" => "nullable|string|max:190",
            "body" => "nullable|string",
            "description" => "nullable|string",
            "price" => "nullable|numeric|min:0",
            "email" => "nullable|email|max:190",
            "phone" => "nullable|string|max:30",
            "message" => "nullable|string",
            "status" => "nullable|string|max:40",
            "type" => "nullable|string|max:40",
            "unit" => "nullable|string|max:40",
            "address" => "nullable|string",
            "hours" => "nullable|string|max:190",
            "map_url" => "nullable|string|max:2048",
            "category_id" => [
                "nullable",
                "integer",
                Rule::exists("categories", "id")->where(
                    fn($q) => $q->where("app_client_id", $clientId)
                ),
            ],
            "sort_order" => "nullable|integer|min:0",
            "is_active" => "nullable|boolean",
            "is_published" => "nullable|boolean",
        ];
        $rules = array_merge($rules, $this->imageInputRules());
        $required = $update ? "sometimes|required" : "required";
        if ($class === Content::class) {
            $rules["title"] = $required . "|string|max:190";
        }
        if (
            in_array($class, [
                Category::class,
                Product::class,
                Branch::class,
                Role::class,
                User::class,
            ])
        ) {
            $rules["name"] = $required . "|string|max:190";
        }
        if (
            in_array($class, [
                Content::class,
                Category::class,
                Product::class,
                Role::class,
            ])
        ) {
            $rules["slug"] = $required . "|string|max:190";
        }
        if ($class === Branch::class) {
            $rules["address"] = $required . "|string";
        }
        if ($class === Inquiry::class) {
            $rules["name"] = $required . "|string|max:120";
            $rules["message"] = $required . "|string|max:5000";
        }
        if ($class === User::class) {
            $rules["email"] = [
                $update ? "sometimes" : "required",
                "email",
                "max:190",
                Rule::unique("users", "email")->ignore(
                    request()->route("record")
                ),
            ];
            $rules["password"] = $update
                ? "nullable|string|min:12"
                : "required|string|min:12";
            $rules["user_type"] = [
                "nullable",
                Rule::in(["admin", "superadmin"]),
            ];
            $roleIds = $clientId
                ? Role::where("app_client_id", $clientId)
                    ->pluck("id")
                    ->all()
                : [];
            $rules["roles"] = "nullable|array";
            $rules["roles.*"] = ["integer", Rule::in($roleIds ?: [0])];
        }
        return $rules;
    }
    private function pageData(
        Request $r,
        string $module,
        ?User $user = null,
        ?string $clientIdOverride = null
    ): array {
        $clientId =
            $clientIdOverride ?? ($user?->app_client_id ?? $this->clientId($r));
        $roles = $clientId
            ? Role::where("app_client_id", $clientId)
                ->orderBy("name")
                ->get()
            : collect();
        $clients =
            $r->user()->user_type === "superadmin"
                ? \App\Models\Client::where("is_active", true)
                    ->orderBy("name")
                    ->get(["app_client_id", "name"])
                : collect();
        return [
            "module" => $module,
            "record" => $user,
            "roles" => $roles,
            "selectedRoles" =>
                $user
                    ?->roles()
                    ->pluck("roles.id")
                    ->all() ?? [],
            "clients" => $clients,
            "clientId" => $clientId,
        ];
    }
    public function index(Request $r)
    {
        [$module, $class] = $this->model($r);
        return view("admin.resource", [
            "module" => $module,
            "records" => $this->query($r, $class)
                ->latest()
                ->paginate(25),
        ]);
    }
    public function create(Request $r)
    {
        [$module] = $this->model($r);
        return view("admin.resource-form", $this->pageData($r, $module));
    }
    public function store(Request $r)
    {
        [$module, $class] = $this->model($r);
        $clientId = $this->clientId($r) ?? $r->input("app_client_id");
        $data = $r->validate($this->rules($class, false, $clientId));
        if ($class === Content::class) unset($data['body']);
        $data = $this->storeImageInput($r, $data);
        $roleIds = $data["roles"] ?? [];
        unset($data["roles"]);
        if ($class === Content::class) {
            $data["type"] = $module === "sections" ? "site" : "page";
        }
        if (
            $class === User::class &&
            ($r->user()->user_type !== "superadmin" ||
                empty($data["user_type"]))
        ) {
            $data["user_type"] = "admin";
        }
        if (in_array("app_client_id", (new $class())->getFillable(), true)) {
            abort_unless($clientId, 422, "Select a client first.");
            $data["app_client_id"] = $clientId;
        }
        $item = $class::create($data);
        if ($item instanceof User && $roleIds) {
            $item
                ->roles()
                ->syncWithPivotValues($roleIds, ["app_client_id" => $clientId]);
        }
        return redirect()
            ->route("admin." . $module . ".index")
            ->with("success", "Record created.");
    }
    public function show(Request $r, $record)
    {
        [$module, $class] = $this->model($r);
        $item = $this->query($r, $class)->findOrFail($record);
        return view("admin.resource", [
            "module" => $module,
            "records" => collect([$item]),
        ]);
    }
    public function edit(Request $r, $record)
    {
        [$module, $class] = $this->model($r);
        $item = $this->query($r, $class)->findOrFail($record);
        return view(
            "admin.resource-form",
            array_merge(
                $this->pageData(
                    $r,
                    $module,
                    $item instanceof User ? $item : null,
                    $item->app_client_id ?? null
                ),
                ["record" => $item]
            )
        );
    }
    public function update(Request $r, $record)
    {
        [$module, $class] = $this->model($r);
        $item = $this->query($r, $class)->findOrFail($record);
        $clientId = $item->app_client_id ?? $this->clientId($r);
        $data = $r->validate($this->rules($class, true, $clientId));
        if ($class === Content::class) unset($data['body']);
        $data = $this->storeImageInput($r, $data, $item);
        $roleIds = $data["roles"] ?? null;
        if ($r->has("roles_submitted")) {
            $roleIds = $data["roles"] ?? [];
        }
        unset($data["roles"]);
        if ($class === User::class && $r->user()->user_type !== "superadmin") {
            unset($data["user_type"]);
        }
        if ($class === User::class && empty($data["password"])) {
            unset($data["password"]);
        }
        $item->update($data);
        if ($item instanceof User && $roleIds !== null) {
            $item
                ->roles()
                ->syncWithPivotValues($roleIds, ["app_client_id" => $clientId]);
        }
        return redirect()
            ->route("admin." . $module . ".index")
            ->with("success", "Record updated.");
    }
    public function destroy(Request $r, $record)
    {
        [, $class] = $this->model($r);
        $this->query($r, $class)
            ->findOrFail($record)
            ->delete();
        return back()->with("success", "Record deleted.");
    }
}
