<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminCategoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $search = $request->query('search');
        $query = Category::query();

        if ($search) {
            $query->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
        }

        $categories = $query->orderBy('name')->get();

        return response()->json([
            'data' => $categories,
            'total' => $categories->count(),
        ]);
    }

    public function checkCode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'ignore' => ['nullable', 'integer', Rule::exists('categories', 'id')],
        ]);

        $query = Category::query()->where('code', $validated['code']);

        if (isset($validated['ignore'])) {
            $query->where('id', '!=', $validated['ignore']);
        }

        return response()->json(['available' => ! $query->exists()]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:191|unique:categories,name',
            'code' => 'nullable|string|max:50|unique:categories,code',
        ]);

        $category = DB::transaction(function () use ($validated, $request): Category {
            $category = Category::create($validated);
            ActivityLogger::record(
                $request->user(),
                'Menambahkan Kategori',
                "Kategori {$category->name} ditambahkan.",
            );

            return $category;
        });

        return response()->json($category, 201);
    }

    public function update(Request $request, Category $category): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:191|unique:categories,name,' . $category->getKey(),
            'code' => 'nullable|string|max:50|unique:categories,code,' . $category->getKey(),
        ]);

        DB::transaction(function () use ($category, $validated, $request): void {
            $category->update($validated);
            ActivityLogger::record(
                $request->user(),
                'Memperbarui Kategori',
                "Kategori {$category->name} diperbarui.",
            );
        });

        return response()->json($category);
    }

    public function destroy(Request $request, Category $category): JsonResponse
    {
        DB::transaction(function () use ($category, $request): void {
            ActivityLogger::record(
                $request->user(),
                'Menghapus Kategori',
                "Kategori {$category->name} dihapus.",
            );
            $category->delete();
        });

        return response()->json(null, 204);
    }
}
