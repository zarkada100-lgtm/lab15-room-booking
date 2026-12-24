<?php
// app/Ai/MockClient.php - «ненастоящий» AI для обучения и тестов (ГОТОВО: менять не нужно).
//
// Не ходит в сеть и не требует ключа: по тексту запроса сочиняет предсказуемый ответ. Один и тот же запрос всегда даёт один и тот же ответ,
// поэтому на нём удобно писать автотесты. Какой ответ нужен, mock узнаёт из $options['feature'] (summary, describe, classify, ask, project_summary).
// Особые метки в тексте запроса включают «сбои»:
//   [[mock:fail]]     - имитирует недоступность сервиса (ошибка 503, которую имеет смысл повторить);
//   [[mock:badjson]]  - для classify: вместо JSON вернуть обычный текст (проверка защиты от неверного формата ответа).

declare(strict_types=1);

namespace App\Ai;

final class MockClient implements AiClient
{
    public function name(): string
    {
        return 'mock';
    }

    public function model(): string
    {
        return 'mock-1';
    }

    public function complete(string $system, string $user, array $options = []): array
    {
        if (str_contains($user, '[[mock:fail]]')) {
            throw new AiException('Имитация сбоя AI-сервиса (mock)', 503, true);
        }
        $text = match ($options['feature'] ?? '') {
            'summary'         => $this->summary($user, $system),
            'describe'        => $this->describe($user),
            'classify'        => str_contains($user, '[[mock:badjson]]') ? 'Приоритет высокий, теги: разное' : $this->classify($user),
            'ask'             => $this->ask($user),
            'room_summary' => $this->roomSummary($user),
            default           => 'Ответ mock: ' . mb_substr(preg_replace('/\s+/u', ' ', $user), 0, 80),
        };
        return ['text' => $text, 'input_tokens' => intdiv(strlen($system) + strlen($user), 4), 'output_tokens' => intdiv(strlen($text), 4)];
    }

    // Значение строки «Ключ: значение» из блока данных
    private function field(string $user, string $name): string
    {
        return preg_match('/^' . preg_quote($name, '/') . ': (.*)$/mu', $user, $m) ? trim($m[1]) : '';
    }

    private function summary(string $user, string $system): string
    {
        $text = 'Заявка «' . $this->field($user, 'Название') . '». Статус: ' . $this->field($user, 'Статус') . '.';
        if (!str_contains($system, 'Кратко назови') && $this->field($user, 'Начало') !== '') {
            $text .= ' Помещение: ' . $this->field($user, 'Помещение') . ', с ' . $this->field($user, 'Начало')
                . ' до ' . $this->field($user, 'Конец') . '. ' . $this->field($user, 'Описание');
        }
        return $text;
    }

    private function describe(string $user): string
    {
        $title = $this->field($user, 'Название');
        return 'Описание (mock): запланировано мероприятие «' . $title . '». Уточните время, число участников и нужное оборудование.';
    }

    private function classify(string $user): string
    {
        $text = mb_strtolower($this->field($user, 'Название') . ' ' . $this->field($user, 'Описание'));
        $priority = 'medium';
        foreach (['срочно', 'авари', 'критич', 'ошибк', 'сломал', 'упал'] as $word) {
            if (str_contains($text, $word)) {
                $priority = 'high';
            }
        }
        if ($priority === 'medium') {
            foreach (['мелк', 'потом', 'когда-нибудь', 'косметическ'] as $word) {
                if (str_contains($text, $word)) {
                    $priority = 'low';
                }
            }
        }
        preg_match_all('/[\p{L}]{5,}/u', mb_strtolower($this->field($user, 'Название')), $m);
        $tags = array_slice(array_values(array_unique($m[0])), 0, 3);
        if (!$tags) $tags=['мероприятие'];
        return json_encode(['priority' => $priority, 'tags' => $tags, 'reason' => 'Ключевые слова в названии и описании (mock)'], JSON_UNESCAPED_UNICODE);
    }

    private function ask(string $user): string
    {
        preg_match_all('/^\[#(\d+)\] (.*?) \|/mu', $user, $m, PREG_SET_ORDER);
        if ($m === []) {
            return 'В найденных заявках ответа нет (mock).';
        }
        $parts = array_map(fn(array $x): string => '«' . $x[2] . '» [#' . $x[1] . ']', array_slice($m, 0, 3));
        return 'По найденным заявкам (mock): ' . implode('; ', $parts) . '.';
    }

    private function roomSummary(string $user): string
    {
        return 'Резюме помещения (mock): «' . $this->field($user, 'Помещение') . '», ' . $this->field($user, 'Итого') . '.';
    }
}
