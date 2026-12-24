<?php

namespace Tests\Feature;

use App\Models\SiteContent;
use App\Models\Testimonial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleReviewsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_import_google_reviews_and_choose_visibility(): void
    {
        $this->seed();
        $this->post('/login', ['username' => 'admin', 'password' => 'admin1234'])->assertRedirect('/admin');

        config()->set('services.google.maps_api_key', 'test-google-key');

        SiteContent::first()->forceFill([
            'google_place_id' => 'ChIJ_TEST_AMARANTA',
        ])->save();

        Http::fake([
            'places.googleapis.com/*' => Http::response([
                'id' => 'ChIJ_TEST_AMARANTA',
                'displayName' => ['text' => 'Amaranta Gótico'],
                'googleMapsUri' => 'https://maps.google.com/?cid=12345',
                'rating' => 4.8,
                'userRatingCount' => 120,
                'reviews' => [
                    [
                        'name' => 'places/ChIJ_TEST_AMARANTA/reviews/REV_1',
                        'rating' => 5,
                        'originalText' => ['text' => 'Brasa increíble y trato espectacular.'],
                        'publishTime' => '2026-10-01T12:00:00Z',
                        'authorAttribution' => [
                            'displayName' => 'Laura M.',
                            'uri' => 'https://www.google.com/maps/contrib/123',
                            'photoUri' => 'https://lh3.googleusercontent.com/avatar.jpg',
                        ],
                    ],
                ],
            ]),
        ]);

        $this->post('/admin/testimonios/importar-google')
            ->assertRedirect()
            ->assertSessionHas('saved');

        Http::assertSent(fn ($request) => str_contains($request->url(), 'ChIJ_TEST_AMARANTA')
            && $request->header('X-Goog-Api-Key') === ['test-google-key']);

        $review = Testimonial::where('google_review_name', 'places/ChIJ_TEST_AMARANTA/reviews/REV_1')->firstOrFail();
        $this->assertSame('google', $review->source);
        $this->assertSame(5, $review->rating);
        $this->assertSame('Laura M.', $review->author_name);
        $this->assertTrue($review->is_visible);
        $this->assertSame('https://maps.google.com/?cid=12345', SiteContent::first()->google_maps_url);
        $this->assertEquals(4.8, SiteContent::first()->google_rating);
        $this->assertSame(120, SiteContent::first()->google_rating_count);

        $this->get('/')->assertSee('Brasa increíble y trato espectacular.')->assertSee('4,8 ★');

        $this->patch('/admin/testimonios/'.$review->id.'/visibilidad')->assertRedirect();
        $this->assertFalse($review->fresh()->is_visible);
        $this->get('/')->assertDontSee('Brasa increíble y trato espectacular.');

        // Reimportar no duplica la reseña.
        $this->post('/admin/testimonios/importar-google')->assertRedirect();
        $this->assertSame(1, Testimonial::where('google_review_name', 'places/ChIJ_TEST_AMARANTA/reviews/REV_1')->count());
    }
}
