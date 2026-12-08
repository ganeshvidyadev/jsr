<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AircraftStatus;
use App\Enums\OperatorStatus;
use App\Http\Controllers\Controller;
use App\Models\Aircraft;
use App\Models\HelicopterPackage;
use App\Models\Operator;
use App\Services\MarginService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class HelicopterPackageController extends Controller
{
    public function __construct(
        protected MarginService $marginService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $query = HelicopterPackage::query()
            ->with(['operator', 'aircraft.type'])
            ->latest();

        if ($user->isVendor() && $user->effectiveOperatorId()) {
            $query->where('operator_id', $user->effectiveOperatorId());
        }

        $packages = $query->paginate(15)->withQueryString();

        return view('admin.packages.index', [
            'packages' => $packages,
            'isSuperAdmin' => $user->isSuperAdmin(),
            'marginService' => $this->marginService,
        ]);
    }

    public function create(): View
    {
        return view('admin.packages.create', $this->formOptions());
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatePackage($request);

        $user = $request->user();
        if ($user->isVendor() && $user->effectiveOperatorId()) {
            $data['operator_id'] = $user->effectiveOperatorId();
        }

        $data['slug'] = Str::slug($data['name']).'-'.Str::random(4);

        // Pre-fill default standard itinerary legs based on type if not custom
        if ($data['package_type'] === 'chardham_yatra') {
            $data['itinerary_legs'] = [
                ['leg' => 1, 'name' => 'Starting Origin', 'location' => 'Delhi Airport / Dehradun', 'type' => 'origin'],
                ['leg' => 2, 'name' => 'Yamunotri Drop-Off', 'location' => 'Kharsali Helipad', 'type' => 'shrine'],
                ['leg' => 3, 'name' => 'Gangotri Drop-Off', 'location' => 'Harsil / Jhalla Helipad', 'type' => 'shrine'],
                ['leg' => 4, 'name' => 'Kedarnath Drop-Off', 'location' => 'Kedarnath Helipad (via Valley Shuttles)', 'type' => 'shrine'],
                ['leg' => 5, 'name' => 'Badrinath Drop-Off', 'location' => 'Badrinath Helipad', 'type' => 'shrine'],
                ['leg' => 6, 'name' => 'Return Journey', 'location' => 'Return New Delhi / Origin Helipad', 'type' => 'destination'],
            ];
            $data['available_helipads'] = ['Delhi Airport', 'Dehradun Sahastradhara', 'Haridwar'];
        } elseif ($data['package_type'] === 'wedding_entry') {
            $data['itinerary_legs'] = [
                ['leg' => 1, 'name' => 'Nearest Base Helipad', 'location' => 'Base Helipad (New Delhi, Noida, Lucknow, Mumbai, Chandigarh)', 'type' => 'base'],
                ['leg' => 2, 'name' => 'Actual Wedding Venue', 'location' => 'Marriage Venue (Custom Ground / Helipad)', 'type' => 'event'],
                ['leg' => 3, 'name' => 'Return to Base', 'location' => 'Return to Base Helipad', 'type' => 'base'],
            ];
            $data['available_helipads'] = ['New Delhi', 'Lucknow', 'Noida', 'Mumbai', 'Chandigarh'];
            $data['location_permission_note'] = 'Location permission expenses (DM/SDM clearance, Fire NOC, Police NOC, and temporary helipad construction) are excluded from the total price.';
        }

        $package = HelicopterPackage::create($data);

        return redirect()->route('admin.packages.index')
            ->with('status', 'Helicopter package "'.$package->name.'" created successfully.');
    }

    public function edit(HelicopterPackage $package): View
    {
        return view('admin.packages.edit', [
            'package' => $package,
            ...$this->formOptions(),
        ]);
    }

    /**
     * @return array{operators: Collection<int, Operator>, aircraft: Collection<int, Aircraft>}
     */
    private function formOptions(): array
    {
        $operators = Operator::query()
            ->whereNotIn('status', [OperatorStatus::Inactive->value, OperatorStatus::Suspended->value])
            ->orderBy('company_name')
            ->get();

        $aircraft = Aircraft::query()
            ->where('status', AircraftStatus::Active->value)
            ->with(['type', 'operator'])
            ->get();

        return [
            'operators' => $operators,
            'aircraft' => $aircraft,
        ];
    }

    public function update(Request $request, HelicopterPackage $package): RedirectResponse
    {
        $data = $this->validatePackage($request, $package);

        $package->update($data);

        return redirect()->route('admin.packages.index')
            ->with('status', 'Package updated successfully.');
    }

    /**
     * Validate package fields and handle uploaded or linked thumbnail images.
     *
     * @return array<string, mixed>
     */
    private function validatePackage(Request $request, ?HelicopterPackage $existing = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'package_type' => ['required', 'string', 'in:chardham_yatra,wedding_entry,travel,election_campaign,bespoke'],
            'description' => ['required', 'string'],
            'hourly_price' => ['required', 'numeric', 'min:0'],
            'total_flight_hours' => ['required', 'numeric', 'min:0'],
            'pricing_model' => ['required', 'string', 'in:fixed,variable_flight_hours,per_hour'],
            'location_permission_note' => ['nullable', 'string'],
            'inclusions' => ['nullable', 'string'],
            'exclusions' => ['nullable', 'string'],
            'operator_id' => ['nullable', 'exists:operators,id'],
            'aircraft_id' => ['nullable', 'exists:aircraft,id'],
            'thumbnail_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'featured_image' => ['nullable', 'string', 'max:500'],
            'remove_thumbnail' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'thumbnail_image.uploaded' => 'The thumbnail could not be uploaded. Please use an image smaller than '
                .min(5, (int) ini_get('upload_max_filesize') ?: 5).' MB.',
        ]);

        if ($request->hasFile('thumbnail_image')) {
            $this->deleteLocalThumbnail($existing?->featured_image);
            $path = $request->file('thumbnail_image')->store('package-thumbnails', 'public');
            $data['featured_image'] = '/storage/'.$path;
        } elseif ($request->boolean('remove_thumbnail')) {
            $this->deleteLocalThumbnail($existing?->featured_image);
            $data['featured_image'] = null;
        } else {
            $url = trim((string) ($data['featured_image'] ?? ''));
            $data['featured_image'] = $url !== '' ? $url : null;
        }

        unset($data['thumbnail_image'], $data['remove_thumbnail']);

        $hourly = (float) $data['hourly_price'];
        $hours = (float) $data['total_flight_hours'];
        $data['total_price'] = round($hourly * $hours, 2);
        $data['is_active'] = $request->boolean('is_active', false);

        return $data;
    }

    private function deleteLocalThumbnail(?string $url): void
    {
        if (! $url || ! str_starts_with($url, '/storage/package-thumbnails/')) {
            return;
        }

        $relativePath = substr($url, strlen('/storage/'));
        Storage::disk('public')->delete($relativePath);
    }

    public function destroy(HelicopterPackage $package): RedirectResponse
    {
        $package->delete();

        return redirect()->route('admin.packages.index')
            ->with('status', 'Package deleted successfully.');
    }
}
