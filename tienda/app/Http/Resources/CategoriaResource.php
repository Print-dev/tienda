<?php

namespace App\Http\Resources;

use App\Support\Media;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoriaResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'nombre'        => $this->nombre,
            'descripcion' => $this->descripcion,
            'slug'        => $this->slug,
            'imagen'       => Media::url($this->imagen),
            'posicion'      => $this->posicion,
            // CHILDREN: baja desde una categoría hacia sus hijas. Si esas relaciones están cargadas, serializa las hijas con el mismo recurso, lo que permite continuar hacia niveles inferiores. con childre.children, se puede seguir bajando por la jerarquía de subcategorías hasta llegar a la categoría hoja. Esto es útil para mostrar un árbol de categorías y subcategorías en el frontend.
            'children'    => CategoriaResource::collection($this->whenLoaded('children')), // subcategorías, se cargan condicionalmente usando whenLoaded para evitar consultas innecesarias si la relación no está cargada.
            //BRREADCRUMB: sube desde la categoría actual por parent y arma la ruta hasta la raíz, por ejemplo: Ropa → Hombre → Polos. Solo se incluye si Laravel cargó la relación parent.
            // para que aparesca el breadcrumb, es necesario que la relación parent esté cargada, de lo contrario no se podrá armar el breadcrumb. Por eso usamos whenLoaded para cargarlo condicionalmente. y eso lo declaramos d
            'breadcrumb'  => $this->when($this->relationLoaded('parent'), fn () => $this->breadcrumb()), // 
        ];
    }
    //********************************* ME QUEDE ACAAAAAAAAAAAAAAAAAAAA PREGUNTAR A LA IA SI ES QUE UN CHILDREN TIENE OTRO CHILDREN DE ESE MISMO CHILDRE, EJEMPLO DE POLO SALE UN HIJO DE SUBCATEGORIA URBANO, TAMBIEN SE VERA EN EL ARREGLO?
    // esto servira para armar un breadcrumb de categorias, subcategorias y subsubcategorias, etc. hasta llegar a la categoria raiz.
    // por eso usaremos un bucle while para ir subiendo por la jerarquia de padres hasta llegar a la categoria raiz, y vamos guardando en un array el nombre y slug de cada categoria en el breadcrumb.
    private function breadcrumb(): array
    {
        $trail = [];
        $node = $this->resource; // esto obtendra el modelo de categoria actual, y sus campos como nombre y slug, y la relación parent si está cargada.

        while ($node) {
            array_unshift($trail, ['nombre' => $node->nombre, 'slug' => $node->slug]); // aqui solo cargamos el nombre y slug de la categoria actual, y luego vamos subiendo por la jerarquía de padres.
            $node = $node->relationLoaded('parent') ? $node->parent : null; // aqui vamos subiendo por la jerarquía de padres, si la relación parent está cargada, entonces obtenemos el padre, sino, terminamos el bucle.
            // es necesario obtener el padre de la categoria actual, para poder seguir subiendo por la jerarquía de padres, hasta llegar a la categoria raiz.
        }

        return $trail;
    }
}
