<?php

namespace App\Clients;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class ShippingClient
{
    protected $apiKey;
    protected $baseUrl;

    public function __construct()
    {
        $this->apiKey = env('RAJAONGKIR_API_KEY');
        $this->baseUrl = env('RAJAONGKIR_BASE_URL', 'https://rajaongkir.komerce.id/api/v1');
    }

    public function calculateShippingCost($originId, $destinationId, $weight, $courier)
    {
        $endpoint = "{$this->baseUrl}/calculate/district/domestic-cost";

        try {
            $response = Http::asForm()->withHeaders([
                'key' => $this->apiKey
            ])->post($endpoint, [
                'origin'      => $originId,      // Dinamis dari Postman
                'destination' => $destinationId, // Dinamis dari Postman
                'weight'      => $weight,        // Hasil kalkulasi berat total
                'courier'     => $courier,
                'price'       => 'lowest'
            ]);

            if ($response->successful()) {
                $data = $response->json();
                return $data['data'][0]['cost'] ?? 50000;
            }

            return $this->fallbackCost();
        } catch (\Exception $e) {
            return $this->fallbackCost();
        }
    }

    private function fallbackCost()
    {
        Log::warning("Menggunakan Fallback Ongkir (Rp 50.000) karena layanan Komerce gagal.");
        return 50000;
    }

    public function getProvinces()
    {
        return $this->fetchLocation('/destination/province');
    }

    public function getCities($provinceId)
    {
        return $this->fetchLocation('/destination/city', ['province' => $provinceId]);
    }

    public function getDistricts($cityId)
    {
        return $this->fetchLocation('/destination/district', ['city' => $cityId]);
    }

    private function fetchLocation($endpoint, $params = [])
    {
        try {
            $response = Http::withHeaders(['key' => $this->apiKey])
                ->get($this->baseUrl . $endpoint, $params);

            if ($response->successful()) {
                return $response->json()['data'] ?? [];
            }

            Log::error("Komerce API Location Error: " . $response->body());
            return [];
        } catch (\Exception $e) {
            Log::error("Komerce API Location Exception: " . $e->getMessage());
            return [];
        }
    }
}
