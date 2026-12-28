<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([['Rolex', 'Submariner Date', '41 mm · Oystersteel', 685000], ['Omega', 'Speedmaster Professional', '42 mm · Stainless steel', 345000], ['Cartier', 'Santos de Cartier', '35 mm · Stainless steel', 410000], ['Grand Seiko', 'Snowflake', '41 mm · Titanium', 295000]] as $i => [$brand,$model,$details,$price]) {
            DB::table('watches')->insert(compact('brand', 'model', 'details', 'price') + ['stock' => 2, 'cost' => $price - 45000, 'photo' => "grid$i"]);
        }
    }
}
