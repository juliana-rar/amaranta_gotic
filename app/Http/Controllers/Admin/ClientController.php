<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Reservation;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClientController extends Controller
{
    public function index(): View
    {
        $today = now()->toDateString();
        $reservationSummary = Reservation::query()
            ->whereNotNull('client_id')
            ->select('client_id')
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw('COALESCE(SUM(party_size), 0) AS guests')
            ->selectRaw("SUM(CASE WHEN date >= ? AND status IN (?, ?) THEN 1 ELSE 0 END) AS upcoming", [$today, 'pendiente', 'confirmada'])
            ->selectRaw('MAX(date) AS last_date')
            ->groupBy('client_id');

        $clients = Client::query()
            ->leftJoinSub($reservationSummary, 'reservation_summary', 'reservation_summary.client_id', '=', 'clients.id')
            ->where('reservation_summary.total', '>', 0)
            ->select([
                'clients.id',
                'clients.name',
                'clients.phone',
                'reservation_summary.total',
                'reservation_summary.guests',
                'reservation_summary.upcoming',
                'reservation_summary.last_date',
            ])
            ->selectRaw('(SELECT status FROM reservations AS latest_reservations WHERE latest_reservations.client_id = clients.id ORDER BY latest_reservations.date DESC, latest_reservations.time DESC, latest_reservations.id DESC LIMIT 1) AS last_status')
            ->orderByDesc('reservation_summary.total')
            ->orderByDesc('reservation_summary.last_date')
            ->orderBy('clients.name')
            ->get()
            ->map(fn ($client) => [
                'id' => (int) $client->id,
                'name' => $client->name,
                'phone' => $client->phone,
                'total' => (int) $client->total,
                'guests' => (int) $client->guests,
                'upcoming' => (int) $client->upcoming,
                'last_date' => Carbon::parse($client->last_date),
                'last_status' => $client->last_status,
            ]);

        $reservationCount = (int) $clients->sum('total');
        $guestCount = (int) $clients->sum('guests');

        return view('admin.clients', [
            'clients' => $clients,
            'stats' => [
                'total' => $clients->count(),
                'repeat' => $clients->where('total', '>=', 2)->count(),
                'reservations' => $reservationCount,
                'guests' => $guestCount,
                'average' => $clients->count() > 0 ? round($reservationCount / $clients->count(), 1) : 0,
            ],
        ]);
    }

    public function show(Client $client): JsonResponse
    {
        $reservations = $client->reservations()
            ->orderByDesc('date')
            ->orderByDesc('time')
            ->get(['id', 'date', 'time', 'party_size', 'children_count', 'high_chair_count', 'status', 'comments', 'occasion']);
        $today = now()->toDateString();
        $upcoming = $reservations->filter(fn (Reservation $reservation) => $reservation->date->toDateString() >= $today
            && in_array($reservation->status, ['pendiente', 'confirmada'], true));
        $past = $reservations->filter(fn (Reservation $reservation) => $reservation->date->toDateString() < $today);

        return response()->json([
            'client' => [
                'id' => $client->id,
                'name' => $client->name,
                'phone' => $client->phone,
                'email' => $client->email,
                'notes' => $client->notes,
            ],
            'stats' => [
                'total' => $reservations->count(),
                'past' => $past->count(),
                'upcoming' => $upcoming->count(),
                'guests' => $reservations->sum('party_size'),
                'upcoming_guests' => $upcoming->sum('party_size'),
                'cancelled' => $reservations->where('status', 'cancelada')->count(),
                'children' => $reservations->sum('children_count'),
                'high_chairs' => $reservations->sum('high_chair_count'),
                'statuses' => [
                    'pendiente' => $reservations->where('status', 'pendiente')->count(),
                    'confirmada' => $reservations->where('status', 'confirmada')->count(),
                    'cancelada' => $reservations->where('status', 'cancelada')->count(),
                    'completada' => $reservations->where('status', 'completada')->count(),
                ],
                'first_date' => $reservations->last()?->date?->toDateString(),
                'last_date' => $reservations->first()?->date?->toDateString(),
            ],
            'reservations' => $reservations->map(fn (Reservation $reservation) => [
                'date' => $reservation->date->toDateString(),
                'time' => substr((string) $reservation->time, 0, 5),
                'party_size' => $reservation->party_size,
                'children_count' => $reservation->children_count,
                'high_chair_count' => $reservation->high_chair_count,
                'status' => $reservation->status,
                'comments' => $reservation->comments,
                'occasion' => $reservation->occasion,
            ])->values(),
        ]);
    }

    public function updateNotes(Request $request, Client $client): JsonResponse
    {
        $validated = $request->validate([
            'notes' => 'nullable|string|max:4000',
        ]);

        $client->update(['notes' => $validated['notes'] ?? null]);

        return response()->json(['saved' => true, 'notes' => $client->notes]);
    }
}
