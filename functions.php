<?php
// Основний PHP-код сайту: функції, які викликаються зі сторінок з HTML-кодом

require_once __DIR__ . '/config.php';

/** Екранування тексту перед виведенням у HTML (захист від XSS). */
function e($text)
{
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

/** Верхній колонтитул і меню сайту (той самий дизайн, що й у статичних сторінках). */
function render_header($title, $subtitle, $active = '')
{
    $menu = [
        'index.html'     => 'Головна',
        'napryamky.html' => 'Напрямки',
        'ceny.html'      => 'Ціни',
        'about.html'     => 'Про нас',
        'contacts.html'  => 'Контакти',
        'survey.php'     => 'Анкета',
        'map.html'       => 'Карта сайту',
    ];
    include __DIR__ . '/templates/header.php';
}

/** Нижній колонтитул сайту. */
function render_footer()
{
    include __DIR__ . '/templates/footer.php';
}

/** Повертає відповідь користувача на питання (для форми після помилки). */
function old($key, $default = '')
{
    return isset($_POST[$key]) ? $_POST[$key] : $default;
}

/**
 * Перевіряє дані форми анкети.
 * Повертає масив [$data, $errors].
 */
function validate_survey(array $post, array $questions)
{
    $errors = [];
    $data   = [];

    $data['name'] = trim(isset($post['name']) ? $post['name'] : '');
    if ($data['name'] === '' || mb_strlen($data['name']) > 100) {
        $errors['name'] = "Вкажіть ім'я (до 100 символів).";
    }

    $data['email'] = trim(isset($post['email']) ? $post['email'] : '');
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Вкажіть коректний email.';
    }

    $data['answers'] = [];
    foreach ($questions as $key => $q) {
        $value = isset($post[$key]) ? $post[$key] : null;

        if ($q['type'] === 'checkbox') {
            $value = is_array($value) ? array_values(array_intersect($value, $q['options'])) : [];
            if (!$value) {
                $errors[$key] = 'Оберіть хоча б один варіант.';
            }
        } elseif ($q['type'] === 'text') {
            $value = trim((string)$value);
            if ($value === '' || mb_strlen($value) > 1000) {
                $errors[$key] = 'Напишіть відповідь (до 1000 символів).';
            }
        } else { // radio, select
            if (!in_array($value, $q['options'], true)) {
                $errors[$key] = 'Оберіть варіант відповіді.';
            }
        }

        $data['answers'][$key] = [
            'question' => $q['text'],
            'answer'   => $value,
        ];
    }

    return [$data, $errors];
}

/**
 * Зберігає відповідь у папку survey у форматі JSON.
 * Ім'я файлу містить дату та час надсилання.
 * Повертає дату і час заповнення форми.
 */
function save_survey(array $data)
{
    if (!is_dir(SURVEY_DIR)) {
        mkdir(SURVEY_DIR, 0775, true);
    }

    $now = new DateTime();
    $data['submitted_at'] = $now->format('Y-m-d H:i:s');

    // Напр.: survey/2026-12-03_14-05-31_a1b2c3.json (суфікс — щоб файли не перезаписувались)
    $filename = $now->format('Y-m-d_H-i-s') . '_' . bin2hex(random_bytes(3)) . '.json';

    file_put_contents(
        SURVEY_DIR . '/' . $filename,
        json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
        LOCK_EX
    );

    return $now;
}

/** Зчитує всі відповіді з папки survey (новіші — першими). */
function load_surveys()
{
    $result = [];
    foreach (glob(SURVEY_DIR . '/*.json') ?: [] as $path) {
        $item = json_decode(file_get_contents($path), true);
        if (is_array($item)) {
            $item['file'] = basename($path);
            $result[] = $item;
        }
    }
    usort($result, function ($a, $b) {
        return strcmp($b['file'], $a['file']);
    });
    return $result;
}

/** Видаляє одну відповідь за ім'ям файлу. */
function delete_survey($file)
{
    $file = basename($file); // не даємо вийти за межі папки survey
    $path = SURVEY_DIR . '/' . $file;
    if (preg_match('/^[\w\-]+\.json$/', $file) && is_file($path)) {
        return unlink($path);
    }
    return false;
}

/** Перетворює відповідь (рядок або масив) на текст. */
function answer_text($answer)
{
    return is_array($answer) ? implode(', ', $answer) : (string)$answer;
}

/** Експорт усіх відповідей у CSV (відкривається в Excel). */
function export_surveys_csv(array $surveys, array $questions)
{
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="survey_' . date('Y-m-d_H-i') . '.csv"');

    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // BOM, щоб Excel правильно показав кирилицю

    $head = ['Дата', "Ім'я", 'Email'];
    foreach ($questions as $q) {
        $head[] = $q['text'];
    }
    fputcsv($out, $head, ';', '"', '');

    foreach ($surveys as $s) {
        $row = [$s['submitted_at'], $s['name'], $s['email']];
        foreach ($questions as $key => $q) {
            $row[] = isset($s['answers'][$key]) ? answer_text($s['answers'][$key]['answer']) : '';
        }
        fputcsv($out, $row, ';', '"', '');
    }
    fclose($out);
    exit;
}

/* ---------- Адміністратор ---------- */

function start_session()
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}

function is_admin()
{
    start_session();
    return !empty($_SESSION['is_admin']);
}

function admin_login($login, $password)
{
    start_session();
    if (hash_equals(ADMIN_LOGIN, (string)$login) && password_verify((string)$password, ADMIN_PASSWORD_HASH)) {
        session_regenerate_id(true);
        $_SESSION['is_admin'] = true;
        $_SESSION['login_time'] = date('Y-m-d H:i:s');
        return true;
    }
    return false;
}

function admin_logout()
{
    start_session();
    $_SESSION = [];
    session_destroy();
}

/** CSRF-токен для форм адміністратора. */
function csrf_token()
{
    start_session();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function check_csrf()
{
    start_session();
    return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}
