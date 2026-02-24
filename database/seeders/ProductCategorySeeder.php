<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use App\Models\Tenant;
use Illuminate\Database\Seeder;

class ProductCategorySeeder extends Seeder
{
    /**
     * @return array<int, array{category:string,name:string,description:string,price:float}>
     */
    private function catalog(): array
    {
        return [
            ['category' => 'Burritos', 'name' => 'Tripa/Suadero/Carnitas/Pastor', 'description' => 'Burrito con una carne tradicional', 'price' => 24000],
            ['category' => 'Burritos', 'name' => 'Pollo o Longaniza', 'description' => 'Burrito con pollo o longaniza', 'price' => 25000],
            ['category' => 'Burritos', 'name' => 'Mixto', 'description' => 'Burrito con dos tipos de carne', 'price' => 25000],
            ['category' => 'Burritos', 'name' => 'Burro Especial', 'description' => 'Gratinado con costra de queso y guacamole', 'price' => 30000],
            ['category' => 'Burritos', 'name' => 'Birria', 'description' => 'Burrito de birria tradicional', 'price' => 27000],

            ['category' => 'Vegetariano', 'name' => 'Tacos Vegetarianos', 'description' => '3 tortillas con frijol refrito y queso', 'price' => 25000],
            ['category' => 'Vegetariano', 'name' => 'Quesadilla', 'description' => 'Quesadilla solo queso', 'price' => 17000],
            ['category' => 'Vegetariano', 'name' => 'Quesadilla Azteca', 'description' => 'Queso pimentón y frijol refrito', 'price' => 20000],
            ['category' => 'Vegetariano', 'name' => 'Nachos Vegetarianos', 'description' => 'Nachos sin carne', 'price' => 24500],
            ['category' => 'Vegetariano', 'name' => 'Burro Vegetariano', 'description' => 'Burrito vegetariano', 'price' => 22500],
            ['category' => 'Vegetariano', 'name' => 'Elote', 'description' => 'Mazorca preparada', 'price' => 9000],
            ['category' => 'Vegetariano', 'name' => 'Esquite', 'description' => 'Maíz en vaso', 'price' => 8000],

            ['category' => 'Almuerzo', 'name' => 'Chilaquiles', 'description' => 'Con carne + huevo + arroz + bebida', 'price' => 29000],
            ['category' => 'Almuerzo', 'name' => 'Enchiladas Rojas', 'description' => '3 enchiladas con pollo y acompañamientos', 'price' => 29000],

            ['category' => 'Tacos', 'name' => 'Pastor', 'description' => 'Taco de cerdo marinado', 'price' => 7000],
            ['category' => 'Tacos', 'name' => 'Carnitas', 'description' => 'Taco de cerdo confitado', 'price' => 7000],
            ['category' => 'Tacos', 'name' => 'Longaniza', 'description' => 'Taco de chorizo', 'price' => 8000],
            ['category' => 'Tacos', 'name' => 'Suadero', 'description' => 'Taco de res', 'price' => 7000],
            ['category' => 'Tacos', 'name' => 'Tripa', 'description' => 'Taco de tripa', 'price' => 7000],
            ['category' => 'Tacos', 'name' => 'Birria', 'description' => 'Taco de birria', 'price' => 8000],
            ['category' => 'Tacos', 'name' => 'Campechano', 'description' => 'Suadero con longaniza', 'price' => 8000],

            ['category' => 'Quesadillas', 'name' => 'Solo Queso', 'description' => 'Quesadilla sencilla', 'price' => 17000],
            ['category' => 'Quesadillas', 'name' => 'Sincronizada', 'description' => 'Quesadilla con jamón', 'price' => 17000],
            ['category' => 'Quesadillas', 'name' => 'Carnitas/Pastor/Tripa/Suadero', 'description' => 'Quesadilla con carne', 'price' => 18000],
            ['category' => 'Quesadillas', 'name' => 'Pollo o Chorizo', 'description' => 'Quesadilla con pollo o chorizo', 'price' => 19000],
            ['category' => 'Quesadillas', 'name' => 'Quesadilla Maya', 'description' => 'Frijol refrito y carne', 'price' => 20000],
            ['category' => 'Quesadillas', 'name' => 'Quesabirria', 'description' => 'Quesadilla con birria', 'price' => 21000],
            ['category' => 'Quesadillas', 'name' => 'Mixta', 'description' => 'Dos carnes', 'price' => 20000],

            ['category' => 'Especiales', 'name' => 'Costra de Queso', 'description' => 'Queso fundido con chicharrón', 'price' => 29000],
            ['category' => 'Especiales', 'name' => 'Alambre', 'description' => 'Carne con pimentón y queso', 'price' => 28000],
            ['category' => 'Especiales', 'name' => 'Chilaquiles Especiales', 'description' => 'Chilaquiles con carne a elección', 'price' => 31000],
            ['category' => 'Especiales', 'name' => 'Cazuela de Queso', 'description' => 'Queso fundido con tortillas', 'price' => 29000],

            ['category' => 'Bebidas', 'name' => 'Gaseosa Coca-Cola', 'description' => 'Botella', 'price' => 6000],
            ['category' => 'Bebidas', 'name' => 'Gaseosa Quatro', 'description' => 'Botella', 'price' => 6000],
            ['category' => 'Bebidas', 'name' => 'Bretaña', 'description' => 'Botella', 'price' => 7000],
            ['category' => 'Bebidas', 'name' => 'Horchata Chica', 'description' => 'Bebida tradicional', 'price' => 7000],
            ['category' => 'Bebidas', 'name' => 'Horchata Mediana', 'description' => 'Bebida tradicional', 'price' => 8000],
            ['category' => 'Bebidas', 'name' => 'Horchata Grande', 'description' => 'Bebida tradicional', 'price' => 9000],
            ['category' => 'Bebidas', 'name' => 'Jamaica', 'description' => 'Bebida fría', 'price' => 7000],
            ['category' => 'Bebidas', 'name' => 'Limonada', 'description' => 'Bebida natural', 'price' => 9000],

            ['category' => 'Cocteles', 'name' => 'Margarita Tradicional', 'description' => 'Tequila y limón', 'price' => 23000],
            ['category' => 'Cocteles', 'name' => 'Margarita Fresa', 'description' => 'Margarita sabor fresa', 'price' => 25000],
            ['category' => 'Cocteles', 'name' => 'Margarita Chelada', 'description' => 'Margarita con cerveza', 'price' => 27000],
            ['category' => 'Cocteles', 'name' => 'Paloma', 'description' => 'Tequila y toronja', 'price' => 17000],
            ['category' => 'Cocteles', 'name' => 'Cuba Libre', 'description' => 'Ron y cola', 'price' => 22000],

            ['category' => 'Cerveza', 'name' => 'Corona', 'description' => 'Botella', 'price' => 8000],
            ['category' => 'Cerveza', 'name' => 'Sol', 'description' => 'Botella', 'price' => 8000],
            ['category' => 'Cerveza', 'name' => 'Club Dorada', 'description' => 'Botella', 'price' => 8000],
            ['category' => 'Cerveza', 'name' => 'Coronita', 'description' => 'Botella pequeña', 'price' => 7000],

            ['category' => 'Postre', 'name' => 'Postre de la Semana', 'description' => 'Consultar disponibilidad', 'price' => 17000],
        ];
    }

    public function run(): void
    {
        $catalog = $this->catalog();

        $tenants = Tenant::query()->where('is_active', true)->get();

        foreach ($tenants as $tenant) {
            $branches = Branch::query()
                ->where('tenant_id', $tenant->id)
                ->where('is_active', true)
                ->get();

            if ($branches->isEmpty()) {
                continue;
            }

            $categoriesByName = [];

            foreach ($catalog as $item) {
                $categoryName = $item['category'];

                if (! isset($categoriesByName[$categoryName])) {
                    $categoriesByName[$categoryName] = Category::query()->firstOrCreate(
                        [
                            'tenant_id' => $tenant->id,
                            'name' => $categoryName,
                        ],
                        [
                            'description' => $categoryName,
                        ]
                    );
                }

                $category = $categoriesByName[$categoryName];

                foreach ($branches as $branch) {
                    Product::query()->updateOrCreate(
                        [
                            'tenant_id' => $tenant->id,
                            'branch_id' => $branch->id,
                            'category_id' => $category->id,
                            'name' => $item['name'],
                        ],
                        [
                            'description' => $item['description'],
                            'price' => $item['price'],
                            'is_active' => true,
                        ]
                    );
                }
            }
        }
    }
}
