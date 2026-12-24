<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Cache;

final class CachedRoomRepository extends RoomRepository
{
    public function all(): array
    {
        $version = Cache::version('rooms:v');
        return Cache::remember("rooms:all:$version", 300, fn()=>parent::all());
    }
}
