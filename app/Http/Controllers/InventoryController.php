<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        // Retrieve the authenticated user's inventory with related item details
        $inventory = $request->user()
            ->inventory()
            ->with('item:id,name,price,effect_type,duration_minutes')
            ->where('quantity', '>', 0)
            ->orderBy('id')
            ->get(['id', 'item_id', 'quantity']);

        return response()->json([
            'data' => $inventory,
        ]);
    }
}
