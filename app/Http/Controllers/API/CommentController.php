<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\CommentRequest;
use App\Models\Comment;
use App\Models\Project;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

class CommentController extends Controller
{
    use ApiResponse;

    /**
     * Obtener todos los comentarios de un proyecto.
     */
    public function index($projectId): JsonResponse
    {
        $project = Project::findOrFail($projectId);
        $comments = $project->rootComments()
            ->with(['user', 'replies.user'])
            ->latest()
            ->get();
        
        return $this->success($comments);
    }

    /**
     * Almacenar un nuevo comentario.
     */
    public function store(CommentRequest $request, $projectId): JsonResponse
    {
        $project = Project::findOrFail($projectId);
        
        $comment = new Comment([
            'user_id' => auth()->id(),
            'project_id' => $project->id,
            'comment' => $request->comment,
            'parent_id' => $request->parent_id,
        ]);

        $comment->save();

        // Cargar las relaciones necesarias para la respuesta
        $comment->load(['user', 'replies.user']);

        return $this->success($comment, 'Comentario publicado exitosamente', 201);
    }

    /**
     * Actualizar un comentario.
     */
    public function update(CommentRequest $request, $projectId, $id): JsonResponse
    {
        $comment = Comment::where('project_id', $projectId)
            ->where('id', $id)
            ->firstOrFail();
            
        // Verificar si el usuario es el autor del comentario
        if ($comment->user_id !== auth()->id() && !auth()->user()->isAdmin()) {
            return $this->error('No tienes permiso para editar este comentario', 403);
        }
        
        $comment->comment = $request->comment;
        $comment->save();

        // Cargar las relaciones necesarias para la respuesta
        $comment->load(['user', 'replies.user']);

        return $this->success($comment, 'Comentario actualizado exitosamente');
    }

    /**
     * Eliminar un comentario.
     */
    public function destroy($projectId, $id): JsonResponse
    {
        $comment = Comment::where('project_id', $projectId)
            ->where('id', $id)
            ->firstOrFail();
            
        // Verificar si el usuario es el autor del comentario o es admin
        if ($comment->user_id !== auth()->id() && !auth()->user()->isAdmin()) {
            return $this->error('No tienes permiso para eliminar este comentario', 403);
        }
        
        $comment->delete();
        
        return $this->success(null, 'Comentario eliminado exitosamente');
    }
}