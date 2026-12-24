<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Cache;

final class CachedBookingRepository extends BookingRepository
{
    public function find(int $id): ?array
    {
        return Cache::remember("booking:$id", 60, fn()=>parent::find($id));
    }

    public function search(array $filters, string $sort, ?int $limit = null): array
    {
        $version = Cache::version('bookings:v');
        ksort($filters);
        $key = hash('sha256', json_encode([$filters, $sort, $limit], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE));
        return Cache::remember("bookings:list:$version:$key", 30, fn()=>parent::search($filters, $sort, $limit));
    }

    public static function invalidate(int $id): void
    {
        Cache::forget("booking:$id");
        Cache::bump('bookings:v');
        Cache::bump('report:v');
    }
}
