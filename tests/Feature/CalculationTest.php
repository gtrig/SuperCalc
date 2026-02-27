<?php

namespace Tests\Feature;

use App\Models\Calculation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalculationTest extends TestCase
{
    use RefreshDatabase;

    public function test_calculations_table_has_expected_columns(): void
    {
        $calculation = Calculation::create([
            'expression' => '2+3',
            'result' => 5,
        ]);

        $this->assertDatabaseHas('calculations', [
            'id' => $calculation->id,
            'expression' => '2+3',
            'result' => 5,
        ]);
    }

    public function test_calculation_has_timestamps(): void
    {
        $calculation = Calculation::create([
            'expression' => '10-7',
            'result' => 3,
        ]);

        $this->assertNotNull($calculation->created_at);
        $this->assertNotNull($calculation->updated_at);
    }
}
