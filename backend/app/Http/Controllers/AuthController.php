<?php
namespace App\Http\Controllers;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller {
    public function register(Request $r) {
        $d = $r->validate([
            'name'     => 'required|string|max:100',
            'email'    => 'required|email|unique:users',
            'password' => 'required|min:6',
        ]);
        $u = User::create($d)->fresh(); // role otomatis "pelanggan"
        return response()->json(['token' => $u->createToken('app')->plainTextToken, 'user' => $u], 201);
    }

    public function login(Request $r) {
        $r->validate(['email' => 'required|email', 'password' => 'required']);
        $u = User::where('email', $r->email)->first();
        if (!$u || !Hash::check($r->password, $u->password)) {
            return response()->json(['message' => 'Email atau password salah.'], 422);
        }
        return ['token' => $u->createToken('app')->plainTextToken, 'user' => $u];
    }

    public function logout(Request $r) {
        $r->user()->currentAccessToken()->delete();
        return ['message' => 'Berhasil keluar.'];
    }
}
