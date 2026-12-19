<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Reservation;
use App\Models\ReservationOrigin;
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

        // Reservas con origen registradas, agrupadas por cliente y canal.
        $originTotals = Reservation::query()
            ->whereNotNull('client_id')
            ->whereNotNull('origin_id')
            ->groupBy('client_id', 'origin_id')
            ->selectRaw('client_id, origin_id, COUNT(*) AS total')
            ->orderBy('client_id')
            ->orderBy('origin_id')
            ->get()
            ->groupBy('client_id');
        $origins = ReservationOrigin::orderBy('name')->get()->keyBy('id');

        // Canal por el que suele reservar cada cliente: el más usado en su historial.
        $dominantOrigin = function (int $clientId) use ($originTotals, $origins): array {
            $row = $originTotals->get($clientId)?->sortByDesc('total')->first();

            return [
                'origin' => $row ? $origins->get($row->origin_id) : null,
                'total' => $row ? (int) $row->total : 0,
            ];
        };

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
            ->map(function ($client) use ($dominantOrigin) {
                $origin = $dominantOrigin((int) $client->id);

                return [
                    'id' => (int) $client->id,
                    'name' => $client->name,
                    'phone' => $client->phone,
                    'total' => (int) $client->total,
                    'guests' => (int) $client->guests,
                    'upcoming' => (int) $client->upcoming,
                    'last_date' => Carbon::parse($client->last_date),
                    'last_status' => $client->last_status,
                    'origin_id' => $origin['origin']?->id,
                    'origin_name' => $origin['origin']?->name,
                    'origin_color' => $origin['origin']?->color,
                    'origin_total' => $origin['total'],
                ];
            });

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
            ->with('origin:id,name,color')
            ->orderByDesc('date')
            ->orderByDesc('time')
            ->get(['id', 'date', 'time', 'party_size', 'children_count', 'high_chair_count', 'status', 'comments', 'occasion', 'origin_id']);
        $today = now()->toDateString();
        $upcoming = $reservations->filter(fn (Reservation $reservation) => $reservation->date->toDateString() >= $today
            && in_array($reservation->status, ['pendiente', 'confirmada'], true));
        $past = $reservations->filter(fn (Reservation $reservation) => $reservation->date->toDateString() < $today);

        // Canal más usado por este cliente entre sus reservas con origen.
        $originTotals = $reservations->filter(fn (Reservation $reservation) => $reservation->origin_id !== null)
            ->countBy('origin_id')
            ->sortDesc();
        $topOriginId = $originTotals->keys()->first();
        $topOrigin = $topOriginId !== null
            ? $reservations->firstWhere('origin_id', $topOriginId)?->origin
            : null;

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
            'origin' => $topOrigin ? [
                'name' => $topOrigin->name,
                'color' => $topOrigin->color,
                'total' => (int) $originTotals->get($topOriginId),
                'share' => $reservations->count() > 0
                    ? (int) round($originTotals->get($topOriginId) / $reservations->count() * 100)
                    : 0,
            ] : null,
            'reservations' => $reservations->map(fn (Reservation $reservation) => [
                'date' => $reservation->date->toDateString(),
                'time' => substr((string) $reservation->time, 0, 5),
                'party_size' => $reservation->party_size,
                'children_count' => $reservation->children_count,
                'high_chair_count' => $reservation->high_chair_count,
                'status' => $reservation->status,
                'comments' => $reservation->comments,
                'occasion' => $reservation->occasion,
                'origin' => $reservation->origin?->name,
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
