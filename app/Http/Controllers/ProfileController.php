<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function edit()
    {
        return view('profile.edit', ['user' => auth()->user()]);
    }

    public function update(Request $request)
    {
        $user = auth()->user();
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:32',
            'designation' => 'nullable|string|max:255',
            'department' => 'nullable|string|max:255',
        ]);
        $user->update($data);

        return back()->with('success', 'Profile updated.');
    }
}