<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Project extends Model
{
    use HasFactory;

    /**
     * Los atributos que son asignables en masa.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'title',
        'slug',
        'description',
        'image',
        'content',
        'created_at_date',
        'demo_link',
        'repo_link',
        'featured',
    ];

    /**
     * Los atributos que deben ser convertidos.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'created_at_date' => 'date',
        'featured' => 'boolean',
    ];

    /**
     * Las tecnologías utilizadas en este proyecto.
     */
    public function technologies(): BelongsToMany
    {
        return $this->belongsToMany(Technology::class, 'project_technology')
                    ->withTimestamps();
    }

    /**
     * Las imágenes adicionales de este proyecto.
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProjectImage::class);
    }

    /**
     * Los comentarios de este proyecto.
     */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /**
     * Los usuarios que han marcado este proyecto como favorito.
     */
    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }
    
    /**
     * Comprueba si un usuario ha marcado este proyecto como favorito.
     */
    public function isFavoritedBy(User $user): bool
    {
        return $this->favorites()->where('user_id', $user->id)->exists();
    }
    
    /**
     * Obtener solo los comentarios de primer nivel (sin padre).
     */
    public function rootComments(): HasMany
    {
        return $this->hasMany(Comment::class)->whereNull('parent_id');
    }
}