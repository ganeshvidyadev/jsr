<?php

namespace App\Services;

use App\Models\Location;

class LocationService
{
    /** @param array<string, mixed> $data */
    public function create(array $data): Location
    {
        return Location::query()->create($data);
    }

    /** @param array<string, mixed> $data */
    public function update(Location $location, array $data): Location
    {
        $location->update($data);

        return $location->refresh();
    }

    public function archive(Location $location): void
    {
        $location->delete();
    }
}
