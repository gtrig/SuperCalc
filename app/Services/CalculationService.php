<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Evaluate mathematical expressions using a recursive descent parser.
 *
 * Supports basic arithmetic (+, -, *, /), exponentiation (^),
 * square root (sqrt), parentheses, unary minus, and implicit
 * multiplication. Results are rounded to avoid IEEE 754 artifacts.
 */
class CalculationService
{
    /**
     * Maximum decimal places retained in the final result.
     */
    private const PRECISION = 10;

    /**
     * Add two numbers.
     */
    public function add(float $a, float $b): float
    {
        return $a + $b;
    }

    /**
     * Subtract two numbers.
     */
    public function subtract(float $a, float $b): float
    {
        return $a - $b;
    }

    /**
     * Multiply two numbers.
     */
    public function multiply(float $a, float $b): float
    {
        return $a * $b;
    }

    /**
     * Divide two numbers.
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
     * Raise a base to a given exponent.
     */
    public function power(float $base, float $exponent): float
    {
        return $base ** $exponent;
    }

    /**
     * Calculate the square root of a non-negative number.
     *
     * @throws \InvalidArgumentException
     */
    public function squareRoot(float $value): float
    {
        if ($value < 0) {
            throw new InvalidArgumentException('Cannot take square root of a negative number');
        }

        return sqrt($value);
    }

    /**
     * Parse and evaluate a mathematical expression string.
     *
     * Pipeline: normalize → recursive evaluate → guard overflow → round.
     *
     * @throws \InvalidArgumentException
     */
    public function calculate(string $expression): float
    {
        $expression = $this->normalize($expression);

        $result = $this->evaluate($expression);

        $this->guardOverflow($result);

        return round($result, self::PRECISION);
    }

    /**
     * Determine if the expression is a simple "number operator number" form.
     */
    public function isSimple(string $expression): bool
    {
        $parts = $this->splitAtOperator($expression);

        if ($parts === null) {
            return false;
        }

        return is_numeric($parts['left']) && is_numeric($parts['right']);
    }

    // ──────────────────────────────────────────────────────────────
    //  Normalization
    // ──────────────────────────────────────────────────────────────

    /**
     * Prepare a raw expression for evaluation.
     *
     * Strips whitespace, rejects empty input, and inserts explicit
     * multiplication operators where mathematical convention implies them.
     *
     * @throws \InvalidArgumentException
     */
    private function normalize(string $expression): string
    {
        $expression = str_replace(' ', '', trim($expression));

        if ($expression === '') {
            throw new InvalidArgumentException('Invalid expression: empty');
        }

        return $this->insertImplicitMultiplication($expression);
    }

    /**
     * Insert explicit * where multiplication is implied by convention.
     *
     * Covers five patterns:
     *  - digit/dot before open paren:   2(3)  → 2*(3)
     *  - digit/dot before function:     2sqrt → 2*sqrt
     *  - close paren before digit/dot:  (3)2  → (3)*2
     *  - close paren before open paren: (3)(4) → (3)*(4)
     *  - close paren before function:   (3)sqrt → (3)*sqrt
     */
    private function insertImplicitMultiplication(string $expression): string
    {
        $result = '';
        $len = strlen($expression);

        for ($i = 0; $i < $len; $i++) {
            $char = $expression[$i];
            $result .= $char;

            if ($i >= $len - 1) {
                continue;
            }

            $next = $expression[$i + 1];
            $charIsDigitOrDot = ctype_digit($char) || $char === '.';
            $charIsCloseParen = $char === ')';
            $nextIsOpenParen = $next === '(';
            $nextIsDigitOrDot = ctype_digit($next) || $next === '.';
            $nextStartsFunction = ctype_alpha($next);

            if (($charIsDigitOrDot && $nextIsOpenParen)
                || ($charIsDigitOrDot && $nextStartsFunction)
                || ($charIsCloseParen && $nextIsDigitOrDot)
                || ($charIsCloseParen && $nextIsOpenParen)
                || ($charIsCloseParen && $nextStartsFunction)
            ) {
                $result .= '*';
            }
        }

        return $result;
    }

    // ──────────────────────────────────────────────────────────────
    //  Recursive evaluation
    // ──────────────────────────────────────────────────────────────

    /**
     * Recursively evaluate a normalized, whitespace-free expression.
     *
     * Evaluation order:
     *  1. Strip redundant outer parentheses.
     *  2. Return immediately if the expression is a plain number.
     *  3. Rewrite a leading unary minus as "0-…".
     *  4. Try to evaluate as a function call (e.g. sqrt(…)).
     *  5. If both operands are numeric, evaluate directly (simple).
     *  6. Otherwise split at the lowest-precedence operator and recurse.
     *
     * @throws \InvalidArgumentException
     */
    private function evaluate(string $expression): float
    {
        $expression = $this->stripOuterParentheses($expression);

        if ($expression === '') {
            throw new InvalidArgumentException('Invalid expression: empty');
        }

        if (is_numeric($expression)) {
            return (float) $expression;
        }

        $expression = $this->rewriteLeadingUnaryMinus($expression);

        $functionResult = $this->evaluateFunction($expression);
        if ($functionResult !== null) {
            return $functionResult;
        }

        if ($this->isSimple($expression)) {
            return $this->evaluateSimple($expression);
        }

        return $this->evaluateComplex($expression);
    }

