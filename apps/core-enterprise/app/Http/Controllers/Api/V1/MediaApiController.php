<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Entity;
use App\Models\Media\Campaign;
use App\Models\Media\RateCard;
use App\Services\Media\MediaAdService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MediaApiController extends Controller
{
    public function overview(Request $request): JsonResponse
    {
        $entity = Entity::where('code', 'MEDIA')->firstOrFail();
        abort_unless(in_array($entity->id, $request->user()->accessibleEntityIds(), true), 403);

        return response()->json([
            'rate_cards' => RateCard::where('is_active', true)->get(),
            'active_campaigns' => Campaign::with('rateCard:id,code,name,channel')
                ->whereIn('status', ['scheduled', 'airing'])
                ->latest('start_date')
                ->get(),
        ]);
    }

    public function scheduleCampaign(Request $request, MediaAdService $service): JsonResponse
    {
        $entity = Entity::where('code', 'MEDIA')->firstOrFail();
        abort_unless($request->user()->canManageOperations($entity->id), 403);

        $validated = $request->validate([
            'rate_card_id' => ['required', 'integer'],
            'client_name' => ['required', 'string', 'max:120'],
            'client_phone' => ['nullable', 'string', 'max:30'],
            'source_entity_code' => ['nullable', 'string', 'max:20'],
            'quantity' => ['required', 'integer', 'min:1'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        return response()->json(['data' => $service->scheduleCampaign($validated)], 201);
    }
}
