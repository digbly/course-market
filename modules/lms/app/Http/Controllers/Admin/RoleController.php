<?php

namespace Modules\Lms\Http\Controllers\Admin;

use Digbly\Core\Admin\Http\Controllers\Admin\Concerns\AuthorizesAdmin;
use Digbly\Core\Http\Controllers\Controller;
use Digbly\Core\Models\Permission as PermissionModel;
use Digbly\Core\Models\Role;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Modules\Lms\Enums\Permission;
use Modules\Lms\Services\AuditLogger;

class RoleController extends Controller
{
    use AuthorizesAdmin;

    public function index(Request $request): View
    {
        abort_unless($this->allows($request, Permission::RolesView->value), 403);

        $search = trim((string) $request->query('search', ''));

        $roles = Role::query()
            ->withCount(['permissions', 'users'])
            ->when($search !== '', fn ($query) => $query->where('name', 'like', '%'.$search.'%'))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('lms::admin.roles.index', [
            'title' => __('lms_admin.roles.title'),
            'roles' => $roles,
            'search' => $search,
            'canUpdate' => $this->allows($request, Permission::RolesUpdate->value),
        ]);
    }

    public function create(Request $request): View
    {
        abort_unless($this->allows($request, Permission::RolesUpdate->value), 403);

        return view('lms::admin.roles.form', [
            'title' => __('lms_admin.roles.create_title'),
            'role' => null,
            'formAction' => route('admin.lms.roles.store'),
            'formMethod' => null,
            'permissionGroups' => $this->permissionGroups(),
            'selectedPermissions' => array_map('strval', (array) old('permissions', [])),
        ]);
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        abort_unless($this->allows($request, Permission::RolesUpdate->value), 403);

        $validated = $this->validateRole($request);

        $resolved = $this->resolvePermissions($this->requestedPermissions($validated), null);
        $guard = $resolved['guard'];

        $role = DB::transaction(function () use ($validated, $resolved, $guard, $audit): Role {
            $role = Role::query()->create([
                'name' => $validated['name'],
                'guard_name' => $guard,
            ]);

            $role->syncPermissions($resolved['names']);

            $audit->log('role.create', $role, 'Role created', [
                'role' => $role->name,
                'guard_name' => $role->guard_name,
                'permissions' => $resolved['names'],
                'permission_count' => count($resolved['names']),
            ]);

            return $role;
        });

        return redirect()
            ->route('admin.lms.roles.index')
            ->with('success', __('lms_admin.roles.notices.created', ['role' => $role->name]));
    }

    public function edit(Request $request, Role $role): View
    {
        abort_unless($this->allows($request, Permission::RolesUpdate->value), 403);

        $role->load('permissions');

        $default = $role->permissions->pluck('name')->all();

        return view('lms::admin.roles.form', [
            'title' => __('lms_admin.roles.edit_title', ['role' => $role->name]),
            'role' => $role,
            'formAction' => route('admin.lms.roles.update', $role),
            'formMethod' => 'PUT',
            'permissionGroups' => $this->permissionGroups(),
            'selectedPermissions' => array_map('strval', (array) old('permissions', $default)),
        ]);
    }

    public function update(Request $request, Role $role, AuditLogger $audit): RedirectResponse
    {
        abort_unless($this->allows($request, Permission::RolesUpdate->value), 403);

        $validated = $this->validateRole($request, $role);
        $requested = $this->requestedPermissions($validated);
        $resolved = $this->resolvePermissions($requested, $role->guard_name);
        $oldName = $role->name;
        $oldPermissions = $role->permissions()->pluck('name')->all();
        $guardChanged = false;

        if ($resolved['names'] === [] && $requested !== [] && $role->users()->count() === 0) {
            $fallback = $this->resolvePermissions($requested, null);

            if ($fallback['guard'] !== $role->guard_name) {
                $resolved = $fallback;
                $guardChanged = true;
            }
        }

        DB::transaction(function () use ($role, $validated, $resolved, $guardChanged, $oldName, $oldPermissions, $audit): void {
            if ($guardChanged) {
                $role->guard_name = $resolved['guard'];
            }

            $role->name = $validated['name'];
            $role->save();
            $role->syncPermissions($resolved['names']);

            $audit->log('role.update', $role, 'Role updated', [
                'role' => $role->name,
                'old_name' => $oldName,
                'guard_name' => $role->guard_name,
                'permissions' => $resolved['names'],
                'added_permissions' => array_values(array_diff($resolved['names'], $oldPermissions)),
                'removed_permissions' => array_values(array_diff($oldPermissions, $resolved['names'])),
                'permission_count' => count($resolved['names']),
            ]);
        });

        return redirect()
            ->route('admin.lms.roles.index')
            ->with('success', __('lms_admin.roles.notices.updated', ['role' => $role->name]));
    }

