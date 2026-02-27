<?php

namespace App\Services;

use InvalidArgumentException;

class CalculationService
{
    /**
     * Add two numbers.
     *
     * @param  float  $a
     * @param  float  $b
     * @return float
     */
    public function add(float $a, float $b): float
    {
        return $a + $b;
    }

    /**
     * Subtract two numbers.
     *
     * @param  float  $a
     * @param  float  $b
     * @return float
     */
    public function subtract(float $a, float $b): float
    {
        return $a - $b;
    }

    /**
     * Multiply two numbers.
     *
     * @param  float  $a
     * @param  float  $b
     * @return float
     */
    public function multiply(float $a, float $b): float
    {
        return $a * $b;
    }

    /**
     * Divide two numbers.
     *
     * @param  float  $dividend
     * @param  float  $divisor
     * @return float
     *
     * @throws \InvalidArgumentException
     */
    public function divide(float $dividend, float $divisor): float
    {
        if ($divisor == 0) {
            throw new InvalidArgumentException('Division by zero');
        }

        return $dividend / $divisor;
    }

    /**
     * Parse and evaluate a mathematical expression.
     *
     * Recursively breaks down complex expressions until each part
     * is simple enough to evaluate directly.
     *
     * @param  string  $expression
     * @return float
     *
     * @throws \InvalidArgumentException
     */
    public function calculate(string $expression): float
    {
        $expression = trim($expression);
        $expression = $this->stripOuterParentheses($expression);

        if (is_numeric($expression)) {
            return (float) $expression;
        }

        if ($this->isSimple($expression)) {
            return $this->evaluateSimple($expression);
        }

        return $this->evaluateComplex($expression);
    }

    /**
     * Determine if the expression is a simple "number operator number" form.
     *
     * @param  string  $expression
     * @return bool
     */
    public function isSimple(string $expression): bool
    {
        $parts = $this->splitAtOperator($expression);

        if ($parts === null) {
            return false;
        }

        return is_numeric($parts['left']) && is_numeric($parts['right']);
    }

    /**
     * Evaluate a simple expression where both operands are numeric.
     *
     * @param  string  $expression
     * @return float
     */
    private function evaluateSimple(string $expression): float
    {
        $parts = $this->splitAtOperator($expression);

        $left = (float) $parts['left'];
        $right = (float) $parts['right'];

        return $this->applyOperator($parts['operator'], $left, $right);
    }

    /**
     * Evaluate a complex expression by recursively calculating each side.
     *
     * @param  string  $expression
     * @return float
     *
     * @throws \InvalidArgumentException
     */
    private function evaluateComplex(string $expression): float
    {
        $parts = $this->splitAtOperator($expression);

        if ($parts === null) {
            throw new InvalidArgumentException("Invalid expression: {$expression}");
        }

        $left = $this->calculate($parts['left']);
        $right = $this->calculate($parts['right']);

        return $this->applyOperator($parts['operator'], $left, $right);
    }

    /**
     * Apply the given operator to two numeric values.
     *
     * @param  string  $operator
     * @param  float  $left
     * @param  float  $right
     * @return float
     */
    private function applyOperator(string $operator, float $left, float $right): float
    {
        return match ($operator) {
            '+' => $this->add($left, $right),
            '-' => $this->subtract($left, $right),
            '*' => $this->multiply($left, $right),
            '/' => $this->divide($left, $right),
        };
    }

    /**
     * Find the main operator and split the expression into left and right parts.
     *
     * Scans right-to-left, respecting parentheses depth and operator precedence.
     * Lower precedence operators (+, -) are preferred over higher ones (*, /).
     *
     * @param  string  $expression
     * @return array{left: string, operator: string, right: string}|null
     */
    private function splitAtOperator(string $expression): ?array
    {
        $lowPrecedencePos = null;
        $lowPrecedenceOp = null;
        $highPrecedencePos = null;
        $highPrecedenceOp = null;
        $depth = 0;

        for ($i = strlen($expression) - 1; $i >= 0; $i--) {
            $char = $expression[$i];

            if ($char === ')') {
                $depth++;
                continue;
            }

            if ($char === '(') {
                $depth--;
                continue;
            }

            if ($depth > 0) {
                continue;
            }

            if ($i === 0) {
                continue;
            }

            if (($char === '+' || $char === '-') && $lowPrecedencePos === null) {
                $lowPrecedencePos = $i;
                $lowPrecedenceOp = $char;
            }

            if (($char === '*' || $char === '/') && $highPrecedencePos === null) {
                $highPrecedencePos = $i;
                $highPrecedenceOp = $char;
            }
        }

        if ($lowPrecedencePos !== null) {
            return [
                'left' => trim(substr($expression, 0, $lowPrecedencePos)),
                'operator' => $lowPrecedenceOp,
                'right' => trim(substr($expression, $lowPrecedencePos + 1)),
            ];
        }

        if ($highPrecedencePos !== null) {
            return [
                'left' => trim(substr($expression, 0, $highPrecedencePos)),
                'operator' => $highPrecedenceOp,
                'right' => trim(substr($expression, $highPrecedencePos + 1)),
            ];
        }

        return null;
    }

    /**
     * Remove redundant outer parentheses from the expression.
     *
     * For example, "((2+3))" becomes "2+3".
     *
     * @param  string  $expression
     * @return string
     */
    private function stripOuterParentheses(string $expression): string
    {
        while (
            strlen($expression) > 2
            && $expression[0] === '('
            && $expression[strlen($expression) - 1] === ')'
            && $this->isMatchingOuterParens($expression)
        ) {
            $expression = trim(substr($expression, 1, -1));
        }

        return $expression;
    }

    /**
     * Check if the outermost parentheses in the expression are a matching pair.
     *
     * Returns false if the opening paren closes before the end,
     * meaning the outer parens don't wrap the entire expression.
     *
     * @param  string  $expression
     * @return bool
     */
    private function isMatchingOuterParens(string $expression): bool
    {
        $depth = 0;

        for ($i = 0; $i < strlen($expression) - 1; $i++) {
            if ($expression[$i] === '(') {
                $depth++;
            } elseif ($expression[$i] === ')') {
                $depth--;
            }

            if ($depth === 0) {
                return false;
            }
        }

        return true;
    }
}
