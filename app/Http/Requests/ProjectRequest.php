<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProjectRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() && $this->user()->isAdmin();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Reglas diferentes para creación (POST) y actualización (PUT/PATCH)
        if ($this->isMethod('POST')) {
            // Reglas para creación - todos los campos requeridos (SIN IMAGEN)
            return [
                'title' => 'required|string|max:255|unique:projects,title',
                'description' => 'required|string',
                'content' => 'nullable|string',
                'created_at_date' => 'required|date',
                'demo_link' => 'nullable|url|max:255',
                'repo_link' => 'nullable|url|max:255',
                'featured' => 'nullable|boolean',
                'technologies' => 'required|array|min:1',
                'technologies.*' => 'exists:technologies,id',
            ];
        } else {
            // Reglas para actualización - todos los campos opcionales (SIN IMAGEN)
            $projectId = $this->route('id');
            
            return [
                'title' => 'nullable|string|max:255|unique:projects,title,' . $projectId,
                'description' => 'nullable|string',
                'content' => 'nullable|string',
                'created_at_date' => 'nullable|date',
                'demo_link' => 'nullable|url|max:255',
                'repo_link' => 'nullable|url|max:255',
                'featured' => 'nullable|boolean',
                'technologies' => 'nullable|array|min:1',
                'technologies.*' => 'exists:technologies,id',
            ];
        }
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation()
    {
        // Convertir string 'true'/'false' a boolean para featured
        if ($this->has('featured')) {
            $this->merge([
                'featured' => filter_var($this->featured, FILTER_VALIDATE_BOOLEAN)
            ]);
        }
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     */
    public function messages(): array
    {
        return [
            'title.required' => 'El título del proyecto es obligatorio.',
            'title.max' => 'El título no puede tener más de 255 caracteres.',
            'title.unique' => 'Ya existe un proyecto con este título.',
            'description.required' => 'La descripción del proyecto es obligatoria.',
            'created_at_date.required' => 'La fecha de creación es obligatoria.',
            'created_at_date.date' => 'La fecha de creación debe ser una fecha válida.',
            'demo_link.url' => 'El enlace de demo debe ser una URL válida.',
            'demo_link.max' => 'El enlace de demo no puede tener más de 255 caracteres.',
            'repo_link.url' => 'El enlace de repositorio debe ser una URL válida.',
            'repo_link.max' => 'El enlace de repositorio no puede tener más de 255 caracteres.',
            'technologies.required' => 'Debe seleccionar al menos una tecnología.',
            'technologies.min' => 'Debe seleccionar al menos una tecnología.',
            'technologies.*.exists' => 'Una de las tecnologías seleccionadas no existe.',
        ];
    }
}