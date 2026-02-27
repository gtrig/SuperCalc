<?php

namespace Tests\Unit;

use App\Services\CalculationService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class CalculationServiceTest extends TestCase
{
    private CalculationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new CalculationService;
    }

    /*
    |--------------------------------------------------------------------------
    | Basic Operations
    |--------------------------------------------------------------------------
    |
    | Tests for the individual add, subtract, multiply, and divide methods.
    |
    */

    public function test_add(): void
    {
        $this->assertEquals(5, $this->service->add(2, 3));
    }

    public function test_subtract(): void
    {
        $this->assertEquals(6, $this->service->subtract(10, 4));
    }

    public function test_subtract_negative_result(): void
    {
        $this->assertEquals(-7, $this->service->subtract(3, 10));
    }

    public function test_multiply(): void
    {
        $this->assertEquals(21, $this->service->multiply(3, 7));
    }

    public function test_divide(): void
    {
        $this->assertEquals(4, $this->service->divide(20, 5));
    }

    public function test_divide_decimal_result(): void
    {
        $this->assertEqualsWithDelta(3.3333333333, $this->service->divide(10, 3), 0.0001);
    }

    public function test_divide_by_zero_throws_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service->divide(10, 0);
    }

    /*
    |--------------------------------------------------------------------------
    | Simple Calculations
    |--------------------------------------------------------------------------
    |
    | Tests for calculate() with simple "number operator number" expressions.
    |
    */

    public function test_calculate_simple_addition(): void
    {
        $this->assertEquals(5, $this->service->calculate('2+3'));
    }

    public function test_calculate_simple_subtraction(): void
    {
        $this->assertEquals(6, $this->service->calculate('10-4'));
    }

    public function test_calculate_simple_multiplication(): void
    {
        $this->assertEquals(21, $this->service->calculate('3*7'));
    }

    public function test_calculate_simple_division(): void
    {
        $this->assertEquals(4, $this->service->calculate('20/5'));
    }

    public function test_calculate_with_spaces(): void
    {
        $this->assertEquals(5, $this->service->calculate(' 2 + 3 '));
    }

    public function test_calculate_unary_plus_returns_value(): void
    {
        $this->assertEquals(5, $this->service->calculate('+5'));
    }

    /*
    |--------------------------------------------------------------------------
    | Complex Calculations
    |--------------------------------------------------------------------------
    |
    | Tests for calculate() with operator precedence, parentheses, and nesting.
    |
    */

    public function test_calculate_respects_operator_precedence(): void
    {
        $this->assertEquals(14, $this->service->calculate('2+3*4'));
    }

    public function test_calculate_parentheses_override_precedence(): void
    {
        $this->assertEquals(20, $this->service->calculate('(2+3)*4'));
    }

    public function test_calculate_nested_parentheses(): void
    {
        $this->assertEquals(36, $this->service->calculate('((2+3)*4)+16'));
    }

    public function test_calculate_multiple_operations_same_precedence(): void
    {
        $this->assertEquals(3, $this->service->calculate('10-4-3'));
    }

    public function test_calculate_complex_expression(): void
    {
        $this->assertEquals(50, $this->service->calculate('(2+3)*(4+6)'));
    }

    public function test_calculate_deeply_nested(): void
    {
        $this->assertEquals(6, $this->service->calculate('((1+2))*(((2)))'));
    }

    /*
    |--------------------------------------------------------------------------
    | Exponentiation
    |--------------------------------------------------------------------------
    |
    | Tests for the power method and ^ operator in expressions.
    |
    */

    public function test_power(): void
    {
        $this->assertEquals(8, $this->service->power(2, 3));
    }

    public function test_calculate_simple_power(): void
    {
        $this->assertEquals(8, $this->service->calculate('2^3'));
    }

    public function test_calculate_power_precedence(): void
    {
        $this->assertEquals(11, $this->service->calculate('2+3^2'));
    }

    public function test_calculate_power_right_associative(): void
    {
        $this->assertEquals(512, $this->service->calculate('2^3^2'));
    }

    /*
    |--------------------------------------------------------------------------
    | Square Root
    |--------------------------------------------------------------------------
    |
    | Tests for the squareRoot method and sqrt() function in expressions.
    |
    */

    public function test_square_root(): void
    {
        $this->assertEquals(3, $this->service->squareRoot(9));
    }

    public function test_square_root_of_zero(): void
    {
        $this->assertEquals(0, $this->service->squareRoot(0));
    }

    public function test_square_root_negative_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service->squareRoot(-4);
    }

    public function test_calculate_sqrt_expression(): void
    {
        $this->assertEquals(3, $this->service->calculate('sqrt(9)'));
    }

    public function test_calculate_sqrt_nested(): void
    {
        $this->assertEquals(5, $this->service->calculate('sqrt(16+9)'));
    }

    public function test_calculate_sqrt_multiplied_by_sqrt(): void
    {
        $this->assertEquals(6, $this->service->calculate('sqrt(4)*sqrt(9)'));
    }

    public function test_calculate_sqrt_plus_number(): void
    {
        $this->assertEquals(7, $this->service->calculate('sqrt(4)+5'));
    }

    /*
    |--------------------------------------------------------------------------
    | Stretch Goal Expression
    |--------------------------------------------------------------------------
    |
    | The full CalcTek example combining sqrt, ^, and arithmetic.
    |
    */

    public function test_calculate_stretch_goal_expression(): void
    {
        $this->assertEqualsWithDelta(31.5, $this->service->calculate('sqrt(((9*9)/12+(13-4))*2)^2'), 0.0001);
    }

    /*
    |--------------------------------------------------------------------------
    | Invalid Expressions
    |--------------------------------------------------------------------------
    |
    | Tests for calculate() with malformed or unsupported expressions.
    |
    */

    public function test_calculate_invalid_expression_throws_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service->calculate('abc');
    }

    public function test_calculate_empty_string_throws_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service->calculate('');
    }

    public function test_calculate_only_operator_throws_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service->calculate('+');
    }

    public function test_calculate_missing_right_operand_throws_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service->calculate('5+');
    }

    public function test_calculate_double_plus_treated_as_unary(): void
    {
        $this->assertEquals(8, $this->service->calculate('5++3'));
    }

    public function test_calculate_unmatched_opening_paren_throws_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service->calculate('(2+3');
    }

    public function test_calculate_unmatched_closing_paren_throws_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service->calculate('2+3)');
    }

    public function test_calculate_letters_mixed_with_numbers_throws_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service->calculate('2+abc');
    }

    public function test_calculate_division_by_zero_in_expression_throws_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service->calculate('10/0');
    }

    public function test_calculate_sqrt_no_parens_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service->calculate('sqrt9');
    }

    public function test_calculate_unknown_function_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service->calculate('foo(9)');
    }

    /*
    |--------------------------------------------------------------------------
    | Unary Minus
    |--------------------------------------------------------------------------
    |
    | Expressions that start with a negative sign or use negation with parens.
    |
    */

    public function test_calculate_negative_number(): void
    {
        $this->assertEquals(-5, $this->service->calculate('-5'));
    }

    public function test_calculate_unary_minus_before_parens(): void
    {
        $this->assertEquals(-8, $this->service->calculate('-(5+3)'));
    }

    public function test_calculate_unary_minus_in_subexpression(): void
    {
        $this->assertEquals(2, $this->service->calculate('10+-(5+3)'));
    }

    public function test_calculate_unary_minus_before_nested_parens(): void
    {
        $this->assertEquals(-20, $this->service->calculate('-(2+3)*4'));
    }

    /*
    |--------------------------------------------------------------------------
    | Implicit Multiplication
    |--------------------------------------------------------------------------
    |
    | Expressions where * is implied by mathematical convention.
    |
    */

    public function test_calculate_implicit_multiplication_number_paren(): void
    {
        $this->assertEquals(14, $this->service->calculate('2(3+4)'));
    }

    public function test_calculate_implicit_multiplication_paren_number(): void
    {
        $this->assertEquals(15, $this->service->calculate('(3+2)3'));
    }

    public function test_calculate_implicit_multiplication_paren_paren(): void
    {
        $this->assertEquals(21, $this->service->calculate('(3)(7)'));
    }

    /*
    |--------------------------------------------------------------------------
    | Floating-point Precision
    |--------------------------------------------------------------------------
    |
    | Ensure results are rounded to avoid IEEE 754 artifacts.
    |
    */

    public function test_calculate_floating_point_precision(): void
    {
        $this->assertEquals(0.3, $this->service->calculate('0.1+0.2'));
    }

    public function test_calculate_floating_point_subtraction_precision(): void
    {
        $this->assertEquals(0.0, $this->service->calculate('0.3-0.1-0.2'));
    }

    /*
    |--------------------------------------------------------------------------
    | Result Overflow
    |--------------------------------------------------------------------------
    |
    | Expressions whose results exceed representable limits.
    |
    */

    public function test_calculate_result_infinity_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('too large');
        $this->service->calculate('2^10000');
    }

    public function test_calculate_negative_infinity_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('too large');
        $this->service->calculate('-(2^10000)');
    }

    /*
    |--------------------------------------------------------------------------
    | Zero to Power of Zero
    |--------------------------------------------------------------------------
    */

    public function test_calculate_zero_power_zero(): void
    {
        $this->assertEquals(1, $this->service->calculate('0^0'));
    }

    /*
    |--------------------------------------------------------------------------
    | Spaces in Function Calls
    |--------------------------------------------------------------------------
    */

    public function test_calculate_sqrt_with_space_before_paren(): void
    {
        $this->assertEquals(3, $this->service->calculate('sqrt (9)'));
    }

    public function test_calculate_expression_with_extra_spaces(): void
    {
        $this->assertEquals(14, $this->service->calculate('  2 +  3 * 4  '));
    }
}
