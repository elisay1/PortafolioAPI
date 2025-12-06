<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\TechnologyRequest;
use App\Models\Technology;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class TechnologyController extends Controller
{
    use ApiResponse;

    /**
     * Mostrar listado de tecnologías.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Technology::with('category');
        
        // Filtrar por categoría si se proporciona
        if ($request->has('category_id')) {
            $query->where('category_id', $request->category_id);
        }
        
        // Ordenar por expertise o proficiency
        if ($request->has('sort_by')) {
            $sortDirection = $request->input('sort_dir', 'desc');
            $query->orderBy($request->sort_by, $sortDirection);
        } else {
            // Por defecto, ordenar por proficiency descendente
            $query->orderBy('proficiency', 'desc');
        }
        
        $technologies = $query->get();
        
        return $this->success($technologies);
    }

    /**
     * Mostrar una tecnología específica.
     */
    public function show($id): JsonResponse
    {
        $technology = Technology::with('category', 'projects')->findOrFail($id);
        
        return $this->success($technology);
    }

    /**
     * Almacenar una nueva tecnología.
     */
    public function store(TechnologyRequest $request): JsonResponse
    {
        $technology = new Technology([
            'name' => $request->name,
            'category_id' => $request->category_id,
            'proficiency' => $request->proficiency,
            'expertise' => $request->expertise,
        ]);

        // Manejar la subida del icono si se proporciona
        if ($request->hasFile('icon')) {
            $fileName = time() . '_' . Str::slug($request->name) . '.' . $request->icon->extension();
            $request->icon->storeAs('technology-icons', $fileName, 'public');
            $technology->icon = 'storage/technology-icons/' . $fileName;
        }

        $technology->save();

        return $this->success($technology, 'Tecnología creada exitosamente', 201);
    }

    /**
     * Actualizar una tecnología.
     */
    public function update(TechnologyRequest $request, $id): JsonResponse
    {
        $technology = Technology::findOrFail($id);
        
        // Actualizar los campos básicos
        $technology->name = $request->name;
        $technology->category_id = $request->category_id;
        $technology->proficiency = $request->proficiency;
        $technology->expertise = $request->expertise;

        // Manejar la actualización del icono si se proporciona
        if ($request->hasFile('icon')) {
            // Eliminar el icono anterior si existe
            if ($technology->icon) {
                $oldPath = str_replace('storage/', '', $technology->icon);
                if (Storage::disk('public')->exists($oldPath)) {
                    Storage::disk('public')->delete($oldPath);
                }
            }
            
            // Guardar el nuevo icono
            $fileName = time() . '_' . Str::slug($request->name) . '.' . $request->icon->extension();
            $request->icon->storeAs('technology-icons', $fileName, 'public');
            $technology->icon = 'storage/technology-icons/' . $fileName;
        }

        $technology->save();

        return $this->success($technology, 'Tecnología actualizada exitosamente');
    }

    /**
     * Eliminar una tecnología.
     */
    public function destroy($id): JsonResponse
    {
        $technology = Technology::findOrFail($id);
        
        // Comprobar si tiene proyectos asociados
        if ($technology->projects()->count() > 0) {
            return $this->error('No se puede eliminar esta tecnología porque está siendo utilizada en proyectos', 409);
        }
        
        // Eliminar el icono si existe
        if ($technology->icon) {
            $path = str_replace('storage/', '', $technology->icon);
            if (Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        }
        
        $technology->delete();
        
        return $this->success(null, 'Tecnología eliminada exitosamente');
    }
}