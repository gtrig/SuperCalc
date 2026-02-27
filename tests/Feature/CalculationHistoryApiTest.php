<?php

namespace Tests\Feature;

use App\Models\Calculation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalculationHistoryApiTest extends TestCase
{
    use RefreshDatabase;

    /*
    |--------------------------------------------------------------------------
    | GET /api/calculations — Success Cases
    |--------------------------------------------------------------------------
    */

    public function test_returns_empty_array_when_no_calculations(): void
    {
        $response = $this->getJson('/api/calculations');

        $response->assertStatus(200)
            ->assertJson([]);
    }

    public function test_returns_all_calculations(): void
    {
        Calculation::create(['expression' => '2+3', 'result' => 5]);
        Calculation::create(['expression' => '10*5', 'result' => 50]);

        $response = $this->getJson('/api/calculations');

        $response->assertStatus(200)
            ->assertJsonCount(2);
    }

    public function test_returns_calculations_ordered_by_newest_first(): void
    {
        $older = Calculation::create(['expression' => '2+3', 'result' => 5]);
        $newer = Calculation::create(['expression' => '10*5', 'result' => 50]);

        $response = $this->getJson('/api/calculations');

        $response->assertStatus(200);

        $data = $response->json();
        $this->assertEquals($newer->id, $data[0]['id']);
        $this->assertEquals($older->id, $data[1]['id']);
    }

    public function test_returns_expected_fields(): void
    {
        Calculation::create(['expression' => '2+3', 'result' => 5]);

        $response = $this->getJson('/api/calculations');

        $response->assertStatus(200)
            ->assertJsonStructure([
                ['id', 'expression', 'result', 'created_at'],
            ]);
    }
}
