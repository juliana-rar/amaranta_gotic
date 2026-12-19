<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Reservation;
use App\Models\ReservationOrigin;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class CalendarController extends Controller
{
    public function index(Request $request): View
    {
        $monthParam = (string) $request->query('mes', '');
        $dateParam = (string) $request->query('fecha', '');
        $dateParts = explode('-', $dateParam);
        $validDate = count($dateParts) === 3
            && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateParam)
            && checkdate((int) $dateParts[1], (int) $dateParts[2], (int) $dateParts[0]);
        $anchorDate = $validDate
            ? Carbon::createFromFormat('Y-m-d', $dateParam)
            : (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $monthParam)
                ? Carbon::createFromFormat('Y-m', $monthParam)->startOfMonth()
                : now());
        $viewParam = (string) $request->query('vista', 'mes');
        $selectedView = in_array($viewParam, ['mes', 'semana', 'dia'], true) ? $viewParam : 'mes';

        $monthStart = $anchorDate->copy()->startOfMonth();
        $monthEnd = $anchorDate->copy()->endOfMonth();
        $periodStart = match ($selectedView) {
            'semana' => $anchorDate->copy()->startOfWeek(Carbon::MONDAY),
            'dia' => $anchorDate->copy()->startOfDay(),
            default => $monthStart->copy()->startOfWeek(Carbon::MONDAY),
        };
        $periodEnd = match ($selectedView) {
            'semana' => $periodStart->copy()->endOfWeek(Carbon::SUNDAY),
            'dia' => $periodStart->copy()->endOfDay(),
            default => $monthEnd->copy()->endOfWeek(Carbon::SUNDAY),
        };
        $statusParam = (string) $request->query('estado', '');
        $selectedStatus = in_array($statusParam, ['pendiente', 'confirmada', 'cancelada', 'completada'], true)
            ? $statusParam
            : '';
        $occasionOptions = ['cumpleanos', 'aniversario', 'cena_empresa', 'celebracion', 'comunion', 'otro'];
        $occasionParam = (string) $request->query('ocasion', '');
        $selectedOccasion = in_array($occasionParam, $occasionOptions, true) ? $occasionParam : '';

        // Origen/canal de la reserva: '' (todos), 'sin' o el id de un origen.
        $origins = ReservationOrigin::orderBy('name')->get();
        $originParam = (string) $request->query('origen', '');
        $selectedOrigin = $originParam === 'sin'
            ? 'sin'
            : (ctype_digit($originParam) && $origins->contains('id', (int) $originParam) ? (int) $originParam : '');

        $periodReservations = Reservation::with(['client:id,email', 'origin:id,name,color'])->where('date', '>=', $periodStart->toDateString())
            ->where('date', '<=', $periodEnd->toDateString())
            ->get();
        $monthStatusCounts = $periodReservations->countBy('status');
        $monthOccasionCounts = $periodReservations->filter(fn (Reservation $reservation) => $reservation->occasion !== null)->countBy('occasion');
        $monthOriginCounts = $periodReservations->filter(fn (Reservation $reservation) => $reservation->origin_id !== null)->countBy('origin_id');
        $noOriginCount = $periodReservations->whereNull('origin_id')->count();

        $reservations = $periodReservations
            ->when($selectedStatus !== '', fn ($items) => $items->where('status', $selectedStatus))
            ->when($selectedOccasion !== '', fn ($items) => $items->where('occasion', $selectedOccasion))
            ->when($selectedOrigin === 'sin', fn ($items) => $items->whereNull('origin_id'))
            ->when(is_int($selectedOrigin), fn ($items) => $items->where('origin_id', $selectedOrigin))
            ->sortBy([['date', 'asc'], ['time', 'asc']])->values();

        $byDay = $reservations->groupBy(fn (Reservation $reservation) => $reservation->date->toDateString());

        $gridStart = $selectedView === 'mes' ? $monthStart->copy()->startOfWeek(Carbon::MONDAY) : $periodStart->copy();
        $gridEnd = $selectedView === 'mes' ? $monthEnd->copy()->endOfWeek(Carbon::SUNDAY) : $periodEnd->copy();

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

        $miniStart = $monthStart->copy()->startOfWeek(Carbon::MONDAY);
        $miniEnd = $monthEnd->copy()->endOfWeek(Carbon::SUNDAY);
        $miniDays = [];
        for ($day = $miniStart->copy(); $day->lte($miniEnd); $day->addDay()) {
            $miniDays[] = [
                'date' => $day->copy(),
                'in_month' => $day->month === $monthStart->month && $day->year === $monthStart->year,
                'is_today' => $day->isToday(),
            ];
        }

        $periodQuery = $selectedView === 'mes'
            ? ['vista' => 'mes', 'mes' => $anchorDate->format('Y-m')]
            : ['vista' => $selectedView, 'fecha' => $anchorDate->toDateString()];

        // Reservas nuevas (nunca vistas) para la campana de notificaciones.
        $newCount = Reservation::whereNull('seen_at')->count();
        $newReservations = Reservation::with('client:id,email')
            ->whereNull('seen_at')
            ->orderByDesc('created_at')
            ->limit(20)
            ->get();
        $previousAnchor = match ($selectedView) {
            'semana' => $periodStart->copy()->subWeek(),
            'dia' => $periodStart->copy()->subDay(),
            default => $monthStart->copy()->subMonth(),
        };
        $nextAnchor = match ($selectedView) {
            'semana' => $periodStart->copy()->addWeek(),
            'dia' => $periodStart->copy()->addDay(),
            default => $monthStart->copy()->addMonth(),
        };
        $previousQuery = $selectedView === 'mes'
            ? ['vista' => 'mes', 'mes' => $previousAnchor->format('Y-m')]
            : ['vista' => $selectedView, 'fecha' => $previousAnchor->toDateString()];
        $nextQuery = $selectedView === 'mes'
            ? ['vista' => 'mes', 'mes' => $nextAnchor->format('Y-m')]
            : ['vista' => $selectedView, 'fecha' => $nextAnchor->toDateString()];
        $todayQuery = $selectedView === 'mes'
            ? ['vista' => 'mes', 'mes' => now()->format('Y-m')]
            : ['vista' => $selectedView, 'fecha' => now()->toDateString()];
        $periodTitle = match ($selectedView) {
            'semana' => $periodStart->translatedFormat('j M').' – '.$periodEnd->translatedFormat('j M Y'),
            'dia' => ucfirst($periodStart->translatedFormat('l, j \\d\\e F Y')),
            default => ucfirst($monthStart->translatedFormat('F Y')),
        };
        $periodPhrase = ['mes' => 'del mes', 'semana' => 'de la semana', 'dia' => 'del día'][$selectedView];
        $isCurrentPeriod = match ($selectedView) {
            'semana' => now()->between($periodStart, $periodEnd),
            'dia' => $periodStart->isToday(),
            default => $monthStart->isSameMonth(now()),
        };

        return view('admin.calendar', [
            'monthStart' => $monthStart,
            'monthEnd' => $monthEnd,
            'anchorDate' => $anchorDate,
            'days' => $days,
            'miniDays' => $miniDays,
            'byDay' => $byDay,
            'reservations' => $reservations,
            'clients' => Client::orderBy('name')->get(['id', 'name', 'phone', 'email']),
            'isCurrentMonth' => $monthStart->isSameMonth(now()),
            'previousQuery' => $previousQuery,
            'nextQuery' => $nextQuery,
            'todayQuery' => $todayQuery,
            'periodQuery' => $periodQuery,
            'newCount' => $newCount,
            'newReservations' => $newReservations,
            'selectedView' => $selectedView,
            'periodTitle' => $periodTitle,
            'periodPhrase' => $periodPhrase,
            'periodStart' => $periodStart,
            'isCurrentPeriod' => $isCurrentPeriod,
            'selectedStatus' => $selectedStatus,
            'selectedOccasion' => $selectedOccasion,
            'occasionOptions' => $occasionOptions,
            'monthOccasionCounts' => $monthOccasionCounts,
            'monthStatusCounts' => $monthStatusCounts,
            'origins' => $origins,
            'activeOrigins' => $origins->where('is_active', true)->values(),
            'selectedOrigin' => $selectedOrigin,
            'monthOriginCounts' => $monthOriginCounts,
            'noOriginCount' => $noOriginCount,
            'defaultOriginId' => $origins->first(fn (ReservationOrigin $origin) => $origin->slug === 'telefono' && $origin->is_active)?->id,
            'allMonthCount' => $monthStatusCounts->sum(),
            'stats' => [
                'total' => $reservations->count(),
                'guests' => $reservations->sum('party_size'),
                'pending' => $reservations->where('status', 'pendiente')->count(),
                'confirmed' => $reservations->where('status', 'confirmada')->count(),
            ],
        ]);
    }
}
