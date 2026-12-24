<?php
declare(strict_types=1);

namespace App\Models;

class RoomRepository extends PgRepository
{
    protected string $table = 'rooms';
    protected string $columns = 'id, name, description, capacity, floor';

    public function available(string $start, string $end): array
    {
        $stmt = $this->pdo()->prepare("SELECT $this->columns FROM rooms r
            WHERE NOT EXISTS (SELECT 1 FROM bookings b
                WHERE b.room_id=r.id AND b.status <> 'cancelled'
                  AND b.starts_at < :ends AND b.ends_at > :starts)
            ORDER BY id");
        $stmt->execute(['starts'=>$start, 'ends'=>$end]);
        return $stmt->fetchAll();
    }
}
