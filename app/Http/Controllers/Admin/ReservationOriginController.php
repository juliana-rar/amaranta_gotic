<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ReservationOrigin;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Gestión de los canales por los que llegan las reservas
 * (web, teléfono, Google Maps, Groupon…) desde el calendario.
 */
class ReservationOriginController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.calendar-origins', [
            'origins' => ReservationOrigin::withCount('reservations')->orderBy('name')->get(),
            'editing' => $request->filled('edit')
                ? ReservationOrigin::find($request->integer('edit')) ?? new ReservationOrigin
                : new ReservationOrigin,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $origin = $request->filled('id')
            ? ReservationOrigin::findOrFail($request->integer('id'))
            : new ReservationOrigin;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('reservation_origins', 'name')->ignore($origin->id)],
            'color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'is_active' => 'nullable|in:1',
        ], [
            'name.required' => 'Indica el nombre del origen de las reservas.',
            'name.unique' => 'Ya existe un origen con ese nombre.',
            'color.regex' => 'El color debe ser un valor hexadecimal como #7aa7d8.',
        ]);

        $origin->name = $validated['name'];
        if (! $origin->exists) {
            $origin->slug = $this->uniqueSlug($validated['name'], null);
        }
        $origin->color = $validated['color'] ?? '#64748b';
        $origin->is_active = ($validated['is_active'] ?? null) === '1';
        $origin->save();

        return redirect()->route('admin.calendar.origins')->with('saved', 'Origen de reserva guardado.');
    }

    public function destroy(ReservationOrigin $reservationOrigin): RedirectResponse
    {
        if ($reservationOrigin->reservations()->exists()) {
            return back()->withErrors([
                'origin' => 'No se puede eliminar «'.$reservationOrigin->name.'» porque tiene reservas asociadas. Desactívalo para dejar de ofrecerlo.',
            ]);
        }

        $reservationOrigin->delete();

        return redirect()->route('admin.calendar.origins')->with('saved', 'Origen eliminado.');
    }

    /** Slug ASCII único basado en el nombre (google-maps, telefono…). */
    private function uniqueSlug(string $name, ?int $ignoreId): string
    {
        $base = Str::slug($name) ?: 'origen';
        $slug = $base;

        for ($counter = 2; ReservationOrigin::where('slug', $slug)->when($ignoreId !== null, fn ($query) => $query->where('id', '!=', $ignoreId))->exists(); $counter++) {
            $slug = $base.'-'.$counter;
        }

        return $slug;
    }
}
