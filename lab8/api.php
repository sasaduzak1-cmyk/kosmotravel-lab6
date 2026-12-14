<?php
// Резервний REST API для лабораторної №8.
// Використовується, коли сервер lab.vntu.org недоступний.
// Перевіряє GET-параметри user/pass та повертає дані у форматі JSON.

header('Content-Type: application/json; charset=utf-8');

$user = isset($_GET['user']) ? $_GET['user'] : '';
$pass = isset($_GET['pass']) ? $_GET['pass'] : '';

if ($user !== 'student' || $pass !== 'p@ssw0rd') {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Невірний логін або пароль'], JSON_UNESCAPED_UNICODE);
    exit;
}

$response = [
    'status' => 'ok',
    'data'   => [
        'students' => [
            ['name' => 'Іван',    'surname' => 'Петренко',  'age' => 19, 'email' => 'ivan.petrenko@example.com'],
            ['name' => 'Олена',   'surname' => 'Коваленко', 'age' => 20, 'email' => 'olena.kovalenko@example.com'],
            ['name' => 'Андрій',  'surname' => 'Шевчук',    'age' => 18, 'email' => 'andrii.shevchuk@example.com'],
        ],
        'teachers' => [
            ['name' => 'Марія',   'surname' => 'Бондар',    'age' => 45, 'email' => 'maria.bondar@example.com'],
            ['name' => 'Петро',   'surname' => 'Мельник',   'age' => 52, 'email' => 'petro.melnyk@example.com'],
        ],
        'staff' => [
            ['name' => 'Наталія', 'surname' => 'Ткаченко',  'age' => 37, 'email' => 'natalia.tkachenko@example.com'],
        ],
    ],
];

echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
