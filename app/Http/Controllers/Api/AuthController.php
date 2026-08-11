<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * API Login - Sanctum Token Üretme
     */
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required'    => 'E-posta adresi zorunludur.',
            'email.email'       => 'Geçerli bir e-posta adresi giriniz.',
            'password.required' => 'Şifre alanı zorunludur.',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => 'Geçersiz e-posta adresi veya şifre.',
            ], 401);
        }

        // Sanctum API Token üret
        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'message' => 'Giriş başarılı.',
            'token'   => $token,
            'user'    => new UserResource($user),
        ], 200);
    }

    /**
     * API Logout - Mevcut Token'ı Silme
     */
    public function logout(Request $request): JsonResponse
    {
        // Kullanıcının mevcut erişim token'ını sil
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Çıkış yapıldı. Token iptal edildi.',
        ], 200);
    }
}
