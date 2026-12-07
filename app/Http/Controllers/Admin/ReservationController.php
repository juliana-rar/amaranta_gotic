<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Reservation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReservationController extends Controller
{
    public function updateStatus(Request $request, Reservation $reservation): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:pendiente,confirmada,cancelada,completada',
        ]);

        $reservation->update($validated);

        if ($request->expectsJson()) {
            return response()->json(['status' => $reservation->status]);
        }

        return back()->with('saved', 'Estado de la reserva actualizado.');
    }

    public function updateContactCount(Request $request, Reservation $reservation): JsonResponse
    {
        $validated = $request->validate([
            'contact_count' => 'required|integer|min:0|max:999',
        ]);

        $reservation->update($validated);

        return response()->json(['contact_count' => $reservation->contact_count]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'client_id' => 'nullable|exists:clients,id',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:150',
            'date' => 'required|date',
            'time' => ['required', 'regex:/^(?:[01]\d|2[0-3]):[0-5]\d$/'],
            'party_size' => 'required|integer|min:1|max:100',
            'children_count' => 'required|integer|min:0|max:100',
            'high_chair_count' => 'required|integer|min:0|max:100',
            'occasion' => 'nullable|in:cumpleanos,aniversario,cena_empresa,celebracion,comunion,otro',
            'comments' => 'nullable|string|max:2000',
        ]);

        DB::transaction(function () use ($validated): void {
            $client = ! empty($validated['client_id'])
                ? Client::findOrFail($validated['client_id'])
                : null;

            if (! $client) {
                $clientQuery = Client::query();
                $phone = trim((string) ($validated['phone'] ?? ''));

                if ($phone !== '') {
                    $client = $clientQuery->where('phone', $phone)->first();
                }

                if (! $client) {
                    $clientQuery = Client::query()->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($validated['customer_name']))]);
                    $phone !== '' ? $clientQuery->where('phone', $phone) : $clientQuery->whereNull('phone');
                    $client = $clientQuery->first();
                }

                $client ??= new Client();
            }

            $client->name = $validated['customer_name'];
            $client->phone = $validated['phone'] ?? null;
            if (filled($validated['email'] ?? null)) {
                $client->email = $validated['email'];
            }
            $client->save();

            $reservationData = collect($validated)->except('email')->all();
            $reservationData['client_id'] = $client->id;
            Reservation::create($reservationData + ['status' => 'pendiente']);
        });

        return redirect()->route('admin.calendar', ['mes' => substr($validated['date'], 0, 7)])
            ->with('saved', 'Reserva creada correctamente.');
    }

    public function update(Request $request, Reservation $reservation): RedirectResponse
    {
        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:30',
            'date' => 'required|date',
            'time' => ['required', 'regex:/^(?:[01]\d|2[0-3]):[0-5]\d$/'],
            'party_size' => 'required|integer|min:1|max:100',
            'children_count' => 'required|integer|min:0|max:100',
            'high_chair_count' => 'required|integer|min:0|max:100',
            'status' => 'required|in:pendiente,confirmada,cancelada,completada',
            'occasion' => 'nullable|in:cumpleanos,aniversario,cena_empresa,celebracion,comunion,otro',
            'comments' => 'nullable|string|max:2000',
        ]);

        $reservation->update($validated);

        return back()->with('saved', 'Información de la reserva actualizada.');
    }

    public function destroy(Reservation $reservation): RedirectResponse
    {
        $reservation->delete();

        return back()->with('saved', 'Reserva eliminada.');
    }
}
