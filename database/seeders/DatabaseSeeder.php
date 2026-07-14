<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

final class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@orderforge.test'],
            [
                'name' => 'OrderForge Admin',
                'password' => Hash::make('AdminPassword123!'),
                'is_admin' => true,
                'email_verified_at' => now(),
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'customer@orderforge.test'],
            [
                'name' => 'Demo Customer',
                'password' => Hash::make('CustomerPassword123!'),
                'is_admin' => false,
                'email_verified_at' => now(),
            ],
        );

        $products = [
            ['sku' => 'OF-KEYBOARD-001', 'name' => 'Mechanical Keyboard', 'description' => 'Hot-swappable mechanical keyboard.', 'price_minor' => 12900, 'currency' => 'USD'],
            ['sku' => 'OF-MOUSE-001', 'name' => 'Wireless Mouse', 'description' => 'Low-latency wireless mouse.', 'price_minor' => 6900, 'currency' => 'USD'],
            ['sku' => 'OF-DOCK-001', 'name' => 'USB-C Dock', 'description' => 'Multi-port USB-C workstation dock.', 'price_minor' => 9900, 'currency' => 'USD'],
        ];

        foreach ($products as $data) {
            $product = Product::query()->updateOrCreate(['sku' => $data['sku']], $data + ['is_active' => true]);
            InventoryItem::query()->updateOrCreate(
                ['product_id' => $product->getKey()],
                ['available_quantity' => 50, 'reserved_quantity' => 0, 'version' => 0],
            );
        }
    }
}
