<?php
declare(strict_types=1);
namespace App\Jobs;
use App\Core\Database;

final class NotificationJob
{
    public function handle(array $payload, string $jobId, int $attempt): void
    {
        Jobs::pause(config('queue')['notify_seconds']);
        $pdo = Database::connection();
        $statement = $pdo->prepare(
            "INSERT INTO notifications (job_id, user_id, message)
             SELECT :job, id, :message FROM users WHERE role = 'admin' AND id <> :actor
             ON CONFLICT (job_id, user_id) DO NOTHING"
        );
        $statement->execute([
            'job' => $jobId, 'actor' => $payload['actor_id'],
            'message' => 'Заявка №' . $payload['booking_id'] . ' «' . $payload['title'] .
                '»: ' . $payload['old_status'] . ' -> ' . $payload['new_status'],
        ]);
    }
}