<?php
declare(strict_types=1);
namespace App\Controllers\Api;
use App\Core\Queue;

final class QueueApiController
{
    public function stats(): void
    {
        require_role('admin');
        $stats = Queue::stats();
        $raw = Queue::redis()->lIndex('queue:default', -1);
        $oldest = $raw === false ? null : json_decode($raw, true);
        $stats['oldest_waiting_seconds'] = $oldest === null ? 0 : max(0, time() - strtotime($oldest['created_at']));
        json_response($stats);
    }
}
