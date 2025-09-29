<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class RoleController extends Controller
{
    use ApiResponse;

    public function index()
    {
        $roles = Role::with('permissions')->get();
        return $this->successResponse($roles, 'Roles retrieved successfully');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|unique:roles,name',
            'description' => 'nullable|string',
        ]);

        $role = Role::create($request->all());
        return $this->successResponse($role, 'Role created successfully', 201);
    }

    public function show(Role $role)
    {
        $role->load('permissions');
        return $this->successResponse($role, 'Role retrieved successfully');
    }

    public function update(Request $request, Role $role)
    {
        $request->validate([
            'name' => 'required|unique:roles,name,'.$role->id,
            'description' => 'nullable|string',
        ]);

        $role->update($request->all());
        return $this->successResponse($role, 'Role updated successfully');
    }

    public function destroy(Role $role)
    {
        $role->delete();
        return $this->successResponse(null, 'Role deleted successfully');
    }

    // Assign Permissions to Role
    public function assignPermissions(Request $request, Role $role)
    {
        $request->validate([
            'permissions' => 'required|array',
            'permissions.*' => 'exists:permissions,id',
        ]);

        $role->permissions()->sync($request->permissions);
        return $this->successResponse($role->load('permissions'), 'Permissions assigned successfully');
    }
}
