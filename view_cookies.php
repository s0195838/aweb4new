<?php
// Просмотр всех анкет из Cookies (ЛР4)

function getAllApplications() {
    if (isset($_COOKIE['all_applications'])) {
        $apps = json_decode($_COOKIE['all_applications'], true);
        return is_array($apps) ? $apps : [];
    }
    return [];
}

$applications = getAllApplications();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>ЛР4 — Все анкеты (Cookies)</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 40px 20px;
        }
        .container { max-width: 1000px; margin: 0 auto; }
        .header {
            background: white;
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .header h1 { color: #333; margin-bottom: 10px; }
        .header a {
            display: inline-block;
            margin-top: 15px;
            padding: 10px 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 8px;
        }
        .card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 10px;
            margin-bottom: 15px;
            flex-wrap: wrap;
        }
        .card-header h3 { color: #667eea; }
        .id { background: #667eea; color: white; padding: 4px 12px; border-radius: 20px; font-size: 12px; }
        .info-row { margin-bottom: 10px; }
        .info-label { font-weight: 600; color: #555; width: 120px; display: inline-block; }
        .badge {
            display: inline-block;
            background: #e8f0fe;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 12px;
            margin: 2px;
        }
        .empty { text-align: center; padding: 40px; color: #888; }
        hr { margin: 10px 0; }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1>📋 Все анкеты (Cookies)</h1>
        <p>Лабораторная работа №4 — данные хранятся в браузере</p>
        <p>Всего: <?= count($applications) ?></p>
        <a href="anketa.php">➕ Заполнить новую анкету</a>
    </div>

    <?php if (empty($applications)): ?>
        <div class="card empty">
            <p>😕 Нет сохранённых анкет</p>
            <a href="anketa.php">Создать первую анкету</a>
        </div>
    <?php else: ?>
        <?php foreach ($applications as $app): ?>
            <div class="card">
                <div class="card-header">
                    <h3>📌 <?= htmlspecialchars($app['full_name'] ?? '—') ?></h3>
                    <span class="id">ID: <?= htmlspecialchars(substr($app['id'] ?? '', -8)) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">📞 Телефон:</span> <?= htmlspecialchars($app['phone'] ?? '—') ?>
                </div>
                <div class="info-row">
                    <span class="info-label">✉️ Email:</span> <?= htmlspecialchars($app['email'] ?? '—') ?>
                </div>
                <div class="info-row">
                    <span class="info-label">🎂 Дата рождения:</span> <?= htmlspecialchars($app['birth_date'] ?? '—') ?>
                </div>
                <div class="info-row">
                    <span class="info-label">👤 Пол:</span> <?= ($app['gender'] ?? '') == 'male' ? 'Мужской' : 'Женский' ?>
                </div>
                <div class="info-row">
                    <span class="info-label">💻 Языки:</span>
                    <?php 
                    $langs = explode(', ', $app['languages_display'] ?? '');
                    foreach ($langs as $lang):
                        if (!empty($lang)):
                    ?>
                        <span class="badge"><?= htmlspecialchars($lang) ?></span>
                    <?php 
                        endif;
                    endforeach;
                    ?>
                </div>
                <div class="info-row">
                    <span class="info-label">⚡ Опыт:</span>
                    <?php
                    $expMap = ['0-1'=>'Нет опыта','1-3'=>'Начинающий','3-5'=>'Уверенный','5-10'=>'Опытный','10+'=>'Эксперт'];
                    echo htmlspecialchars($expMap[$app['experience'] ?? ''] ?? $app['experience'] ?? '—');
                    ?>
                </div>
                <?php if (!empty($app['about'])): ?>
                    <div class="info-row">
                        <span class="info-label">📝 О себе:</span> <?= nl2br(htmlspecialchars(substr($app['about'], 0, 150))) ?>
                    </div>
                <?php endif; ?>
                <div class="info-row">
                    <span class="info-label">📅 Создано:</span> <?= htmlspecialchars($app['created_at'] ?? '—') ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
</body>
</html>

