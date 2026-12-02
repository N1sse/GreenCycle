<?php

namespace App\Http\Controllers;

use App\Models\Item;
use Illuminate\Http\JsonResponse;

class ItemController extends Controller
{
    public function index(): JsonResponse
    {
        // Retrieve all items from the database and return as a JSON response
        return response()->json([
            'data' => Item::query()
                ->orderBy('id')
                ->get([
                    'id',
                    'name',
                    'price',
                    'effect_type',
                    'duration_minutes',
                ]),
        ]);
    }
}
