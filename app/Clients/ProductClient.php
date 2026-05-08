<?php

namespace App\Clients;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class ProductClient
{
    private $baseUrl = 'https://fakestoreapi.com/products';

    public function getProduct($id)
    {
        // Cache data selama 1 jam untuk mengurangi beban Public API
        Log::info("External API Call: Fetching data from {$this->baseUrl}/{$id}");

        return Cache::remember("product_{$id}", 3600, function () use ($id) {
            try {
                $response = Http::timeout(5)->get("{$this->baseUrl}/{$id}");

                if ($response->successful()) {
                    return $response->json();
                }

                Log::error("Product API Error - Status: " . $response->status());
                return null;
            } catch (\Exception $e) {
                // Handle API Failure
                Log::error("Product API Exception: " . $e->getMessage());
                return null; // Fallback jika API down
            }
        });
    }
}
