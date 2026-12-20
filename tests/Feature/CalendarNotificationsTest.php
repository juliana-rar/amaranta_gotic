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

    public function test_calendar_does_not_show_the_new_reservations_bell(): void
    {
        $this->login();
        $this->makeReservation('Ana Nueva');
        $this->makeReservation('Luis Nuevo');

        $html = $this->get('/admin/calendario')->assertOk()->getContent();

        $this->assertStringNotContainsString('data-notif', $html, 'La campana de reservas nuevas ya no aparece en el calendario.');
        $this->assertStringNotContainsString('adm-notif__badge', $html);
        $this->assertStringNotContainsString('has-new', $html);
        $this->assertStringNotContainsString('Marcar todas como vistas', $html);
    }

    public function test_calendar_does_not_show_the_status_filter_dropdown(): void
    {
        $this->login();
        $this->makeReservation('Ana Nueva');

        $html = $this->get('/admin/calendario')->assertOk()->getContent();

        $this->assertStringNotContainsString('data-dropdown-kind="status"', $html, 'El desplegable de filtro por estado ya no aparece.');
        $this->assertStringNotContainsString('adm-cal__filter-dot', $html);
        $this->assertStringNotContainsString('Filtrar reservas por estado', $html);
    }

    public function test_reservations_created_before_are_not_new(): void
    {
        $this->login();
        $reservation = $this->makeReservation('Vieja');
        $reservation->update(['seen_at' => now()]);

        $html = $this->get('/admin/calendario')->assertOk()->getContent();

        $this->assertStringNotContainsString('data-notif-item', $html, 'La lista de reservas nuevas ya no existe.');
        $this->assertStringNotContainsString('data-notif-panel', $html);
    }

    public function test_mark_all_as_seen_clears_the_badge(): void
    {
        $this->login();
        $this->makeReservation('Ana Nueva');

        $this->postJson('/admin/calendario/notificaciones/leer')->assertOk()->assertJson(['pending' => 0]);

        $this->get('/admin/calendario')->assertOk();
        $this->assertSame(0, Reservation::whereNull('seen_at')->count());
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
        $this->assertSame(1, Reservation::whereNull('seen_at')->count());
    }
}
