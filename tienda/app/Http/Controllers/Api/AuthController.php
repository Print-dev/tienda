<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = new User($request->safe()->only([
            'name',
            'email',
            'numerocel',
            'tipodocumento',
            'numdocumento',
        ]));
        $user->password = $request->validated('password');
        $user->rol = 'cliente';
        $user->estado = 'activo';
        $user->save();

        // USAMOS GUARD YA QUE LARAVEL requiere que se use un guard para iniciar sesión al usuario recién registrado y generar una sesión para él.
        // guard web es el que se usa para la autenticación de usuarios en la aplicación web, mientras que el guard sanctum es utilizado para la autenticación de API. En este caso, se está utilizando el guard web para iniciar sesión al usuario recién registrado y generar una sesión para él.
        //4. Laravel mantiene esa sesión mediante cookies.
        // 1. El usuario ya puede acceder a sus endpoints privados sin iniciar sesión nuevamente.
        Auth::guard('web')->login($user); //  login($user) le indica al guard que ese usuario acaba de autenticarse.
        $request->session()->regenerate();

        return (new UserResource($user))
            ->response()
            ->setStatusCode(201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = [
            'email' => $request->validated('email'),
            'password' => $request->validated('password'),
            'estado' => 'activo',
        ];

        if (! Auth::guard('web')->attempt($credentials, $request->boolean('remember'))) {
            return response()->json(['message' => 'El correo o la contraseña no son correctos.'], 422);
        }

        $request->session()->regenerate();

        return (new UserResource($request->user('web')))->response();
    }

    public function me(Request $request): JsonResponse
    {
        return (new UserResource($request->user('sanctum')))
            ->response()
            ->setStatusCode(200);
    }

    public function logout(Request $request): \Illuminate\Http\Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }
}
