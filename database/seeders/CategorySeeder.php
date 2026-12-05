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
            ['name' => 'Technical Support', 'description' => 'Bugs, login issues, and product defects'],
            ['name' => 'Billing', 'description' => 'Invoices, payments, and subscriptions'],
            ['name' => 'Sales', 'description' => 'Pre-sales questions and upgrades'],
            ['name' => 'Account', 'description' => 'Profile, access, and security'],
            ['name' => 'General', 'description' => 'Other requests'],
        ];

        foreach ($categories as $category) {
            Category::firstOrCreate(
                ['slug' => Str::slug($category['name'])],
                [
                    'name' => $category['name'],
                    'description' => $category['description'],
                ]
            );
        }
    }
}
