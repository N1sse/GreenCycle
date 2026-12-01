<?php

namespace App\Http\Controllers;

use App\Http\Resources\TreeResource;
use App\Models\Tree;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class TreeHarvestController extends Controller
{
    public function harvest(Request $request, Tree $tree): JsonResponse
    {
        return DB::transaction(function () use ($request, $tree) {

            // Bloquear primero al usuario.
            $user = User::whereKey($request->user()->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Después bloquear el árbol.
            $tree = Tree::whereKey($tree->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Comprobar que el árbol pertenece al usuario.
            Gate::authorize('harvest', $tree);

            // Solo se pueden cosechar árboles maduros.
            if ($tree->status !== 'MATURE') {
                return response()->json([
                    'message' => 'Este árbol todavía no está listo para cosechar.',
                    'status' => $tree->status,
                ], 409);
            }

            // Evitar cosechar el mismo árbol dos veces.
            if ($tree->harvested_at !== null) {
                return response()->json([
                    'message' => 'Este árbol ya fue cosechado.',
                ], 409);
            }

            // Obtener las monedas correspondientes a la semilla.
            $tree->load('seedType');

            $reward = $tree->seedType->harvest_reward;

            // Marcar el árbol como cosechado.
            $tree->harvested_at = now();
            $tree->status = 'HARVESTED';
            $tree->save();

            // Agregar las monedas al usuario.
            $user->coins += $reward;
            $user->save();

            return response()->json([
                'message' => '¡Árbol cosechado correctamente!',
                'coins_earned' => $reward,
                'coins_balance' => $user->coins,
                'tree' => new TreeResource($tree),
            ], 200);
        });
    }
}

