<?php

namespace App\Http\Controllers;

use App\Models\Inventory;
use App\Models\Item;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PurchaseController extends Controller
{
    public function store(Request $request, Item $item): JsonResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:100'],
            'idempotency_key' => ['required', 'uuid'],
        ]);

        return DB::transaction(function () use ($request, $item, $validated) {
            // Lock the user before checking balance.
            $user = User::whereKey($request->user()->id)
                ->lockForUpdate()
                ->firstOrFail();

            $key = strtolower($validated['idempotency_key']);
            $quantity = (int) $validated['quantity'];

            // Return the existing purchase on retries.
            $existing = Purchase::where('user_id', $user->id)
                ->where('idempotency_key', $key)
                ->first();

            if ($existing) {
                if (
                    $existing->item_id !== $item->id
                    || $existing->quantity !== $quantity
                ) {
                    return response()->json([
                        'message' => 'La clave ya corresponde a otra compra.',
                    ], 409);
                }

                return response()->json([
                    'message' => 'Esta compra ya fue procesada.',
                    'data' => $existing,
                ], 200);
            }

            // Read and lock the current catalog price.
            $catalogItem = Item::whereKey($item->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($catalogItem->price < 0) {
                return response()->json([
                    'message' => 'El artículo tiene un precio inválido.',
                ], 409);
            }

            // Keep totals within the database integer range.
            if ($catalogItem->price > intdiv(2147483647, $quantity)) {
                return response()->json([
                    'message' => 'El total de la compra supera el límite permitido.',
                ], 422);
            }

            $total = $catalogItem->price * $quantity;

            if ($user->coins < $total) {
                return response()->json([
                    'message' => 'No tienes monedas suficientes.',
                ], 409);
            }

            // Lock inventory before updating its quantity.
            $inventory = Inventory::where('user_id', $user->id)
                ->where('item_id', $catalogItem->id)
                ->lockForUpdate()
                ->first();

            if (
                $inventory
                && $inventory->quantity > 2147483647 - $quantity
            ) {
                return response()->json([
                    'message' => 'El inventario supera el límite permitido.',
                ], 409);
            }

            $inventory ??= new Inventory([
                'user_id' => $user->id,
                'item_id' => $catalogItem->id,
                'quantity' => 0,
            ]);

            $user->coins -= $total;
            $user->save();

            $inventory->quantity += $quantity;
            $inventory->save();

            // Store the historical purchase price.
            $purchase = Purchase::create([
                'user_id' => $user->id,
                'item_id' => $catalogItem->id,
                'quantity' => $quantity,
                'unit_price' => $catalogItem->price,
                'total' => $total,
                'idempotency_key' => $key,
            ]);

            return response()->json([
                'message' => 'Compra realizada correctamente.',
                'data' => $purchase,
                'coins' => $user->coins,
                'inventory_quantity' => $inventory->quantity,
            ], 201);
        });
    }
}
