<?php

namespace Tests\Feature;

use App\Models\Calculation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalculationDeleteApiTest extends TestCase
{
    use RefreshDatabase;

    /*
    |--------------------------------------------------------------------------
    | DELETE /api/calculations/{id}
    |--------------------------------------------------------------------------
    */

    public function test_delete_calculation_returns_204(): void
    {
        $calculation = Calculation::create([
            'expression' => '1+1',
            'result' => 2,
        ]);

        $response = $this->deleteJson("/api/calculations/{$calculation->id}");

        $response->assertStatus(204);
    }

    public function test_delete_calculation_removes_from_database(): void
    {
        $calculation = Calculation::create([
            'expression' => '5*5',
            'result' => 25,
        ]);

        $this->deleteJson("/api/calculations/{$calculation->id}");

        $this->assertDatabaseMissing('calculations', [
            'id' => $calculation->id,
        ]);
    }

    public function test_delete_nonexistent_calculation_returns_404(): void
    {
        $response = $this->deleteJson('/api/calculations/99999');

        $response->assertStatus(404);
    }

    /*
    |--------------------------------------------------------------------------
    | DELETE /api/calculations
    |--------------------------------------------------------------------------
    */

    public function test_clear_all_calculations_returns_204(): void
    {
        Calculation::create(['expression' => '1+1', 'result' => 2]);
        Calculation::create(['expression' => '2+2', 'result' => 4]);

        $response = $this->deleteJson('/api/calculations');

        $response->assertStatus(204);
    }

    public function test_clear_all_removes_all_from_database(): void
    {
        Calculation::create(['expression' => '1+1', 'result' => 2]);
        Calculation::create(['expression' => '2+2', 'result' => 4]);
        Calculation::create(['expression' => '3+3', 'result' => 6]);

        $this->deleteJson('/api/calculations');

        $this->assertDatabaseCount('calculations', 0);
    }

    public function test_clear_all_on_empty_table_returns_204(): void
    {
        $response = $this->deleteJson('/api/calculations');

        $response->assertStatus(204);
    }
}
