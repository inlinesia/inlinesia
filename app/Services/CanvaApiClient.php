<?php

namespace App\Services;

use App\Models\CanvaConnection;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class CanvaApiClient
{
    public function authorizationUrl(string $state, string $verifier, string $redirectUri): string
    {
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');

        return config('services.canva.authorize_url').'?'.http_build_query([
            'response_type' => 'code',
            'client_id' => config('services.canva.client_id'),
            'redirect_uri' => $redirectUri,
            'scope' => implode(' ', config('services.canva.scopes')),
            'state' => $state,
            'code_challenge' => $challenge,
            'code_challenge_method' => 'S256',
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * @return array{access_token: string, refresh_token: string, expires_in: int}
     */
    public function exchangeAuthorizationCode(string $code, string $verifier, string $redirectUri): array
    {
        $response = Http::asForm()
            ->withBasicAuth((string) config('services.canva.client_id'), (string) config('services.canva.client_secret'))
            ->connectTimeout(5)
            ->timeout(20)
            ->post(config('services.canva.token_url'), [
                'grant_type' => 'authorization_code',
                'code' => $code,
                'code_verifier' => $verifier,
                'redirect_uri' => $redirectUri,
            ]);

        return $this->tokenData($response);
    }

    /**
     * @return list<array{id: string, title: string, thumbnail_url: ?string}>
     */
    public function brandTemplates(CanvaConnection $connection): array
    {
        $templates = [];
        $continuation = null;

        for ($page = 0; $page < 100; $page++) {
            $query = ['dataset' => 'non_empty', 'limit' => 100];

            if ($continuation !== null) {
                $query['continuation'] = $continuation;
            }

            $response = $this->getJson($connection, '/brand-templates', $query);
            $items = $response['items'] ?? null;

            if (! is_array($items)) {
                throw new CanvaApiException('Canva returned an invalid brand template list.', 502);
            }

            foreach ($items as $item) {
                if (! is_array($item) || ! isset($item['id'], $item['title'])) {
                    continue;
                }

                $thumbnailUrl = $item['thumbnail']['url'] ?? null;

                $templates[] = [
                    'id' => (string) $item['id'],
                    'title' => (string) $item['title'],
                    'thumbnail_url' => is_string($thumbnailUrl) && str_starts_with($thumbnailUrl, 'https://')
                        ? $thumbnailUrl
                        : null,
                ];
            }

            $continuation = isset($response['continuation']) && is_string($response['continuation'])
                ? $response['continuation']
                : null;

            if ($continuation === null) {
                return $templates;
            }
        }

        throw new CanvaApiException('Canva returned too many brand template pages.', 502);
    }

    /**
     * @return array<string, mixed>
     */
    public function brandTemplateDataset(CanvaConnection $connection, string $templateId): array
    {
        $response = $this->getJson($connection, '/brand-templates/'.$templateId.'/dataset');
        $dataset = $response['dataset'] ?? null;

        return is_array($dataset) ? $dataset : [];
    }

    /**
     * @param  array<string, scalar>  $query
     * @return array<string, mixed>
     */
    private function getJson(CanvaConnection $connection, string $path, array $query = []): array
    {
        $response = Http::withToken($this->accessToken($connection))
            ->acceptJson()
            ->connectTimeout(5)
            ->timeout(20)
            ->get(rtrim((string) config('services.canva.api_base_url'), '/').$path, $query);

        if (! $response->successful()) {
            throw new CanvaApiException('Canva API request failed.', $response->status());
        }

        $data = $response->json();

        if (! is_array($data)) {
            throw new CanvaApiException('Canva returned an invalid response.', 502);
        }

        return $data;
    }

    private function accessToken(CanvaConnection $connection): string
    {
        if ($connection->token_expires_at->isAfter(now()->addMinute())) {
            return $connection->access_token;
        }

        $response = Http::asForm()
            ->withBasicAuth((string) config('services.canva.client_id'), (string) config('services.canva.client_secret'))
            ->connectTimeout(5)
            ->timeout(20)
            ->post(config('services.canva.token_url'), [
                'grant_type' => 'refresh_token',
                'refresh_token' => $connection->refresh_token,
            ]);

        $tokens = $this->tokenData($response);

        $connection->forceFill([
            'access_token' => $tokens['access_token'],
            'refresh_token' => $tokens['refresh_token'],
            'token_expires_at' => now()->addSeconds($tokens['expires_in']),
        ])->save();

        return $tokens['access_token'];
    }

    /**
     * @return array{access_token: string, refresh_token: string, expires_in: int}
     */
    private function tokenData(Response $response): array
    {
        if (! $response->successful()) {
            throw new CanvaApiException('Canva token exchange failed.', $response->status());
        }

        $data = $response->json();

        if (! is_array($data)
            || ! is_string($data['access_token'] ?? null)
            || ! is_string($data['refresh_token'] ?? null)
            || ! is_numeric($data['expires_in'] ?? null)
        ) {
            throw new CanvaApiException('Canva returned an invalid token response.', 502);
        }

        return [
            'access_token' => $data['access_token'],
            'refresh_token' => $data['refresh_token'],
            'expires_in' => (int) $data['expires_in'],
        ];
    }
}
