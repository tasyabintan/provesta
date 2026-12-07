<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReviewScreeningRequest;
use App\Http\Requests\StoreScreeningRequest;
use App\Models\BuyerScreening;
use App\Services\ScreeningService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ScreeningController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->can('screenings.manage') || $user->can('screenings.own'), 403);
        $query = BuyerScreening::query()->with('buyer');
        if (!$user->can('screenings.manage')) {
            $query->whereHas('buyer', fn ($q) => $q->where('user_id', $user->id));
        }
        return response()->json($query->latest('id')->paginate(15));
    }

    public function store(StoreScreeningRequest $request, ScreeningService $service): JsonResponse
    {
        return response()->json($service->submit($request->user(), $request->validated()), 201);
    }

    public function review(ReviewScreeningRequest $request, BuyerScreening $screening, ScreeningService $service): JsonResponse
    {
        return response()->json($service->review($request->user(), $screening, $request->validated()));
    }
}
