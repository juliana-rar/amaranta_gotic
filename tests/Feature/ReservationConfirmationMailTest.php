<?php

namespace Tests\Feature;

use App\Mail\ReservationConfirmation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ReservationConfirmationMailTest extends TestCase
{
    use RefreshDatabase;

    public function test_confirmation_mail_is_sent_when_requesting_a_reservation(): void
    {
        Mail::fake();
        $this->seed();

        $response = $this->post('/reservar', [
            'submit' => '1',
            'customer_name' => 'Ana Prueba',
            'phone' => '600111222',
            'email' => 'ana@example.com',
            'party_size' => 4,
            'children_count' => 1,
            'high_chair_count' => 1,
            'date' => now()->addDays(2)->toDateString(),
            'time' => '13:30',
            'comments' => 'Mesa junto a la ventana',
        ]);

        $response->assertOk();
        $response->assertSee('Solicitud recibida', false);
        $response->assertSee('Te hemos enviado un correo de confirmación', false);

        Mail::assertSent(ReservationConfirmation::class, function (ReservationConfirmation $mail) {
            return $mail->hasTo('ana@example.com')
                && $mail->envelope()->subject === 'Solicitud de reserva recibida · Amaranta Gótico';
        });
    }

    public function test_reservation_is_saved_even_if_the_mail_fails(): void
    {
        $this->seed();
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('smtp caído'));

        $response = $this->post('/reservar', [
            'submit' => '1',
            'customer_name' => 'Luis Prueba',
            'email' => 'luis@example.com',
            'party_size' => 2,
            'children_count' => 0,
            'high_chair_count' => 0,
            'date' => now()->addDays(2)->toDateString(),
            'time' => '20:00',
        ]);

        $response->assertOk();
        $response->assertSee('Solicitud recibida', false);
        $this->assertDatabaseHas('reservations', ['customer_name' => 'Luis Prueba']);
    }

    public function test_confirmation_mail_contains_the_reservation_details(): void
    {
        $this->seed();

        $client = \App\Models\Client::create(['name' => 'Ana Prueba', 'email' => 'ana@example.com']);
        $reservation = \App\Models\Reservation::create([
            'client_id' => $client->id,
            'customer_name' => 'Ana Prueba',
            'phone' => '600111222',
            'date' => now()->addDays(2)->toDateString(),
            'time' => '13:30',
            'party_size' => 4,
            'children_count' => 1,
            'high_chair_count' => 1,
            'comments' => 'Mesa junto a la ventana',
            'status' => 'pendiente',
        ]);

        $html = (new ReservationConfirmation($reservation))->render();

        $this->assertStringContainsString('Solicitud de reserva recibida', $html);
        $this->assertStringContainsString($reservation->date->format('d/m/Y'), $html);
        $this->assertStringContainsString('13:30', $html);
        $this->assertStringContainsString('Mesa junto a la ventana', $html);
        $this->assertStringContainsString('pendiente de confirmación', $html);
        $this->assertStringContainsString('ana@example.com', $html);
    }
}
