<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProjectRequest;
use App\Models\Project;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProjectController extends Controller
{
    use ApiResponse;

    /**
     * Mostrar listado de proyectos.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Project::with('technologies');
        
        if ($request->has('technology_id')) {
            $query->whereHas('technologies', function ($q) use ($request) {
                $q->where('technologies.id', $request->technology_id);
            });
        }
        
        if ($request->has('featured') && $request->featured === 'true') {
            $query->where('featured', true);
        }

        $sortDirection = $request->input('sort_dir', 'desc');
        $query->orderBy('created_at_date', $sortDirection);
        
        $projects = $query->paginate(9);
        
        return $this->success([
            'projects' => $projects->items(),
            'pagination' => [
                'total' => $projects->total(),
                'per_page' => $projects->perPage(),
                'current_page' => $projects->currentPage(),
                'last_page' => $projects->lastPage(),
            ],
        ]);
    }

    /**
     * Listar proyectos destacados.
     */
    public function featured(): JsonResponse
    {
        $featuredProjects = Project::where('featured', true)
            ->with('technologies')
            ->latest('created_at_date')
            ->take(6)
            ->get();
            
        return $this->success($featuredProjects);
    }

    /**
     * Mostrar un proyecto específico.
     */
    public function show($slug): JsonResponse
    {
        $project = Project::with([
            'technologies', 
            'images' => function($query) {
                $query->orderBy('order');
            },
            'rootComments.user',
            'rootComments.replies.user'
        ])->where('slug', $slug)->firstOrFail();
        
        return $this->success($project);
    }

    /**
     * Almacenar un nuevo proyecto (sin imagen principal).
     */
    public function store(ProjectRequest $request): JsonResponse
    {
        $project = new Project([
            'title' => $request->input('title'),
            'slug' => Str::slug($request->input('title')),
            'description' => $request->input('description'),
            'content' => $request->input('content'),
            'created_at_date' => $request->input('created_at_date'),
            'demo_link' => $request->input('demo_link'),
            'repo_link' => $request->input('repo_link'),
            'featured' => $request->input('featured', false),
        ]);

        $project->save();

        // Asociar tecnologías
        if ($request->has('technologies')) {
            $project->technologies()->attach($request->technologies);
        }

        $project->load('technologies');
        return $this->success($project, 'Proyecto creado exitosamente. Puedes subir la imagen principal y las imágenes de contenido.', 201);
    }

    /**
     * Actualizar un proyecto (solo datos, sin imágenes).
     */
    public function update(ProjectRequest $request, $id): JsonResponse
    {
        $project = Project::findOrFail($id);
        $validatedData = $request->validated();
        
        // Actualizar solo los campos que fueron enviados
        if (array_key_exists('title', $validatedData) && !is_null($validatedData['title'])) {
            $project->title = $validatedData['title'];
            $project->slug = Str::slug($validatedData['title']);
        }
        
        if (array_key_exists('description', $validatedData) && !is_null($validatedData['description'])) {
            $project->description = $validatedData['description'];
        }
        
        if (array_key_exists('content', $validatedData)) {
            $project->content = $validatedData['content'];
        }
        
        if (array_key_exists('created_at_date', $validatedData) && !is_null($validatedData['created_at_date'])) {
            $project->created_at_date = $validatedData['created_at_date'];
        }
        
        if (array_key_exists('demo_link', $validatedData)) {
            $project->demo_link = $validatedData['demo_link'];
        }
        
        if (array_key_exists('repo_link', $validatedData)) {
            $project->repo_link = $validatedData['repo_link'];
        }
        
        if (array_key_exists('featured', $validatedData)) {
            $project->featured = $validatedData['featured'] ?? false;
        }

        $project->save();

        // Actualizar tecnologías si se proporcionan
        if (array_key_exists('technologies', $validatedData) && !is_null($validatedData['technologies'])) {
            $project->technologies()->sync($validatedData['technologies']);
        }

        $project->load('technologies');
        return $this->success($project, 'Proyecto actualizado exitosamente');
    }

    /**
     * Actualizar/subir imagen principal del proyecto.
     */
    public function updateMainImage(Request $request, $id): JsonResponse
    {
        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg|max:4096',
        ]);
        
        $project = Project::findOrFail($id);
        
        // Eliminar imagen principal anterior si existe
        if ($project->image) {
            $oldPath = str_replace('storage/', '', $project->image);
            if (Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }
        }
        
        // Guardar nueva imagen principal
        $fileName = time() . '_main_' . Str::slug($project->title) . '.' . $request->image->extension();
        $request->image->storeAs('project-images', $fileName, 'public');
        $project->image = 'storage/project-images/' . $fileName;
        
        $project->save();
        $project->load('technologies');
        
        return $this->success($project, 'Imagen principal del proyecto actualizada exitosamente');
    }

    /**
     * Eliminar un proyecto.
     */
    public function destroy($id): JsonResponse
    {
        $project = Project::findOrFail($id);
        
        // Eliminar imagen principal si existe
        if ($project->image) {
            $path = str_replace('storage/', '', $project->image);
            if (Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        }
        
        // Eliminar las imágenes de la galería
        foreach ($project->images as $image) {
            if ($image->image_path) {
                $path = str_replace('storage/', '', $image->image_path);
                if (Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->delete($path);
                }
            }
        }
        
        $project->delete();
        return $this->success(null, 'Proyecto eliminado exitosamente');
    }
}