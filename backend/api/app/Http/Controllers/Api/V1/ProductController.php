<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $business = $request->attributes->get('currentBusiness');

        $products = Product::where('business_id', $business->id)
            ->with(['category', 'unit'])
            ->latest()
            ->paginate(20);

        return response()->json([
            'success' => true,
            'message' => 'Products retrieved successfully.',
            'data' => $products,
        ]);
    }

    public function store(Request $request)
    {
        $business = $request->attributes->get('currentBusiness');

        $validated = $request->validate([
            'category_id' => [
                'nullable',
                Rule::exists('categories', 'id')
                    ->where('business_id', $business->id)
                    ->whereNull('deleted_at'),
            ],
            'unit_id' => [
                'nullable',
                Rule::exists('units', 'id')
                    ->where('business_id', $business->id)
                    ->whereNull('deleted_at'),
            ],
            'name' => ['required', 'string', 'max:200'],
            'sku' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('products', 'sku')
                    ->where('business_id', $business->id),
            ],
            'barcode' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('products', 'barcode')
                    ->where('business_id', $business->id),
            ],
            'description' => ['nullable', 'string'],
            'product_type' => ['required', Rule::in(['goods', 'service'])],
            'track_inventory' => ['required', Rule::in(['yes', 'no'])],
            'purchase_price' => ['nullable', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'mrp' => ['nullable', 'numeric', 'min:0'],
            'minimum_stock' => ['nullable', 'numeric', 'min:0'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);

        $validated['business_id'] = $business->id;
        $validated['slug'] = $this->generateSlug(
            $business->id,
            $validated['name']
        );

        $validated['purchase_price'] = $validated['purchase_price'] ?? 0;
        $validated['minimum_stock'] = $validated['minimum_stock'] ?? 0;
        $validated['status'] = $validated['status'] ?? 'active';

        $product = Product::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Product created successfully.',
            'data' => $product->load(['category', 'unit']),
        ], 201);
    }

    public function show(Request $request, $productId)
    {
        $business = $request->attributes->get('currentBusiness');

        $product = Product::where('business_id', $business->id)
            ->with(['category', 'unit'])
            ->findOrFail($productId);

        return response()->json([
            'success' => true,
            'message' => 'Product retrieved successfully.',
            'data' => $product,
        ]);
    }

    public function update(Request $request, $productId)
    {
        $business = $request->attributes->get('currentBusiness');

        $product = Product::where('business_id', $business->id)
            ->findOrFail($productId);

        $validated = $request->validate([
            'category_id' => [
                'nullable',
                Rule::exists('categories', 'id')
                    ->where('business_id', $business->id)
                    ->whereNull('deleted_at'),
            ],
            'unit_id' => [
                'nullable',
                Rule::exists('units', 'id')
                    ->where('business_id', $business->id)
                    ->whereNull('deleted_at'),
            ],
            'name' => ['sometimes', 'required', 'string', 'max:200'],
            'sku' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('products', 'sku')
                    ->where('business_id', $business->id)
                    ->ignore($product->id),
            ],
            'barcode' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('products', 'barcode')
                    ->where('business_id', $business->id)
                    ->ignore($product->id),
            ],
            'description' => ['nullable', 'string'],
            'product_type' => ['sometimes', Rule::in(['goods', 'service'])],
            'track_inventory' => ['sometimes', Rule::in(['yes', 'no'])],
            'purchase_price' => ['sometimes', 'numeric', 'min:0'],
            'selling_price' => ['sometimes', 'numeric', 'min:0'],
            'mrp' => ['nullable', 'numeric', 'min:0'],
            'minimum_stock' => ['sometimes', 'numeric', 'min:0'],
            'status' => ['sometimes', Rule::in(['active', 'inactive'])],
        ]);

        if (isset($validated['name'])) {
            $validated['slug'] = $this->generateSlug(
                $business->id,
                $validated['name'],
                $product->id
            );
        }

        $product->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Product updated successfully.',
            'data' => $product->fresh()->load(['category', 'unit']),
        ]);
    }

    public function destroy(Request $request, $productId)
    {
        $business = $request->attributes->get('currentBusiness');

        $product = Product::where('business_id', $business->id)
            ->findOrFail($productId);

        $product->delete();

        return response()->json([
            'success' => true,
            'message' => 'Product deleted successfully.',
        ]);
    }

    private function generateSlug($businessId, $name, $ignoreId = null)
    {
        $baseSlug = Str::slug($name);

        if ($baseSlug === '') {
            $baseSlug = 'product';
        }

        $slug = $baseSlug;
        $counter = 1;

        while (
            Product::withTrashed()
                ->where('business_id', $businessId)
                ->where('slug', $slug)
                ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }
}
