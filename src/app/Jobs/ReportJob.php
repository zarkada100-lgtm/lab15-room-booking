<?php
declare(strict_types=1);
namespace App\Jobs;
use App\Core\Database;
use App\Models\ReportRequestRepository;

final class ReportJob
{
    public function handle(array $payload, string $jobId, int $attempt): void
    {
        $id = (int) $payload['report_id'];
        $requests = new ReportRequestRepository();
        $report = $requests->find($id);
        if ($report === null || $report['status'] === 'done') return;
        $requests->markProcessing($id);
        $temporary = BASE_PATH . '/storage/reports/report-' . $id . '.tmp';
        $name = 'report-' . $id . '.csv';
        try {
            Jobs::pause(config('queue')['report_seconds']);
            $rows = Database::connection()->query("SELECT r.id AS room_id, r.name, count(b.id) AS total,
                count(b.id) FILTER (WHERE b.status = 'confirmed') AS confirmed
                FROM rooms r LEFT JOIN bookings b ON r.id=b.room_id GROUP BY r.id,r.name ORDER BY r.id")->fetchAll();
            $file = fopen($temporary, 'w');
            if ($file === false) throw new \RuntimeException('Не удалось создать файл');
            try {
                fwrite($file, "\xEF\xBB\xBF");
                fputcsv($file, ['room_id','room_name','total','confirmed'], ';', '"', '');
                foreach ($rows as $row) {
                    foreach ($row as &$value) {
                        if (is_string($value) && preg_match('/^[=+@-]/', $value)) $value = "'" . $value;
                    }
                    unset($value);
                    if (fputcsv($file, $row, ';', '"', '') === false) throw new \RuntimeException('Ошибка записи CSV');
                }
            } finally { fclose($file); }
            if (!rename($temporary, BASE_PATH . '/storage/reports/' . $name)) throw new \RuntimeException('Не удалось сохранить CSV');
            $requests->markDone($id, $name, count($rows));
        } catch (\Throwable $error) {
            $sync = config('queue')['mode'] === 'sync'
                || (config('debug') && ($_SERVER['HTTP_X_QUEUE_MODE'] ?? '') === 'sync');
            if ($sync || $attempt >= config('queue')['max_attempts']) {
                $requests->markFailed($id, 'Не удалось построить отчёт');
            }
            if (is_file($temporary)) unlink($temporary);
            throw $error;
        }
    }
}
