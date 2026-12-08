<?php

namespace Tests\Feature;

use App\Models\Reservation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalendarNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private function login(): void
    {
        $this->seed();
        $this->post('/login', ['username' => 'admin', 'password' => 'admin1234'])->assertRedirect('/admin');
    }

    private function makeReservation(string $name): Reservation
    {
        return Reservation::create([
            'customer_name' => $name,
            'phone' => '600000001',
            'date' => now()->addDays(2)->toDateString(),
            'time' => '13:30',
            'party_size' => 2,
            'children_count' => 0,
            'high_chair_count' => 0,
            'status' => 'pendiente',
        ]);
    }

    public function test_calendar_shows_new_reservations_in_the_bell(): void
    {
        $this->login();
        $this->makeReservation('Ana Nueva');
        $this->makeReservation('Luis Nuevo');

        $html = $this->get('/admin/calendario')->assertOk()->getContent();

        $this->assertStringContainsString('data-notif-badge', $html);
        $this->assertStringContainsString('>2</span>', $html, 'El contador debe mostrar 2 reservas nuevas.');
        $this->assertStringContainsString('2 reserva(s) nueva(s)', $html);
        $this->assertStringContainsString('Ana Nueva', $html);
        $this->assertStringContainsString('Luis Nuevo', $html);
        $this->assertStringContainsString('Marcar todas como vistas', $html);
    }

    /** Devuelve el HTML del panel desplegable de la campana. */
    private function panelHtml(string $html): string
    {
        preg_match('/data-notif-panel.*?<\/ul>/s', $html, $matches);

        return $matches[0] ?? '';
    }

    public function test_reservations_created_before_are_not_new(): void
    {
        $this->login();
        $reservation = $this->makeReservation('Vieja');
        $reservation->update(['seen_at' => now()]);

        $html = $this->get('/admin/calendario')->assertOk()->getContent();

        $this->assertSame(0, substr_count($this->panelHtml($html), 'data-notif-item'), 'Una reserva vista no debe aparecer en la campana.');
        $this->assertStringContainsString('Sin novedades', $html);
    }

    public function test_mark_all_as_seen_clears_the_badge(): void
    {
        $this->login();
        $this->makeReservation('Ana Nueva');

        $this->postJson('/admin/calendario/notificaciones/leer')->assertOk()->assertJson(['pending' => 0]);

        $html = $this->get('/admin/calendario')->assertOk()->getContent();
        $this->assertStringContainsString('Sin novedades', $html);
        $this->assertSame(0, substr_count($this->panelHtml($html), 'data-notif-item'));
        $this->assertStringNotContainsString('Ana Nueva', $this->panelHtml($html));
    }

    public function test_single_reservation_can_be_marked_as_seen(): void
    {
        $this->login();
        $keep = $this->makeReservation('Queda Nueva');
        $seen = $this->makeReservation('Ya Vista');

        $this->patchJson('/admin/calendario/reservas/'.$seen->id.'/vista')
            ->assertOk()
            ->assertJson(['pending' => 1]);

        $this->assertNotNull($seen->fresh()->seen_at);
        $this->assertNull($keep->fresh()->seen_at);

        $html = $this->get('/admin/calendario')->assertOk()->getContent();
        $panel = $this->panelHtml($html);
        $this->assertSame(1, substr_count($panel, 'data-notif-item'), 'Solo la reserva sin vista debe seguir en la campana.');
        $this->assertStringContainsString('Queda Nueva', $panel);
        $this->assertStringNotContainsString('Ya Vista', $panel);
    }
}
