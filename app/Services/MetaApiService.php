<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MetaApiService
{
    protected string $baseUrl;

    protected string $token;

    public function __construct()
    {
        $this->baseUrl = config('services.meta_api.url', 'https://mt-client-api-v1.new-york.agiliumtrade.ai');
        $this->token = config('services.meta_api.token');
    }

    /**
     * Connect a new MT5 account to MetaApi
     */
    public function connectAccount(array $data): array
    {
        try {
            // Step 1: Create Account context in MetaApi
            $response = Http::withHeaders([
                'auth-token' => $this->token,
            ])->post("{$this->baseUrl}/users/current/accounts", [
                'name' => $data['name'],
                'type' => 'cloud',
                'login' => $data['login'],
                'password' => $data['password'],
                'server' => $data['server'],
                'platform' => $data['platform'], // mt5
                'magic' => 0,
                'quoteStreamingIntervalInSeconds' => 2.5,
            ]);

            if (! $response->successful()) {
                Log::error('MetaApi Account Creation Failed', ['error' => $response->json()]);

                return ['success' => false, 'message' => $response->json()['message'] ?? 'Failed to connect'];
            }

            $account = $response->json();
            $accountId = $account['id'];

            // Step 2: Deploy the account (start the server)
            Http::withHeaders([
                'auth-token' => $this->token,
            ])->post("{$this->baseUrl}/users/current/accounts/{$accountId}/deploy");

            return [
                'success' => true,
                'account_id' => $accountId,
                'status' => $account['state'],
            ];

        } catch (\Exception $e) {
            Log::error('MetaApiService Error', ['msg' => $e->getMessage()]);

            return ['success' => false, 'message' => 'Service error'];
        }
    }

    /**
     * Get live positions for an account
     */
    public function getPositions(string $accountId): array
    {
        $response = Http::withHeaders([
            'auth-token' => $this->token,
        ])->get("{$this->baseUrl}/users/current/accounts/{$accountId}/positions");

        return $response->successful() ? $response->json() : [];
    }

    /**
     * Get historical orders for a time range
     */
    public function getHistory(string $accountId, $startTime, $endTime): array
    {
        $response = Http::withHeaders([
            'auth-token' => $this->token,
        ])->get("{$this->baseUrl}/users/current/accounts/{$accountId}/history-orders/time-range", [
            'startTime' => $startTime,
            'endTime' => $endTime,
        ]);

        return $response->successful() ? $response->json() : [];
    }

    /**
     * Get account information (balance, equity, etc.)
     */
    public function getAccountInformation(string $accountId)
    {
        $response = Http::withHeaders([
            'auth-token' => $this->token,
        ])->get("{$this->baseUrl}/users/current/accounts/{$accountId}/account-information");

        return $response->successful() ? $response->json() : null;
    }
}
