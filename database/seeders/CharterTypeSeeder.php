<?php

namespace Database\Seeders;

use App\Models\CharterType;
use Illuminate\Database\Seeder;

class CharterTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ([
            ['name' => 'Private Charter', 'slug' => 'private-charter'],
            ['name' => 'Corporate Charter', 'slug' => 'corporate-charter'],
            ['name' => 'VIP Charter', 'slug' => 'vip-charter'],
            ['name' => 'Group Charter', 'slug' => 'group-charter'],
            ['name' => 'One-Way Charter', 'slug' => 'one-way-charter'],
            ['name' => 'Round-Trip Charter', 'slug' => 'round-trip-charter'],
            ['name' => 'Empty-Leg Charter', 'slug' => 'empty-leg-charter'],
            ['name' => 'Event Charter', 'slug' => 'event-charter'],
            ['name' => 'Medical Charter', 'slug' => 'medical-charter'],
            ['name' => 'Government/Election Charter', 'slug' => 'government-election-charter'],
        ] as $type) {
            CharterType::query()->updateOrCreate(['slug' => $type['slug']], [...$type, 'is_active' => true]);
        }
    }
}
