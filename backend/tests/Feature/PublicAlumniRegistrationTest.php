<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Guest;

class PublicAlumniRegistrationTest extends ApiTestCase
{
    public function test_public_registration_info_only_exposes_event_details(): void
    {
        $event = $this->makeEvent([
            'name' => 'Wisuda Alumni 2026',
            'event_type' => 'santri',
            'location' => 'Gedung Utama',
        ]);

        $this->makeGuest($event, [
            'name' => 'Tamu Rahasia',
            'whatsapp_number' => '6281234567890',
            'category' => 'Alumni',
        ]);

        $json = $this->getJson('/api/public/santri/registration')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.event.name', 'Wisuda Alumni 2026')
            ->assertJsonPath('data.event.location', 'Gedung Utama')
            ->json();

        $this->assertArrayNotHasKey('guests', $json['data']['event']);
        $this->assertArrayNotHasKey('stats', $json['data']);
        $this->assertStringNotContainsString('Tamu Rahasia', json_encode($json));
    }

    public function test_alumni_can_register_publicly_and_receive_an_invitation(): void
    {
        $this->postJson('/api/public/santri/registration', [
            'name' => 'Fikri Maulana',
            'wali_angkatan' => 'Angkatan 2024',
            'whatsapp_number' => '081298761006',
        ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('created', true)
            ->assertJsonPath('data.created', true)
            ->assertJsonPath('data.guest.name', 'Fikri Maulana')
            ->assertJsonPath('data.guest.category', 'Alumni')
            ->assertJsonPath('data.guest.santri_code', 'A001')
            ->assertJsonPath('data.invitation.invitation_url', fn ($value) => str_contains($value, '/santri/undangan/'));

        $event = Event::where('event_type', 'santri')->firstOrFail();

        $this->assertDatabaseHas('guests', [
            'event_id' => $event->id,
            'name' => 'Fikri Maulana',
            'category' => 'Alumni',
            'whatsapp_number' => '6281298761006',
            'santri_code' => 'A001',
            'wali_angkatan' => 'Angkatan 2024',
        ]);

        $guest = Guest::where('name', 'Fikri Maulana')->firstOrFail();

        $this->assertDatabaseHas('invitations', [
            'guest_id' => $guest->id,
            'event_id' => $event->id,
        ]);
    }

    public function test_same_whatsapp_number_does_not_create_a_duplicate_alumni(): void
    {
        $first = $this->postJson('/api/public/santri/registration', [
            'name' => 'Fikri Maulana',
            'whatsapp_number' => '081298761006',
        ])->assertCreated()->json('data');

        $this->postJson('/api/public/santri/registration', [
            'name' => 'Nama Berbeda',
            'whatsapp_number' => '+62 812-9876-1006',
        ])
            ->assertOk()
            ->assertJsonPath('created', false)
            ->assertJsonPath('data.created', false)
            ->assertJsonPath('data.guest.name', 'Fikri Maulana')
            ->assertJsonPath('data.guest.unique_token', $first['guest']['unique_token']);

        $this->assertSame(1, Guest::where('category', 'Alumni')->count());
    }

    public function test_public_registration_validates_required_fields(): void
    {
        $this->postJson('/api/public/santri/registration', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'whatsapp_number']);
    }
}
