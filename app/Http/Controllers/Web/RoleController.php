<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\Request;

class RoleController extends Controller
{
      public function index(Request $request)
    {
        $query = Role::with('permissions');

        // Search filter
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $roles = $query->get();

        // Calculate statistics
        $totalRoles = $roles->count();
        $allPermissionIds = $roles->pluck('permissions')->flatten()->pluck('id')->unique();
        $totalPermissions = $allPermissionIds->count();

        return view('roles.index', compact('roles', 'totalRoles', 'totalPermissions'));
    }

    /**
     * Show the form for creating a new role.
     */
    public function create()
    {
        return view('roles.create');
    }

    /**
     * Store a newly created role.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:roles',
            'description' => 'nullable|string',
        ]);

        Role::create($validated);

        return redirect()->route('roles.index')
            ->with('success', 'Role created successfully');
    }

    /**
     * Show the form for editing the specified role.
     */
    public function edit(Role $role)
    {
        return view('roles.edit', compact('role'));
    }

    /**
     * Update the specified role.
     */
    public function update(Request $request, Role $role)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:roles,name,' . $role->id,
            'description' => 'nullable|string',
        ]);

        $role->update($validated);

        return redirect()->route('roles.index')
            ->with('success', 'Role updated successfully');
    }

    /**
     * Remove the specified role.
     */
    public function destroy(Role $role)
    {
        // Prevent deletion of system roles if needed
        if (in_array($role->name, ['Admin', 'Super Admin'])) {
            return redirect()->route('roles.index')
                ->with('error', 'Cannot delete system role');
        }

        $role->delete();

        return redirect()->route('roles.index')
            ->with('success', 'Role deleted successfully');
    }

    /**
     * Show the form for managing permissions.
     */
    public function permissions(Role $role)
    {
        $allPermissions = Permission::all();
        $assignedPermissions = $role->permissions->pluck('id')->toArray();

        return view('roles.permissions', compact('role', 'allPermissions', 'assignedPermissions'));
    }

    /**
     * Update role permissions.
     */
    public function updatePermissions(Request $request, Role $role)
    {
        $validated = $request->validate([
            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,id',
        ]);

        $permissions = $validated['permissions'] ?? [];
        $role->permissions()->sync($permissions);

        return redirect()->route('roles.index')
            ->with('success', 'Permissions assigned successfully');
    }
}
