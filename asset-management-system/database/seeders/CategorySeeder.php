<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'LAPTOP' => 'Laptop',
            'DESKTOP' => 'Desktop',
            'PRINTER' => 'Printer',
            'MOBILE' => 'Mobile phone',
            'OFFICE-EQUIPMENT' => 'Office equipment',
        ] as $code => $name) {
            $category = Category::query()->where('code', $code)->first()
                ?? Category::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first();

            if (! $category) {
                Category::query()->create(['code' => $code, 'name' => $name]);
            }
        }
    }
}
