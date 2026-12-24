<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Database;
use App\Models\BookingRepository;
use App\Models\CachedBookingRepository;
use App\Models\RoomRepository;
use App\Models\UserRepository;

final class BookingApiController
{
    public function __construct(private BookingRepository $bookings = new BookingRepository())
    {
    }

    public function index(): void
    {
        $filters = [];
        foreach (['status','room_id','q','sort','limit'] as $key) {
            if (isset($_GET[$key]) && !is_string($_GET[$key])) {
                json_error('Неверный фильтр', 422, [$key=>'Ожидается строка']);
            }
        }
        $status = $_GET['status'] ?? '';
        if ($status !== '') {
            if (!isset(BOOKING_STATUSES[$status])) json_error('Неизвестный статус', 422);
            $filters['status'] = $status;
        }
        $room = $_GET['room_id'] ?? '';
        if ($room !== '') {
            if (!ctype_digit($room) || (int)$room < 1 || (int)$room > 2147483647) json_error('Неверный номер помещения', 422);
            $filters['room_id'] = (int)$room;
        }
        $filters['q'] = trim($_GET['q'] ?? '');
        if (mb_strlen($filters['q']) > 120) json_error('Слишком длинный запрос', 422);
        $sort = $_GET['sort'] ?? 'id';
        if (!in_array($sort, ['id','-id','starts_at'], true)) json_error('Неизвестная сортировка', 422);
        $limit = isset($_GET['limit']) ? filter_var($_GET['limit'], FILTER_VALIDATE_INT,
            ['options'=>['min_range'=>1,'max_range'=>200]]) : null;
        if ($limit === false) json_error('Лимит должен быть от 1 до 200', 422);
        json_response((new CachedBookingRepository())->search($filters, $sort, $limit));
    }

    public function show(string $id): void
    {
        json_response((new CachedBookingRepository())->find(api_id($id)) ?? json_error('Заявка не найдена', 404));
    }

    public function store(): void
    {
        $user = require_auth();
        $data = json_input();
        if ($user['role'] !== 'admin') {
            $data['user_id'] = $user['id'];
            $data['status'] = 'new';
        }
        $db = Database::connection();
        $db->beginTransaction();
        $db->exec('LOCK TABLE bookings IN SHARE ROW EXCLUSIVE MODE');
        $item = $this->bookings->add($this->validate($data + ['status'=>'new','user_id'=>$user['id']]));
        $db->commit();
        CachedBookingRepository::invalidate($item['id']);
        if (config('search')['enabled']) \App\Jobs\Jobs::dispatch('search_index',['booking_id'=>$item['id']]);
        \App\Core\Events::log('booking_created','Новая заявка',[
            'entity_type'=>'booking','entity_id'=>$item['id'],'details'=>['room_id'=>$item['room_id'],'status'=>$item['status']],
        ]);
        header('Location: /api/bookings/' . $item['id']);
        json_response($item, 201);
    }

    public function update(string $id): void
    {
        $actor = require_role('admin');
        $data = json_input();
        $db = Database::connection();
        $db->beginTransaction();
        $db->exec('LOCK TABLE bookings IN SHARE ROW EXCLUSIVE MODE');
        $item = $this->find($id);
        if ($_SERVER['REQUEST_METHOD'] === 'PATCH') {
            $data += $item;
        }
        $row = $this->bookings->update($item['id'], $this->validate($data, $item['id']));
        $db->commit();
        CachedBookingRepository::invalidate($item['id']);
        $changed = array_keys(array_diff_assoc($row, $item));
        if (config('search')['enabled']) \App\Jobs\Jobs::dispatch('search_index',['booking_id'=>$row['id']]);
        \App\Core\Events::log('booking_updated','Правка заявки',[
            'entity_type'=>'booking','entity_id'=>$row['id'],'details'=>[
                'room_id'=>$row['room_id'],'old_status'=>$item['status'],'new_status'=>$row['status'],'changed_fields'=>$changed,
            ],
        ]);
        if ($item['status'] !== $row['status']) {
            $jobId = \App\Jobs\Jobs::dispatch('notification', [
                'actor_id'=>$actor['id'], 'booking_id'=>$row['id'], 'title'=>$row['title'],
                'old_status'=>$item['status'], 'new_status'=>$row['status'],
            ]);
            if ($jobId !== null) header('X-Job-Id: ' . $jobId);
        }
        json_response($row);
    }

    public function destroy(string $id): void
    {
        require_role('admin');
        $item = $this->find($id);
        if (!$this->bookings->delete($item['id'])) json_error('Заявка не найдена', 404);
        CachedBookingRepository::invalidate($item['id']);
        if (config('search')['enabled']) \App\Jobs\Jobs::dispatch('search_index',['booking_id'=>$item['id']]);
        \App\Core\Events::log('booking_deleted','Удаление заявки',[
            'entity_type'=>'booking','entity_id'=>$item['id'],'details'=>['room_id'=>$item['room_id']],
        ]);
        no_content();
    }

    private function find(string $id): array
    {
        return $this->bookings->find(api_id($id)) ?? json_error('Заявка не найдена', 404);
    }

    private function validate(array $data, ?int $id = null): array
    {
        $errors = [];
        $title = is_string($data['title'] ?? null) ? trim($data['title']) : '';
        $room = $data['room_id'] ?? null;
        $user = $data['user_id'] ?? null;
        $start = $data['starts_at'] ?? null;
        $end = $data['ends_at'] ?? null;
        $status = $data['status'] ?? '';
        if (mb_strlen($title) < 3 || mb_strlen($title) > 120) $errors['title'] = 'Название от 3 до 120 символов';
        if (!valid_id($room) || (new RoomRepository())->find($room) === null) $errors['room_id'] = 'Выберите помещение';
        if ($user !== null && (!valid_id($user) || (new UserRepository())->find($user) === null)) $errors['user_id'] = 'Пользователь не найден';
        if (!valid_period($start, $end)) $errors['period'] = 'Укажите начало и конец. Конец должен быть позже начала';
        if (!is_string($status) || !isset(BOOKING_STATUSES[$status])) $errors['status'] = 'Неизвестный статус';
        if ($errors !== []) json_error('Ошибка проверки данных', 422, $errors);
        if ($status !== 'cancelled' && !$this->bookings->isFree($room, $start, $end, $id)) {
            json_error('На это время помещение уже занято', 409);
        }
        return ['title'=>$title, 'room_id'=>$room, 'user_id'=>$user, 'starts_at'=>$start, 'ends_at'=>$end, 'status'=>$status];
    }
}
