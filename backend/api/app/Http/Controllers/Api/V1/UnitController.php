<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class UnitController extends Controller
{
    // List units
    public function index(Request $request)
    {
        $business = $request->attributes->get('currentBusiness');

        $units = Unit::where('business_id', $business->id)
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $units,
        ]);
    }

    // Create unit
    public function store(Request $request)
    {
        $business = $request->attributes->get('currentBusiness');

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:100'],
            'short_name' => [
                'required',
                'string',
                'max:20',
                Rule::unique('units', 'short_name')
                    ->where('business_id', $business->id),
            ],
            'symbol' => ['nullable', 'string', 'max:20'],
            'decimal_places' => ['sometimes', 'integer', 'min:0', 'max:6'],
            'status' => ['sometimes', Rule::in(['active', 'inactive'])],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $unit = Unit::create([
            'business_id' => $business->id,
            'name' => $request->name,
            'short_name' => strtoupper($request->short_name),
            'symbol' => $request->symbol,
            'decimal_places' => $request->input('decimal_places', 2),
            'status' => $request->input('status', 'active'),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Unit created successfully.',
            'data' => $unit,
        ], 201);
    }

    // Show single unit
    public function show(Request $request, int $unitId)
    {
        $business = $request->attributes->get('currentBusiness');

        $unit = Unit::where('business_id', $business->id)
            ->find($unitId);

        if (!$unit) {
            return response()->json([
                'success' => false,
                'message' => 'Unit not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $unit,
        ]);
    }

    // Update unit
    public function update(Request $request, int $unitId)
    {
        $business = $request->attributes->get('currentBusiness');

        $unit = Unit::where('business_id', $business->id)
            ->find($unitId);

        if (!$unit) {
            return response()->json([
                'success' => false,
                'message' => 'Unit not found.',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'short_name' => [
                'sometimes',
                'required',
                'string',
                'max:20',
                Rule::unique('units', 'short_name')
                    ->where('business_id', $business->id)
                    ->ignore($unit->id),
            ],
            'symbol' => ['nullable', 'string', 'max:20'],
            'decimal_places' => ['sometimes', 'integer', 'min:0', 'max:6'],
            'status' => ['sometimes', Rule::in(['active', 'inactive'])],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $request->only([
            'name',
            'symbol',
            'decimal_places',
            'status',
        ]);

        if ($request->exists('short_name')) {
            $data['short_name'] = strtoupper($request->short_name);
        }

        $unit->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Unit updated successfully.',
            'data' => $unit->fresh(),
        ]);
    }

    // Soft delete unit
    public function destroy(Request $request, int $unitId)
    {
        $business = $request->attributes->get('currentBusiness');

        $unit = Unit::where('business_id', $business->id)
            ->find($unitId);

        if (!$unit) {
            return response()->json([
                'success' => false,
                'message' => 'Unit not found.',
            ], 404);
        }

        $unit->delete();

        return response()->json([
            'success' => true,
            'message' => 'Unit deleted successfully.',
        ]);
    }
}
