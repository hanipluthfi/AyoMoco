<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Fiksi',
            'Non-Fiksi',
            'Sains & Teknologi',
            'Sejarah',
            'Biografi',
            'Pendidikan',
        ];

        foreach ($categories as $name) {
            $slug = Str::slug($name);

            Category::query()->firstOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'slug' => $slug]
            );
        }
    }
}