<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\HelicopterPackage;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Throwable;

class ServiceLandingController extends Controller
{
    /**
     * Canonical slug-to-route-name map used for routes, navigation, and sitemap generation.
     *
     * @return array<string, string>
     */
    public static function routeMap(): array
    {
        return [
            'helicopter-charter-delhi-ncr-gurugram' => 'service.delhi-ncr',
            'wedding-helicopter-booking-flower-shower' => 'service.wedding',
            'char-dham-yatra-by-helicopter' => 'service.chardham',
            'helicopter-charter-mumbai-pune-shirdi' => 'service.mumbai-pune-shirdi',
            'helicopter-charter-jaipur-rajasthan' => 'service.jaipur-rajasthan',
            'helicopter-charter-dehradun-kedarnath' => 'service.dehradun-kedarnath',
        ];
    }

    public function show(string $slug): View
    {
        $pages = $this->pages();
        abort_unless(isset($pages[$slug]), 404);

        $page = $pages[$slug];
        $page['slug'] = $slug;
        $page['url'] = route(self::routeMap()[$slug]);
        $page['quote_url'] = route('flights.create', array_filter([
            'service' => $page['quote_service'] ?? null,
            'stops' => $page['quote_stops'] ?? null,
        ]));

        $relatedPackage = null;
        if (! empty($page['package_type'])) {
            try {
                if (Schema::hasTable('helicopter_packages')) {
                    $relatedPackage = HelicopterPackage::query()
                        ->where('is_active', true)
                        ->where('package_type', $page['package_type'])
                        ->first();
                }
            } catch (Throwable) {
                $relatedPackage = null;
            }
        }

        $otherServices = collect($pages)
            ->except($slug)
            ->map(fn (array $item, string $key): array => [
                'title' => $item['nav_label'],
                'url' => route(self::routeMap()[$key]),
                'summary' => $item['short_summary'],
            ])
            ->values()
            ->all();

        return view('public.services.show', [
            'page' => $page,
            'relatedPackage' => $relatedPackage,
            'otherServices' => $otherServices,
        ]);
    }

