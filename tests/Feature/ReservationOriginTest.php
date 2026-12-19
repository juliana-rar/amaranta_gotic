<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Reservation;
use App\Models\ReservationOrigin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ReservationOriginTest extends TestCase
{
    use RefreshDatabase;

    private function login(): void
    {
        $this->seed();
        $this->post('/login', ['username' => 'admin', 'password' => 'admin1234'])->assertRedirect('/admin');
    }

    private function origin(string $slug): ReservationOrigin
    {
        return ReservationOrigin::where('slug', $slug)->firstOrFail();
    }

    private function makeReservation(string $name, ?ReservationOrigin $origin = null): Reservation
    {
        return Reservation::create([
            'customer_name' => $name,
            'phone' => '600000001',
            'date' => now()->addDays(2)->toDateString(),
            'time' => '13:30',
            'party_size' => 2,
            'children_count' => 0,
            'high_chair_count' => 0,
            // 'confirmada' para que no aparezca en la campana de pendientes del layout
            'status' => 'confirmada',
            'origin_id' => $origin?->id,
            'seen_at' => now(), // fuera de la campana para no enmascarar aserciones
        ]);
    }

    public function test_calendar_shows_origin_filters_and_column(): void
    {
        $this->login();
        $this->makeReservation('Ana Web', $this->origin('web'));
        $this->makeReservation('Luis Sin Origen');

        $html = $this->get('/admin/calendario')->assertOk()->getContent();

        $this->assertStringContainsString('Origen de la reserva', $html);
        $this->assertStringContainsString('Gestionar orígenes', $html);
        $this->assertStringContainsString('<th>Origen</th>', $html);
        $this->assertStringContainsString('data-reservation-origin-label="Web"', $html);
        $this->assertStringContainsString('Sin origen', $html);
    }

    public function test_calendar_filters_reservations_by_origin(): void
    {
        $this->login();
        $this->makeReservation('De la web', $this->origin('web'));
        $this->makeReservation('Del telefono', $this->origin('telefono'));
        $this->makeReservation('Sin canal');

        $html = $this->get('/admin/calendario?origen='.$this->origin('web')->id)->assertOk()->getContent();
        $this->assertStringContainsString('De la web', $html);
        $this->assertStringNotContainsString('Del telefono', $html);
        $this->assertStringNotContainsString('Sin canal', $html);

        $htmlNone = $this->get('/admin/calendario?origen=sin')->assertOk()->getContent();
        $this->assertStringContainsString('Sin canal', $htmlNone);
        $this->assertStringNotContainsString('De la web', $htmlNone);
    }

    public function test_admin_can_assign_an_origin_when_creating_a_reservation(): void
    {
        $this->login();
        $groupon = $this->origin('groupon');

        $this->post('/admin/calendario/reservas', [
            'customer_name' => 'Marta Groupon',
            'phone' => '600111222',
            'date' => now()->addDay()->toDateString(),
            'time' => '14:00',
            'party_size' => 4,
            'children_count' => 0,
            'high_chair_count' => 0,
            'origin_id' => $groupon->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('reservations', [
            'customer_name' => 'Marta Groupon',
            'origin_id' => $groupon->id,
        ]);
    }

    public function test_admin_can_change_the_origin_when_editing(): void
    {
        $this->login();
        $reservation = $this->makeReservation('Editable', $this->origin('web'));

        $this->patch('/admin/calendario/reservas/'.$reservation->id, [
            'customer_name' => 'Editable',
            'phone' => '600000001',
            'date' => $reservation->date->toDateString(),
            'time' => '13:30',
            'party_size' => 2,
            'children_count' => 0,
            'high_chair_count' => 0,
            'status' => 'pendiente',
            'origin_id' => $this->origin('google-maps')->id,
        ])->assertRedirect();

        $this->assertSame($this->origin('google-maps')->id, $reservation->fresh()->origin_id);
    }

    public function test_public_web_reservations_are_marked_with_the_web_origin(): void
    {
        $this->seed();
        Mail::fake();

        $this->post('/reservar', [
            'submit' => '1',
            'customer_name' => 'Cliente Web',
            'email' => 'cliente@example.com',
            'phone' => '600333444',
            'party_size' => 2,
            'children_count' => 0,
            'high_chair_count' => 0,
            'date' => now()->addDay()->toDateString(),
            'time' => '13:00',
        ])->assertOk();

        $this->assertDatabaseHas('reservations', [
            'customer_name' => 'Cliente Web',
            'origin_id' => $this->origin('web')->id,
        ]);
    }

    public function test_origins_page_lists_and_creates_origins(): void
    {
        $this->login();

        $html = $this->get('/admin/calendario/origenes')->assertOk()->getContent();
        $this->assertStringContainsString('Groupon', $html);
        $this->assertStringContainsString('Google Maps', $html);

        $this->post('/admin/calendario/origenes', [
            'name' => 'Instagram',
            'color' => '#123456',
            'is_active' => '1',
        ])->assertRedirect(route('admin.calendar.origins'));

        $origin = ReservationOrigin::where('name', 'Instagram')->firstOrFail();
        $this->assertSame('instagram', $origin->slug);
        $this->assertTrue($origin->is_active);
        $this->assertSame('#123456', $origin->color);

        $this->post('/admin/calendario/origenes', ['name' => 'Instagram'])
            ->assertSessionHasErrors('name');
    }

    public function test_used_origins_cannot_be_deleted_until_they_are_empty(): void
    {
        $this->login();
        $origin = $this->origin('groupon');
        $reservation = $this->makeReservation('Con groupon', $origin);

        $this->delete('/admin/calendario/origenes/'.$origin->id)
            ->assertSessionHasErrors('origin');
        $this->assertNotNull($origin->fresh());

        $reservation->delete();
        $this->delete('/admin/calendario/origenes/'.$origin->id)
            ->assertRedirect(route('admin.calendar.origins'));
        $this->assertNull($origin->fresh());
    }

    public function test_deactivated_origins_stay_visible_on_old_reservations(): void
    {
        $this->login();
        $origin = $this->origin('groupon');
        $origin->update(['is_active' => false]);
        $this->makeReservation('Vieja reserva groupon', $origin);

        $html = $this->get('/admin/calendario')->assertOk()->getContent();
        // La reserva histórica conserva su etiqueta en la tabla…
        $this->assertStringContainsString('data-reservation-origin-label="Groupon"', $html);
        // …pero deja de ofrecerse al crear reservas nuevas.
        $createPos = strpos($html, 'data-create-reservation-modal');
        preg_match('/name="origin_id".*?<\/select>/s', $createPos === false ? '' : substr($html, $createPos), $matches);
        $this->assertStringContainsString('Web', $matches[0] ?? '');
        $this->assertStringNotContainsString('Groupon', $matches[0] ?? '');
    }

    public function test_clients_page_shows_the_usual_origin(): void
    {
        $this->login();
        $client = Client::create(['name' => 'Marta Cliente', 'phone' => '600999888']);
        $this->makeClientReservation($client, $this->origin('web'));
        $this->makeClientReservation($client, $this->origin('web'));
        $this->makeClientReservation($client, $this->origin('telefono'));

        $html = $this->get('/admin/clientes')->assertOk()->getContent();

        $this->assertStringContainsString('Origen habitual', $html);
        $this->assertStringContainsString('data-sort-value="Web"', $html);
        $this->assertStringContainsString('2 de 3 reservas', $html);
    }

    public function test_clients_page_marks_clients_without_origin_data(): void
    {
        $this->login();
        $client = Client::create(['name' => 'Sin Canal', 'phone' => '600777666']);
        $this->makeClientReservation($client, null);

        $html = $this->get('/admin/clientes')->assertOk()->getContent();

        $this->assertStringContainsString('Sin datos', $html);
    }

    public function test_client_detail_shows_origin_summary_and_per_reservation_origin(): void
    {
        $this->login();
        $client = Client::create(['name' => 'Marta Cliente', 'phone' => '600999888']);
        $this->makeClientReservation($client, $this->origin('web'));
        $this->makeClientReservation($client, $this->origin('web'));
        $this->makeClientReservation($client, $this->origin('groupon'));

        $json = $this->getJson('/admin/clientes/'.$client->id.'/detalle')->assertOk()->json();

        $this->assertSame('Web', $json['origin']['name']);
        $this->assertSame(2, $json['origin']['total']);
        $this->assertSame(67, $json['origin']['share']);
        $this->assertContains('Web', array_column($json['reservations'], 'origin'));
        $this->assertContains('Groupon', array_column($json['reservations'], 'origin'));
    }

    public function test_client_detail_without_origins_returns_null(): void
    {
        $this->login();
        $client = Client::create(['name' => 'Sin Canal', 'phone' => '600777666']);
        $this->makeClientReservation($client, null);

        $json = $this->getJson('/admin/clientes/'.$client->id.'/detalle')->assertOk()->json();

        $this->assertNull($json['origin']);
        $this->assertSame([null], array_values(array_unique(array_column($json['reservations'], 'origin'))));
    }

    /** Reserva ligada a un cliente concreto (para la sección /clientes). */
    private function makeClientReservation(Client $client, ?ReservationOrigin $origin): Reservation
    {
        return Reservation::create([
            'client_id' => $client->id,
            'customer_name' => $client->name,
            'phone' => $client->phone,
            'date' => now()->subMonths(3)->addDays(rand(1, 60))->toDateString(),
            'time' => '13:30',
            'party_size' => 2,
            'children_count' => 0,
            'high_chair_count' => 0,
            'status' => 'completada',
            'origin_id' => $origin?->id,
            'seen_at' => now(),
        ]);
    }
}
