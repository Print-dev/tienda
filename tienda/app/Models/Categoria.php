<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Categoria extends Model
{
    /** @use HasFactory<\Database\Factories\CategoriaFactory> */
    use HasFactory;

    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class);
    }
    /* public function categoriaAtributos(): HasMany
    {
        return $this->hasMany(CategoriaAtributo::class);
    }    */

        // ES LA CATEGORIA DE ARRIBA (CATEGORIA GENERAL/CATEGORIA PADRE)
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'parent_id');
    }

    // ES LA CATEGORIA DE ABAJO (SUBCATEGORIA/ CATEGORIA HIJO)
    public function children(): HasMany
    {
        return $this->hasMany(Categoria::class, 'parent_id');
    }

    public function atributos(): BelongsToMany
    {
        return $this->belongsToMany(Atributo::class, 'categoria_atributos', 'categoria_id', 'atributo_id');
    }

    //Una categoría superior
    public function categoriaPadre(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'categoria_id');
    }
    //Una colección de categorías hijas
    // la comento porque no llama a la forein key correcta, y no se usa en el proyecto
    /* public function subcategorias(): HasMany
    {
        return $this->hasMany(Categoria::class, 'categoria_id');
    } */
        public function scopeActive($query)
    {
        return $query->where('estado', 'activo');
    }
    public function scopeRoots($query)
    {
        return $query->whereNull('parent_id');
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
