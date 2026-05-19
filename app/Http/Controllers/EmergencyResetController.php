<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class EmergencyResetController extends Controller
{
    public function __construct()
    {
        // No auth middleware — guarded by token + env flag
    }

    public function show(Request $request)
    {
        $this->gate($request);
        return view('emergency-reset');
    }

    public function reset(Request $request)
    {
        $this->gate($request);

        $validated = $request->validate([
            'email'    => ['required', 'email', 'exists:users,email'],
            'password' => ['required', 'min:8'],
        ]);

        User::where('email', $validated['email'])
            ->update(['password' => Hash::make($validated['password'])]);

        $this->log($request->ip(), $validated['email'], 'success');

        return redirect()->route('login')->with('status', 'Password berhasil direset.');
    }

    private function gate(Request $request): void
    {
        $enabled = env('EMERGENCY_RESET_ENABLED', false);
        $token   = env('EMERGENCY_RESET_TOKEN', '');

        if (!$enabled || !$token || $request->input('token') !== $token) {
            abort(404);
        }
    }

    private function log(string $ip, string $email, string $action): void
    {
        $msg = '[' . now()->format('Y-m-d H:i:s') . '] IP: ' . $ip . ' | Email: ' . $email . ' | Action: ' . $action;
        file_put_contents(storage_path('logs/emergency.log'), $msg . PHP_EOL, FILE_APPEND);
    }
}
