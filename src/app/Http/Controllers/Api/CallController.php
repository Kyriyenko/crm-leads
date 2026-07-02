<?php

namespace App\Http\Controllers\Api;

use App\Enums\CallResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCallRequest;
use App\Http\Resources\CallResource;
use App\Models\Lead;
use App\Services\LeadCallService;
use Illuminate\Http\JsonResponse;

class CallController extends Controller
{
    public function store(Lead $lead, StoreCallRequest $request, LeadCallService $service): JsonResponse
    {
        $data = $request->validated();

        $call = $service->registerCall(
            $lead,
            $data['duration'],
            CallResult::from($data['result']),
            $data['manager_id'],
        );

        $call->setRelation('lead', $lead);

        return CallResource::make($call)->response()->setStatusCode(201);
    }
}
