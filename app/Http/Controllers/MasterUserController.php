<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class MasterUserController extends Controller
{
    public function index()
    {
        $admins = User::query()->where('staff', true)
            ->whereRaw('LOWER(email) <> ?', [User::DEVELOPER_EMAIL])
            ->latest('id')->paginate(20);

        return view('portal.staff-users', compact('admins'));
    }

    public function store(Request $request)
    {
        $request->merge(['email' => mb_strtolower((string) $request->string('email'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'email' => ['required', 'email', 'max:100', Rule::notIn([User::DEVELOPER_EMAIL]), 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', Password::min(12)],
        ], [], ['name' => 'nama', 'password' => 'kata sandi']);

        $admin = new User($data);
        $admin->staff = true;
        $admin->email_verified_at = now();
        $admin->save();

        return to_route('staff.users')->with('status', 'Akun admin dibuat dan bisa masuk melalui portal.');
    }
}
