<?php
// routes/web.php - таблица маршрутов: «какой адрес - какой контроллер и метод».
// Переменная $router создаётся в public/index.php. Все маршруты готовы.

use App\Controllers\Api\AuthController;
use App\Controllers\Api\RoomApiController;
use App\Controllers\Api\BookingApiController;
use App\Controllers\Api\UserApiController;
use App\Controllers\HomeController;

$router->get('/', [HomeController::class, 'index']);       // главная отправляет в клиентское приложение /client/

// ---------- Вход и выход ----------
$router->post('/api/auth/login', [AuthController::class, 'login']);     // единственный адрес API без входа
$router->get('/api/auth/me', [AuthController::class, 'me']);
$router->post('/api/auth/logout', [AuthController::class, 'logout']);

// ---------- REST API ----------
$router->get('/api/bookings', [BookingApiController::class, 'index']);
$router->post('/api/bookings', [BookingApiController::class, 'store']);
$router->get('/api/bookings/{id}', [BookingApiController::class, 'show']);
$router->put('/api/bookings/{id}', [BookingApiController::class, 'update']);
$router->patch('/api/bookings/{id}', [BookingApiController::class, 'update']);
$router->delete('/api/bookings/{id}', [BookingApiController::class, 'destroy']);

$router->get('/api/rooms', [RoomApiController::class, 'index']);
$router->post('/api/rooms', [RoomApiController::class, 'store']);
$router->get('/api/rooms/{id}', [RoomApiController::class, 'show']);
$router->put('/api/rooms/{id}', [RoomApiController::class, 'update']);
$router->patch('/api/rooms/{id}', [RoomApiController::class, 'update']);
$router->delete('/api/rooms/{id}', [RoomApiController::class, 'destroy']);
$router->get('/api/rooms/{id}/bookings', [RoomApiController::class, 'bookings']);

$router->get('/api/users', [UserApiController::class, 'index']);
$router->post('/api/users', [UserApiController::class, 'store']);
$router->get('/api/users/{id}', [UserApiController::class, 'show']);
$router->put('/api/users/{id}', [UserApiController::class, 'update']);
$router->patch('/api/users/{id}', [UserApiController::class, 'update']);
$router->delete('/api/users/{id}', [UserApiController::class, 'destroy']);

$router->get('/api/reports/rooms', [App\Controllers\Api\ReportApiController::class, 'rooms']);
$router->post('/api/reports', [App\Controllers\Api\ReportRequestApiController::class, 'create']);
$router->get('/api/reports/{id}', [App\Controllers\Api\ReportRequestApiController::class, 'show']);
$router->get('/api/reports/{id}/download', [App\Controllers\Api\ReportRequestApiController::class, 'download']);
$router->get('/api/notifications', [App\Controllers\Api\NotificationApiController::class, 'index']);
$router->get('/api/queue/stats', [App\Controllers\Api\QueueApiController::class, 'stats']);
$router->get('/api/events', [App\Controllers\Api\EventApiController::class, 'index']);
$router->get('/api/search',[App\Controllers\Api\SearchApiController::class,'index']);
$router->post('/api/bookings/{id}/ai/summary', [App\Controllers\Api\AiApiController::class, 'summary']);              // резюме задачи
$router->post('/api/bookings/{id}/ai/classify', [App\Controllers\Api\AiApiController::class, 'classify']);            // совет по приоритету и тегам (JSON)
$router->post('/api/rooms/{id}/ai/summary', [App\Controllers\Api\AiApiController::class, 'createRoomSummary']);   // резюме проекта в фоне (ответ 202)
$router->post('/api/ai/describe', [App\Controllers\Api\AiApiController::class, 'describe']);                       // описание задачи по названию
$router->post('/api/ai/ask', [App\Controllers\Api\AiApiController::class, 'ask']);                                 // помощник: ответ по найденным задачам
$router->get('/api/ai/jobs/{id}', [App\Controllers\Api\AiApiController::class, 'showJob']);                        // состояние фоновой AI-задачи
$router->get('/api/ai/status', [App\Controllers\Api\AiApiController::class, 'status']);                            // какой AI подключён (руководитель)
