<?php

namespace App\Http\Controllers;

use App\Mail\ReservationConfirmation;
use App\Models\Reservation;
use App\Models\ReservationOrigin;
use App\Models\Client;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ReservationController extends Controller
{
    private const FIELDS = [
        'customer_name', 'phone', 'email', 'party_size', 'children_count',
        'high_chair_count', 'date', 'period', 'time', 'comments',
    ];

    private function defaults(): array
    {
        return [
            'customer_name' => '',
            'phone' => '',
            'email' => '',
            'party_size' => 2,
            'children_count' => 0,
            'high_chair_count' => 0,
            'date' => now()->addDay()->toDateString(),
            'period' => 'lunch',
            'time' => '13:00',
            'comments' => '',
        ];
    }

    public function create(Request $request): View|RedirectResponse
    {
        if ($request->has('restart')) {
            $request->session()->forget(['reserva', 'reserva_step', 'reserva_max_step']);

            return redirect('/reservar');
        }

        return view('reservar', [
            'data' => array_merge($this->defaults(), $request->session()->get('reserva', [])),
            'step' => (int) $request->session()->get('reserva_step', 1),
            'maxStep' => (int) $request->session()->get('reserva_max_step', 1),
            'submitted' => false,
            'reservation' => null,
        ]);
    }

    public function store(Request $request): View|RedirectResponse
    {
        $submitted = collect($request->only(self::FIELDS))
            ->filter(fn ($value) => $value !== null && $value !== '')
            ->all();

        $data = array_merge(
            $this->defaults(),
            $request->session()->get('reserva', []),
            $submitted
        );
        $maxStep = max(1, (int) $request->session()->get('reserva_max_step', 1));

        if ($request->has('submit')) {
            $validated = validator(array_merge($data, $request->all()), [
                'customer_name' => 'required|string|max:100',
                'phone' => 'nullable|string|max:30',
                'email' => 'required|email|max:150',
                'party_size' => 'required|integer|min:1|max:20',
                'children_count' => 'integer|min:0|max:20',
                'high_chair_count' => 'integer|min:0|max:20',
                'date' => 'required|date|after_or_equal:today',
                'time' => 'required|date_format:H:i',
                'comments' => 'nullable|string|max:500',
            ], [
                'customer_name.required' => 'Indica tu nombre y el número de comensales.',
                'party_size.required' => 'Indica tu nombre y el número de comensales.',
                'email.required' => 'Indica tu correo electrónico para completar la reserva.',
                'email.email' => 'Escribe un correo electrónico válido.',
                'date.after_or_equal' => 'La fecha no puede ser anterior a hoy.',
            ])->validate();

            $reservation = DB::transaction(function () use ($validated): Reservation {
                $name = trim($validated['customer_name']);
                $phone = filled($validated['phone'] ?? null) ? trim($validated['phone']) : null;
                $clientQuery = Client::query();
                $client = $phone ? $clientQuery->where('phone', $phone)->first() : null;

                if (! $client) {
                    $clientQuery = Client::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($name)]);
                    $phone ? $clientQuery->where('phone', $phone) : $clientQuery->whereNull('phone');
                    $client = $clientQuery->first() ?? new Client();
                }

                $client->name = $name;
                $client->phone = $phone;
                $client->email = $validated['email'];
                $client->save();

                return Reservation::create([
                    'client_id' => $client->id,
                    'customer_name' => $name,
                    'phone' => $phone,
                    'date' => $validated['date'],
                    'time' => $validated['time'],
                    'party_size' => $validated['party_size'],
                    'children_count' => $validated['children_count'] ?? 0,
                    'high_chair_count' => $validated['high_chair_count'] ?? 0,
                    'comments' => $validated['comments'] ?? null,
                    // Reserva hecha desde el asistente público de la web.
                    'origin_id' => ReservationOrigin::where('slug', 'web')->value('id'),
                ]);
            });

            $request->session()->forget(['reserva', 'reserva_step', 'reserva_max_step']);

            $this->sendConfirmation($reservation, $validated['email']);

            return view('reservar', [
                'data' => $data,
                'step' => 4,
                'maxStep' => 4,
                'submitted' => true,
                'reservation' => $reservation,
            ]);
        }

        $step = max(1, min(4, (int) $request->input('step', 1)));

        $rules = match ($step) {
            1 => [
                'customer_name' => 'required|string|max:100',
                'party_size' => 'required|integer|min:1|max:20',
                'children_count' => 'integer|min:0|max:20',
                'high_chair_count' => 'integer|min:0|max:20',
                'phone' => 'nullable|string|max:30',
                'email' => 'required|email|max:150',
            ],
            2 => ['date' => 'required|date|after_or_equal:today'],
            3 => ['time' => 'required|date_format:H:i'],
            default => [],
        };

        validator($data, $rules, [
            'customer_name.required' => 'Indica tu nombre y el número de comensales.',
            'party_size.required' => 'Indica tu nombre y el número de comensales.',
            'email.required' => 'Indica tu correo electrónico para completar la reserva.',
            'email.email' => 'Escribe un correo electrónico válido.',
            'date.after_or_equal' => 'La fecha no puede ser anterior a hoy.',
        ])->validate();

        $target = max(1, min($maxStep + 1, (int) $request->input('go', $step + 1)));
        $maxStep = max($maxStep, $target);

        $request->session()->put([
            'reserva' => $data,
            'reserva_step' => $target,
            'reserva_max_step' => $maxStep,
        ]);

        return redirect('/reservar');
    }

    /**
     * Envía el correo de confirmación de la solicitud al cliente.
     * Un fallo de envío nunca debe romper la reserva: se registra y sigue.
     */
    private function sendConfirmation(Reservation $reservation, string $email): void
    {
        try {
            Mail::to($email)->send(new ReservationConfirmation($reservation));
        } catch (\Throwable $exception) {
            Log::warning('No se pudo enviar el correo de confirmación de la reserva #'.$reservation->id.': '.$exception->getMessage());
        }
    }
}