    public function destroy(Request $request, Role $role, AuditLogger $audit): RedirectResponse
    {
        abort_unless($this->allows($request, Permission::RolesUpdate->value), 403);

        $usersCount = $role->users()->count();

        if ($usersCount > 0) {
            return redirect()
                ->route('admin.lms.roles.index')
                ->with('error', __('lms_admin.roles.errors.in_use', ['role' => $role->name, 'count' => $usersCount]));
        }

        $name = $role->name;
        $permissionCount = $role->permissions()->count();

        DB::transaction(function () use ($role, $name, $permissionCount, $audit): void {
            $role->permissions()->detach();
            $role->delete();

            $audit->log('role.delete', $role, 'Role deleted', [
                'role' => $name,
                'permission_count' => $permissionCount,
            ]);
        });

        return redirect()
            ->route('admin.lms.roles.index')
            ->with('success', __('lms_admin.roles.notices.deleted', ['role' => $name]));
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateRole(Request $request, ?Role $role = null): array
    {
        return $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('roles', 'name')->ignore($role?->getKey()),
            ],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'max:190'],
        ], [
            'name.required' => __('lms_admin.roles.errors.name_required'),
            'name.unique' => __('lms_admin.roles.errors.name_unique'),
            'name.max' => __('lms_admin.roles.errors.name_max'),
            'permissions.*.string' => __('lms_admin.roles.errors.permissions_invalid'),
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return list<string>
     */
    protected function requestedPermissions(array $validated): array
    {
        $permissions = $validated['permissions'] ?? [];
        $permissions = is_array($permissions) ? $permissions : [];

        return array_values(array_unique(array_filter(
            array_map(fn ($value): string => is_scalar($value) ? trim((string) $value) : '', $permissions),
            fn (string $value): bool => $value !== ''
        )));
    }

    /**
     * Validate requested permission names and resolve the guard that should be
     * used for the role's permission pivot rows.
     *
     * @param  list<string>  $requested
     * @return array{guard: string, names: list<string>}
     */
    protected function resolvePermissions(array $requested, ?string $preferredGuard): array
    {
        $defaultGuard = (string) config('auth.defaults.guard', 'web');
        $preferred = $preferredGuard ?: $defaultGuard;

        if ($requested === []) {
            return ['guard' => $preferred, 'names' => []];
        }

        $rows = PermissionModel::query()
            ->whereIn('name', $requested)
            ->get(['name', 'guard_name']);

        $existingNames = $rows->pluck('name')->unique()->values()->all();
        $unknown = array_values(array_diff($requested, $existingNames));

        if ($unknown !== []) {
            throw ValidationException::withMessages([
                'permissions' => __('lms_admin.roles.errors.unknown_permissions', [
                    'names' => implode(', ', $unknown),
                ]),
            ]);
        }

        $guards = $rows->pluck('guard_name')->unique()->values();
        $guard = $preferredGuard !== null && $guards->contains($preferredGuard)
            ? $preferredGuard
            : ($guards->contains($defaultGuard) ? $defaultGuard : (string) ($guards->first() ?: $defaultGuard));

        $allowed = $rows->where('guard_name', $guard)->pluck('name')->unique()->values()->all();

        return [
            'guard' => $guard,
            'names' => array_values(array_intersect($requested, $allowed)),
        ];
    }

    /**
     * @return list<array{key: string, label: string, permissions: list<string>}>
     */
    protected function permissionGroups(): array
    {
        $names = PermissionModel::query()
            ->orderBy('name')
            ->pluck('name')
            ->unique()
            ->values()
            ->all();

        $groups = [];

        foreach ($names as $name) {
            $name = (string) $name;
            $group = str_contains($name, '.') ? Str::before($name, '.') : 'general';
            $groups[$group][] = $name;
        }

        ksort($groups);

        $result = [];

        foreach ($groups as $key => $permissions) {
            $key = (string) $key;
            $labelKey = 'lms_admin.roles.groups.'.$key;
            $label = Lang::has($labelKey) ? __($labelKey) : strtoupper($key);

            $result[] = [
                'key' => $key,
                'label' => $label,
                'permissions' => $permissions,
            ];
        }

        return $result;
    }
}
