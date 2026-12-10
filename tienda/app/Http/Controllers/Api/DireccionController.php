<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DireccionRequest;
use App\Http\Resources\DireccionResource;
use App\Models\Direccion;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DireccionController extends Controller
{
    private const LIMITE_DIRECCIONES = 10;

    public function index(Request $request): JsonResponse
    {
        return $this->respuesta($request->user()->direcciones()->orderByDesc('is_default')->latest()->get());
    }

    public function store(DireccionRequest $request): JsonResponse
    {
        DB::transaction(function () use ($request) {
            $user = $this->bloquearUsuario($request->user());
            $direcciones = $user->direcciones();

            if ($direcciones->count() >= self::LIMITE_DIRECCIONES) {
                throw ValidationException::withMessages([
                    'direcciones' => ['No puedes registrar más de 10 direcciones.'],
                ]);
            }

            $datos = $request->safe()->except('is_default');
            $datos['pais'] = 'Perú';
            $datos['codigo_postal'] = null;
            $esPredeterminada = $direcciones->doesntExist() || $request->boolean('is_default');

            if ($esPredeterminada) {
                $direcciones->update(['is_default' => false]);
            }

            return $direcciones->create([
                ...$datos,
                'is_default' => $esPredeterminada,
            ]);
        });

        return $this->respuesta($request->user()->direcciones()->orderByDesc('is_default')->latest()->get(), 201);
    }

    public function update(DireccionRequest $request, int $id): JsonResponse
    {
        DB::transaction(function () use ($request, $id) {
            $user = $this->bloquearUsuario($request->user());
            $direccion = $user->direcciones()->whereKey($id)->lockForUpdate()->firstOrFail();
            $datos = $request->safe()->except('is_default');
            $datos['pais'] = 'Perú';
            $datos['codigo_postal'] = null;
            $esPredeterminada = $request->has('is_default')
                ? $request->boolean('is_default')
                : $direccion->is_default;

            if ($esPredeterminada) {
                $user->direcciones()->whereKeyNot($direccion->id)->update(['is_default' => false]);
            }

            $direccion->update([...$datos, 'is_default' => $esPredeterminada]);
        });

        return $this->respuesta($request->user()->direcciones()->orderByDesc('is_default')->latest()->get());
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        DB::transaction(function () use ($request, $id) {
            $user = $this->bloquearUsuario($request->user());
            $direccion = $user->direcciones()->whereKey($id)->lockForUpdate()->firstOrFail();
            $eraPredeterminada = $direccion->is_default;
            $direccion->delete();

            if ($eraPredeterminada) {
                $siguiente = $user->direcciones()->latest()->orderByDesc('id')->first();
                $siguiente?->update(['is_default' => true]);
            }
        });

        return $this->respuesta($request->user()->direcciones()->orderByDesc('is_default')->latest()->get());
    }

    public function makeDefault(Request $request, int $id): JsonResponse
    {
        DB::transaction(function () use ($request, $id) {
            $user = $this->bloquearUsuario($request->user());
            $direccion = $user->direcciones()->whereKey($id)->lockForUpdate()->firstOrFail();
            $user->direcciones()->whereKeyNot($direccion->id)->update(['is_default' => false]);
            $direccion->update(['is_default' => true]);
        });

        return $this->respuesta($request->user()->direcciones()->orderByDesc('is_default')->latest()->get());
    }

    private function bloquearUsuario(User $user): User
    {
        return User::query()->lockForUpdate()->findOrFail($user->id);
    }

    private function respuesta($direcciones, int $status = 200): JsonResponse
    {
        $data = $direcciones->map(fn (Direccion $direccion) => (new DireccionResource($direccion))->resolve(request()))->values();

        return response()->json(['data' => $data], $status);
    }
}
