<?php

namespace App\Http\Requests;

use App\Models\Comment;
use Illuminate\Foundation\Http\FormRequest;

class CommentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Para crear un comentario, solo necesita estar autenticado
        if ($this->isMethod('POST')) {
            return $this->user() !== null;
        }

        // Para actualizar, debe ser el autor o administrador
        if ($this->isMethod('PUT')) {
            $comment = Comment::find($this->route('id'));
            return $comment && ($this->user()->id === $comment->user_id || $this->user()->isAdmin());
        }

        return false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'comment' => 'required|string|max:1000',
            'parent_id' => 'nullable|exists:comments,id',
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     */
    public function messages(): array
    {
        return [
            'comment.required' => 'El comentario no puede estar vacío.',
            'comment.max' => 'El comentario no puede tener más de 1000 caracteres.',
            'parent_id.exists' => 'El comentario padre no existe.',
        ];
    }
}