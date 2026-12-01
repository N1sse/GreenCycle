<?php

namespace App\Http\Controllers;

use App\Models\Inventory;
use App\Models\Item;
use App\Models\Tree;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class UseItemController extends Controller
{
    public function use(Request $request, Item $item): JsonResponse
    {
        // Comprobar que el usuario esté autenticado.
        if (! $request->user()) {
            return response()->json([
                'message' => 'No estás autenticado.',
            ], 401);
        }

        // Validar que se haya enviado el ID del árbol.
        $validated = $request->validate([
            'tree_id' => ['required', 'integer', 'exists:trees,id'],
        ]);

        return DB::transaction(function () use ($request, $item, $validated) {

            // Bloquear primero al usuario.
            $user = User::whereKey($request->user()->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Después bloquear el árbol.
            $tree = Tree::whereKey($validated['tree_id'])
                ->lockForUpdate()
                ->firstOrFail();

            // Comprobar que el árbol pertenezca al usuario.
            Gate::authorize('care', $tree);

            // Comprobar que el árbol pueda recibir objetos.
            if (in_array($tree->status, ['DEAD', 'MATURE', 'HARVESTED'])) {
                return response()->json([
                    'message' => 'Este árbol no puede recibir objetos.',
                    'status' => $tree->status,
                ], 409);
            }

            // Bloquear el registro del inventario.
            $inventory = Inventory::where('user_id', $user->id)
                ->where('item_id', $item->id)
                ->lockForUpdate()
                ->first();

            // Comprobar que el usuario tenga el objeto.
            if (! $inventory || $inventory->quantity < 1) {
                return response()->json([
                    'message' => 'No tienes unidades disponibles de este objeto.',
                ], 409);
            }

            // Implementar el efecto de curación.
            if ($item->effect_type !== 'heal' || $item->duration_minutes !== null) {
                return response()->json([
                    'message' => 'Este tipo de objeto todavía no está implementado.',
                ], 422);
            }

            // Evitar utilizar el objeto si la salud ya está al máximo.
            if ($tree->health >= 100) {
                return response()->json([
                    'message' => 'El árbol ya tiene la salud máxima.',
                ], 409);
            }

            // Recuperar 20 puntos de salud, máximo 100.
            $tree->health = min(100, $tree->health + 20);
            $tree->save();

            // Descontar una unidad del inventario.
            $inventory->quantity--;
            $inventory->save();

            return response()->json([
                'message' => '¡Objeto utilizado correctamente!',
                'effect' => 'heal',
                'health' => $tree->health,
                'remaining_quantity' => $inventory->quantity,
            ], 200);
        });
    }
}
