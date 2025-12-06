<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TechnologyRequest extends FormRequest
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
        $rules = [
            'name' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'proficiency' => 'required|integer|min:0|max:100',
            'expertise' => 'required|in:Principiante,Intermedio,Avanzado',
            'icon' => 'nullable|image|mimes:jpeg,png,jpg,svg|max:2048',
        ];

        // Si es una actualización, añadir regla unique pero excluyendo el ID actual
        if ($this->method() === 'PUT') {
            $rules['name'] .= '|unique:technologies,name,' . $this->route('id');
        } else {
            $rules['name'] .= '|unique:technologies,name';
        }

        return $rules;
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     */
    public function messages(): array
    {
        return [
            'name.required' => 'El nombre de la tecnología es obligatorio.',
            'name.max' => 'El nombre no puede tener más de 255 caracteres.',
            'name.unique' => 'Ya existe una tecnología con este nombre.',
            'category_id.required' => 'La categoría es obligatoria.',
            'category_id.exists' => 'La categoría seleccionada no existe.',
            'proficiency.required' => 'El nivel de competencia es obligatorio.',
            'proficiency.integer' => 'El nivel de competencia debe ser un número entero.',
            'proficiency.min' => 'El nivel de competencia debe ser al menos 0.',
            'proficiency.max' => 'El nivel de competencia no puede ser mayor que 100.',
            'expertise.required' => 'El nivel de experiencia es obligatorio.',
            'expertise.in' => 'El nivel de experiencia debe ser Principiante, Intermedio o Avanzado.',
            'icon.image' => 'El icono debe ser una imagen.',
            'icon.mimes' => 'El icono debe ser un archivo de tipo: jpeg, png, jpg, svg.',
            'icon.max' => 'El icono no puede tener más de 2MB.',
        ];
    }
}