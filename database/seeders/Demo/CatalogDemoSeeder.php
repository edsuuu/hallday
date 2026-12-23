<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Models\Customer;
use App\Models\Package;
use App\Models\Space;
use Illuminate\Database\Seeder;

final class CatalogDemoSeeder extends Seeder
{
    public function run(): void
    {
        Space::query()->create(['name' => 'Salão Principal', 'capacity' => 250, 'base_price_cents' => 250000]);
        Space::query()->create(['name' => 'Jardim', 'capacity' => 120, 'base_price_cents' => 180000]);

        Customer::query()->create(['name' => 'Marina Exemplo', 'phone' => '(11) 90000-0001', 'email' => 'marina@example.com']);
        Customer::query()->create(['name' => 'Rafael Exemplo', 'phone' => '(11) 90000-0002', 'email' => 'rafael@example.com']);
        Customer::query()->create(['name' => 'Empresa Fictícia', 'phone' => '(11) 90000-0003', 'email' => 'eventos@example.com']);

        Package::query()->create(['name' => 'Buffet completo', 'description' => 'Entrada, jantar, sobremesa e bebidas sem álcool.', 'price_cents' => 8990, 'per_guest' => true]);
        Package::query()->create(['name' => 'Decoração clássica', 'description' => 'Mesa principal, arranjos e iluminação.', 'price_cents' => 180000]);
        Package::query()->create(['name' => 'Hora extra de som', 'price_cents' => 33333]);
    }
}
