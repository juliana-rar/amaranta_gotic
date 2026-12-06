<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use Illuminate\Contracts\View\View;

class ClientController extends Controller
{
    public function index(): View
    {
        $today = now()->toDateString();
        $reservations = Reservation::orderByDesc('date')->orderByDesc('time')->get();

        $clients = $reservations
            ->groupBy(function (Reservation $reservation) {
                $phone = preg_replace('/\D+/', '', (string) $reservation->phone);

                return $phone !== ''
                    ? 'phone:'.$phone
                    : 'name:'.mb_strtolower(trim((string) $reservation->customer_name));
            })
            ->map(function ($group) use ($today) {
                $ordered = $group
                    ->sortByDesc(fn (Reservation $reservation) => $reservation->date->toDateString().' '.$reservation->time)
                    ->values();

                $latest = $ordered->first();
                $phone = $ordered->first(fn (Reservation $reservation) => filled($reservation->phone))?->phone;
                $upcoming = $ordered->filter(fn (Reservation $reservation) => $reservation->date->toDateString() >= $today
                    && in_array($reservation->status, ['pendiente', 'confirmada'], true));
                $past = $ordered->filter(fn (Reservation $reservation) => $reservation->date->toDateString() < $today);

                return [
                    'name' => $latest->customer_name,
                    'phone' => $phone,
                    'reservations' => $ordered,
                    'total' => $ordered->count(),
                    'guests' => $ordered->sum('party_size'),
                    'upcoming' => $upcoming->count(),
                    'upcoming_guests' => $upcoming->sum('party_size'),
                    'past' => $past->count(),
                    'cancelled' => $ordered->where('status', 'cancelada')->count(),
                    'children' => $ordered->sum('children_count'),
                    'high_chairs' => $ordered->sum('high_chair_count'),
                    'status_counts' => [
                        'pendiente' => $ordered->where('status', 'pendiente')->count(),
                        'confirmada' => $ordered->where('status', 'confirmada')->count(),
                        'cancelada' => $ordered->where('status', 'cancelada')->count(),
                        'completada' => $ordered->where('status', 'completada')->count(),
                    ],
                    'last_date' => $latest->date,
                    'last_status' => $latest->status,
                    'first_date' => $ordered->last()->date,
                ];
            })
            ->sortBy([
                ['total', 'desc'],
                ['last_date', 'desc'],
                ['name', 'asc'],
            ])
            ->values();

        return view('admin.clients', [
            'clients' => $clients,
            'stats' => [
                'total' => $clients->count(),
                'repeat' => $clients->where('total', '>=', 2)->count(),
                'reservations' => $reservations->count(),
                'guests' => $reservations->sum('party_size'),
                'average' => $clients->count() > 0 ? round($reservations->count() / $clients->count(), 1) : 0,
            ],
        ]);
    }
}
