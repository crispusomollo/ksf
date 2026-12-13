<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Entity;
use App\Models\PrayerMtn\Booking;
use App\Models\PrayerMtn\Facility;
use App\Services\PrayerMtn\RetreatBookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PrayerMtnApiController extends Controller
{
    public function overview(Request $request): JsonResponse
    {
        $entity = Entity::where('code', 'PRAYER_MTN')->firstOrFail();
        abort_unless(in_array($entity->id, $request->user()->accessibleEntityIds(), true), 403);

        return response()->json([
            'facilities' => Facility::where('is_active', true)->get(),
            'active_bookings' => Booking::with('facility:id,code,name')
                ->whereIn('status', ['pending', 'confirmed', 'checked_in'])
                ->latest('check_in_date')
                ->get(),
        ]);
    }

    public function createBooking(Request $request, RetreatBookingService $service): JsonResponse
    {
        $entity = Entity::where('code', 'PRAYER_MTN')->firstOrFail();
        abort_unless($request->user()->canPostToEntity($entity->id), 403);

        $validated = $request->validate([
            'facility_id' => ['required', 'integer'],
            'guest_or_group_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'source_entity_code' => ['nullable', 'string', 'max:20'],
            'guests_count' => ['required', 'integer', 'min:1'],
            'check_in_date' => ['required', 'date'],
            'check_out_date' => ['required', 'date', 'after_or_equal:check_in_date'],
        ]);

        return response()->json(['data' => $service->createBooking($validated)], 201);
    }
}
