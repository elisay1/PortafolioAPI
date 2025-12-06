<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProjectImageRequest extends FormRequest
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
            'caption' => 'nullable|string|max:255',
            'order' => 'nullable|integer|min:0',
        ];

        // Para subir/actualizar imagen principal del proyecto
        if ($this->route()->getName() === 'projects.updateImage') {
            $rules['image'] = 'required|image|mimes:jpeg,png,jpg|max:4096';
        }
        // Para galería de imágenes del proyecto
        else if ($this->isMethod('POST')) {
            $rules['image'] = 'required|image|mimes:jpeg,png,jpg|max:4096';
        } else {
            $rules['image'] = 'nullable|image|mimes:jpeg,png,jpg|max:4096';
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
            'caption.max' => 'La descripción no puede tener más de 255 caracteres.',
            'order.integer' => 'El orden debe ser un número entero.',
            'order.min' => 'El orden no puede ser negativo.',
            'image.required' => 'La imagen es obligatoria.',
            'image.image' => 'El archivo debe ser una imagen.',
            'image.mimes' => 'La imagen debe ser de tipo: jpeg, png, jpg.',
            'image.max' => 'La imagen no puede ser mayor a 4MB.',
        ];
    }
}