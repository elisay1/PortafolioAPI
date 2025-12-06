<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Favorite;
use App\Models\Project;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

class FavoriteController extends Controller
{
    use ApiResponse;

    /**
     * Listar proyectos favoritos del usuario autenticado.
     */
    public function index(): JsonResponse
    {
        $favorites = auth()->user()->favorites()
            ->with('project.technologies')
            ->latest()
            ->paginate(9);
            
        $projects = $favorites->map(function ($favorite) {
            return $favorite->project;
        });
        
        return $this->success([
            'projects' => $projects,
            'pagination' => [
                'total' => $favorites->total(),
                'per_page' => $favorites->perPage(),
                'current_page' => $favorites->currentPage(),
                'last_page' => $favorites->lastPage(),
            ],
        ]);
    }

    /**
     * Marcar un proyecto como favorito.
     */
    public function store($projectId): JsonResponse
    {
        $project = Project::findOrFail($projectId);
        
        // Verificar si ya está marcado como favorito
        $existingFavorite = Favorite::where('user_id', auth()->id())
            ->where('project_id', $project->id)
            ->first();
            
        if ($existingFavorite) {
            return $this->error('Este proyecto ya está en tus favoritos', 422);
        }
        
        // Crear nuevo favorito
        Favorite::create([
            'user_id' => auth()->id(),
            'project_id' => $project->id,
        ]);
        
        return $this->success(null, 'Proyecto añadido a favoritos', 201);
    }

    /**
     * Verificar si un proyecto está en favoritos.
     */
    public function check($projectId): JsonResponse
    {
        $project = Project::findOrFail($projectId);
        
        $isFavorite = Favorite::where('user_id', auth()->id())
            ->where('project_id', $project->id)
            ->exists();
            
        return $this->success(['is_favorite' => $isFavorite]);
    }

    /**
     * Eliminar un proyecto de favoritos.
     */
    public function destroy($projectId): JsonResponse
    {
        $project = Project::findOrFail($projectId);
        
        $favorite = Favorite::where('user_id', auth()->id())
            ->where('project_id', $project->id)
            ->first();
            
        if (!$favorite) {
            return $this->error('Este proyecto no está en tus favoritos', 404);
        }
        
        $favorite->delete();
        
        return $this->success(null, 'Proyecto eliminado de favoritos');
    }
}