<?php
// Лабораторна робота №8 — отримання JSON через REST API та виведення в HTML-таблицю

// 1. Формуємо URL з GET-параметрами та отримуємо дані
$params = [
    'user' => 'student',
    'pass' => 'p@ssw0rd',
];
$query = http_build_query($params);

// Основний сервер з методички
$mainUrl = 'http://lab.vntu.org/api-server/lab8.php?' . $query;

// Резервний API (api.php у тій самій папці), якщо основний сервер недоступний
$scheme    = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host      = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
$dir       = isset($_SERVER['SCRIPT_NAME']) ? rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/') : '';
$backupUrl = $scheme . '://' . $host . $dir . '/api.php?' . $query;

// Отримання JSON: curl_exec(), а якщо cURL недоступний — file_get_contents()
function fetchJson($url, &$error)
{
    $error = '';
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        $body = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($body === false) {
            $error = curl_error($ch);
        } elseif ($code !== 200) {
            $error = 'HTTP ' . $code;
            $body  = false;
        }
        curl_close($ch);
        return $body;
    }
    $body = @file_get_contents($url);
    if ($body === false) {
        $error = 'не вдалося отримати дані';
    }
    return $body;
}

$error  = '';
$notice = '';
$source = $mainUrl;
$json   = fetchJson($mainUrl, $mainError);

if ($json === false) {
    $notice = 'Основний сервер lab.vntu.org недоступний (' . $mainError . '), дані отримано з резервного API api.php.';
    $source = $backupUrl;
    $json   = fetchJson($backupUrl, $backupError);
    if ($json === false) {
        $error = 'Не вдалося отримати дані ні з основного (' . $mainError . '), ні з резервного API (' . $backupError . ').';
    }
}

// 2. Перетворюємо JSON у об'єкти PHP
$data = ($json !== false) ? json_decode($json) : null;
if ($json !== false && $data === null && json_last_error() !== JSON_ERROR_NONE) {
    $error = 'Помилка JSON: ' . json_last_error_msg();
}

// 3. Об'єднуємо всі записи про людей в один масив.
// Записом про людину вважаємо об'єкт, усі поля якого — прості значення
// (рядки, числа, null). Обхід рекурсивний, тому структура відповіді
// (групи, вкладені масиви) може бути будь-якою.
$people  = [];
$columns = [];

function collectPeople($node, $group, array &$people, array &$columns)
{
    if (is_object($node)) {
        $vars = get_object_vars($node);
        $isRecord = count($vars) > 0;
        foreach ($vars as $v) {
            if (is_object($v) || is_array($v)) {
                $isRecord = false;
                break;
            }
        }
        if ($isRecord) {
            $row = ['Група' => $group];
            foreach ($vars as $k => $v) {
                $row[$k] = $v;
                $columns[$k] = true;
            }
            $people[] = $row;
            return;
        }
        foreach ($vars as $k => $v) {
            collectPeople($v, (string)$k, $people, $columns);
        }
    } elseif (is_array($node)) {
        foreach ($node as $v) {
            collectPeople($v, $group, $people, $columns);
        }
    }
}

if ($data !== null) {
    collectPeople($data, '', $people, $columns);
}
$columns = array_keys($columns);

// Колонку "Група" показуємо лише якщо записи прийшли з різних груп
$groups    = array_unique(array_column($people, 'Група'));
$showGroup = count($groups) > 1 || (count($groups) === 1 && reset($groups) !== '');

function h($s)
{
    if (is_bool($s)) {
        $s = $s ? 'true' : 'false';
    }
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Лабораторна робота №8 — REST API та JSON</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 30px; background: #f5f6fa; color: #222; }
        h1 { font-size: 22px; }
        table { border-collapse: collapse; background: #fff; box-shadow: 0 1px 4px rgba(0,0,0,.1); }
        th, td { border: 1px solid #ccc; padding: 8px 12px; text-align: left; }
        th { background: #2f5d8a; color: #fff; }
        tr:nth-child(even) td { background: #f0f4f8; }
        .error { color: #b00020; font-weight: bold; }
        .info { color: #555; margin-bottom: 15px; }
        .notice { background: #fff4d6; border: 1px solid #e0b84c; padding: 8px 12px; display: inline-block; }
        details { margin-top: 25px; }
        pre { background: #fff; padding: 10px; border: 1px solid #ccc; overflow: auto; }
    </style>
</head>
<body>
<h1>Дані, отримані через REST API</h1>
<p class="info">Джерело: <?= h(strtok($source, '?')) ?></p>

<?php if ($notice !== ''): ?>
    <p class="notice"><?= h($notice) ?></p>
<?php endif; ?>

<?php if ($error !== ''): ?>
    <p class="error"><?= h($error) ?></p>
<?php endif; ?>

<?php if (count($people) > 0): ?>
    <p class="info">Усього записів: <?= count($people) ?></p>
    <table>
        <tr>
            <th>№</th>
            <?php if ($showGroup): ?><th>Група</th><?php endif; ?>
            <?php foreach ($columns as $col): ?>
                <th><?= h($col) ?></th>
            <?php endforeach; ?>
        </tr>
        <?php foreach ($people as $i => $person): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <?php if ($showGroup): ?><td><?= h($person['Група']) ?></td><?php endif; ?>
                <?php foreach ($columns as $col): ?>
                    <td><?= isset($person[$col]) ? h($person[$col]) : '' ?></td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
    </table>
<?php elseif ($error === ''): ?>
    <p class="error">Записів про людей не знайдено.</p>
<?php endif; ?>

<?php if ($json !== false): ?>
    <details>
        <summary>Отриманий JSON</summary>
        <pre><?= h($json) ?></pre>
    </details>
<?php endif; ?>
</body>
</html>
