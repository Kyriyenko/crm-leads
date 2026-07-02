<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ManagerLeadResource;
use App\Models\Manager;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ManagerController extends Controller
{
    public function leads(Manager $manager): AnonymousResourceCollection
    {
        $leads = $manager->leads()
            ->withCount('calls')
            ->withSum('calls', 'duration')
            ->get();

        return ManagerLeadResource::collection($leads);
    }
}
