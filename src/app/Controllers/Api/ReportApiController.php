<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Cache;
use App\Core\Database;

final class ReportApiController
{
    public function rooms(): void
    {
        require_role('admin');
        $version = Cache::version('report:v');
        $report = Cache::remember("report:rooms:$version", 60, fn()=>Database::connection()->query(
            "SELECT r.id AS room_id, r.name, count(b.id) AS total,
                    count(b.id) FILTER (WHERE b.status='confirmed') AS confirmed
             FROM rooms r LEFT JOIN bookings b ON b.room_id=r.id
             GROUP BY r.id,r.name ORDER BY r.id"
        )->fetchAll());
        json_response($report);
    }
}
