<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

/**
 * Află coordonatele (lat/lng) dintr-o adresă folosind OpenStreetMap (Nominatim), gratuit.
 * Regulă Nominatim: max. 1 cerere/secundă și un User-Agent propriu.
 */
class GeocodingService
{
    /** @return array{lat: float, lng: float, label: string}|null */
    public function geocode(string $address): ?array
    {
        $response = Http::withHeaders([
            'User-Agent' => 'ViziteIncurajare/1.0 ('.config('app.url').')',
            'Accept-Language' => 'ro',
        ])->timeout(10)->get('https://nominatim.openstreetmap.org/search', [
            'q' => $address,
            'format' => 'json',
            'limit' => 1,
            'countrycodes' => 'ro',
        ]);

        if (! $response->ok() || empty($response->json()[0])) {
            return null;
        }

        $hit = $response->json()[0];

        return [
            'lat' => (float) $hit['lat'],
            'lng' => (float) $hit['lon'],
            'label' => $hit['display_name'] ?? $address,
        ];
    }
}
