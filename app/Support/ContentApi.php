<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class ContentApi
{
    private const FRESH_SECONDS = 300;

    private const VERSION_KEY = 'citylife-api:version';

    private const DOWN_KEY = 'citylife-api:down';

    /** How long to stop asking a website that did not answer, so every screen does not wait for it again. */
    private const DOWN_SECONDS = 30;

    private const CONNECT_TIMEOUT_SECONDS = 2;

    private const PENDING_KEY = 'citylife-api:pending';

    /** A saved copy older than this is not shown without asking the website first. */
    private const STALE_SECONDS = 86400;

    public static function isConfigured(): bool
    {
        return filled(config('services.citylife.url'));
    }

    /**
     * Fetch a v1 endpoint without making the screen wait when it can be helped. A recent copy is returned as it is. An older one
     * is returned straight away too, and noted so that {@see revalidate()} can replace it once the screen is showing. The website
     * is waited for only when there is nothing usable: the first visit, after a pull-to-refresh or a change made here, or a day on.
     *
     * @return array<int|string, mixed>|null
     */
    public static function get(string $path, int $freshSeconds = self::FRESH_SECONDS): ?array
    {
        if (! self::isConfigured()) {
            return null;
        }

        if (is_array($fresh = Cache::get(self::freshKey($path)))) {
            return $fresh;
        }

        $key = 'citylife-api:'.$path;
        $last = Cache::get($key.':last');
        $saved = Cache::get($key.':saved');

        if (is_array($last) && ($saved['version'] ?? null) === self::version() && now()->timestamp - $saved['at'] < self::STALE_SECONDS) {
            self::markPending($path, $freshSeconds);

            return $last;
        }

        return self::fetch($path, $freshSeconds) ?? (is_array($last) ? $last : null);
    }

    public static function hasPending(): bool
    {
        return Cache::get(self::PENDING_KEY, []) !== [];
    }

    /**
     * Replace the older copies that were shown while the person was not kept waiting.
     */
    public static function revalidate(): void
    {
        foreach (Cache::pull(self::PENDING_KEY, []) as $path => $freshSeconds) {
            self::fetch($path, $freshSeconds);
        }
    }

    /**
     * Ask the website now and keep what it answers. Null when it could not be asked or gave nothing usable.
     *
     * @return array<int|string, mixed>|null
     */
    private static function fetch(string $path, int $freshSeconds): ?array
    {
        if (self::isDown()) {
            return null;
        }

        try {
            $response = Http::connectTimeout(self::CONNECT_TIMEOUT_SECONDS)
                ->timeout(5)
                ->acceptJson()
                ->get(rtrim(config('services.citylife.url'), '/').'/api/v1/'.ltrim($path, '/'));

            if ($response->successful() && is_array($data = $response->json('data'))) {
                $key = 'citylife-api:'.$path;

                Cache::put(self::freshKey($path), $data, $freshSeconds);
                Cache::forever($key.':last', $data);
                Cache::forever($key.':saved', ['version' => self::version(), 'at' => now()->timestamp]);

                return $data;
            }

            if ($response->serverError()) {
                self::markDown();
            }
        } catch (Throwable) {
            self::markDown();
        }

        return null;
    }

    private static function markPending(string $path, int $freshSeconds): void
    {
        Cache::forever(self::PENDING_KEY, [...Cache::get(self::PENDING_KEY, []), $path => $freshSeconds]);
    }

    /**
     * Something changed here, so the next read must ask the website. The last copy stays for when it cannot be reached.
     */
    public static function forget(string $path): void
    {
        Cache::forget(self::freshKey($path));
        Cache::forget('citylife-api:'.$path.':saved');
    }

    /**
     * Make every cached page of content count as stale so the next read asks the website again. The last good copies stay for offline use.
     */
    public static function refresh(): void
    {
        Cache::forever(self::VERSION_KEY, self::version() + 1);
        Cache::forget(self::DOWN_KEY);
    }

    public static function isDown(): bool
    {
        return Cache::has(self::DOWN_KEY);
    }

    private static function markDown(): void
    {
        Cache::put(self::DOWN_KEY, true, self::DOWN_SECONDS);
    }

    private static function version(): int
    {
        return (int) Cache::get(self::VERSION_KEY, 1);
    }

    private static function freshKey(string $path): string
    {
        return 'citylife-api:'.$path.':fresh:'.self::version();
    }

    /**
     * Send a write or member-only request. Never cached.
     *
     * @param  array<string, mixed>  $payload
     * @return array{ok: bool, status: int, data: mixed, message: ?string, body: mixed}
     */
    public static function send(string $method, string $path, array $payload = [], ?string $token = null): array
    {
        if (! self::isConfigured()) {
            return ['ok' => false, 'status' => 0, 'data' => null, 'message' => 'The church website is not configured.', 'body' => null];
        }

        if ($method === 'GET' && self::isDown()) {
            return ['ok' => false, 'status' => 0, 'data' => null, 'message' => 'We could not reach the church. Please check your connection and try again.', 'body' => null];
        }

        try {
            $request = Http::connectTimeout(self::CONNECT_TIMEOUT_SECONDS)->timeout(8)->acceptJson();

            if ($token) {
                $request = $request->withToken($token);
            }

            $response = $request->send($method, rtrim(config('services.citylife.url'), '/').'/api/v1/'.ltrim($path, '/'), $method === 'GET' ? ['query' => $payload] : ['json' => $payload]);
        } catch (Throwable) {
            self::markDown();

            return ['ok' => false, 'status' => 0, 'data' => null, 'message' => 'We could not reach the church. Please check your connection and try again.', 'body' => null];
        }

        $message = $response->json('message');

        if ($response->status() === 422 && is_array($errors = $response->json('errors'))) {
            $message = collect($errors)->flatten()->first() ?? $message;
        }

        return [
            'ok' => $response->successful(),
            'status' => $response->status(),
            'data' => $response->json('data'),
            'body' => $response->json(),
            'message' => $response->successful() ? null : ($message ?: 'Something went wrong. Please try again.'),
        ];
    }
}
