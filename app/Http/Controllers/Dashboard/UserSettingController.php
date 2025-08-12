<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;

class UserSettingController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        
        return view('dashboard.user_setting.index', compact('user'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'password' => 'nullable|string|min:8|confirmed',
        ]);

        $user = Auth::user();
        
        $user->name = $request->input('name');
        
        if ($request->filled('password')) {
            $user->password = bcrypt($request->input('password'));
        }
        
        $user->save();

        Auth::user()->name = $user->name;
        session(['name' => $user->name]);

        return redirect()->route('profile')->with('toast_success', 'Pengaturan akun berhasil diperbarui.');
    }
}
