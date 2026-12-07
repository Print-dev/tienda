<?php

namespace App\Filters;

use App\Models\Categoria;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class ProductFilter
{
    public function __construct(private Request $request)
    {
    }

    public function apply(Builder $query): Builder
    {
        $request = $this->request;

        if ($request->filled('q')) {
            $term = trim((string) $request->input('q'));
            $query->where(function (Builder $query) use ($term) {
                $like = "%{$term}%";
                $query->where('nombre', 'like', $like)
                    ->orWhere('descripcion_corta', 'like', $like)
                    ->orWhere('descripcion', 'like', $like)
                    ->orWhereHas('marca', fn (Builder $brand) => $brand->where('nombre', 'like', $like))
                    ->orWhereHas('categoria', fn (Builder $category) => $category->where('nombre', 'like', $like))
                    ->orWhereHas('categoria.parent', fn (Builder $category) => $category->where('nombre', 'like', $like))
                    ->orWhereHas('variantes', fn (Builder $variant) => $variant
                        ->where('estado', 'activo')
                        ->whereHas('opcionValores', fn (Builder $value) => $value->where('valor', 'like', $like)));
            });
        }

        if ($request->filled('category')) {
            $categoryIds = $this->activeCategoryAndDescendantIds((string) $request->input('category'));
            $query->whereIn('categoria_id', $categoryIds);
        }

        if ($request->filled('subcategory')) {
            $query->whereHas('categoria', fn (Builder $category) => $category->where('slug', $request->input('subcategory')));
        }

        $brands = $request->input('brand', []);
        $brands = is_array($brands) ? $brands : [$brands];
        $brands = array_values(array_filter($brands, fn ($brand) => is_string($brand) && $brand !== ''));
        if ($brands) {
            $query->whereHas('marca', fn (Builder $brand) => $brand->whereIn('slug', $brands));
        }

        $attributes = $request->input('attr', []);
        if (! is_array($attributes)) {
            $attributes = [];
        }
        $attributes = array_filter($attributes, fn ($values) => is_array($values) && $values !== []);

        $minimum = $request->input('price_min');
        $maximum = $request->input('price_max');
        if ($minimum !== null || $maximum !== null || $attributes) {
            $query->whereHas('variantes', function (Builder $variants) use ($minimum, $maximum, $attributes) {
                $variants->where('estado', 'activo');

                if ($minimum !== null) {
                    $variants->where('precio_vigente', '>=', $minimum);
                }
                if ($maximum !== null) {
                    $variants->where('precio_vigente', '<=', $maximum);
                }

                foreach ($attributes as $optionSlug => $values) {
                    $variants->whereHas('opcionValores', fn (Builder $optionValues) => $optionValues
                        ->whereIn('valor', $values)
                        ->whereHas('opcion', fn (Builder $option) => $option->where('slug', $optionSlug)));
                }
            });
        }

        return match ($request->input('sort', 'relevance')) {
            'price_asc' => $query->orderBy('precio_min')->orderBy('id'),
            'price_desc' => $query->orderByDesc('precio_min')->orderBy('id'),
            'newest' => $query->orderByDesc('created_at')->orderByDesc('id'),
            default => $query->orderByDesc('es_destacado')->orderByDesc('created_at')->orderByDesc('id'),
        };
    }

    /** @return array<int, int> */
    private function activeCategoryAndDescendantIds(string $slug): array
    {
        $categories = Categoria::query()
            ->active()
            ->get(['id', 'parent_id', 'slug']);

        $selected = $categories->firstWhere('slug', $slug);
        if (! $selected) {
            return [];
        }

        $ids = [(int) $selected->id];
        $parentIds = $ids;

        do {
            $children = $categories
                ->whereIn('parent_id', $parentIds)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $newChildren = array_values(array_diff($children, $ids));
            $ids = [...$ids, ...$newChildren];
            $parentIds = $newChildren;
        } while ($parentIds !== []);

        return $ids;
    }
}