    /**
     * Genuine, service-specific content for each regional or specialist landing page.
     *
     * @return array<string, array<string, mixed>>
     */
    private function pages(): array
    {
        return [
            'helicopter-charter-delhi-ncr-gurugram' => [
                'nav_label' => 'Delhi NCR / Gurugram Charter',
                'badge' => 'North India · Corporate & Private Charter',
                'title' => 'Helicopter Charter in Delhi NCR & Gurugram | JSR Aviation',
                'meta_description' => 'Coordinate private helicopter charters across Delhi NCR, Gurugram, Noida and North India with DGCA-approved NSOP operators. Get an indicative route estimate and operator-confirmed quote.',
                'meta_keywords' => 'helicopter charter Delhi NCR, helicopter charter Gurugram, private helicopter Noida, Delhi to Jaipur helicopter, corporate helicopter Delhi',
                'h1' => 'Helicopter Charter in Delhi NCR & Gurugram',
                'short_summary' => 'Executive transfers, regional business travel and private departures from approved NCR airports and helipads.',
                'intro' => 'From our operations desk in Sector-38, Gurugram, JSR Aviation coordinates point-to-point helicopter charters connecting Delhi NCR with business hubs, industrial corridors, pilgrimage towns, and wedding destinations across North India. All flights are operated by independent DGCA-approved Non-Scheduled Operator Permit (NSOP) carriers.',
                'quote_service' => 'Point-to-point charter',
                'quote_stops' => [
                    ['name' => 'New Delhi'],
                    ['name' => 'Jaipur'],
                ],
                'routes' => [
                    ['route' => 'Delhi NCR ↔ Jaipur', 'time' => 'Approx. 55–70 mins flying time', 'use' => 'Executive meetings, heritage resorts & weddings'],
                    ['route' => 'Delhi NCR ↔ Agra', 'time' => 'Approx. 45–60 mins flying time', 'use' => 'Same-day corporate or tourism visits'],
                    ['route' => 'Delhi NCR ↔ Chandigarh', 'time' => 'Approx. 60–75 mins flying time', 'use' => 'Business travel & connecting charters'],
                    ['route' => 'Delhi NCR ↔ Dehradun', 'time' => 'Approx. 55–70 mins flying time', 'use' => 'Gateway transfers to Uttarakhand & Char Dham'],
                    ['route' => 'Delhi NCR ↔ Mathura / Vrindavan / Haridwar', 'time' => 'Approx. 40–60 mins flying time', 'use' => 'Pilgrimage & regional family travel'],
                ],
                'cost_factors' => [
                    'Aircraft category (single-engine light helicopter vs. twin-engine cabin) and passenger payload requirements.',
                    'Total billable flying time computed from air distance plus any applicable minimum daily flying hours.',
                    'Base positioning / ferry charges if the nearest available aircraft operates from outside Delhi NCR.',
                    'Landing, parking, ground handling, airport watch-hour extensions, and VIP terminal charges where applicable.',
                    'Crew expenses, night halt/waiting charges for multi-hour stops, and applicable taxes (GST).',
                    'Non-airport site inspection and local administrative permission fees (if landing at a private ground or venue).',
                ],
                'capacity_note' => 'Light single-engine helicopters commonly accommodate 4–6 passengers depending on route distance, weather, and combined passenger/baggage weight. Twin-engine options may be coordinated for executive comfort or longer multi-leg itineraries. Soft duffle bags are recommended due to compact luggage bays.',
                'permissions' => 'Flights departing civil airports or approved NCR helipads require ATC slot clearances and passenger KYC verification (Aadhaar, Passport, PAN, or Voter ID). Landings at private estates, industrial plants, farmhouses, or temporary wedding grounds require prior site inspection and written clearances from the District Magistrate/SDM, local police, and fire services. Statutory permission costs are separate unless explicitly itemized in your approved quotation.',
                'booking_steps' => [
                    ['title' => 'Submit Route & Date', 'detail' => 'Use the Instant Route Planner to enter your NCR departure point, destination, date, passenger count, and approximate weights.'],
                    ['title' => 'Operator Availability Check', 'detail' => 'Our Gurugram operations desk shares the requirement with suitable DGCA-approved NSOP operators to check tail availability and slots.'],
                    ['title' => 'Review Approved Quote', 'detail' => 'Receive a formal quotation detailing flying hours, positioning, landing/handling charges, taxes, and cancellation slabs.'],
                    ['title' => 'Payment & Dispatch Pack', 'detail' => 'Confirm via advance payment only after operator approval. Final flight departure remains subject to weather, ATC clearances, and passenger manifest verification.'],
                ],
                'faqs' => [
                    ['q' => 'Can a helicopter land directly at a Gurugram office or farmhouse?', 'a' => 'Only at approved helipads or temporary landing grounds that pass operator safety inspection and obtain mandatory local administration, police, and fire NOCs. Otherwise, flights operate via approved civil airports or regional helipads.'],
                    ['q' => 'Are flights from Delhi NCR restricted by weather or fog?', 'a' => 'Yes. Most helicopter operations run under daylight Visual Flight Rules (VFR). Winter fog in Delhi NCR can delay or defer departures until visibility meets safe operational minimums.'],
                    ['q' => 'How early should I book an NCR executive charter?', 'a' => 'Requesting 3–7 days in advance helps secure aircraft availability and ATC slots. For temporary landing grounds requiring District Magistrate approvals, plan 2–4 weeks ahead.'],
                ],
            ],
            'wedding-helicopter-booking-flower-shower' => [
                'nav_label' => 'Wedding Helicopter & Flower Shower',
                'badge' => 'Events & Celebrations · Pan-India Coordination',
                'title' => 'Wedding Helicopter Booking & Flower Shower | JSR Aviation',
                'meta_description' => 'Plan a wedding helicopter entry, bidaai flight or aerial flower shower across India. Understand indicative cost factors, mandatory DM/police permissions and booking steps.',
                'meta_keywords' => 'wedding helicopter booking India, flower shower helicopter, dulha helicopter entry, bidaai helicopter rental, shadi helicopter cost factors',
                'h1' => 'Wedding Helicopter Booking & Flower Shower',
                'short_summary' => 'Royal couple arrival, bidaai transfers and aerial flower petal drops with upfront permission disclosures.',
                'intro' => 'Make your celebration memorable with a coordinated bride or groom helicopter arrival, bidaai transfer, or aerial flower petal shower. JSR Aviation coordinates wedding charters through DGCA-approved NSOP operators across North, West, and Central India, with clear disclosures on route-based pricing and local site permissions.',
                'package_type' => 'wedding_entry',
                'quote_service' => 'Flower dropping',
                'quote_stops' => [
                    ['name' => 'New Delhi'],
                    ['name' => 'Jaipur'],
                ],
                'routes' => [
                    ['route' => 'Nearest Base Helipad → Wedding Venue → Base', 'time' => 'Typically 1.5–3.0 billable flying hours', 'use' => 'Single-venue flower shower or royal entry'],
                    ['route' => 'Bride/Groom Home Town → Destination Palace', 'time' => 'Calculated by straight-line air distance', 'use' => 'Couple arrival and VIP family transfer'],
                    ['route' => 'Post-Wedding Bidaai Transfer', 'time' => 'Subject to daylight VFR timing', 'use' => 'Venue to nearest airport or home city'],
                ],
                'cost_factors' => [
                    'Total flying hours covering base-to-venue ferry, event/flower-drop circuit, and return ferry to base.',
                    'Aircraft type and minimum block-hour policy applied by the operating NSOP carrier.',
                    'Ferry positioning distance from the nearest available helicopter base (such as Delhi, Noida, Lucknow, Chandigarh, Jaipur, Mumbai, or Ahmedabad).',
                    'Flower drop operational setup, approved petal sourcing/weight limits, and any standby or crew waiting charges.',
                    'Applicable taxes (GST) and airport/helipad landing or ground handling charges.',
                    'Strictly excluded unless itemized: DM/SDM clearance, Police NOC, Fire Brigade standby, temporary helipad marking/fencing, and ground preparation fees.',
                ],
                'capacity_note' => 'Wedding entries usually use light helicopters seating 4–5 passengers (fewer when operating aerial flower drops or at high ambient temperatures). For daylight safety, landings and flower showers must conclude well before sunset.',
                'permissions' => 'MANDATORY EVENT DISCLOSURE: Location permission expenses — including District Magistrate/SDM clearance, local police NOC, Fire Brigade clearance, ambulance standby, helipad fencing, and soil compaction or dust-suppression preparation — are strictly excluded from the flight quotation unless explicitly agreed in writing. Permissions must be approved prior to aircraft dispatch.',
                'booking_steps' => [
                    ['title' => 'Share Venue Coordinates & Date', 'detail' => 'Send the exact Google Maps pin/resort name, event time window, and whether you need landing entry, flower shower, or both.'],
                    ['title' => 'Site Feasibility & Operator Review', 'detail' => 'Our desk coordinates with NSOP operators to check nearest base availability, obstacle/wire clearance, and estimated ferry + event hours.'],
                    ['title' => 'Approve Quote & Start Permissions', 'detail' => 'Review the formal quotation with transparent line items and cancellation slabs, then arrange local DM/police/fire permissions well ahead of the event.'],
                    ['title' => 'Confirm Payment & Event Briefing', 'detail' => 'After advance payment and verified permissions, the operator shares final pilot contact, crowd-safety guidance, and timing instructions.'],
                ],
                'faqs' => [
                    ['q' => 'Are wedding ground permissions included in the helicopter quote?', 'a' => 'No. Statutory local permissions (DM/SDM, police, fire brigade), site fencing, and ground preparation charges are excluded from flight quotations and must be arranged prior to dispatch.'],
                    ['q' => 'Can we schedule a helicopter entry or flower shower at night?', 'a' => 'No. Standard non-airport wedding landings and flower petal drops require daylight Visual Flight Rules (VFR) and must be completed safely before sunset.'],
                    ['q' => 'How far in advance should we book a wedding helicopter?', 'a' => 'Book at least 3–4 weeks ahead during peak wedding seasons (October–March) to allow sufficient time for aircraft allocation and district administration approvals.'],
                ],
            ],
            'char-dham-yatra-by-helicopter' => [
                'nav_label' => 'Char Dham Yatra by Helicopter',
                'badge' => 'Uttarakhand Pilgrimage · Multi-Shrine Circuit',
                'title' => 'Char Dham Yatra by Helicopter | Indicative Quote | JSR Aviation',
                'meta_description' => 'Plan your Char Dham Yatra by helicopter covering Yamunotri, Gangotri, Kedarnath and Badrinath. Check itinerary flow, cost factors, weight limits, weather rules and FAQs.',
                'meta_keywords' => 'Char Dham Yatra by helicopter, Chardham helicopter charter India, Yamunotri Gangotri Kedarnath Badrinath helicopter, Char Dham helicopter cost factors',
                'h1' => 'Char Dham Yatra by Helicopter',
                'short_summary' => 'Multi-shrine Himalayan pilgrimage coordination across Yamunotri, Gangotri, Kedarnath and Badrinath.',
                'intro' => 'Complete the sacred Uttarakhand circuit — Yamunotri, Gangotri, Kedarnath, and Badrinath — with coordinated helicopter charters operated by DGCA-approved NSOP carriers experienced in Himalayan flying. We help families and senior travelers plan realistic itineraries with transparent guidance on weather contingencies, weight limits, and indicative pricing.',
                'package_type' => 'chardham_yatra',
                'quote_service' => 'Religious tour',
                'quote_stops' => [
                    ['name' => 'Dehradun'],
                    ['name' => 'Kedarnath'],
                ],
                'routes' => [
                    ['route' => 'Origin: Delhi Airport or Dehradun (Sahastradhara)', 'time' => 'Seasonal corridor', 'use' => 'Starting and return base for full circuit'],
                    ['route' => 'Yamunotri Sector (Kharsali Helipad)', 'time' => 'Short mountain hop', 'use' => 'Ground/palki transfer to Yamunotri temple'],
                    ['route' => 'Gangotri Sector (Harsil / Jhalla Helipad)', 'time' => 'Scenic valley sector', 'use' => 'Surface transfer to Gangotri Dham'],
                    ['route' => 'Kedarnath Sector (Valley Shuttle)', 'time' => 'High-altitude shuttle', 'use' => 'Subject to UCADA/Shrine Board shuttle slots'],
                    ['route' => 'Badrinath Sector (Badrinath Helipad)', 'time' => 'Return leg to Dehradun/Delhi', 'use' => 'Temple darshan before circuit return'],
                ],
                'cost_factors' => [
                    'Full-circuit flying hours versus Dehradun-start itineraries and chosen helicopter type.',
                    'Peak seasonal demand (May–June and September–October) and operator availability.',
                    'Ground arrangements if opted (hotel stays, local temple transfers, meals, and shuttle coordination).',
                    'Passenger weight distribution and any additional charter seats needed for payload compliance.',
                    'Applicable government taxes (GST), helipad royalty/landing fees, and Shrine Board/UCADA charges where applicable.',
                    'Exclusions: personal temple offerings, porter/palki charges, and unscheduled stay/diversion expenses caused by mountain weather.',
                ],
                'capacity_note' => 'High-altitude Himalayan helipads enforce strict payload limits. Accurate individual passenger weights are mandatory before confirmation. Only compact soft duffle bags (typically limited to a few kilograms per traveler) are permitted inside the aircraft; excess luggage must be left at the base hotel.',
                'permissions' => 'Char Dham operations are tightly regulated by state aviation authorities (UCADA), temple/shrine boards, ATC, and operator weather minimums. Kedarnath leg flights typically require valley shuttle coordination. All flying schedules depend on mountain weather, cloud clearance, and daily slot approvals.',
                'booking_steps' => [
                    ['title' => 'Share Travel Dates & Group Weights', 'detail' => 'Tell us your preferred pilgrimage window, starting city (Delhi or Dehradun), passenger count, and approximate weights.'],
                    ['title' => 'Operator & Slot Verification', 'detail' => 'Our operations desk confirms available NSOP operators, shuttle procedures, and seasonal schedule rules.'],
                    ['title' => 'Review Full Terms & Cancellation Slabs', 'detail' => 'Check inclusions, exclusions, weather diversion clauses, and operator cancellation terms before accepting the quote.'],
                    ['title' => 'Advance Payment & Travel Briefing', 'detail' => 'Once payment is verified, complete mandatory KYC and receive reporting times, baggage rules, and base coordinator details.'],
                ],
                'faqs' => [
                    ['q' => 'What happens if mountain weather delays a Char Dham sector?', 'a' => 'Safety always takes precedence in Himalayan flying. If weather grounds operations, pilots hold until conditions improve or reschedule per operator policy. Additional accommodation or unscheduled stay expenses caused by weather delays are normally borne by passengers unless explicitly covered in your contract.'],
                    ['q' => 'Why are accurate passenger weights strictly required?', 'a' => 'Helicopter lift performance decreases at high altitudes and warmer temperatures. Operators calculate exact weight-and-balance sheets for every leg to ensure safe takeoff and landing.'],
                    ['q' => 'Is this quotation a fixed all-year price?', 'a' => 'No. Indicative estimate only. Final quotation is subject to operator confirmation, travel season, aircraft availability, route, positioning, and applicable charges.'],
                ],
            ],
            'helicopter-charter-mumbai-pune-shirdi' => [
                'nav_label' => 'Mumbai / Pune / Shirdi Charter',
                'badge' => 'Western India · Business & Pilgrimage Corridor',
                'title' => 'Helicopter Charter Mumbai, Pune & Shirdi | JSR Aviation',
                'meta_description' => 'Book private helicopter charter between Mumbai, Pune, Shirdi and Maharashtra destinations via verified DGCA NSOP operators. View indicative cost factors and quote online.',
                'meta_keywords' => 'helicopter charter Mumbai Pune, Mumbai to Shirdi helicopter, private helicopter Mumbai Juhu, helicopter booking Maharashtra',
                'h1' => 'Helicopter Charter in Mumbai, Pune & Shirdi',
                'short_summary' => 'Bypass highway traffic across western India for corporate travel, Shirdi darshan and coastal transfers.',
                'intro' => 'Connect Mumbai with Pune, Shirdi, Nashik, Lonavala, and coastal Maharashtra destinations by air. JSR Aviation coordinates private helicopter charters with independent DGCA-approved NSOP operators operating in the western sector — reducing multi-hour road journeys to short, direct flights subject to weather and ATC clearances.',
                'quote_service' => 'Point-to-point charter',
                'quote_stops' => [
                    ['name' => 'Mumbai'],
                    ['name' => 'Shirdi'],
                ],
                'routes' => [
                    ['route' => 'Mumbai ↔ Pune', 'time' => 'Approx. 35–45 mins flying time', 'use' => 'Executive meetings & same-day returns'],
                    ['route' => 'Mumbai ↔ Shirdi', 'time' => 'Approx. 50–65 mins flying time', 'use' => 'Same-day pilgrimage coordination'],
                    ['route' => 'Pune ↔ Shirdi', 'time' => 'Approx. 45–60 mins flying time', 'use' => 'Direct pilgrimage & family flights'],
                    ['route' => 'Mumbai ↔ Lonavala / Aamby / Mahabaleshwar', 'time' => 'Approx. 25–55 mins flying time', 'use' => 'Weekend retreats & approved resort pads'],
                    ['route' => 'Mumbai ↔ Nashik / Alibaug', 'time' => 'Approx. 20–45 mins flying time', 'use' => 'Vineyard estates, industrial visits & coastal access'],
                ],
                'cost_factors' => [
                    'Aircraft category and base availability (such as Juhu Aerodrome or regional bases in Maharashtra).',
                    'Total billable flying time, minimum daily flying hours, and return ferry positioning if applicable.',
                    'Airport landing, parking, FBO/terminal handling, and watch-hour extension charges.',
                    'Pilot waiting time or overnight halt charges for extended business or darshan stops.',
                    'Applicable taxes (GST) and any separately chargeable local site permissions for non-airport landings.',
                ],
                'capacity_note' => 'Capacity depends on helicopter model and route payload (typically 4–6 passengers on light helicopters). Soft luggage is recommended for cabin safety and efficient loading. Twin-engine options may be requested for coastal crossings or executive groups.',
                'permissions' => 'Flights departing Mumbai (Juhu/CSMIA) and civil airports require advance ATC slot clearance and passenger KYC. Monsoon weather across the Western Ghats can impose strict visibility limits under VFR rules. Private helipad or estate landings require operator safety clearance and local administrative/police NOCs.',
                'booking_steps' => [
                    ['title' => 'Enter Route & Timing', 'detail' => 'Plan Mumbai–Pune, Mumbai–Shirdi, or custom stops using the Instant Route Planner for an air-distance estimate.'],
                    ['title' => 'Western Sector Operator Review', 'detail' => 'Our desk checks active NSOP aircraft positioning, airport slot windows, and payload suitability.'],
                    ['title' => 'Receive Formal Quote', 'detail' => 'Review transparent line items covering flight hours, ferry positioning, handling, taxes, and cancellation policy.'],
                    ['title' => 'Confirm & Prepare KYC', 'detail' => 'Submit advance payment only after operator approval, followed by passenger photo IDs for airport/operator manifest clearance.'],
                ],
                'faqs' => [
                    ['q' => 'Do monsoon rains affect Mumbai–Pune or Mumbai–Shirdi helicopter flights?', 'a' => 'Yes. Heavy monsoon rainfall, low clouds over the Sahyadri hills, and poor visibility can cause delays or cancellations because flights remain strictly subject to weather and Pilot-in-Command safety judgment.'],
                    ['q' => 'Can I fly same-day Mumbai to Shirdi and return?', 'a' => 'Yes, subject to daylight hours, aircraft availability, slot approvals, and applicable crew waiting charges detailed in your approved quotation.'],
                    ['q' => 'What identification is needed for passengers?', 'a' => 'All passengers must provide valid government-issued photo ID (Aadhaar, Passport, PAN, or Voter ID) plus approximate weight before departure per DGCA/BCAS requirements.'],
                ],
            ],
            'helicopter-charter-jaipur-rajasthan' => [
                'nav_label' => 'Jaipur / Rajasthan Charter',
                'badge' => 'Heritage & Luxury · Royal Palace Transfers',
                'title' => 'Helicopter Charter Jaipur & Rajasthan | JSR Aviation',
                'meta_description' => 'Coordinate private helicopter charters across Jaipur, Udaipur, Jodhpur, Jaisalmer and Rajasthan heritage venues. View routes, cost factors, permissions and instant quotes.',
                'meta_keywords' => 'helicopter charter Jaipur, helicopter booking Rajasthan, Jaipur to Udaipur helicopter, Jodhpur Jaisalmer helicopter charter, wedding helicopter Jaipur',
                'h1' => 'Helicopter Charter in Jaipur & Rajasthan',
                'short_summary' => 'Direct air connectivity between Jaipur, Udaipur, Jodhpur, Jaisalmer and approved heritage properties.',
                'intro' => 'Travel swiftly across Rajasthan’s business cities, desert destinations, and heritage venues. JSR Aviation coordinates private helicopter charters through DGCA-approved NSOP operators connecting Jaipur, Udaipur, Jodhpur, Jaisalmer, Pushkar, Ranthambore, and approved palace/resort helipads.',
                'quote_service' => 'Tourism and sightseeing',
                'quote_stops' => [
                    ['name' => 'Jaipur'],
                    ['name' => 'Udaipur'],
                ],
                'routes' => [
                    ['route' => 'Delhi NCR ↔ Jaipur', 'time' => 'Approx. 55–70 mins flying time', 'use' => 'Executive travel & destination weddings'],
                    ['route' => 'Jaipur ↔ Udaipur', 'time' => 'Approx. 70–85 mins flying time', 'use' => 'City-to-city heritage & corporate flights'],
                    ['route' => 'Jaipur ↔ Jodhpur', 'time' => 'Approx. 65–80 mins flying time', 'use' => 'Business & palace event transfers'],
                    ['route' => 'Jaipur ↔ Ranthambore / Sawai Madhopur', 'time' => 'Approx. 35–45 mins flying time', 'use' => 'Approved helipads near wildlife retreats'],
                    ['route' => 'Jodhpur ↔ Jaisalmer', 'time' => 'Approx. 55–70 mins flying time', 'use' => 'Desert luxury tourism & group charters'],
                ],
                'cost_factors' => [
                    'Aircraft type, passenger seating, and ambient temperature performance (summer heat affects payload).',
                    'Total billable flying hours plus ferry positioning if the aircraft originates from Delhi NCR or another hub.',
                    'Multi-day crew accommodation, night halt, and waiting fees for wedding or tourism itineraries.',
                    'Airport landing, parking, FBO handling, and applicable taxes (GST).',
                    'Local administrative/heritage property landing permissions and ground readiness charges if landing outside civil airports.',
                ],
                'capacity_note' => 'High daytime temperatures in Rajasthan can reduce maximum helicopter payload compared to cooler months. Confirm passenger weights and soft luggage early so operators can assign the right aircraft category.',
                'permissions' => 'Flights between civil airports (Jaipur, Udaipur, Jodhpur, Jaisalmer) operate under ATC slot approvals. Landings at heritage forts, private resorts, or temporary wedding grounds require site inspection, property management consent, and district/police/fire NOCs. Statutory permission expenses are excluded unless clearly listed in the approved quotation.',
                'booking_steps' => [
                    ['title' => 'Plan Your Rajasthan Sector', 'detail' => 'Use the Instant Route Planner to select origin, destination, multi-stop legs, and travel dates.'],
                    ['title' => 'Operator & Helipad Check', 'detail' => 'We verify NSOP aircraft positioning from Jaipur or nearby hubs and review site suitability for palace/resort pads.'],
                    ['title' => 'Approve Itemized Quote', 'detail' => 'Receive confirmed flying charges, ferry positioning, taxes, and cancellation slabs before making any payment.'],
                    ['title' => 'Confirm & Coordinate Ground Access', 'detail' => 'Advance payment locks the aircraft pending final operational clearances, weather check, and passenger manifest submission.'],
                ],
                'faqs' => [
                    ['q' => 'Can helicopters land directly at palace hotels or wedding resorts in Rajasthan?', 'a' => 'Only properties with approved helipads or temporary grounds cleared by the operator, local district administration, police, and fire authorities can accommodate landings.'],
                    ['q' => 'Why might an aircraft from Delhi NCR add ferry charges?', 'a' => 'If no suitable helicopter is stationed locally in Jaipur or Udaipur on your requested date, operators position an aircraft from the nearest available base and include those ferry hours transparently in the final quote.'],
                    ['q' => 'When is the best time to request quotes for Rajasthan wedding season?', 'a' => 'Peak wedding and winter travel demand (October–March) fills aircraft schedules quickly. Reaching out 3–4 weeks in advance is recommended.'],
                ],
            ],
            'helicopter-charter-dehradun-kedarnath' => [
                'nav_label' => 'Dehradun / Kedarnath Charter',
                'badge' => 'Uttarakhand Corridor · Same-Day & Multi-Day',
                'title' => 'Helicopter Charter Dehradun to Kedarnath | JSR Aviation',
                'meta_description' => 'Plan your Dehradun to Kedarnath helicopter charter with DGCA-approved NSOP operators. Check flight time guidance, payload limits, weather rules, permissions and quote steps.',
                'meta_keywords' => 'Dehradun to Kedarnath helicopter charter, Kedarnath helicopter booking, Sahastradhara to Kedarnath helicopter, Badrinath Kedarnath do dham helicopter',
                'h1' => 'Helicopter Charter: Dehradun to Kedarnath',
                'short_summary' => 'Direct charter coordination from Sahastradhara (Dehradun) to Kedarnath and Do Dham circuits.',
                'intro' => 'Dehradun’s Sahastradhara Helipad is the primary gateway for helicopter charters to Kedarnath and Do Dham (Kedarnath–Badrinath) journeys. JSR Aviation coordinates requests with DGCA-approved NSOP operators experienced in Uttarakhand valley flying, keeping pilgrims informed about indicative costs, strict weight rules, and mountain weather conditions.',
                'package_type' => 'chardham_yatra',
                'quote_service' => 'Religious tour',
                'quote_stops' => [
                    ['name' => 'Dehradun'],
                    ['name' => 'Kedarnath'],
                ],
                'routes' => [
                    ['route' => 'Dehradun (Sahastradhara) ↔ Kedarnath', 'time' => 'Approx. 35–45 mins each way (plus shuttle if routed)', 'use' => 'Same-day Darshan charter coordination'],
                    ['route' => 'Dehradun ↔ Kedarnath ↔ Badrinath ↔ Dehradun', 'time' => 'Full-day Do Dham circuit', 'use' => 'Two-shrine spiritual journey'],
                    ['route' => 'Delhi NCR ↔ Dehradun ↔ Kedarnath', 'time' => 'Multi-leg itinerary', 'use' => 'Door-to-shrine charter coordination'],
                ],
                'cost_factors' => [
                    'Aircraft category, total billable hours, and same-day vs. overnight itinerary structure.',
                    'Seasonal demand and operator availability during temple opening windows.',
                    'Helipad/valley shuttle coordination, royalty charges, and local surface transfers where opted.',
                    'Passenger weights and seat optimization under high-altitude payload limits.',
                    'Applicable taxes (GST) and excluded personal items (temple donations, porters, or weather-driven extra stays).',
                ],
                'capacity_note' => 'High-altitude flights to Kedarnath operate under strict payload and weight-distribution rules. Exact passenger weights must be declared honestly before dispatch. Only compact soft bags (minimal weight per passenger) are allowed on board.',
                'permissions' => 'Flights in the Kedarnath valley are governed by UCADA/DGCA guidelines, Shrine Board/temple timings, and strict daylight VFR weather minimums. Final routing (direct landing or transfer via Phata/Guptkashi/Sersi valley shuttle) depends on operator approvals and daily slot clearances.',
                'booking_steps' => [
                    ['title' => 'Submit Preferred Date & Weights', 'detail' => 'Share travel date, passenger count, approximate weights, and whether you want Kedarnath only or Do Dham (with Badrinath).'],
                    ['title' => 'Check Operator & Slot Status', 'detail' => 'Our operations desk confirms available NSOP aircraft, shuttle rules, and realistic timing buffers.'],
                    ['title' => 'Review Indicative Quote & Terms', 'detail' => 'Inspect all line items, weather delay clauses, and operator cancellation slabs prior to payment.'],
                    ['title' => 'Payment & KYC Clearance', 'detail' => 'Once confirmed, submit valid government photo IDs and follow reporting instructions at Sahastradhara or your origin helipad.'],
                ],
                'faqs' => [
                    ['q' => 'Can weather cancel or postpone a Dehradun–Kedarnath flight?', 'a' => 'Yes. Rapidly changing cloud cover, wind, and rain are common in the Kedarnath valley. All flights remain subject to weather clearance and Pilot-in-Command safety decisions.'],
                    ['q' => 'Is priority darshan or temple transfer guaranteed?', 'a' => 'Priority darshan passes and ground coordination depend on current Shrine Board rules, slot availability, and what is expressly included in your approved operator quotation.'],
                    ['q' => 'Are online estimates final booking prices?', 'a' => 'No. Indicative estimate only. Final quotation is subject to operator confirmation, aircraft availability, route, positioning, seasonal slots, and applicable charges.'],
                ],
            ],
        ];
    }
}
