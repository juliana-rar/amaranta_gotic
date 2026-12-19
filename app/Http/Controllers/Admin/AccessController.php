<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminRole;
use App\Models\User;
use App\Support\AdminPermissionCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AccessController extends Controller
{
    public function settings(): View
    {
        return view('admin.settings');
    }

    /**
     * Página dedicada de usuarios y roles: personas con acceso, roles
     * disponibles, matriz de permisos y formularios de alta.
     */
    public function users(): View
    {
        $permissions = AdminPermissionCatalog::options();
        $roles = AdminRole::withCount('users')
            ->with(['users' => fn ($query) => $query->orderBy('name')])
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->get();
        $users = User::with('adminRole')->orderBy('name')->get();

        return view('admin.users', [
            'roles' => $roles,
            'users' => $users,
            'permissions' => $permissions,
            'stats' => [
                'users' => $users->count(),
                'roles' => $roles->count(),
                'sections' => count($permissions),
                'systemRoles' => $roles->where('is_system', true)->count(),
            ],
        ]);
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'max:80', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'admin_role_id' => ['required', 'exists:admin_roles,id'],
        ]);
        $role = AdminRole::findOrFail($data['admin_role_id']);
        abort_if(! $request->user()->isAdmin() && in_array('users', $role->permissions, true), 403);
        User::create($data);

        return back()->with('saved', 'Usuario creado correctamente.');
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        abort_if($user->isAdmin() && ! $request->user()->isAdmin(), 403);
        abort_if($user->is($request->user()) && $request->integer('admin_role_id') !== $user->admin_role_id, 422, 'No puedes cambiar tu propio rol.');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'max:80', 'alpha_dash', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'admin_role_id' => ['required', 'exists:admin_roles,id'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);
        $role = AdminRole::findOrFail($data['admin_role_id']);
        abort_if(! $request->user()->isAdmin() && in_array('users', $role->permissions, true), 403);
        if (filled($data['password'] ?? null)) $data['password'] = Hash::make($data['password']);
        else unset($data['password']);
        $user->update($data);

        return back()->with('saved', 'Usuario actualizado correctamente.');
    }

    public function destroyUser(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is($request->user()) || ($user->isAdmin() && ! $request->user()->isAdmin()), 403);
        $user->delete();
        return back()->with('saved', 'Usuario eliminado.');
    }

    public function storeRole(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', 'unique:admin_roles,name'],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['string', Rule::in(array_keys(AdminPermissionCatalog::options()))],
        ]);
        $permissions = array_values(array_unique($data['permissions']));
        abort_if(! $request->user()->isAdmin() && in_array('users', $permissions, true), 403);
        AdminRole::create(['name' => $data['name'], 'slug' => Str::slug($data['name']).'-'.Str::lower(Str::random(5)), 'permissions' => $permissions]);

        return back()->with('saved', 'Rol creado correctamente.');
    }

    public function updateRole(Request $request, AdminRole $role): RedirectResponse
    {
        abort_if($role->is_system, 403, 'Los roles del sistema no se pueden editar.');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('admin_roles', 'name')->ignore($role->id)],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['string', Rule::in(array_keys(AdminPermissionCatalog::options()))],
        ]);
        $permissions = array_values(array_unique($data['permissions']));
        abort_if(! $request->user()->isAdmin() && (in_array('users', $permissions, true) || in_array('users', $role->permissions, true)), 403);
        $role->update(['name' => $data['name'], 'permissions' => $permissions]);

        return back()->with('saved', 'Rol actualizado correctamente.');
    }

    public function destroyRole(AdminRole $role): RedirectResponse
    {
        abort_if($role->is_system || $role->users()->exists(), 422, 'Este rol está protegido o tiene usuarios asignados.');
        $role->delete();
        return back()->with('saved', 'Rol eliminado.');
    }
}
