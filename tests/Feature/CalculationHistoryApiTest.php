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

    public function test_returns_empty_data_when_no_calculations(): void
    {
        $response = $this->getJson('/api/calculations');

        $response->assertStatus(200)
            ->assertJsonPath('data', []);
    }

    public function test_returns_calculations_in_data_key(): void
    {
        Calculation::create(['expression' => '2+3', 'result' => 5]);
        Calculation::create(['expression' => '10*5', 'result' => 50]);

        $response = $this->getJson('/api/calculations');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }

    public function test_returns_calculations_ordered_by_newest_first(): void
    {
        $older = Calculation::create(['expression' => '2+3', 'result' => 5]);
        $newer = Calculation::create(['expression' => '10*5', 'result' => 50]);

        $response = $this->getJson('/api/calculations');

        $response->assertStatus(200);

        $data = $response->json('data');
        $this->assertEquals($newer->id, $data[0]['id']);
        $this->assertEquals($older->id, $data[1]['id']);
    }

    public function test_returns_expected_fields(): void
    {
        Calculation::create(['expression' => '2+3', 'result' => 5]);

        $response = $this->getJson('/api/calculations');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    ['id', 'expression', 'result', 'created_at'],
                ],
            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | GET /api/calculations — Cursor Pagination
    |--------------------------------------------------------------------------
    */

    public function test_returns_max_10_calculations_per_page(): void
    {
        for ($i = 0; $i < 15; $i++) {
            Calculation::create(['expression' => "{$i}+1", 'result' => $i + 1]);
        }

        $response = $this->getJson('/api/calculations');

        $response->assertStatus(200)
            ->assertJsonCount(10, 'data');
    }

    public function test_returns_next_cursor_when_more_results_exist(): void
    {
        for ($i = 0; $i < 15; $i++) {
            Calculation::create(['expression' => "{$i}+1", 'result' => $i + 1]);
        }

        $response = $this->getJson('/api/calculations');

        $response->assertStatus(200);
        $this->assertNotNull($response->json('next_cursor'));
        $this->assertNotNull($response->json('next_page_url'));
    }

    public function test_no_next_cursor_when_all_results_fit(): void
    {
        for ($i = 0; $i < 5; $i++) {
            Calculation::create(['expression' => "{$i}+1", 'result' => $i + 1]);
        }

        $response = $this->getJson('/api/calculations');

        $response->assertStatus(200);
        $this->assertNull($response->json('next_cursor'));
    }

    public function test_cursor_loads_next_page(): void
    {
        for ($i = 0; $i < 15; $i++) {
            Calculation::create(['expression' => "{$i}+1", 'result' => $i + 1]);
        }

        $firstPage = $this->getJson('/api/calculations');
        $nextCursor = $firstPage->json('next_cursor');

        $secondPage = $this->getJson("/api/calculations?cursor={$nextCursor}");

        $secondPage->assertStatus(200)
            ->assertJsonCount(5, 'data');
    }
}
