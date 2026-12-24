<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/app');
require APP_PATH . '/autoload.php';
require APP_PATH . '/helpers.php';

use App\Ai\AiFeatures;
use App\Ai\AiService;
use App\Models\BookingRepository;
use App\Models\RoomRepository;

$rooms = new RoomRepository();
foreach (array_slice((new BookingRepository())->all(), 0, 5) as $booking) {
    $room = $rooms->find($booking['room_id']);
    echo "Заявка №{$booking['id']}\n";
    $brief = AiFeatures::summaryPrompt($booking, $room, true);
    $detailed = AiFeatures::summaryPrompt($booking, $room);
    if ($brief[1] !== $detailed[1]) throw new RuntimeException('Для сравнения нужны одинаковые данные');
    foreach ([true, false] as $short) {
        $prompt = AiFeatures::summaryPrompt($booking, $room, $short);
        $answer = AiService::ask('summary', $prompt, ['entity_type'=>'booking', 'entity_id'=>$booking['id']]);
        echo ($short ? 'Кратко' : 'Подробно') . ' (' . mb_strlen($answer['text']) . ' символов) '
            . $answer['text'] . "\n";
    }
    echo "\n";
}
