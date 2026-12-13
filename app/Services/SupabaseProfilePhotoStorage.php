<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class SupabaseProfilePhotoStorage
{
    public function store(UploadedFile $photo): string
    {
        $path = 'profile-photos/'.$photo->hashName();
        $mimeType = $photo->getMimeType() ?: 'application/octet-stream';

        $this->request()
            ->withBody($photo->getContent(), $mimeType)
            ->post($this->objectUrl($path))
            ->throw();

        return $path;
    }

    public function delete(string $path): void
    {
        $this->request()
            ->delete($this->bucketUrl(), ['prefixes' => [$path]])
            ->throw();
    }

    public function url(string $path): string
    {
        return $this->objectUrl($path, true);
    }

    private function request(): PendingRequest
    {
        $key = config('filesystems.supabase.service_role_key');

        if (! $key) {
            throw new RuntimeException('Supabase profile photo storage is missing its server-side key.');
        }

        return Http::withToken($key)->withHeaders(['apikey' => $key]);
    }

    private function objectUrl(string $path, bool $public = false): string
    {
        $baseUrl = $this->baseUrl();
        $bucket = rawurlencode($this->bucket());
        $encodedPath = implode('/', array_map('rawurlencode', explode('/', $path)));
        $access = $public ? 'public/' : '';

        return "{$baseUrl}/storage/v1/object/{$access}{$bucket}/{$encodedPath}";
    }

    private function bucketUrl(): string
    {
        return $this->baseUrl().'/storage/v1/object/'.rawurlencode($this->bucket());
    }

    private function baseUrl(): string
    {
        $url = config('filesystems.supabase.url');

        if (! $url) {
            throw new RuntimeException('Supabase profile photo storage is missing its project URL.');
        }

        return rtrim($url, '/');
    }

    private function bucket(): string
    {
        $bucket = config('filesystems.supabase.bucket');

        if (! $bucket) {
            throw new RuntimeException('Supabase profile photo storage is missing its bucket name.');
        }

        return $bucket;
    }
}
