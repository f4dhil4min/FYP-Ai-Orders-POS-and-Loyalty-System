<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use App\Models\MenuItemModel;

class MenuSeeder extends Seeder
{
    public function run()
    {
        $menuModel = new MenuItemModel();

        $data = [
            [
                'category_id' => 1,
                'name'        => 'Ai-Milk Tea Pearl',
                'price'       => 7.90,
                'description' => 'Classic milk tea with chewy pearls and creamy sweetness.',
                'image'       => 'milk-tea.jpg',
                'status'      => 'active',
            ],
            [
                'category_id' => 1,
                'name'        => 'Ai-Choco Lava Ice Cream',
                'price'       => 9.50,
                'description' => 'Rich chocolate lava ice cream served with crunchy toppings.',
                'image'       => 'choco-lava.jpg',
                'status'      => 'active',
            ],
            [
                'category_id' => 2,
                'name'        => 'Strawberry Smoothie',
                'price'       => 8.90,
                'description' => 'Fresh strawberries blended into a cool refreshing drink.',
                'image'       => 'strawberry-smoothie.jpg',
                'status'      => 'active',
            ],
            [
                'category_id' => 2,
                'name'        => 'Mango Blast Ice',
                'price'       => 8.50,
                'description' => 'Sweet mango dessert with crushed ice and honey drizzle.',
                'image'       => 'mango-blast.jpg',
                'status'      => 'inactive',
            ],
        ];

        // Insert all
        foreach ($data as $item) {
            $menuModel->insert($item);
        }
    }
}
