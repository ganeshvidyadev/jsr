<?php

namespace Database\Seeders;

use App\Models\HelicopterPackage;
use Illuminate\Database\Seeder;

class HelicopterPackageSeeder extends Seeder
{
    public function run(): void
    {
        $packages = [
            [
                'name' => 'Char Dham Yatra by Helicopter',
                'slug' => 'char-dham-yatra',
                'package_type' => 'chardham_yatra',
                'description' => 'Complete sacred pilgrimage to Yamunotri, Gangotri, Kedarnath, and Badrinath by VIP helicopter charter. VIP priority darshan and dedicated shuttle coordination included.',
                'inclusions' => "• Complete 5-leg helicopter charter\n• VIP priority darshan passes at all four shrines\n• Local ground transfers between helipads and temples\n• Dedicated valley shuttle coordination for Kedarnath\n• 24x7 operations flight tracking",
                'exclusions' => "• Personal offerings, porter charges, and temple ritual donations\n• Any unscheduled stay or diversions necessitated by adverse mountain weather",
                'itinerary_legs' => [
                    ['leg' => 1, 'name' => 'Departure Origin', 'location' => 'Delhi Airport (or Dehradun Helipad)', 'type' => 'origin'],
                    ['leg' => 2, 'name' => 'Yamunotri Drop-Off', 'location' => 'Kharsali Helipad', 'type' => 'shrine'],
                    ['leg' => 3, 'name' => 'Gangotri Drop-Off', 'location' => 'Harsil / Jhalla Helipad', 'type' => 'shrine'],
                    ['leg' => 4, 'name' => 'Kedarnath Drop-Off', 'location' => 'Kedarnath Helipad (via Valley Shuttles)', 'type' => 'shrine'],
                    ['leg' => 5, 'name' => 'Badrinath Drop-Off', 'location' => 'Badrinath Helipad', 'type' => 'shrine'],
                    ['leg' => 6, 'name' => 'Return Journey', 'location' => 'Return New Delhi / Origin Helipad', 'type' => 'destination'],
                ],
                'available_helipads' => ['Delhi Airport', 'Dehradun Sahastradhara', 'Haridwar'],
                'hourly_price' => 115000.00,
                'total_flight_hours' => 12.00,
                'total_price' => 1380000.00,
                'pricing_model' => 'fixed',
                'location_permission_note' => 'Shrine Board helipad landing slots and valley flight approvals included in package coordination.',
                'featured_image' => 'https://images.unsplash.com/photo-1544620347-c4fd4a3d5957?auto=format&fit=crop&w=1200&q=80',
                'is_active' => true,
            ],
            [
                'name' => 'Shadi Flower Varsha & Dulha / Dulhan Entry',
                'slug' => 'shadi-flower-varsha-dulha-dulhan-entry',
                'package_type' => 'wedding_entry',
                'description' => 'Spectacular helicopter flower shower and grand bride & groom royal entry at your wedding venue. Coordinated from your nearest base helipad.',
                'inclusions' => "• Aircraft ferry from nearest base helipad to venue and return\n• Low-level aerial flower petal shower (up to 100 kg fresh rose petals)\n• Royal couple arrival / bidaai fly-out\n• Pilot briefing and aerial videography coordination",
                'exclusions' => '• Location permission expenses (District Magistrate, Police NOC, Fire Brigade clearance, helipad fencing and soil compaction) are EXCLUDED from the price and billed at actuals or arranged by client.',
                'itinerary_legs' => [
                    ['leg' => 1, 'name' => 'Nearest Base Helipad', 'location' => 'Base Helipad (New Delhi, Noida, Lucknow, Mumbai, Chandigarh)', 'type' => 'base'],
                    ['leg' => 2, 'name' => 'Actual Wedding Venue', 'location' => 'Marriage Venue (Custom Ground / Helipad)', 'type' => 'event'],
                    ['leg' => 3, 'name' => 'Return to Base', 'location' => 'Return to Base Helipad', 'type' => 'base'],
                ],
                'available_helipads' => ['New Delhi', 'Lucknow', 'Noida', 'Mumbai', 'Chandigarh', 'Jaipur', 'Ahmedabad'],
                'hourly_price' => 95000.00,
                'total_flight_hours' => 2.00,
                'total_price' => 190000.00,
                'pricing_model' => 'variable_flight_hours',
                'location_permission_note' => 'NOTE: Location permission expenses (DM/SDM clearance, Fire NOC, Police NOC, and temporary helipad construction) are excluded from the total price and must be approved by local administration before flight.',
                'featured_image' => 'https://images.unsplash.com/photo-1519741497674-611481863552?auto=format&fit=crop&w=1200&q=80',
                'is_active' => true,
            ],
            [
                'name' => 'Executive & Leisure Travel Charter',
                'slug' => 'executive-travel-charter',
                'package_type' => 'travel',
                'description' => 'Direct point-to-point private helicopter travel across India. Connect remote estates, resorts, manufacturing plants, and luxury destinations without road congestion.',
                'inclusions' => "• Direct point-to-point helicopter flight\n• VIP lounge access and airport ramp vehicle coordination\n• Up to 6 passengers depending on helicopter model\n• Weather radar monitoring and dispatch service",
                'exclusions' => '• Extended night halt or waiting charges beyond standard 2 hours',
                'itinerary_legs' => [
                    ['leg' => 1, 'name' => 'Departure Helipad', 'location' => 'Designated Departure Helipad / Airport', 'type' => 'origin'],
                    ['leg' => 2, 'name' => 'Destination', 'location' => 'Destination Airport or Private Helipad', 'type' => 'destination'],
                ],
                'available_helipads' => ['New Delhi', 'Mumbai', 'Bengaluru', 'Hyderabad', 'Jaipur', 'Pune', 'Kolkata'],
                'hourly_price' => 90000.00,
                'total_flight_hours' => 1.50,
                'total_price' => 135000.00,
                'pricing_model' => 'per_hour',
                'location_permission_note' => 'Non-airport private helipads require site survey and local administration approval.',
                'featured_image' => 'https://images.unsplash.com/photo-1540959733332-eab4deabeeaf?auto=format&fit=crop&w=1200&q=80',
                'is_active' => true,
            ],
            [
                'name' => 'Election Campaign & Political Tour Flying',
                'slug' => 'election-campaign-flying',
                'package_type' => 'election_campaign',
                'description' => 'Dedicated multi-rally election tour helicopter charter. Fly across multiple constituencies, rally grounds, and state capitals on tight election schedules.',
                'inclusions' => "• Multi-hop election rally flying across designated constituencies\n• Daily block hours with standby crew\n• EC-compliant passenger manifest documentation\n• Priority fueling and handling arrangements",
                'exclusions' => '• Overnight hangarage, rally ground barricading, and District Election Officer (DEO) permissions',
                'itinerary_legs' => [
                    ['leg' => 1, 'name' => 'Campaign Base', 'location' => 'State Capital / Regional Hub', 'type' => 'base'],
                    ['leg' => 2, 'name' => 'Constituency Rally Ground(s)', 'location' => 'Multi-Rally Approved Helipads', 'type' => 'rally'],
                ],
                'available_helipads' => ['New Delhi', 'Lucknow', 'Patna', 'Bhopal', 'Ranchi', 'Chandigarh', 'Jaipur'],
                'hourly_price' => 110000.00,
                'total_flight_hours' => 4.00,
                'total_price' => 440000.00,
                'pricing_model' => 'per_hour',
                'location_permission_note' => 'District Election Officer (DEO) and local police permissions required for every rally ground landing.',
                'featured_image' => 'https://images.unsplash.com/photo-1508614589041-895b88991e3e?auto=format&fit=crop&w=1200&q=80',
                'is_active' => true,
            ],
        ];

        foreach ($packages as $pkg) {
            HelicopterPackage::updateOrCreate(
                ['slug' => $pkg['slug']],
                $pkg
            );
        }
    }
}
