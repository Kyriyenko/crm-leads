<?php

namespace App\Http\Controllers\Api;

use App\Enums\CallResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCallRequest;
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

        return response()->json([
            'id' => $call->id,
            'lead_id' => $call->lead_id,
            'duration' => $call->duration,
            'result' => $call->result->value,
            'created_at' => $call->created_at,
            'lead_status' => $lead->status->value,
        ], 201);
    }
}
