<?php
declare(strict_types=1);

namespace App\Models;

class BookingRepository extends PgRepository
{
    protected string $table = 'bookings';
    protected string $columns = "id, room_id, user_id, title, status,
        to_char(starts_at, 'YYYY-MM-DD\"T\"HH24:MI') AS starts_at,
        to_char(ends_at, 'YYYY-MM-DD\"T\"HH24:MI') AS ends_at";

    public function byRoom(int $roomId): array
    {
        return $this->search(['room_id'=>$roomId], 'id');
    }

    public function search(array $filters, string $sort, ?int $limit = null): array
    {
        $where = [];
        $params = [];
        foreach (['status', 'room_id'] as $name) {
            if (isset($filters[$name])) {
                $where[] = "$name = :$name";
                $params[$name] = $filters[$name];
            }
        }
        if (!empty($filters['q'])) {
            $where[] = 'title COLLATE "und-x-icu" ILIKE :q';
            $params['q'] = '%' . strtr($filters['q'], ['\\'=>'\\\\', '%'=>'\\%', '_'=>'\\_']) . '%';
        }
        $order = ['id'=>'id', '-id'=>'id DESC', 'starts_at'=>'starts_at, id'][$sort];
        $sql = "SELECT $this->columns FROM bookings";
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= " ORDER BY $order";
        if ($limit !== null) {
            $sql .= ' LIMIT :limit';
            $params['limit'] = $limit;
        }
        $stmt = $this->pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function isFree(int $roomId, string $start, string $end, ?int $ignoredId): bool
    {
        $stmt = $this->pdo()->prepare("SELECT 1 FROM bookings
            WHERE room_id=:room AND status <> 'cancelled' AND id <> :ignored
              AND starts_at < :ends AND ends_at > :starts LIMIT 1");
        $stmt->execute(['room'=>$roomId, 'starts'=>$start, 'ends'=>$end, 'ignored'=>$ignoredId ?? 0]);
        return $stmt->fetchColumn() === false;
    }
}
