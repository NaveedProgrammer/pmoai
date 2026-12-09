<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index()
    {
        return redirect()->route('settings.index', ['tab' => 'users']);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:8',
            'role_id' => 'required|exists:roles,id',
            'designation' => 'nullable|string',
            'department' => 'nullable|string',
            'is_active' => 'nullable|boolean',
        ]);
        $role = Role::findOrFail($data['role_id']);
        $data['password'] = Hash::make($data['password']);
        $data['role'] = $role->slug;
        $data['is_active'] = $request->boolean('is_active', true);
        User::create($data);

        return back()->with('success', 'User created.');
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', Rule::unique('users')->ignore($user->id)],
            'role_id' => 'required|exists:roles,id',
            'designation' => 'nullable|string',
            'department' => 'nullable|string',
            'is_active' => 'nullable|boolean',
            'password' => 'nullable|min:8',
        ]);
        $role = Role::findOrFail($data['role_id']);
        $data['role'] = $role->slug;
        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }
        $data['is_active'] = $request->boolean('is_active', true);
        $user->update($data);

        return back()->with('success', 'User updated.');
    }
}