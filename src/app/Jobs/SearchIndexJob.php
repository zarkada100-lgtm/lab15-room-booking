<?php
// app/Jobs/SearchIndexJob.php - фоновая задача «привести поисковую копию задач в соответствие с базой».
//
// Её ставят в очередь контроллеры (TODO 3.4), когда задачу создали, изменили или удалили, а проект переименовали.
// Данные задачи (payload): либо booking_id - номер задачи, либо room_id - номер проекта, у которого сменилось название.
//
// Важная идея: в задачу кладётся не «что изменилось», а только «что проверить». Воркер сам смотрит в PostgreSQL, какова задача
// сейчас: есть - кладёт её в индекс, нет - удаляет из индекса. Поэтому порядок выполнения задач не важен, повтор безопасен,
// а если задача пришла с опозданием, индекс всё равно получает самую свежую версию (идемпотентность).

declare(strict_types=1);

namespace App\Jobs;

use App\Core\Search;

final class SearchIndexJob
{
    public function handle(array $payload, string $jobId, int $attempt): void
    {
        if (!config('search')['enabled']) return;
        if (isset($payload['room_id'])) {
            $last = 0;
            while ($docs = Search::roomDocuments((int)$payload['room_id'], $last)) {
                Search::bulk($docs, Search::alias());
                $last = end($docs)['id'];
            }
            Search::request('POST', '/' . Search::alias() . '/_refresh');
            return;
        }
        $bookingId = (int) $payload['booking_id'];
        $doc = Search::bookingDocument($bookingId);                          // задача такой, какая она в базе СЕЙЧАС (или null, если её уже нет)
        if ($doc === null) {
            Search::deleteDocument($bookingId);                           // задачи нет: убираем из поиска
        } else {
            Search::indexDocument($doc);                               // задача есть: кладём в поиск свежую версию
        }
    }
}
