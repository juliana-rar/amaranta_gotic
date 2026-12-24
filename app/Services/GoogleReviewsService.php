<?php

namespace App\Services;

use App\Models\SiteContent;
use App\Models\Testimonial;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GoogleReviewsService
{
    /**
     * @return array{imported:int,updated:int,skipped:int,total:int,place:string|null,maps_url:string|null}
     */
    public function import(?string $placeId = null): array
    {
        $content = SiteContent::first();
        $placeId = trim((string) ($placeId ?: $content?->google_place_id ?: config('services.google.place_id')));
        $apiKey = trim((string) config('services.google.maps_api_key'));

        if ($apiKey === '') {
            throw new RuntimeException('Falta la clave de Google Maps. Añade GOOGLE_MAPS_API_KEY en el archivo .env.');
        }

        if ($placeId === '') {
            throw new RuntimeException('Falta el Place ID del negocio. Indícalo en Contenido web o en GOOGLE_PLACE_ID.');
        }

        $response = Http::timeout(15)
            ->acceptJson()
            ->withHeaders([
                'X-Goog-Api-Key' => $apiKey,
                'X-Goog-FieldMask' => 'id,displayName,googleMapsUri,rating,userRatingCount,reviews',
            ])
            ->get('https://places.googleapis.com/v1/places/'.rawurlencode($placeId), [
                'languageCode' => 'es',
            ]);

        if ($response->failed()) {
            $message = data_get($response->json(), 'error.message')
                ?: 'Google rechazó la solicitud (HTTP '.$response->status().').';
            throw new RuntimeException($message);
        }

        $payload = $response->json();
        $mapsUrl = (string) (data_get($payload, 'googleMapsUri') ?: ($content?->google_maps_url ?: ''));
        $placeName = (string) data_get($payload, 'displayName.text', '');

        if ($content && ($mapsUrl !== '' || $placeId !== '')) {
            $rating = data_get($payload, 'rating');
            $ratingCount = data_get($payload, 'userRatingCount');

            $content->forceFill([
                'google_place_id' => $placeId,
                'google_maps_url' => $mapsUrl !== '' ? $mapsUrl : $content->google_maps_url,
                'google_rating' => is_numeric($rating) ? (float) $rating : $content->google_rating,
                'google_rating_count' => is_numeric($ratingCount) ? (int) $ratingCount : $content->google_rating_count,
            ])->save();
            cache()->forget('site.content');
        }

        $reviews = collect(data_get($payload, 'reviews', []))
            ->filter(fn ($review) => is_array($review) && filled(data_get($review, 'name')));

        $imported = 0;
        $updated = 0;
        $skipped = 0;
        $maxOrder = (int) Testimonial::max('display_order');

        foreach ($reviews as $review) {
            $name = (string) data_get($review, 'name');
            $author = trim((string) data_get($review, 'authorAttribution.displayName', 'Cliente de Google'));
            $text = trim((string) (data_get($review, 'originalText.text') ?: data_get($review, 'text.text') ?: ''));
            $rating = data_get($review, 'rating');
            $rating = is_numeric($rating) ? max(1, min(5, (int) $rating)) : null;
            $publishedAt = $this->parseTime(data_get($review, 'publishTime'));

            if ($text === '') {
                $skipped++;
                continue;
            }

            $existing = Testimonial::where('google_review_name', $name)->first();

            $attributes = [
                'author_name' => $author !== '' ? $author : 'Cliente de Google',
                'quote' => $text,
                'rating' => $rating,
                'source' => 'google',
                'source_url' => (string) (data_get($review, 'authorAttribution.uri') ?: $mapsUrl ?: ''),
                'author_avatar' => (string) (data_get($review, 'authorAttribution.photoUri') ?: ''),
                'google_review_name' => $name,
                'published_at' => $publishedAt,
            ];

            if ($existing) {
                $existing->fill($attributes);
                $existing->save();
                $updated++;
                continue;
            }

            $maxOrder++;
            Testimonial::create($attributes + [
                'is_visible' => true,
                'display_order' => $maxOrder,
            ]);
            $imported++;
        }

        return [
            'imported' => $imported,
            'updated' => $updated,
            'skipped' => $skipped,
            'total' => $reviews->count(),
            'place' => $placeName !== '' ? $placeName : null,
            'maps_url' => $mapsUrl !== '' ? $mapsUrl : null,
        ];
    }

    private function parseTime(mixed $value): ?Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }
}
