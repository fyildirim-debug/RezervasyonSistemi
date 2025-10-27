<?php
require_once 'config.php';
require_once 'functions.php';

// Session kontrolü
session_start();
requireLogin();

// JSON header
header('Content-Type: application/json');

// Parametreler: FullCalendar -> start, end, room_id
$start = $_GET['start'] ?? date('Y-m-01 00:00:00');
$end = $_GET['end'] ?? date('Y-m-t 23:59:59');
$room_param = $_GET['room_id'] ?? null;
$room_id = ($room_param === 'all' || $room_param === '' || $room_param === null) ? null : (int)$room_param;

try {
    // FullCalendar için etkinlikleri döndür
    $events = getCalendarReservations($room_id, $start, $end);
    echo json_encode(['events' => $events]);
    
} catch (PDOException $e) {
    echo json_encode(['events' => []]);
}
?>
