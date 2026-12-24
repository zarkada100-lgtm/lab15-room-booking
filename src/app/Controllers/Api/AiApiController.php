<?php
// app/Controllers/Api/AiApiController.php - «умные» функции на основе AI-сервиса.
//
//   POST /api/bookings/{id}/ai/summary      резюме заявки (2-3 предложения)
//   POST /api/ai/describe                описание заявки по названию: {"title": "Подключить оплату"}
//   POST /api/bookings/{id}/ai/classify     совет по приоритету и тегам (JSON); задачу НЕ меняет: решает человек
//   POST /api/ai/ask                     вопрос по содержимому системы: {"question": "что с формой обратной связи?"}; ответ и источники
//   POST /api/rooms/{id}/ai/summary   резюме помещения: считается в ФОНЕ, ответ 202 и адрес для опроса состояния
//   GET  /api/ai/jobs/{id}               состояние фоновой AI-задачи (queued, processing, done, failed)
//   GET  /api/ai/status                  какой AI подключён (только руководитель): режим, модель, есть ли ключ (сам ключ не показывается)
//
// Заголовки ответов с AI: X-AI-Cache (HIT: ответ взят из кеша, MISS: спросили модель, BYPASS: кеша нет) и X-AI-Model (какая модель отвечала).
// Ошибки: 422 (плохие данные запроса), 429 (слишком много AI-запросов, заголовок Retry-After), 502 (AI-сервис недоступен или вернул неверный ответ).
// Доступно любому вошедшему участнику (вход проверяет public/index.php); каждый AI-запрос записывается в журнал событий (тип ai_request).

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Ai\AiException;
use App\Ai\AiFeatures;
use App\Ai\AiGuard;
use App\Ai\AiService;
use App\Jobs\Jobs;
use App\Models\AiJobRepository;
use App\Models\RoomRepository;
use App\Models\BookingRepository;

final class AiApiController
{
    private AiJobRepository $jobs;

    public function __construct()
    {
        $this->jobs = new AiJobRepository();
    }

    // POST /api/bookings/5/ai/summary
    public function summary(string $id): void
    {
        $task = $this->task(api_id($id));
        $project = (new RoomRepository())->find($task['room_id']);
        $answer = $this->run('summary', AiFeatures::summaryPrompt($task, $project), ['entity_type' => 'booking', 'entity_id' => $task['id']]);
        json_response(['booking_id' => $task['id'], 'summary' => $answer['text'], 'cached' => $answer['cached'], 'model' => $answer['model']]);
    }

    // POST /api/ai/describe
    public function describe(): void
    {
        $title = json_input()['title'] ?? null;
        $title = is_string($title) ? trim($title) : '';
        if (mb_strlen($title) < 3 || mb_strlen($title) > 200) {
            json_error('Ошибка проверки данных', 422, ['title' => 'Название - от 3 до 200 символов']);
        }
        $answer = $this->run('describe', AiFeatures::describePrompt($title));
        json_response(['title' => AiGuard::safe($title), 'description' => $answer['text'], 'cached' => $answer['cached'], 'model' => $answer['model']]);
    }

    // POST /api/bookings/5/ai/classify: совет, а не изменение. Ответ модели проверяется (AiFeatures::parseClassification).
    public function classify(string $id): void
    {
        $task = $this->task(api_id($id));
        $answer = $this->run('classify', AiFeatures::classifyPrompt($task), ['entity_type' => 'booking', 'entity_id' => $task['id']]);
        try {
            $advice = AiFeatures::parseClassification($answer['text']);
        } catch (AiException $e) {
            $this->fail($e);
        }
        json_response(['booking_id' => $task['id']] + $advice + ['cached' => $answer['cached'], 'model' => $answer['model']]);
    }

    // POST /api/ai/ask: найти задачи по вопросу и ответить по ним (RAG)
    public function ask(): void
    {
        $question = json_input()['question'] ?? null;
        $question = is_string($question) ? trim($question) : '';
        if (mb_strlen($question) < 3 || mb_strlen($question) > 300) {
            json_error('Ошибка проверки данных', 422, ['question' => 'Вопрос - от 3 до 300 символов']);
        }
        $tasks = AiFeatures::retrieve($question);
        $answer = $this->run('ask', AiFeatures::askPrompt($question, $tasks));
        preg_match_all('/\[#(\d+)\]/', $answer['text'], $m);
        $cited = array_map('intval', $m[1]);                              // номера задач, на которые сослалась модель
        json_response([
            'question' => AiGuard::safe($question),
            'answer'   => $answer['text'],
            'sources'  => array_map(fn(array $t): array => ['id' => $t['id'], 'title' => AiGuard::safe($t['title']), 'cited' => in_array($t['id'], $cited, true)], $tasks),
            'cached'   => $answer['cached'],
            'model'    => $answer['model'],
        ]);
    }

