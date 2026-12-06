<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BusinessHour;
use App\Models\Reservation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        // Compatibilidad con enlaces antiguos a /admin?edit=ID.
        if ($request->filled('edit')) {
            return redirect('/admin/platos?edit='.$request->integer('edit'));
        }

        $today = now()->toDateString();

        $pendingReservations = Reservation::where('status', 'pendiente')->count();
        $confirmedUpcoming = Reservation::whereDate('date', '>=', $today)
            ->where('status', 'confirmada')
            ->count();
        $upcomingReservations = Reservation::whereDate('date', '>=', $today)
            ->whereIn('status', ['pendiente', 'confirmada'])
            ->count();

        $todayReservations = Reservation::whereDate('date', $today)
            ->whereIn('status', ['pendiente', 'confirmada'])
            ->orderBy('time')
            ->get();

        $weekCounts = Reservation::whereIn('status', ['pendiente', 'confirmada'])
            ->whereDate('date', '>=', now()->subDays(6)->toDateString())
            ->whereDate('date', '<=', $today)
            ->get()
            ->groupBy(fn (Reservation $reservation) => $reservation->date->format('Y-m-d'))
            ->map->count();

        $chart = collect(range(6, 0))->map(function (int $daysAgo) use ($weekCounts) {
            $date = now()->subDays($daysAgo);
            $key = $date->toDateString();

            return [
                'label' => mb_substr(day_names()[$date->dayOfWeekIso - 1], 0, 3),
                'full' => day_names()[$date->dayOfWeekIso - 1].' · '.$date->format('d/m'),
                'count' => (int) ($weekCounts[$key] ?? 0),
                'isToday' => $daysAgo === 0,
            ];
        });

        $todayHour = BusinessHour::where('day_order', now()->dayOfWeekIso - 1)->first();
        $isOpenNow = false;

        if ($todayHour?->is_open) {
            $now = now()->format('H:i');
            $within = fn (?string $start, ?string $end) => $start && $end && $now >= $start && $now < $end;

            $isOpenNow = $within($todayHour->shift1_start, $todayHour->shift1_end)
                || $within($todayHour->shift2_start, $todayHour->shift2_end);
        }

        $upcoming = Reservation::whereDate('date', '>=', $today)
            ->whereIn('status', ['pendiente', 'confirmada'])
            ->orderBy('date')
            ->orderBy('time')
            ->limit(6)
            ->get();

        $recentReservations = Reservation::orderByDesc('created_at')->limit(6)->get();

        return view('admin.dashboard', [
            'stats' => [
                'pending' => $pendingReservations,
                'confirmed' => $confirmedUpcoming,
                'upcoming' => $upcomingReservations,
                'today_reservations' => $todayReservations->count(),
                'today_guests' => $todayReservations->sum('party_size'),
            ],
            'chart' => $chart,
            'chartMax' => max(1, $chart->max('count')),
            'todayReservations' => $todayReservations,
            'todayHour' => $todayHour,
            'isOpenNow' => $isOpenNow,
            'upcoming' => $upcoming,
            'recentReservations' => $recentReservations,
        ]);
    }
}
