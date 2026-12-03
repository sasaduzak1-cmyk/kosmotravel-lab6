<?php
require_once __DIR__ . '/functions.php';

$errors = [];
$submittedAt = null;

// Обробка надісланої форми (метод POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    list($data, $errors) = validate_survey($_POST, $QUESTIONS);
    if (!$errors) {
        $submittedAt = save_survey($data);
    }
}

render_header('Анкета', 'Опитування: космічний туризм', 'survey.php');
?>

<h2 style="color: #00e5ff; margin-top: 0;">Анкета «Космічний туризм»</h2>

<?php if ($submittedAt): ?>

  <div class="ok">
    <h3 style="margin-top: 0; color: #3fb950;">Дякуємо, <?= e($data['name']) ?>!</h3>
    <p style="margin-bottom: 0;">Вашу відповідь збережено.<br>
      Дата заповнення форми: <b><?= $submittedAt->format('d.m.Y') ?></b><br>
      Час заповнення форми: <b><?= $submittedAt->format('H:i:s') ?></b></p>
  </div>
  <p><a href="survey.php" style="color: #00e5ff;">Заповнити ще раз</a> | <a href="index.html" style="color: #00e5ff;">На головну</a></p>

<?php else: ?>

  <p style="line-height: 1.6; font-size: 14px;">Допоможіть нам зробити космічні подорожі кращими — дайте відповідь на кілька запитань.</p>

  <form method="post" action="survey.php" novalidate>
    <div class="field">
      <label class="q" for="name">Ваше ім'я</label>
      <input type="text" id="name" name="name" maxlength="100" required value="<?= e(old('name')) ?>">
      <?php if (isset($errors['name'])): ?><div class="err"><?= e($errors['name']) ?></div><?php endif; ?>
    </div>

    <div class="field">
      <label class="q" for="email">Ваш email</label>
      <input type="email" id="email" name="email" required value="<?= e(old('email')) ?>">
      <?php if (isset($errors['email'])): ?><div class="err"><?= e($errors['email']) ?></div><?php endif; ?>
    </div>

    <?php $n = 1; foreach ($QUESTIONS as $key => $q): ?>
    <div class="field">
      <label class="q"><?= $n++ ?>. <?= e($q['text']) ?></label>

      <?php if ($q['type'] === 'radio'): ?>
        <?php foreach ($q['options'] as $opt): ?>
          <label class="opt"><input type="radio" name="<?= $key ?>" value="<?= e($opt) ?>" <?= old($key) === $opt ? 'checked' : '' ?>> <?= e($opt) ?></label>
        <?php endforeach; ?>

      <?php elseif ($q['type'] === 'checkbox'): ?>
        <?php $checked = (array)old($key, []); foreach ($q['options'] as $opt): ?>
          <label class="opt"><input type="checkbox" name="<?= $key ?>[]" value="<?= e($opt) ?>" <?= in_array($opt, $checked, true) ? 'checked' : '' ?>> <?= e($opt) ?></label>
        <?php endforeach; ?>

      <?php elseif ($q['type'] === 'select'): ?>
        <select name="<?= $key ?>">
          <option value="">— оберіть —</option>
          <?php foreach ($q['options'] as $opt): ?>
            <option value="<?= e($opt) ?>" <?= old($key) === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
          <?php endforeach; ?>
        </select>

      <?php else: ?>
        <textarea name="<?= $key ?>" rows="4" maxlength="1000"><?= e(old($key)) ?></textarea>
      <?php endif; ?>

      <?php if (isset($errors[$key])): ?><div class="err"><?= e($errors[$key]) ?></div><?php endif; ?>
    </div>
    <?php endforeach; ?>

    <button type="submit" class="btn">Надіслати відповідь</button>
  </form>

<?php endif; ?>

<?php render_footer(); ?>
