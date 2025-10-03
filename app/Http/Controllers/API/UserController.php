<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Role;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    use ApiResponse;

    // Assign Roles to User
    public function assignRoles(Request $request, User $user)
    {
        $request->validate([
            'roles' => 'required|array',
            'roles.*' => 'exists:roles,id',
        ]);

        $user->roles()->sync($request->roles);

        return $this->successResponse($user->load('roles'), 'Roles assigned successfully');
    }

    public function index()
    {

            $users = User::all();
    return response()->json($users);
        // $users = User::with('roles')->get();

        // dd($users);
        // return $this->successResponse($users, 'Users retrieved successfully');
    }

    public function show(User $user)
    {
        return $this->successResponse($user->load('roles'), 'User retrieved successfully');
    }
}
