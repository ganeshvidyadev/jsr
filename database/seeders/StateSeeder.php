<?php

namespace Database\Seeders;

use App\Models\State;
use Illuminate\Database\Seeder;

class StateSeeder extends Seeder
{
    /**
     * Seed all 28 States and 8 Union Territories of India.
     */
    public function run(): void
    {
        $states = [
            // 28 States of India
            ['name' => 'Andhra Pradesh', 'code' => 'AP', 'type' => 'state'],
            ['name' => 'Arunachal Pradesh', 'code' => 'AR', 'type' => 'state'],
            ['name' => 'Assam', 'code' => 'AS', 'type' => 'state'],
            ['name' => 'Bihar', 'code' => 'BR', 'type' => 'state'],
            ['name' => 'Chhattisgarh', 'code' => 'CG', 'type' => 'state'],
            ['name' => 'Goa', 'code' => 'GA', 'type' => 'state'],
            ['name' => 'Gujarat', 'code' => 'GJ', 'type' => 'state'],
            ['name' => 'Haryana', 'code' => 'HR', 'type' => 'state'],
            ['name' => 'Himachal Pradesh', 'code' => 'HP', 'type' => 'state'],
            ['name' => 'Jharkhand', 'code' => 'JH', 'type' => 'state'],
            ['name' => 'Karnataka', 'code' => 'KA', 'type' => 'state'],
            ['name' => 'Kerala', 'code' => 'KL', 'type' => 'state'],
            ['name' => 'Madhya Pradesh', 'code' => 'MP', 'type' => 'state'],
            ['name' => 'Maharashtra', 'code' => 'MH', 'type' => 'state'],
            ['name' => 'Manipur', 'code' => 'MN', 'type' => 'state'],
            ['name' => 'Meghalaya', 'code' => 'ML', 'type' => 'state'],
            ['name' => 'Mizoram', 'code' => 'MZ', 'type' => 'state'],
            ['name' => 'Nagaland', 'code' => 'NL', 'type' => 'state'],
            ['name' => 'Odisha', 'code' => 'OD', 'type' => 'state'],
            ['name' => 'Punjab', 'code' => 'PB', 'type' => 'state'],
            ['name' => 'Rajasthan', 'code' => 'RJ', 'type' => 'state'],
            ['name' => 'Sikkim', 'code' => 'SK', 'type' => 'state'],
            ['name' => 'Tamil Nadu', 'code' => 'TN', 'type' => 'state'],
            ['name' => 'Telangana', 'code' => 'TS', 'type' => 'state'],
            ['name' => 'Tripura', 'code' => 'TR', 'type' => 'state'],
            ['name' => 'Uttar Pradesh', 'code' => 'UP', 'type' => 'state'],
            ['name' => 'Uttarakhand', 'code' => 'UK', 'type' => 'state'],
            ['name' => 'West Bengal', 'code' => 'WB', 'type' => 'state'],

            // 8 Union Territories of India
            ['name' => 'Andaman and Nicobar Islands', 'code' => 'AN', 'type' => 'union_territory'],
            ['name' => 'Chandigarh', 'code' => 'CH', 'type' => 'union_territory'],
            ['name' => 'Dadra and Nagar Haveli and Daman and Diu', 'code' => 'DH', 'type' => 'union_territory'],
            ['name' => 'Delhi', 'code' => 'DL', 'type' => 'union_territory'],
            ['name' => 'Jammu and Kashmir', 'code' => 'JK', 'type' => 'union_territory'],
            ['name' => 'Ladakh', 'code' => 'LA', 'type' => 'union_territory'],
            ['name' => 'Lakshadweep', 'code' => 'LD', 'type' => 'union_territory'],
            ['name' => 'Puducherry', 'code' => 'PY', 'type' => 'union_territory'],
        ];

        foreach ($states as $state) {
            State::query()->updateOrCreate(
                ['country_code' => 'IN', 'code' => $state['code']],
                [
                    'name' => $state['name'],
                    'type' => $state['type'],
                    'is_active' => true,
                ]
            );
        }
    }
}
