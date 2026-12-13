<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Church\Congregation;
use App\Models\Church\Giving;
use App\Models\Church\Member;
use App\Models\Entity;
use App\Services\Church\ChurchGivingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChurchApiController extends Controller
{
    public function overview(Request $request): JsonResponse
    {
        $churchEntity = Entity::where('code', 'CHURCH')->firstOrFail();
        abort_unless(in_array($churchEntity->id, $request->user()->accessibleEntityIds(), true), 403);

        return response()->json([
            'congregations' => Congregation::withCount('members')->withSum('givings', 'amount')->get(),
            'total_members' => Member::where('membership_status', 'active')->count(),
            'recent_givings' => Giving::with(['congregation:id,code,name', 'member:id,member_number,first_name,last_name'])
                ->latest('given_date')
                ->take(20)
                ->get(),
        ]);
    }

    public function recordGiving(Request $request, ChurchGivingService $givingService): JsonResponse
    {
        $churchEntity = Entity::where('code', 'CHURCH')->firstOrFail();
        abort_unless($request->user()->canPostToEntity($churchEntity->id), 403);

        $validated = $request->validate([
            'congregation_id' => ['required', 'integer'],
            'member_id' => ['nullable', 'integer'],
            'pledge_id' => ['nullable', 'integer'],
            'reference_number' => ['required', 'string', 'max:50', 'unique:church_pgsql.givings,reference_number'],
            'category' => ['required', 'in:tithe,offering,thanksgiving,welfare,project_pledge,missions'],
            'payment_method' => ['required', 'in:mpesa,cash,bank_transfer,cheque'],
            'amount' => ['required', 'numeric', 'min:1'],
            'given_date' => ['required', 'date'],
        ]);

        $giving = $givingService->recordGiving($validated);

        return response()->json(['data' => $giving], 201);
    }
}
