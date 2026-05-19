<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PengaturanController extends Controller
{
    public function index()
    {
        $users = User::orderBy('created_at')->get();
        return view('pengaturan.index', compact('users'));
    }

    public function storeUser(Request $request)
    {
        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'unique:users,email'],
            'password' => ['required', Password::min(8)->letters()->numbers()],
            'role'     => ['required', 'in:admin,staff'],
        ]);

        User::create([
            'name'     => $validated['name'],
            'email'    => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role'     => $validated['role'],
        ]);

        return redirect()->route('pengaturan.index')->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function resetPassword(Request $request, int $id)
    {
        $validated = $request->validate([
            'password' => ['required', Password::min(8)->letters()->numbers()],
        ]);

        User::findOrFail($id)->update([
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->route('pengaturan.index')->with('success', 'Password berhasil direset.');
    }
}
