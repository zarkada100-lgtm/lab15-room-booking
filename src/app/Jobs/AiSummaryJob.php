<?php
// app/Jobs/AiSummaryJob.php - фоновая задача «составить резюме проекта с помощью AI».
//
// Почему в фоне: запрос к модели занимает секунды, а резюме проекта ещё и собирает данные всех его задач. Пользователь не должен ждать:
// обработчик запроса (AiApiController::createProjectSummary) создаёт запись в ai_jobs и отвечает кодом 202, а воркер выполняет эту задачу.
// Данные задачи (payload): job_id - номер записи в таблице ai_jobs.

declare(strict_types=1);

namespace App\Jobs;

use App\Ai\AiException;
use App\Ai\AiFeatures;
use App\Ai\AiService;
use App\Models\AiJobRepository;
use App\Models\RoomRepository;
use App\Models\BookingRepository;

final class AiSummaryJob
{
    public function handle(array $payload, string $jobId, int $attempt): void
    {
        $id = (int) $payload['job_id'];
        $jobs = new AiJobRepository();
        $job = $jobs->find($id);
        if ($job === null || in_array($job['status'], ['done', 'failed'], true)) {
            return;                                                      // запись удалили (например, вместе с участником): делать нечего
        }

        $jobs->markProcessing($id);                                      // статус processing: клиент видит, что работа началась
        try {
            $project = (new RoomRepository())->find((int) $job['entity_id']);
            if ($project === null) {
                throw new \RuntimeException('Помещение не найдено');
            }
            $tasks = (new BookingRepository())->byRoom((int) $project['id']);
            $answer = AiService::ask('room_summary', AiFeatures::roomSummaryPrompt($project, $tasks), [
                'user_id' => $job['user_id'], 'entity_type' => 'room', 'entity_id' => (int) $project['id'],
            ]);
            $jobs->markDone($id, $answer['text']);                       // статус done: ответ модели лежит в result
        } catch (AiException $e) {
            // AiService уже сделал все повторы. Повторять задачу в очереди ещё раз не нужно: сообщаем причину и заканчиваем.
            $jobs->markFailed($id, 'Не удалось получить резюме от сервиса');
        } catch (\Throwable $e) {
            $jobs->markFailed($id, 'Ошибка обработки заявки');
            throw $e;                                                    // непредвиденная ошибка: пусть воркер решит, повторять ли
        }
    }
}
