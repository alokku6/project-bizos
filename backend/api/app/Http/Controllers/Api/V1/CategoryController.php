<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    /**
     * List all categories of current business.
     */
    public function index(Request $request)
    {
        $business = $request->attributes->get('currentBusiness');

        $categories = Category::where('business_id', $business->id)
            ->with('parent:id,name')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $categories,
        ]);
    }

    /**
     * Create category.
     */
    public function store(Request $request)
    {
        $business = $request->attributes->get('currentBusiness');

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:150'],
            'parent_id' => [
                'nullable',
                Rule::exists('categories', 'id')->where(
                    fn ($query) => $query->where('business_id', $business->id)
                ),
            ],
            'description' => ['nullable', 'string'],
            'status' => ['sometimes', Rule::in(['active', 'inactive'])],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $slug = Str::slug($request->name);
        $baseSlug = $slug;
        $counter = 1;

        while (Category::where('business_id', $business->id)
            ->where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $counter++;
        }

        $category = Category::create([
            'business_id' => $business->id,
            'parent_id' => $request->parent_id,
            'name' => $request->name,
            'slug' => $slug,
            'description' => $request->description,
            'status' => $request->input('status', 'active'),
            'sort_order' => $request->input('sort_order', 0),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Category created successfully.',
            'data' => $category,
        ], 201);
    }

    /**
     * Show single category.
     */
    public function show(Request $request, int $categoryId)
    {
        $business = $request->attributes->get('currentBusiness');

        $category = Category::where('business_id', $business->id)
            ->with('parent:id,name', 'children:id,parent_id,name')
            ->find($categoryId);

        if (!$category) {
            return response()->json([
                'success' => false,
                'message' => 'Category not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $category,
        ]);
    }

    /**
     * Update category.
     */
    public function update(Request $request, int $categoryId)
    {
        $business = $request->attributes->get('currentBusiness');

        $category = Category::where('business_id', $business->id)
            ->find($categoryId);

        if (!$category) {
            return response()->json([
                'success' => false,
                'message' => 'Category not found.',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'parent_id' => [
                'nullable',
                Rule::exists('categories', 'id')->where(
                    fn ($query) => $query->where('business_id', $business->id)
                ),
            ],
            'description' => ['nullable', 'string'],
            'status' => ['sometimes', Rule::in(['active', 'inactive'])],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        if ($request->exists('parent_id')) {
            $parentId = $request->input('parent_id');

            if ($parentId && (int) $parentId === $category->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'A category cannot be its own parent.',
                ], 422);
            }

            // Prevent circular parent relationships.
            $ancestorId = $parentId;

            while ($ancestorId) {
                if ((int) $ancestorId === $category->id) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Circular category hierarchy is not allowed.',
                    ], 422);
                }

                $ancestorId = Category::where('business_id', $business->id)
                    ->where('id', $ancestorId)
                    ->value('parent_id');
            }

            $category->parent_id = $parentId;
        }

        if ($request->filled('name')) {
            $category->name = $request->name;
            $category->slug = Str::slug($request->name);

            $baseSlug = $category->slug;
            $counter = 1;

            while (Category::where('business_id', $business->id)
                ->where('slug', $category->slug)
                ->where('id', '!=', $category->id)
                ->exists()) {
                $category->slug = $baseSlug . '-' . $counter++;
            }
        }

        $category->fill($request->only([
            'description',
            'status',
            'sort_order',
        ]));

        $category->save();

        return response()->json([
            'success' => true,
            'message' => 'Category updated successfully.',
            'data' => $category,
        ]);
    }

    /**
     * Soft delete category.
     */
    public function destroy(Request $request, int $categoryId)
    {
        $business = $request->attributes->get('currentBusiness');

        $category = Category::where('business_id', $business->id)
            ->find($categoryId);

        if (!$category) {
            return response()->json([
                'success' => false,
                'message' => 'Category not found.',
            ], 404);
        }

        $hasChildren = Category::where('business_id', $business->id)
            ->where('parent_id', $category->id)
            ->exists();

        if ($hasChildren) {
            return response()->json([
                'success' => false,
                'message' => 'Please delete or move child categories first.',
            ], 422);
        }

        $category->delete();

        return response()->json([
            'success' => true,
            'message' => 'Category deleted successfully.',
        ]);
    }
}
