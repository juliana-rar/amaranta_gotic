<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class CalendarController extends Controller
{
    public function index(Request $request): View
    {
        $monthParam = (string) $request->query('mes', '');
        $start = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $monthParam)
            ? Carbon::createFromFormat('Y-m', $monthParam)->startOfMonth()
            : now()->startOfMonth();

        $monthStart = $start->copy()->startOfMonth();
        $monthEnd = $start->copy()->endOfMonth();
        $statusParam = (string) $request->query('estado', '');
        $selectedStatus = in_array($statusParam, ['pendiente', 'confirmada', 'cancelada', 'completada'], true)
            ? $statusParam
            : '';

        $reservations = Reservation::whereDate('date', '>=', $monthStart->toDateString())
            ->whereDate('date', '<=', $monthEnd->toDateString())
            ->when($selectedStatus !== '', fn ($query) => $query->where('status', $selectedStatus))
            ->orderBy('date')
            ->orderBy('time')
            ->get();

        $byDay = $reservations->groupBy(fn (Reservation $reservation) => $reservation->date->toDateString());

        $gridStart = $monthStart->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $monthEnd->copy()->endOfWeek(Carbon::SUNDAY);

        $days = [];
        for ($day = $gridStart->copy(); $day->lte($gridEnd); $day->addDay()) {
            $key = $day->toDateString();
            $days[] = [
                'date' => $day->copy(),
                'in_month' => $day->month === $monthStart->month && $day->year === $monthStart->year,
                'is_today' => $key === now()->toDateString(),
                'reservations' => $byDay->get($key, collect()),
            ];
        }

        return view('admin.calendar', [
            'monthStart' => $monthStart,
            'monthEnd' => $monthEnd,
            'days' => $days,
            'byDay' => $byDay,
            'reservations' => $reservations,
            'prevMonth' => $monthStart->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $monthStart->copy()->addMonth()->format('Y-m'),
            'currentMonth' => now()->format('Y-m'),
            'isCurrentMonth' => $monthStart->isSameMonth(now()),
            'selectedStatus' => $selectedStatus,
            'stats' => [
                'total' => $reservations->count(),
                'guests' => $reservations->sum('party_size'),
                'pending' => $reservations->where('status', 'pendiente')->count(),
                'confirmed' => $reservations->where('status', 'confirmada')->count(),
            ],
        ]);
    }
}
