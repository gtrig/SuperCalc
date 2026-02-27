<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalculateApiTest extends TestCase
{
    use RefreshDatabase;

    /*
    |--------------------------------------------------------------------------
    | POST /api/calculate — Success Cases
    |--------------------------------------------------------------------------
    */

    public function test_calculate_returns_result(): void
    {
        $response = $this->postJson('/api/calculate', [
            'expression' => '2+3',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure(['id', 'expression', 'result', 'created_at'])
            ->assertJson([
                'expression' => '2+3',
                'result' => 5,
            ]);
    }

    public function test_calculate_persists_to_database(): void
    {
        $this->postJson('/api/calculate', [
            'expression' => '10*5',
        ]);

        $this->assertDatabaseHas('calculations', [
            'expression' => '10*5',
            'result' => 50,
        ]);
    }

    public function test_calculate_handles_complex_expression(): void
    {
        $response = $this->postJson('/api/calculate', [
            'expression' => '(2+3)*4',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'expression' => '(2+3)*4',
                'result' => 20,
            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | POST /api/calculate — Validation & Error Cases
    |--------------------------------------------------------------------------
    */

    public function test_calculate_requires_expression(): void
    {
        $response = $this->postJson('/api/calculate', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('expression');
    }

    public function test_calculate_expression_must_be_string(): void
    {
        $response = $this->postJson('/api/calculate', [
            'expression' => 12345,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('expression');
    }

    public function test_calculate_division_by_zero_returns_422(): void
    {
        $response = $this->postJson('/api/calculate', [
            'expression' => '10/0',
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'error' => 'Division by zero',
            ]);
    }

    public function test_calculate_invalid_expression_returns_422(): void
    {
        $response = $this->postJson('/api/calculate', [
            'expression' => 'abc',
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure(['error']);
    }

    public function test_calculate_division_by_zero_does_not_persist(): void
    {
        $this->postJson('/api/calculate', [
            'expression' => '10/0',
        ]);

        $this->assertDatabaseCount('calculations', 0);
    }

    /*
    |--------------------------------------------------------------------------
    | POST /api/calculate — Edge Cases
    |--------------------------------------------------------------------------
    */

    public function test_calculate_overflow_returns_422(): void
    {
        $response = $this->postJson('/api/calculate', [
            'expression' => '2^10000',
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure(['error']);
    }

    public function test_calculate_overflow_does_not_persist(): void
    {
        $this->postJson('/api/calculate', [
            'expression' => '2^10000',
        ]);

        $this->assertDatabaseCount('calculations', 0);
    }

    public function test_calculate_expression_too_long_returns_422(): void
    {
        $response = $this->postJson('/api/calculate', [
            'expression' => str_repeat('1+', 200).'1',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('expression');
    }

    public function test_calculate_large_result_persists_correctly(): void
    {
        $response = $this->postJson('/api/calculate', [
            'expression' => '5*3700000000000',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'result' => 18500000000000,
            ]);

        $this->assertDatabaseCount('calculations', 1);
    }
}
