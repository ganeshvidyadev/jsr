<?php

namespace Database\Seeders;

use App\Enums\OperatorStatus;
use App\Models\Operator;
use Illuminate\Database\Seeder;

class DelhiNcrOperatorSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $operators = [
            ['number' => 'OP-PAWAN-HANS', 'company' => 'Pawan Hans', 'phone' => 'See official website', 'email' => 'contact@pawanhans.co.in', 'website' => 'https://www.pawanhans.co.in/', 'base' => 'Delhi NCR', 'type' => 'Major helicopter operator; charter, tourism and government operations'],
            ['number' => 'OP-GLOBAL-VECTRA', 'company' => 'Global Vectra Helicorp', 'phone' => '011-46433300', 'email' => 'charters@gvhl.in', 'website' => 'https://www.globalhelicorp.com/', 'base' => 'Kailash Colony, New Delhi', 'type' => 'Private helicopter operator'],
            ['number' => 'OP-JET-SERVE', 'company' => 'Jet Serve Aviation / FlyOla', 'phone' => '8076220182', 'email' => 'booking@flyolaindia.com', 'website' => 'https://www.flyola.in/', 'base' => 'Sector 77, Gurugram', 'type' => 'Helicopter charter services and helipad operations'],
            ['number' => 'OP-HERITAGE', 'company' => 'Heritage Aviation', 'phone' => '7011409488 / 8851072020', 'email' => 'contact@heritageaviation.in', 'website' => 'https://www.aircharterguide.com/Operator_Info/HERITAGE%2BAVIATION%2BPVT.%2BLTD./842/NEW%2BDELHI/70922', 'base' => 'Bhikaji Cama Place, New Delhi', 'type' => 'Helicopter charter and tourism operator'],
            ['number' => 'OP-OSS-AIR', 'company' => 'OSS Air Management', 'phone' => 'See official website', 'email' => 'contact@ossair.com', 'website' => 'https://ossair.com/', 'base' => 'New Delhi', 'type' => 'Helicopter charter operator and aircraft-management provider'],
            ['number' => 'OP-AIR-CHARTER-SERVICES', 'company' => 'Air Charter Services', 'phone' => '9205045557', 'email' => 'heli@aircharterservices.com', 'website' => 'https://aircharterservices.com/', 'base' => 'IGI Airport and Defence Colony, Delhi', 'type' => 'Charter provider/broker offering helicopters'],
            ['number' => 'OP-AIR-CHARTERS-INDIA', 'company' => 'Air Charters India', 'phone' => '9811120318', 'email' => 'info@airchartersindia.net', 'website' => 'https://www.airchartersindia.net/', 'base' => 'Delhi', 'type' => 'Charter arranger providing helicopter packages'],
            ['number' => 'OP-BLUEHEIGHTS', 'company' => 'Blueheights Aviation', 'phone' => '9999506969', 'email' => 'contact@blueheightaviation.com', 'website' => 'https://www.blueheightaviation.com/', 'base' => 'Delhi NCR', 'type' => 'Helicopter and private-aircraft charter provider'],
            ['number' => 'OP-SAFE-FLY', 'company' => 'Safe Fly Aviation', 'phone' => '7840000473', 'email' => 'contact@safefly.aero', 'website' => 'https://safefly.aero/', 'base' => 'Delhi NCR services', 'type' => 'Charter broker/provider with helicopter network'],
            ['number' => 'OP-SIR-AVIATION', 'company' => 'SIR Aviation', 'phone' => '9999887824', 'email' => 'ceo@siraviationservices.com', 'website' => 'https://siraviationservices.com/', 'base' => 'BK Dutt Colony, New Delhi', 'type' => 'Helicopter charter and aviation-services provider'],
        ];

        foreach ($operators as $data) {
            $operator = Operator::query()->firstOrNew(['operator_number' => $data['number']]);
            $operator->fill([
                'company_name' => $data['company'],
                'contact_person' => 'Charter desk',
                'phone' => $data['phone'],
                'email' => $data['email'],
                'website' => $data['website'],
                'base_location' => $data['base'],
                'operating_regions' => ['Delhi', 'Delhi NCR', 'Haryana', 'India'],
                'country' => 'India',
                'notes' => $data['type'].' Seeded from the brokerage operator directory; confirm contact and aviation credentials before verification.',
            ]);
            if (! $operator->exists) {
                $operator->status = OperatorStatus::PendingVerification;
            }
            $operator->save();
        }
    }
}
