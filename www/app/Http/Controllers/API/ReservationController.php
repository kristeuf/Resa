<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ReservationController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Reservation::all());
    }

    public function show(Reservation $reservation): JsonResponse
    {
        return response()->json($reservation);
    }

    public function store(Request $request): JsonResponse
    {
\Log::info('Payload reçu:', $request->all());
        $validated = $request->validate([
            'first_name'     => 'required|string|max:100',
            'last_name'      => 'required|string|max:100',
            'email'          => 'email|max:191',
            'phone'          => 'required|string|max:50',
            'purchase_order' => 'nullable|string|max:191',
            'product_id'     => 'required|exists:products,id',
            'created_by'     => 'required|exists:users,id',
            'status'         => 'required|in:A_contacte,Accompte_valide,Disponible,annulee,livree',
        ]);

        $reservation = Reservation::create($validated);

        return response()->json($reservation, 201);
    }

    public function update(Request $request, Reservation $reservation): JsonResponse
    {
        $validated = $request->validate([
            'first_name'     => 'sometimes|string|max:100',
            'last_name'      => 'sometimes|required|string|max:100',
            'email'          => 'sometimes|email|max:191',
            'phone'          => 'sometimes|required|string|max:50',
            'purchase_order' => 'nullable|string|max:191',
            'product_id'     => 'sometimes|required|exists:products,id',
            'created_by'     => 'sometimes|required|exists:users,id',
            'status'         => 'sometimes|required|in:A_contacte,Accompte_valide,Disponible,annulee,livree',
        ]);

        $reservation->update($validated);

        return response()->json($reservation);
    }
}
