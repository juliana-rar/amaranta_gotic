<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Testimonial;
use App\Services\GoogleReviewsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

class TestimonialController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.testimonials', [
            'testimonials' => Testimonial::orderBy('display_order')->orderByDesc('id')->get(),
            'editing' => $request->filled('edit') ? Testimonial::find($request->integer('edit')) ?? new Testimonial : new Testimonial,
            'site' => site_content(),
            'googleConfigured' => filled(config('services.google.maps_api_key')) && filled(site_content()->google_place_id ?: config('services.google.place_id')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'author_name' => 'required|string|max:100',
            'quote' => 'required|string',
            'rating' => 'nullable|integer|min:1|max:5',
            'source_url' => 'nullable|url|max:255',
            'is_visible' => 'nullable|boolean',
            'display_order' => 'integer|min:0|max:9999',
        ], [
            'author_name.required' => 'Indica el nombre del cliente.',
            'quote.required' => 'Indica el texto de la opinión.',
            'rating.integer' => 'La valoración debe ser un número entre 1 y 5.',
            'source_url.url' => 'El enlace de la reseña no es válido.',
        ]);

        $validated['is_visible'] = $request->boolean('is_visible', true);
        $validated['source'] = $request->input('source') === 'google' ? 'google' : 'manual';

        if ($request->filled('id')) {
            $testimonial = Testimonial::find($request->integer('id'));
            if ($testimonial) {
                // Preserve imported Google identity fields when editing.
                if ($testimonial->source === 'google') {
                    $validated['source'] = 'google';
                    $validated['google_review_name'] = $testimonial->google_review_name;
                    $validated['author_avatar'] = $testimonial->author_avatar;
                    $validated['published_at'] = $testimonial->published_at;
                }
                $testimonial->update($validated);
                return redirect('/admin/testimonios')->with('saved', 'Cambios guardados.');
            }
        }

        $validated['display_order'] = $validated['display_order'] ?? ((int) Testimonial::max('display_order') + 1);
        Testimonial::create($validated);

        return redirect('/admin/testimonios')->with('saved', 'Opinión guardada.');
    }

    public function destroy(Testimonial $testimonial): RedirectResponse
    {
        $testimonial->delete();

        return redirect('/admin/testimonios')->with('saved', 'Opinión eliminada.');
    }

    public function toggle(Testimonial $testimonial): RedirectResponse
    {
        $testimonial->update(['is_visible' => ! $testimonial->is_visible]);

        return back()->with('saved', $testimonial->is_visible ? 'Opinión visible en la web.' : 'Opinión oculta en la web.');
    }

    public function import(GoogleReviewsService $service): RedirectResponse
    {
        try {
            $result = $service->import();
        } catch (RuntimeException $e) {
            return back()->withErrors(['google' => $e->getMessage()]);
        } catch (\Throwable $e) {
            report($e);
            return back()->withErrors(['google' => 'No se pudieron importar las reseñas. Comprueba la clave API y el Place ID.']);
        }

        $parts = [];
        if ($result['imported'] > 0) {
            $parts[] = $result['imported'].' nueva'.($result['imported'] === 1 ? '' : 's');
        }
        if ($result['updated'] > 0) {
            $parts[] = $result['updated'].' actualizada'.($result['updated'] === 1 ? '' : 's');
        }
        if ($result['skipped'] > 0) {
            $parts[] = $result['skipped'].' omitida'.($result['skipped'] === 1 ? '' : 's').' (sin texto)';
        }

        $summary = $parts !== [] ? implode(', ', $parts) : 'Sin cambios';
        $place = $result['place'] ? ' de '.$result['place'] : '';

        return back()->with('saved', 'Reseñas importadas'.$place.': '.$summary.'.');
    }
}
