<?php

namespace App\Services;

use App\Enums\CallResult;
use App\Enums\LeadStatus;
use App\Models\Call;
use App\Models\Lead;

class LeadCallService
{
    public function registerCall(Lead $lead, int $duration, CallResult $result, int $managerId): Call
    {
        if ($lead->manager_id === null) {
            $lead->manager_id = $managerId;
        }

        $isFirstCall = $lead->calls()->count() === 0;

        $call = $lead->calls()->create([
            'duration' => $duration,
            'result' => $result,
        ]);

        if ($isFirstCall && $lead->status === LeadStatus::New) {
            $lead->status = LeadStatus::InProgress;
        }

        if ($result === CallResult::Success) {
            $lead->status = LeadStatus::Won;
        } elseif ($this->lastThreeCallsAreNoAnswer($lead)) {
            $lead->status = LeadStatus::Lost;
        }

        $lead->save();

        return $call;
    }

    private function lastThreeCallsAreNoAnswer(Lead $lead): bool
    {
        $lastThree = $lead->calls()->latest('id')->limit(3)->pluck('result');

        return $lastThree->count() === 3
            && $lastThree->every(fn (CallResult $result) => $result === CallResult::NoAnswer);
    }
}
