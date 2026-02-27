<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Calculation;
use App\Services\CalculationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class CalculationController extends Controller
{
    public function __construct(
        private CalculationService $calculationService
    ) {}

    /**
     * List all calculations, newest first.
     */
    public function index(): JsonResponse
    {
        $calculations = Calculation::latest('id')->get();

        return response()->json($calculations);
    }

    /**
     * Evaluate an expression and store the calculation.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'expression' => ['required', 'string'],
        ]);

        try {
            $result = $this->calculationService->calculate($validated['expression']);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'error' => $e->getMessage(),
            ], 422);
        }

        $calculation = Calculation::create([
            'expression' => $validated['expression'],
            'result' => $result,
        ]);

        return response()->json([
            'id' => $calculation->id,
            'expression' => $calculation->expression,
            'result' => $calculation->result,
            'created_at' => $calculation->created_at,
        ]);
    }
}
