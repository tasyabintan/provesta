<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBuyerRequest;
use App\Models\Buyer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BuyerController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasRole('Departemen Accounting'), 403);
        return response()->json(Buyer::query()->orderBy('id')->paginate(15));
    }

    public function store(StoreBuyerRequest $request): JsonResponse
    {
        $buyer = Buyer::create([...$request->validated(), 'status' => 'active']);
        return response()->json($buyer, 201);
    }

    public function show(Request $request, Buyer $buyer): JsonResponse
    {
        abort_unless($request->user()->hasRole('Departemen Accounting') || $buyer->user_id === $request->user()->id, 403);
        return response()->json($buyer->load('screenings'));
    }
}
