<?php
declare(strict_types=1);

// 장보기 목록 서버. DB 접속과 네 가지 동작은 2단계에서 만든다.

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// 읽기: GET api.php
if ($method === 'GET') {
    respond(501, ['ok' => false, 'error' => '목록 읽기는 아직 준비 중입니다.']);
}

// 추가·체크·삭제: POST api.php (action=add|check|delete)
if ($method === 'POST') {
    $action = $_POST['action'] ?? '';

    if (!in_array($action, ['add', 'check', 'delete'], true)) {
        respond(400, ['ok' => false, 'error' => '알 수 없는 요청입니다.']);
    }

    respond(501, ['ok' => false, 'error' => '이 동작은 아직 준비 중입니다.']);
}

header('Allow: GET, POST');
respond(405, ['ok' => false, 'error' => '허용하지 않는 요청 방식입니다.']);
