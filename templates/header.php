<!DOCTYPE html>
<html lang="uk">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title) ?> — KosmoTravel</title>
  <style>
    .field { margin-bottom: 18px; }
    .field label.q { display: block; font-weight: bold; margin-bottom: 8px; color: #e6edf3; }
    .field input[type=text], .field input[type=email], .field input[type=password], .field select, .field textarea {
      width: 100%; box-sizing: border-box; padding: 9px 10px; background: #0a0e17; color: #e6edf3;
      border: 1px solid #0a8a99; border-radius: 6px; font-size: 14px; font-family: Arial, sans-serif;
    }
    .opt { display: block; margin: 4px 0; font-size: 14px; }
    .err { color: #ff7b72; font-size: 13px; margin-top: 4px; }
    .btn { background: #00e5ff; color: #0a0e17; border: 0; border-radius: 6px; padding: 10px 22px;
      font-weight: bold; font-size: 14px; cursor: pointer; }
    .btn.small { padding: 6px 12px; font-size: 13px; }
    .btn.danger { background: #ff7b72; }
    .ok { background: #0f2a22; border: 1px solid #3fb950; border-radius: 8px; padding: 15px 20px; }
    table { width: 100%; border-collapse: collapse; font-size: 13px; }
    th, td { border: 1px solid #22304a; padding: 7px; text-align: left; vertical-align: top; }
    th { background: #141b29; color: #00e5ff; }
  </style>
</head>
<body style="margin: 0; background: #0a0e17; color: #e6edf3; font-family: Arial, sans-serif;">

  <!-- Верхній колонтитул -->
  <div style="background: #0f1520;">
    <div style="text-align: center; padding: 25px 20px 20px 20px;">
      <div style="font-size: 28px; font-weight: bold; color: #00e5ff;">KosmoTravel</div>
      <p style="margin: 18px 0 0 0; font-size: 14px;"><?= e($subtitle) ?></p>
    </div>
    <nav style="background: #141b29; border-top: 2px solid #0a8a99; border-bottom: 1px solid #0a8a99; text-align: center; padding: 12px 0;">
      <ul style="list-style: none; margin: 0; padding: 0;">
        <?php foreach ($menu as $href => $label): ?>
        <li style="display: inline-block; margin: 0 14px;"><a href="<?= e($href) ?>" style="color: #00e5ff; text-decoration: none; font-weight: bold; font-size: 14px; padding-bottom: 4px; <?= $href === $active ? 'border-bottom: 2px solid #00e5ff;' : '' ?>"><?= e($label) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </nav>
  </div>

  <div style="max-width: 1000px; margin: 30px auto; padding: 0 20px;">
    <div style="background: #131a26; border-radius: 8px; padding: 25px 30px;">
