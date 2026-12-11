<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;use Laravel\Sanctum\HasApiTokens;use Illuminate\Notifications\Notifiable;
class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $fillable = ['app_client_id','name','email','password','user_type','is_active'];
    protected $hidden = ['password','remember_token'];
    protected $casts = ['password'=>'hashed','is_active'=>'boolean'];

    public function client() { return $this->belongsTo(Client::class,'app_client_id','app_client_id'); }
    public function roles() { return $this->belongsToMany(Role::class,'user_roles'); }
    public function permissions() { return $this->belongsToMany(Permission::class,'user_permissions')->withPivot('app_client_id'); }

    public function hasPermission(string $module, string $action = 'view'): bool
    {
        if ($this->user_type === 'superadmin') return true;
        if (!$this->app_client_id) return false;
        $keys = $this->permissions()->wherePivot('app_client_id', $this->app_client_id)
            ->whereHas('module', fn ($query) => $query->where('slug', $module))
            ->pluck('permissions.permission');
        $actions = match ($action) {
            'view' => ['view', 'read', 'list'],
            'create' => ['create', 'add'],
            'update' => ['update', 'edit'],
            'delete' => ['delete', 'remove'],
            default => [$action],
        };
        foreach ($keys as $key) {
            $parts = preg_split('/[._-]+/', strtolower($key), -1, PREG_SPLIT_NO_EMPTY);
            if (in_array('manage', $parts, true) || array_intersect($actions, $parts)) return true;
        }
        return false;
    }
}
