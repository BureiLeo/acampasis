<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => 'admin', 'active' => true]));
    }

    public function test_create_and_list_camp(): void
    {
        $this->withoutVite();
        $this->get('/edicoes')->assertOk()->assertSee('Nenhuma edição');
        $data = ['name' => 'Acampa Jovem', 'location' => 'Sítio', 'starts_on' => '2027-02-01', 'ends_on' => '2027-02-03'];
        $this->post('/edicoes', $data)->assertRedirect('/edicoes');
        $this->assertDatabaseHas('camps', ['name' => 'Acampa Jovem', 'capacity' => null]);
        $this->get('/edicoes')->assertSee('Acampa Jovem')->assertSee('03/02/2027');
    }

    public function test_invalid_dates_are_rejected(): void
    {
        $this->post('/edicoes', ['starts_on' => '2027-02-03', 'ends_on' => '2027-02-01'])
            ->assertSessionHasErrors(['name', 'location', 'ends_on']);
        $this->assertDatabaseCount('camps', 0);
    }
}