    // POST /api/rooms/3/ai/summary: резюме помещения в фоне (по образцу отчёта из лабораторной работы №11)
    public function createRoomSummary(string $id): void
    {
        $user = require_auth();
        $project = (new RoomRepository())->find(api_id($id));
        if ($project === null) {
            json_error('Помещение не найдено', 404);
        }

        $job = $this->jobs->create($user['id'], 'room_summary', (int) $project['id']);    // запись со статусом queued
        $queued = Jobs::dispatch('ai_summary', ['job_id' => $job['id']]);
        if ($queued === null) {                                          // очередь недоступна: честно говорим, что работа не принята
            $this->jobs->markFailed($job['id'], 'Очередь недоступна');
            json_error('Очередь недоступна, резюме не поставлено в обработку', 503);
        }
        header('X-Job-Id: ' . $queued);
        header('Location: /api/ai/jobs/' . $job['id']);                  // где смотреть состояние
        json_response($this->jobs->find($job['id']), 202);               // свежая запись (в режиме sync задача к этому моменту уже выполнена)
    }

    // GET /api/ai/jobs/5: состояние фоновой AI-задачи. Видеть её может автор или руководитель.
    public function showJob(string $id): void
    {
        $user = require_auth();
        $job = $this->jobs->find(api_id($id));
        if ($job === null) {
            json_error('AI-задача не найдена', 404);
        }
        if ($job['user_id'] !== $user['id'] && $user['role'] !== 'admin') {
            json_error('Недостаточно прав для этого действия', 403);
        }
        json_response($job);
    }

    // GET /api/ai/status: только руководитель. Ключ не показывается никогда: только факт, что он задан.
    public function status(): void
    {
        require_role('admin');
        $c = config('ai');
        $client = AiService::client();
        $key = match ($c['mode']) {
            'anthropic' => $c['anthropic']['key'],
            'openai'    => $c['openai']['key'],
            default     => '',
        };
        json_response([
            'mode'       => $c['mode'],
            'adapter'    => $client->name(),
            'model'      => $client->model(),
            'has_key'    => $key !== '',
            'rate_limit' => $c['rate_limit'] . ' запросов в ' . $c['rate_window'] . ' с на участника',
            'cache_ttl'  => $c['cache_ttl'],
        ]);
    }

    // ---------- Вспомогательные методы (ГОТОВО) ----------

    // Задача по номеру или ответ 404
    private function task(int $id): array
    {
        $task = (new BookingRepository())->find($id);
        if ($task === null) {
            json_error('Заявка не найдена', 404);
        }
        return $task;
    }

    // Спрашивает модель через AiService и ставит заголовки; ошибки превращает в понятные ответы API
    private function run(string $feature, array $prompt, array $options = []): array
    {
        try {
            $answer = AiService::ask($feature, $prompt, $options);
        } catch (AiException $e) {
            $this->fail($e);
        }
        header('X-AI-Cache: ' . ($answer['cached'] ? 'HIT' : AiService::$lastCache));
        header('X-AI-Model: ' . $answer['model']);
        return $answer;
    }

    // Ошибка AI → ответ API. Клиент не должен видеть подробности (в них может быть кусок ключа), в режиме debug подробности показываются, но с замаскированными секретами.
    private function fail(AiException $e): never
    {
        if ($e->getCode() === 429) {
            header('Retry-After: ' . max(1, (int) ($e->retryAfter ?? 1)));
            json_error($e->getMessage(), 429);
        }
        if ($e->getCode() === 501) {
            json_error($e->getMessage(), 501);                           // учебная заглушка «не реализовано»: показываем как есть
        }
        $errors = [];
        if ($e->getCode() === 502) {
            json_error('AI вернул ответ в неожиданном формате', 502, $errors);
        }
        json_error('AI-сервис недоступен или отклонил запрос', 502, $errors);
    }
}
