<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;

class ProfileController extends Controller
{
    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user('sanctum');
        $user->fill($request->safe()->only([
            'name',
            'email',
            'numerocel',
            'tipodocumento',
            'numdocumento',
        ]));
        $user->save();

        return (new UserResource($user->refresh()))
            ->response()
            ->setStatusCode(200);
    }
}
