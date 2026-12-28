<?php

namespace Modules\Lms\Tests\Feature\Admin;

use Digbly\Core\Models\Permission as PermissionModel;
use Digbly\Core\Models\Role;
use Modules\Lms\Models\AuditLog;
use Spatie\Permission\PermissionRegistrar;

class RolesTest extends TestCase
{
    private function permission(string $name, ?string $guard = null): PermissionModel
    {
        $guard ??= (string) config('auth.defaults.guard', 'web');

        $permission = PermissionModel::query()->firstOrCreate([
            'name' => $name,
            'guard_name' => $guard,
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $permission;
    }

    /**
     * @param  list<string>  $permissions
     */
    private function role(string $name, array $permissions = []): Role
    {
        $guard = (string) config('auth.defaults.guard', 'web');

        foreach ($permissions as $permission) {
            $this->permission($permission, $guard);
        }

        $role = Role::query()->create([
            'name' => $name,
            'guard_name' => $guard,
        ]);

        if ($permissions !== []) {
            $role->syncPermissions($permissions);
        }

        return $role;
    }

    public function test_roles_index_renders_roles_with_counts_and_search(): void
    {
        $this->actingAs($this->admin(), 'web');

        $editor = $this->role('Editor Role', ['lms.roles.view', 'lms.roles.update']);
        $this->role('Viewer Role');

        $assigned = $this->user();
        $assigned->assignRole($editor);

        $response = $this->get(route('admin.lms.roles.index'))->assertOk();

        $response->assertSee('Roles & Permissions');
        $response->assertSee('Editor Role');
        $response->assertSee('Viewer Role');

        $roles = $response->viewData('roles');
        $this->assertSame(2, $roles->total());

        $byName = $roles->getCollection()->keyBy('name');

        $this->assertSame(2, (int) $byName['Editor Role']->permissions_count);
        $this->assertSame(1, (int) $byName['Editor Role']->users_count);
        $this->assertSame(0, (int) $byName['Viewer Role']->permissions_count);
        $this->assertSame(0, (int) $byName['Viewer Role']->users_count);

        $search = $this->get(route('admin.lms.roles.index', ['search' => 'Editor']))->assertOk();
        $this->assertSame(1, $search->viewData('roles')->total());
        $search->assertSee('Editor Role');
        $search->assertDontSee('Viewer Role');
    }

    public function test_super_admin_can_create_role_with_permissions_and_audit_log_is_written(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin, 'web');

        $this->permission('lms.roles.view');
        $this->permission('lms.roles.update');

        $response = $this->post(route('admin.lms.roles.store'), [
            'name' => 'Content Manager',
            'permissions' => ['lms.roles.view', 'lms.roles.update'],
        ]);

        $response->assertRedirect(route('admin.lms.roles.index'));
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('success');

        $role = Role::query()->where('name', 'Content Manager')->first();
        $this->assertNotNull($role);
        $this->assertSame((string) config('auth.defaults.guard', 'web'), $role->guard_name);

        $permissions = $role->permissions()->pluck('name')->sort()->values()->all();
        $this->assertSame(['lms.roles.update', 'lms.roles.view'], $permissions);

        $log = AuditLog::query()->where('action', 'role.create')->first();
        $this->assertNotNull($log);
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame('Content Manager', $log->properties['role'] ?? null);
        $this->assertSame(2, $log->properties['permission_count'] ?? null);

        $createForm = $this->get(route('admin.lms.roles.create'))->assertOk();
        $createForm->assertSee('Add role');
        $createForm->assertSee('Learning Marketplace');
        $createForm->assertSee('lms.roles.view');

        $editForm = $this->get(route('admin.lms.roles.edit', $role))->assertOk();
        $editForm->assertSee('Content Manager');
        $this->assertSame(['lms.roles.view', 'lms.roles.update'], array_values(array_intersect(
            ['lms.roles.view', 'lms.roles.update'],
            $editForm->viewData('selectedPermissions')
        )));
    }

    public function test_role_validation_rejects_duplicate_name_and_unknown_permissions(): void
    {
        $this->actingAs($this->admin(), 'web');

        $this->role('Existing Role');

        $this->post(route('admin.lms.roles.store'), [
            'name' => 'Existing Role',
            'permissions' => [],
        ])->assertSessionHasErrors('name');

        $this->post(route('admin.lms.roles.store'), [
            'name' => 'Unknown Permission Role',
            'permissions' => ['lms.roles.view', 'does.not.exist'],
        ])->assertSessionHasErrors('permissions');

        $this->post(route('admin.lms.roles.store'), [
            'name' => '',
            'permissions' => [],
        ])->assertSessionHasErrors('name');

        $this->assertDatabaseMissing('roles', ['name' => 'Unknown Permission Role']);
        $this->assertSame(1, Role::query()->count());
    }

    public function test_super_admin_can_update_role_name_and_permissions(): void
    {
        $this->actingAs($this->admin(), 'web');

        $this->permission('lms.roles.view');
        $this->permission('lms.roles.update');
        $this->permission('lms.courses.view');

        $role = $this->role('Old Role', ['lms.roles.view']);

        $response = $this->put(route('admin.lms.roles.update', $role), [
            'name' => 'New Role',
            'permissions' => ['lms.roles.update', 'lms.courses.view'],
        ]);

        $response->assertRedirect(route('admin.lms.roles.index'));
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('success');

        $role->refresh();
        $this->assertSame('New Role', $role->name);

        $permissions = $role->permissions()->pluck('name')->sort()->values()->all();
        $this->assertSame(['lms.courses.view', 'lms.roles.update'], $permissions);

        $log = AuditLog::query()->where('action', 'role.update')->first();
        $this->assertNotNull($log);
        $this->assertSame('New Role', $log->properties['role'] ?? null);
        $this->assertContains('lms.courses.view', $log->properties['added_permissions'] ?? []);
        $this->assertContains('lms.roles.view', $log->properties['removed_permissions'] ?? []);

        // Updating with the same name is allowed (unique rule ignores self) and clearing works.
        $this->put(route('admin.lms.roles.update', $role), [
            'name' => 'New Role',
            'permissions' => [],
        ])->assertRedirect(route('admin.lms.roles.index'))->assertSessionHasNoErrors();

        $this->assertSame(0, $role->permissions()->count());

        $this->role('Taken Role');

        $this->put(route('admin.lms.roles.update', $role), [
            'name' => 'Taken Role',
            'permissions' => [],
        ])->assertSessionHasErrors('name');

        $this->assertSame('New Role', $role->fresh()->name);
    }

    public function test_role_delete_is_blocked_when_users_are_assigned_and_succeeds_otherwise(): void
    {
        $this->actingAs($this->admin(), 'web');

        $assignedRole = $this->role('Assigned Role', ['lms.roles.view']);
        $user = $this->user();
        $user->assignRole($assignedRole);

        $blocked = $this->delete(route('admin.lms.roles.destroy', $assignedRole));

        $blocked->assertRedirect(route('admin.lms.roles.index'));
        $blocked->assertSessionHas('error');
        $this->assertDatabaseHas('roles', ['id' => $assignedRole->getKey()]);
        $this->assertFalse(AuditLog::query()->where('action', 'role.delete')->exists());

        $freeRole = $this->role('Unassigned Role', ['lms.roles.update']);

        $deleted = $this->delete(route('admin.lms.roles.destroy', $freeRole));

        $deleted->assertRedirect(route('admin.lms.roles.index'));
        $deleted->assertSessionHas('success');
        $this->assertDatabaseMissing('roles', ['id' => $freeRole->getKey()]);
        $this->assertDatabaseMissing('role_has_permissions', ['role_id' => $freeRole->getKey()]);

        $log = AuditLog::query()->where('action', 'role.delete')->first();
        $this->assertNotNull($log);
        $this->assertSame('Unassigned Role', $log->properties['role'] ?? null);
        $this->assertSame(1, $log->properties['permission_count'] ?? null);
    }

    public function test_non_permitted_user_is_forbidden_from_role_management(): void
    {
        $role = $this->role('Protected Role', ['lms.roles.view']);
        $user = $this->user();

        $this->actingAs($user, 'web');

        $this->get(route('admin.lms.roles.index'))->assertForbidden();
        $this->get(route('admin.lms.roles.create'))->assertForbidden();
        $this->get(route('admin.lms.roles.edit', $role))->assertForbidden();
        $this->post(route('admin.lms.roles.store'), ['name' => 'Blocked Role'])->assertForbidden();
        $this->put(route('admin.lms.roles.update', $role), ['name' => 'Renamed'])->assertForbidden();
        $this->delete(route('admin.lms.roles.destroy', $role))->assertForbidden();

        $this->assertDatabaseHas('roles', ['id' => $role->getKey(), 'name' => 'Protected Role']);
        $this->assertDatabaseMissing('roles', ['name' => 'Blocked Role']);
    }

    public function test_user_with_roles_view_only_can_list_but_cannot_mutate_roles(): void
    {
        $viewerRole = $this->role('Role Viewer', ['lms.roles.view']);
        $user = $this->user();
        $user->assignRole($viewerRole);

        $this->actingAs($user, 'web');

        $this->get(route('admin.lms.roles.index'))->assertOk()->assertSee('Role Viewer');
        $this->get(route('admin.lms.roles.create'))->assertForbidden();
        $this->post(route('admin.lms.roles.store'), ['name' => 'Should Not Exist'])->assertForbidden();
        $this->delete(route('admin.lms.roles.destroy', $viewerRole))->assertForbidden();

        $this->assertDatabaseMissing('roles', ['name' => 'Should Not Exist']);
    }
}
