<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProjectImageRequest;
use App\Models\Project;
use App\Models\ProjectImage;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProjectImageController extends Controller
{
    use ApiResponse;

    /**
     * Obtener todas las imágenes de contenido de un proyecto.
     */
    public function index($projectId): JsonResponse
    {
        $project = Project::findOrFail($projectId);
        $images = $project->images()->orderBy('order')->get();
        
        return $this->success($images);
    }

    /**
     * Subir una nueva imagen para el contenido del proyecto.
     */
    public function store(Request $request, $projectId): JsonResponse
    {
        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg|max:4096',
            'caption' => 'nullable|string|max:255',
            'order' => 'nullable|integer|min:0',
        ]);

        $project = Project::findOrFail($projectId);
        
        // Si no se especifica orden, ponerlo al final
        if (!$request->has('order')) {
            $maxOrder = ProjectImage::where('project_id', $project->id)->max('order') ?? 0;
            $order = $maxOrder + 1;
        } else {
            $order = $request->order;
        }

        // Subir imagen
        $fileName = time() . '_content_' . Str::random(8) . '.' . $request->image->extension();
        $request->image->storeAs('project-galleries', $fileName, 'public');
        $imagePath = 'storage/project-galleries/' . $fileName;

        // Crear registro en la base de datos
        $projectImage = ProjectImage::create([
            'project_id' => $project->id,
            'image_path' => $imagePath,
            'caption' => $request->caption,
            'order' => $order,
        ]);

        return $this->success($projectImage, 'Imagen de contenido añadida exitosamente', 201);
    }

    /**
     * Actualizar una imagen de contenido del proyecto.
     */
    public function update(Request $request, $projectId, $id): JsonResponse
    {
        $request->validate([
            'image' => 'nullable|image|mimes:jpeg,png,jpg|max:4096',
            'caption' => 'nullable|string|max:255',
            'order' => 'nullable|integer|min:0',
        ]);

        $project = Project::findOrFail($projectId);
        $projectImage = ProjectImage::where('project_id', $project->id)
            ->where('id', $id)
            ->firstOrFail();
            
        // Actualizar caption si se proporciona
        if ($request->has('caption')) {
            $projectImage->caption = $request->caption;
        }
        
        // Actualizar orden si se proporciona
        if ($request->has('order')) {
            $projectImage->order = $request->order;
        }

        // Actualizar imagen si se proporciona
        if ($request->hasFile('image')) {
            // Eliminar imagen anterior
            if ($projectImage->image_path) {
                $oldPath = str_replace('storage/', '', $projectImage->image_path);
                if (Storage::disk('public')->exists($oldPath)) {
                    Storage::disk('public')->delete($oldPath);
                }
            }
            
            // Subir nueva imagen
            $fileName = time() . '_content_' . Str::random(8) . '.' . $request->image->extension();
            $request->image->storeAs('project-galleries', $fileName, 'public');
            $projectImage->image_path = 'storage/project-galleries/' . $fileName;
        }

        $projectImage->save();

        return $this->success($projectImage, 'Imagen de contenido actualizada exitosamente');
    }

    /**
     * Eliminar una imagen de contenido del proyecto.
     */
    public function destroy($projectId, $id): JsonResponse
    {
        $project = Project::findOrFail($projectId);
        $projectImage = ProjectImage::where('project_id', $project->id)
            ->where('id', $id)
            ->firstOrFail();
            
        // Eliminar archivo físico
        if ($projectImage->image_path) {
            $path = str_replace('storage/', '', $projectImage->image_path);
            if (Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        }
        
        $projectImage->delete();
        
        return $this->success(null, 'Imagen de contenido eliminada exitosamente');
    }

    /**
     * Reordenar múltiples imágenes de contenido.
     */
    public function updateOrder(Request $request, $projectId): JsonResponse
    {
        $request->validate([
            'images' => 'required|array',
            'images.*.id' => 'required|exists:project_images,id',
            'images.*.order' => 'required|integer|min:0',
        ]);

        $project = Project::findOrFail($projectId);
        
        foreach ($request->images as $imageData) {
            ProjectImage::where('id', $imageData['id'])
                ->where('project_id', $project->id)
                ->update(['order' => $imageData['order']]);
        }
        
        return $this->success(null, 'Orden de imágenes actualizado exitosamente');
    }

    /**
     * Subir múltiples imágenes de una vez.
     */
    public function storeMultiple(Request $request, $projectId): JsonResponse
    {
        $request->validate([
            'images' => 'required|array|min:1|max:10',
            'images.*' => 'image|mimes:jpeg,png,jpg|max:4096',
        ]);

        $project = Project::findOrFail($projectId);
        $uploadedImages = [];
        
        // Obtener el orden máximo actual
        $maxOrder = ProjectImage::where('project_id', $project->id)->max('order') ?? 0;
        
        foreach ($request->file('images') as $index => $image) {
            $order = $maxOrder + $index + 1;
            
            // Subir imagen
            $fileName = time() . '_content_' . Str::random(8) . '.' . $image->extension();
            $image->storeAs('project-galleries', $fileName, 'public');
            $imagePath = 'storage/project-galleries/' . $fileName;

            // Crear registro
            $projectImage = ProjectImage::create([
                'project_id' => $project->id,
                'image_path' => $imagePath,
                'caption' => null,
                'order' => $order,
            ]);

            $uploadedImages[] = $projectImage;
        }

        return $this->success($uploadedImages, count($uploadedImages) . ' imágenes subidas exitosamente', 201);
    }
}