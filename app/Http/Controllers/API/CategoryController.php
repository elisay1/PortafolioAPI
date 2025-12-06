<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    use ApiResponse;

    /**
     * Mostrar listado de categorías.
     */
    public function index(): JsonResponse
    {
        $categories = Category::withCount('technologies')->get();
        
        return $this->success($categories);
    }

    /**
     * Mostrar una categoría específica.
     */
    public function show($id): JsonResponse
    {
        $category = Category::with('technologies')->findOrFail($id);
        
        return $this->success($category);
    }

    /**
     * Almacenar una nueva categoría.
     */
    public function store(CategoryRequest $request): JsonResponse
    {
        $category = Category::create([
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'description' => $request->description,
        ]);

        return $this->success($category, 'Categoría creada exitosamente', 201);
    }

    /**
     * Actualizar una categoría.
     */
    public function update(CategoryRequest $request, $id): JsonResponse
    {
        $category = Category::findOrFail($id);
        
        $category->update([
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'description' => $request->description,
        ]);

        return $this->success($category, 'Categoría actualizada exitosamente');
    }

    /**
     * Eliminar una categoría.
     */
    public function destroy($id): JsonResponse
    {
        $category = Category::findOrFail($id);
        
        // Comprobar si tiene tecnologías asociadas
        if ($category->technologies()->count() > 0) {
            return $this->error('No se puede eliminar esta categoría porque tiene tecnologías asociadas', 409);
        }
        
        $category->delete();
        
        return $this->success(null, 'Categoría eliminada exitosamente');
    }
}