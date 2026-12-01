<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateExceptionRequest;
use App\Http\Resources\ExceptionResource;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\JsonResponse;

class ExceptionApiController extends Controller
{
    public function update(
        UpdateExceptionRequest $request,
        ShipmentException $exception,
        ExceptionService $service,
    ): JsonResponse {
        $exception = $service->update($exception, $request->validated(), $request->user());

        return (new ExceptionResource($exception->load(['reporter', 'resolver'])))
            ->additional(['message' => 'Exception updated.'])
            ->response()
            ->setStatusCode(200);
    }
}