    /**
     * Rewrite a leading unary minus as "0-…" so the binary operator parser can handle it.
     *
     * Plain negative numbers like "-5" are already handled by is_numeric()
     * upstream, so this only fires for compound cases like "-(2+3)".
     */
    private function rewriteLeadingUnaryMinus(string $expression): string
    {
        if ($expression !== '' && $expression[0] === '-' && ! is_numeric($expression)) {
            return '0'.$expression;
        }

        return $expression;
    }

    /**
     * Evaluate a simple expression where both operands are numeric.
     *
     * @throws \InvalidArgumentException
     */
    private function evaluateSimple(string $expression): float
    {
        $parts = $this->splitAtOperator($expression);

        $left = (float) $parts['left'];
        $right = (float) $parts['right'];

        return $this->applyOperator($parts['operator'], $left, $right);
    }

    /**
     * Evaluate a complex expression by splitting at the main operator
     * and recursively evaluating each side.
     *
     * @throws \InvalidArgumentException
     */
    private function evaluateComplex(string $expression): float
    {
        $parts = $this->splitAtOperator($expression);

        if ($parts === null) {
            throw new InvalidArgumentException("Invalid expression: {$expression}");
        }

        $left = $this->evaluate($parts['left']);
        $right = $this->evaluate($parts['right']);

        return $this->applyOperator($parts['operator'], $left, $right);
    }

    /**
     * Try to evaluate the expression as a function call like sqrt(…).
     *
     * Matches "funcName(…)" only when the opening paren right after the
     * function name is paired with the closing paren at the very end.
     * This prevents a false match on "sqrt(4)*sqrt(9)".
     *
     * Returns null if the expression is not a recognized function call.
     *
     * @throws \InvalidArgumentException
     */
    private function evaluateFunction(string $expression): ?float
    {
        $supportedFunctions = ['sqrt'];

        foreach ($supportedFunctions as $func) {
            $prefix = $func.'(';

            if (! str_starts_with($expression, $prefix) || ! str_ends_with($expression, ')')) {
                continue;
            }

            $argsWithParens = substr($expression, strlen($func));

            if (! $this->isMatchingOuterParens($argsWithParens)) {
                continue;
            }

            $inner = substr($argsWithParens, 1, -1);

            return match ($func) {
                'sqrt' => $this->squareRoot($this->evaluate($inner)),
            };
        }

        return null;
    }

    /**
     * Apply a binary operator to two numeric values.
     *
     * @throws \InvalidArgumentException
     */
    private function applyOperator(string $operator, float $left, float $right): float
    {
        return match ($operator) {
            '+' => $this->add($left, $right),
            '-' => $this->subtract($left, $right),
            '*' => $this->multiply($left, $right),
            '/' => $this->divide($left, $right),
            '^' => $this->power($left, $right),
            default => throw new InvalidArgumentException("Unsupported operator: {$operator}"),
        };
    }

    /**
     * Reject infinite or NaN results that cannot be stored or serialized.
     *
     * @throws \InvalidArgumentException
     */
    private function guardOverflow(float $result): void
    {
        if (is_infinite($result) || is_nan($result)) {
            throw new InvalidArgumentException('Result is too large to represent');
        }
    }

    // ──────────────────────────────────────────────────────────────
    //  Operator splitting (precedence & associativity)
    // ──────────────────────────────────────────────────────────────

    /**
     * Find the main binary operator and split the expression into left/right parts.
     *
     * Scans right-to-left at parenthesis depth 0 so that the rightmost
     * (= outermost in evaluation order) operator of each precedence tier
     * is found first:
     *
     *  Tier 1 (lowest):  +  -   ← left-associative, scan R→L
     *  Tier 2:           *  /   ← left-associative, scan R→L
     *  Tier 3 (highest): ^      ← right-associative, scan L→R
     *
     * A "+" or "-" is only treated as binary when preceded by a digit,
     * closing paren, or decimal dot — otherwise it is unary.
     *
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
                $prev = $expression[$i - 1];
                $isBinary = ctype_digit($prev) || $prev === ')' || $prev === '.';

                if ($isBinary) {
                    $lowPrecedencePos = $i;
                    $lowPrecedenceOp = $char;
                }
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

        $powerPos = $this->findPowerOperator($expression);
        if ($powerPos !== null) {
            return [
                'left' => trim(substr($expression, 0, $powerPos)),
                'operator' => '^',
                'right' => trim(substr($expression, $powerPos + 1)),
            ];
        }

        return null;
    }

    /**
     * Find the leftmost ^ operator at depth 0 for right-associative evaluation.
     *
     * Scanning left-to-right ensures "2^3^2" splits as "2" ^ "3^2"
     * (i.e. 2^(3^2) = 512), not "(2^3)^2" = 64.
     */
    private function findPowerOperator(string $expression): ?int
    {
        $depth = 0;

        for ($i = 0; $i < strlen($expression); $i++) {
            $char = $expression[$i];

            if ($char === '(') {
                $depth++;

                continue;
            }

            if ($char === ')') {
                $depth--;

                continue;
            }

            if ($depth > 0) {
                continue;
            }

            if ($char === '^' && $i > 0) {
                return $i;
            }
        }

        return null;
    }

    // ──────────────────────────────────────────────────────────────
    //  Parentheses helpers
    // ──────────────────────────────────────────────────────────────

    /**
     * Strip redundant outer parentheses that wrap the entire expression.
     *
     * Applied iteratively so "((2+3))" becomes "2+3".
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
     * Determine whether the first "(" and the last ")" form a matching pair.
     *
     * Walks left-to-right tracking depth. If depth hits 0 before the final
     * character, the opening paren closed early and does not wrap everything.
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
