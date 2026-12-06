<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReservationController extends Controller
{
    public function index(): View
    {
        $today = now()->toDateString();
        $reservations = Reservation::orderByDesc('date')->orderByDesc('time')->get();

        return view('admin.reservations', [
            'reservations' => $reservations,
            'today' => $today,
            'stats' => [
                'total' => $reservations->count(),
                'pending' => $reservations->where('status', 'pendiente')->count(),
                'confirmed' => $reservations->where('status', 'confirmada')->count(),
                'today' => $reservations->filter(fn (Reservation $reservation) => $reservation->date->toDateString() === $today)->count(),
                'upcoming_guests' => $reservations
                    ->filter(fn (Reservation $reservation) => $reservation->date->toDateString() >= $today
                        && in_array($reservation->status, ['pendiente', 'confirmada'], true))
                    ->sum('party_size'),
            ],
        ]);
    }

    public function updateStatus(Request $request, Reservation $reservation): RedirectResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:pendiente,confirmada,cancelada,completada',
        ]);

        $reservation->update(['status' => $validated['status']]);

        return back()->with('saved', 'Estado de la reserva actualizado.');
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
