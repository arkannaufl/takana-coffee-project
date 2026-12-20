<?php

namespace Database\Factories;

use App\Enums\ItemUnit;
use App\Models\Item;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends \Illuminate\Database\Eloquent\Factories\Factory<Item> */
class ItemFactory extends Factory
{
    protected $model = Item::class;

    public function definition(): array
    {
        $unit = $this->faker->randomElement(ItemUnit::cases());
        $packageQty = $this->faker->randomFloat(3, 0.1, 100);
        $packagePrice = $this->faker->randomFloat(2, 10, 100000);

        return [
            'name' => $this->faker->unique()->words(2, true),
            'unit' => $unit->value,
            'package_qty' => $packageQty,
            'package_price' => $packagePrice,
            // unit_price will be calculated automatically
            'min_stock' => $this->faker->randomFloat(3, 0, 50),
            'is_active' => true,
        ];
    }
}
