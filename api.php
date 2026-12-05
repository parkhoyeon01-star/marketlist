<?php
declare(strict_types=1);

// 장보기 목록 서버: shopping 테이블의 읽기·추가·체크·삭제만 한다.

const NAME_MAX = 100;

ini_set('display_errors', '0'); // 오류 원문(DB 접속 정보 포함 가능)을 화면에 내보내지 않는다.

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function fail(int $status, string $message): void
{
    respond($status, ['ok' => false, 'error' => $message]);
}

// DB 접속 정보는 cafe24가 넣어 주는 환경변수로만 읽는다.
function env(string $key): string
{
    $value = getenv($key);
    if ($value === false || $value === '') {
        throw new RuntimeException("환경변수 {$key} 없음");
    }
    return $value;
}

function connect(): PDO
{
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        env('DB_HOST'),
        env('DB_PORT'),
        env('DB_NAME')
    );
    $db = new PDO($dsn, env('DB_USER'), env('DB_PASSWORD'), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    $db->exec(
        'CREATE TABLE IF NOT EXISTS shopping (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            done TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT shopping_name_not_blank CHECK (CHAR_LENGTH(TRIM(name)) > 0)
        ) DEFAULT CHARSET=utf8mb4'
    );

    return $db;
}

function post_string(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? $value : '';
}

function post_id(): int
{
    $id = filter_var(post_string('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        fail(400, '항목 번호가 올바르지 않습니다.');
    }
    return $id;
}

function list_items(): void
{
    $rows = connect()->query('SELECT id, name, done FROM shopping ORDER BY id')->fetchAll();
    $items = array_map(
        fn (array $row): array => [
            'id' => (int) $row['id'],
            'name' => $row['name'],
            'done' => (bool) $row['done'],
        ],
        $rows
    );
    respond(200, ['ok' => true, 'items' => $items]);
}

function add_item(): void
{
    // 앞뒤 공백(전각 공백 등 포함)을 없앤다. UTF-8이 아니면 null이 된다.
    $name = preg_replace('/\A[\s\p{Z}\x{FEFF}]+|[\s\p{Z}\x{FEFF}]+\z/u', '', post_string('name'));

    if ($name === null) {
        fail(400, '글자를 읽을 수 없습니다.');
    }
    if ($name === '') {
        fail(400, '살 것을 적어 주세요.');
    }
    if (preg_match('/\A.{1,' . NAME_MAX . '}\z/su', $name) !== 1) {
        fail(400, NAME_MAX . '자까지 적을 수 있어요.');
    }

    connect()->prepare('INSERT INTO shopping (name) VALUES (?)')->execute([$name]);
    respond(201, ['ok' => true]);
}

function check_item(): void
{
    $id = post_id();
    $done = post_string('done');
    if ($done !== '0' && $done !== '1') {
        fail(400, '체크 값이 올바르지 않습니다.');
    }

    $db = connect();
    $db->prepare('UPDATE shopping SET done = ? WHERE id = ?')->execute([(int) $done, $id]);

    // 값이 그대로면 바뀐 행이 0이므로, 항목이 있는지는 따로 확인한다.
    $found = $db->prepare('SELECT 1 FROM shopping WHERE id = ?');
    $found->execute([$id]);
    if ($found->fetchColumn() === false) {
        fail(404, '이미 삭제된 항목이에요.');
    }
    respond(200, ['ok' => true]);
}

function delete_item(): void
{
    $id = post_id();
    connect()->prepare('DELETE FROM shopping WHERE id = ?')->execute([$id]);
    respond(200, ['ok' => true]);
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    // 읽기: GET api.php
    if ($method === 'GET') {
        list_items();
    }

    // 추가·체크·삭제: POST api.php (action=add|check|delete)
    if ($method === 'POST') {
        switch (post_string('action')) {
            case 'add':
                add_item();
                break;
            case 'check':
                check_item();
                break;
            case 'delete':
                delete_item();
                break;
            default:
                fail(400, '알 수 없는 요청입니다.');
        }
    }

    header('Allow: GET, POST');
    fail(405, '허용하지 않는 요청 방식입니다.');
} catch (Throwable $e) {
    error_log('shopping api: ' . $e->getMessage()); // 원문은 서버 로그에만 남긴다.
    fail(500, '서버에서 문제가 생겼어요. 잠시 뒤 다시 해 주세요.');
}
