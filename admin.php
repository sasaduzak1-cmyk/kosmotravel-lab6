<?php
require_once __DIR__ . '/functions.php';
start_session();

$loginError = '';
$message = '';

// Вхід / вихід адміністратора
if (isset($_POST['action']) && $_POST['action'] === 'login') {
    if (admin_login(isset($_POST['login']) ? $_POST['login'] : '', isset($_POST['password']) ? $_POST['password'] : '')) {
        header('Location: admin.php');
        exit;
    }
    $loginError = 'Невірний логін або пароль.';
}
if (isset($_GET['logout'])) {
    admin_logout();
    header('Location: admin.php');
    exit;
}

// Дії, доступні лише адміністратору
if (is_admin()) {
    if (isset($_GET['export'])) {
        export_surveys_csv(load_surveys(), $QUESTIONS);
    }
    if (isset($_POST['action']) && $_POST['action'] === 'delete' && check_csrf()) {
        $message = delete_survey(isset($_POST['file']) ? $_POST['file'] : '') ? 'Відповідь видалено.' : 'Не вдалося видалити відповідь.';
    }
}

render_header('Адміністратор', 'Панель адміністратора', 'admin.php');
?>

<?php if (!is_admin()): ?>

  <h2 style="color: #00e5ff; margin-top: 0;">Вхід адміністратора</h2>
  <form method="post" action="admin.php" style="max-width: 320px;">
    <input type="hidden" name="action" value="login">
    <div class="field">
      <label class="q" for="login">Логін</label>
      <input type="text" id="login" name="login" required>
    </div>
    <div class="field">
      <label class="q" for="password">Пароль</label>
      <input type="password" id="password" name="password" required>
    </div>
    <?php if ($loginError): ?><div class="err" style="margin-bottom: 12px;"><?= e($loginError) ?></div><?php endif; ?>
    <button type="submit" class="btn">Увійти</button>
  </form>

<?php else: $surveys = load_surveys(); ?>

  <h2 style="color: #00e5ff; margin-top: 0;">Відповіді на анкету (<?= count($surveys) ?>)</h2>
  <p style="font-size: 14px;">Ви увійшли як <b><?= e(ADMIN_LOGIN) ?></b> о <?= e($_SESSION['login_time']) ?>.
    <a href="admin.php?export=1" style="color: #00e5ff;">Експорт у CSV</a> |
    <a href="admin.php?logout=1" style="color: #00e5ff;">Вийти</a></p>
  <?php if ($message): ?><p class="ok"><?= e($message) ?></p><?php endif; ?>

  <?php if (!$surveys): ?>
    <p>Відповідей ще немає.</p>
  <?php else: ?>
  <div style="overflow-x: auto;">
  <table>
    <tr>
      <th>Дата і час</th><th>Ім'я</th><th>Email</th>
      <?php foreach ($QUESTIONS as $q): ?><th><?= e($q['text']) ?></th><?php endforeach; ?>
      <th></th>
    </tr>
    <?php foreach ($surveys as $s): ?>
    <tr>
      <td><?= e($s['submitted_at']) ?></td>
      <td><?= e($s['name']) ?></td>
      <td><?= e($s['email']) ?></td>
      <?php foreach ($QUESTIONS as $key => $q): ?>
        <td><?= e(isset($s['answers'][$key]) ? answer_text($s['answers'][$key]['answer']) : '') ?></td>
      <?php endforeach; ?>
      <td>
        <form method="post" action="admin.php" onsubmit="return confirm('Видалити цю відповідь?');">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="file" value="<?= e($s['file']) ?>">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <button type="submit" class="btn small danger">Видалити</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
  </div>
  <?php endif; ?>

<?php endif; ?>

<?php render_footer(); ?>
