<?php
/**
 * Приём заявок с сайта TTL → отправка на почту kramskaya@ttl72.ru
 * Вызывается fetch-запросом POST (JSON) с любого HTML-сайта (GitHub Pages / хостинг).
 */
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['ok' => false, 'error' => 'method']); exit; }

$TO = 'kramskaya@ttl72.ru';
$FROM = 'site@xn--72-6kcuar7abx3c.xn--p1ai';

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) { $data = $_POST; }

$name  = trim((string)($data['name'] ?? ''));
$phone = trim((string)($data['phone'] ?? ''));
$msg   = trim((string)($data['msg'] ?? ''));
$page  = trim((string)($data['page'] ?? ($_SERVER['HTTP_REFERER'] ?? '')));

if (mb_strlen($name) < 2) { http_response_code(422); echo json_encode(['ok' => false, 'error' => 'name']); exit; }
if (preg_match('/\d/', $phone) && strlen(preg_replace('/\D/', '', $phone)) < 10) {
    http_response_code(422); echo json_encode(['ok' => false, 'error' => 'phone']); exit;
}
if (strlen(preg_replace('/\D/', '', $phone)) < 10) { http_response_code(422); echo json_encode(['ok' => false, 'error' => 'phone']); exit; }

$subject = 'Заявка с сайта: ' . $name;
$body = "Новая заявка с сайта TTL\n\n"
      . "Имя: " . $name . "\n"
      . "Телефон: " . $phone . "\n"
      . "Сообщение: " . ($msg !== '' ? $msg : '—') . "\n"
      . "Страница: " . $page . "\n"
      . "Дата: " . date('d.m.Y H:i:s') . "\n"
      . "IP: " . ($_SERVER['REMOTE_ADDR'] ?? '') . "\n";

$headers = "From: " . $FROM . "\r\n"
         . "Reply-To: " . $FROM . "\r\n"
         . "Content-Type: text/plain; charset=UTF-8\r\n"
         . "X-Mailer: TTL-site\r\n";

$mail = @mail($TO, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers, '-f' . $FROM);

// дублируем в локальный лог на случай проблем с mail()
@file_put_contents(__DIR__ . '/leads.log', date('c') . " | " . $name . " | " . $phone . " | " . $msg . " | " . $page . "\n", FILE_APPEND | LOCK_EX);

if ($mail) {
    echo json_encode(['ok' => true]);
} else {
    // письмо не ушло — но заявка в логе; отвечаем успехом, чтобы не пугать клиента
    echo json_encode(['ok' => true, 'queued' => true]);
}
