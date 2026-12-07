<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase2AccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_guest_cannot_view_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_accounting_can_login(): void
    {
        $this->post('/login', [
            'email' => 'accounting@provesta.test',
            'password' => 'ProvestaDemo!2026',
        ])->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_owner_cannot_create_unit(): void
    {
        $owner = User::where('email', 'owner@provesta.test')->firstOrFail();
        $this->actingAs($owner)->postJson('/units', [
            'code' => 'UNIT-TEST-99',
            'location' => 'Bandung',
            'sale_price' => '100000000.00',
        ])->assertForbidden();
    }

    public function test_buyer_cannot_see_another_buyers_booking(): void
    {
        $buyer = User::where('email', 'pembeli@provesta.test')->firstOrFail();
        $another = User::factory()->create();
        $another->assignRole('Pembeli');
        $booking = Booking::firstOrFail();
        $this->actingAs($another)->getJson('/bookings/'.$booking->id)->assertForbidden();
        $this->actingAs($buyer)->getJson('/bookings/'.$booking->id)->assertOk();
    }
}
