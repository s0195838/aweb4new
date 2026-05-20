<?php
// Задание 4: Валидация формы с использованием Cookies + список анкет
// Отдельная анкета для регистрации на курс "Веб-разработчик"

// Поля с правилами валидации
$fields = [
    'full_name' => [
        'label' => 'ФИО',
        'required' => true,
        'regex' => '/^[a-zA-Zа-яА-ЯёЁ\s\-]{2,150}$/u',
        'error' => 'Только буквы, пробелы и дефисы, от 2 до 150 символов.',
        'placeholder' => 'Иванов Иван Иванович'
    ],
    'phone' => [
        'label' => 'Телефон',
        'required' => true,
        'regex' => '/^[\+\d\s\-\(\)]{7,20}$/',
        'error' => 'От 7 до 20 символов (цифры, +, -, пробелы, скобки).',
        'placeholder' => '+7 (999) 123-45-67'
    ],
    'email' => [
        'label' => 'E-mail',
        'required' => true,
        'regex' => '/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/',
        'error' => 'Некорректный email адрес.',
        'placeholder' => 'ivanov@example.com'
    ],
    'birth_date' => [
        'label' => 'Дата рождения',
        'required' => true,
        'regex' => '/^\d{4}-\d{2}-\d{2}$/',
        'validate_extra' => 'checkBirthDate',
        'error' => 'Дата рождения не может быть в будущем.',
        'placeholder' => 'ГГГГ-ММ-ДД'
    ],
    'gender' => [
        'label' => 'Пол',
        'required' => true,
        'regex' => '/^(male|female)$/',
        'error' => 'Выберите пол.',
        'type' => 'radio'
    ],
    'programming_languages' => [
        'label' => 'Языки программирования',
        'required' => true,
        'is_array' => true,
        'error' => 'Выберите хотя бы один язык программирования.',
        'options' => ['PHP', 'Python', 'JavaScript', 'Java', 'C++', 'Go', 'Ruby', 'Swift', 'Kotlin', 'TypeScript']
    ],
    'experience' => [
        'label' => 'Опыт работы',
        'required' => true,
        'regex' => '/^(0-1|1-3|3-5|5-10|10\+)$/',
        'error' => 'Выберите опыт работы.',
        'type' => 'select'
    ],
    'about' => [
        'label' => 'О себе',
        'required' => false,
        'regex' => '/^.{0,5000}$/s',
        'error' => 'Не более 5000 символов.',
        'placeholder' => 'Расскажите о своих проектах и достижениях...',
        'type' => 'textarea'
    ],
    'contract_accepted' => [
        'label' => 'Согласие с условиями',
        'required' => true,
        'regex' => '/^1$/',
        'error' => 'Необходимо принять условия обработки данных.',
        'type' => 'checkbox'
    ]
];

// Дополнительная проверка даты рождения
function checkBirthDate($value) {
    $date = DateTime::createFromFormat('Y-m-d', $value);
    if (!$date || $date->format('Y-m-d') !== $value) return false;
    return $date <= new DateTime();
}

// Функция для получения всех анкет из Cookies
function getAllApplications() {
    $applications = [];
    if (isset($_COOKIE['all_applications'])) {
        $applications = json_decode($_COOKIE['all_applications'], true);
        if (!is_array($applications)) {
            $applications = [];
        }
    }
    return $applications;
}

// Функция для сохранения анкеты в список
function saveApplication($data) {
    $applications = getAllApplications();
    
    // Добавляем ID и дату создания
    $data['id'] = time() . '_' . rand(1000, 9999);
    $data['created_at'] = date('Y-m-d H:i:s');
    $data['languages_display'] = is_array($data['programming_languages']) 
        ? implode(', ', $data['programming_languages']) 
        : $data['programming_languages'];
    
    // Добавляем в начало массива (свежие сверху)
    array_unshift($applications, $data);
    
    // Ограничиваем количество анкет (последние 50)
    $applications = array_slice($applications, 0, 50);
    
    // Сохраняем в Cookie на 1 год
    setcookie('all_applications', json_encode($applications), time() + 365 * 24 * 3600, '/');
    
    return true;
}

// Получение сохранённых значений из Cookies (успешные данные на 1 год для текущей формы)
$cookieValues = [];
foreach ($fields as $fieldName => $fieldInfo) {
    if (isset($_COOKIE[$fieldName]) && $fieldName !== 'all_applications') {
        if ($fieldInfo['is_array'] ?? false) {
            $cookieValues[$fieldName] = explode(',', $_COOKIE[$fieldName]);
        } else {
            $cookieValues[$fieldName] = $_COOKIE[$fieldName];
        }
    }
}

// Обработка POST-запроса
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData = [];
    $errors = [];
    $errorFields = [];

    // Сбор данных
    foreach ($fields as $fieldName => $fieldInfo) {
        if ($fieldInfo['is_array'] ?? false) {
            $formData[$fieldName] = $_POST[$fieldName] ?? [];
        } else {
            $formData[$fieldName] = trim($_POST[$fieldName] ?? '');
        }
    }

    // Валидация
    foreach ($fields as $fieldName => $fieldInfo) {
        $value = $formData[$fieldName];
        $isRequired = $fieldInfo['required'] ?? false;
        $isArray = $fieldInfo['is_array'] ?? false;

        // Проверка на пустоту обязательных полей
        if ($isRequired) {
            if ($isArray) {
                if (empty($value)) {
                    $errors[$fieldName] = 'Поле обязательно для заполнения.';
                    $errorFields[] = $fieldName;
                    continue;
                }
            } else {
                if ($value === '') {
                    $errors[$fieldName] = 'Поле обязательно для заполнения.';
                    $errorFields[] = $fieldName;
                    continue;
                }
            }
        }

        // Для необязательных пустых — пропускаем regex
        if (!$isRequired && $value === '') {
            continue;
        }

        // Валидация массива языков
        if ($isArray) {
            $valid = true;
            foreach ($value as $lang) {
                if (!in_array($lang, $fieldInfo['options'])) {
                    $valid = false;
                    break;
                }
            }
            if (!$valid || empty($value)) {
                $errors[$fieldName] = $fieldInfo['error'];
                $errorFields[] = $fieldName;
            }
            continue;
        }

        // Обычная regex-валидация
        if (isset($fieldInfo['regex']) && !preg_match($fieldInfo['regex'], $value)) {
            $errors[$fieldName] = $fieldInfo['error'];
            $errorFields[] = $fieldName;
            continue;
        }

        // Дополнительная проверка (дата)
        if (isset($fieldInfo['validate_extra'])) {
            $extraCheck = $fieldInfo['validate_extra']($value);
            if (!$extraCheck) {
                $errors[$fieldName] = $fieldInfo['error'];
                $errorFields[] = $fieldName;
            }
        }
    }

    // Если есть ошибки — сохраняем в Cookies (до конца сессии) и редиректим GET
    if (!empty($errors)) {
        $errorData = [
            'errors' => $errors,
            'errorFields' => $errorFields,
            'oldData' => $formData
        ];
        setcookie('form_errors', json_encode($errorData), 0, '/');
        header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
        exit;
    }

    // Успех: сохраняем данные в Cookies на 1 год для подстановки в форму
    foreach ($formData as $fieldName => $value) {
        if (is_array($value)) {
            setcookie($fieldName, implode(',', $value), time() + 365 * 24 * 3600, '/');
        } else {
            setcookie($fieldName, $value, time() + 365 * 24 * 3600, '/');
        }
    }
    
    // Сохраняем анкету в общий список
    saveApplication($formData);
    
    // Удаляем куки ошибок, если были
    setcookie('form_errors', '', time() - 3600, '/');

    // Редирект GET, чтобы не было повторной отправки
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
    exit;
}

// GET-запрос: проверяем наличие ошибок в Cookies
$showErrors = [];
$showErrorFields = [];
$showOldData = [];
if (isset($_COOKIE['form_errors'])) {
    $errorData = json_decode($_COOKIE['form_errors'], true);
    if ($errorData) {
        $showErrors = $errorData['errors'] ?? [];
        $showErrorFields = $errorData['errorFields'] ?? [];
        $showOldData = $errorData['oldData'] ?? [];
    }
    // Удаляем куки ошибок после использования
    setcookie('form_errors', '', time() - 3600, '/');
}

// Определяем значения для полей (приоритет: старые ошибочные > Cookies > пусто)
$fieldValues = [];
foreach ($fields as $fieldName => $fieldInfo) {
    if (isset($showOldData[$fieldName])) {
        $fieldValues[$fieldName] = $showOldData[$fieldName];
    } elseif (isset($cookieValues[$fieldName])) {
        $fieldValues[$fieldName] = $cookieValues[$fieldName];
    } else {
        $fieldValues[$fieldName] = ($fieldInfo['is_array'] ?? false) ? [] : '';
    }
}

$hasCookies = !empty($cookieValues);
$allApplications = getAllApplications();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ЛР4 — Анкета с Cookies и списком анкет</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 40px 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .split-layout {
            display: flex;
            gap: 30px;
            flex-wrap: wrap;
        }

        .form-section {
            flex: 1;
            min-width: 350px;
        }

        .list-section {
            flex: 1;
            min-width: 400px;
        }

        .form-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
            position: sticky;
            top: 20px;
        }

        .list-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
            max-height: 800px;
            overflow-y: auto;
        }

        .form-header, .list-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            text-align: center;
        }

        .form-header h1 {
            font-size: 1.5rem;
            margin-bottom: 5px;
        }

        .list-header h2 {
            font-size: 1.3rem;
        }

        .form-body {
            padding: 25px;
        }

        .list-body {
            padding: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: #333;
            font-size: 0.9rem;
        }

        .required:after {
            content: " *";
            color: red;
        }

        input[type="text"],
        input[type="tel"],
        input[type="email"],
        input[type="date"],
        select,
        textarea {
            width: 100%;
            padding: 10px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
            font-family: inherit;
        }

        input:focus,
        select:focus,
        textarea:focus {
            outline: none;
            border-color: #667eea;
        }

        input.error-input,
        select.error-input,
        textarea.error-input {
            border-color: #dc3545;
            background-color: #fff8f8;
        }

        .radio-group {
            display: flex;
            gap: 20px;
            margin-top: 8px;
        }

        .radio-group label {
            display: inline-flex;
            align-items: center;
            font-weight: normal;
            margin-bottom: 0;
        }

        .radio-group input {
            width: auto;
            margin-right: 8px;
        }

        select[multiple] {
            height: 120px;
        }

        .checkbox-group {
            margin: 15px 0;
        }

        .checkbox-group label {
            display: inline-flex;
            align-items: center;
            font-weight: normal;
        }

        .checkbox-group input {
            margin-right: 10px;
            width: auto;
        }

        button {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
        }

        button:hover {
            transform: translateY(-2px);
        }

        .alert {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .global-errors {
            background: #f8d7da;
            border-left: 4px solid #dc3545;
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 8px;
            font-size: 14px;
        }

        .global-errors ul {
            margin-top: 8px;
            margin-left: 20px;
        }

        .error-message {
            color: #dc3545;
            font-size: 0.8em;
            margin-top: 5px;
        }

        small {
            color: #666;
            font-size: 0.75em;
            display: block;
            margin-top: 5px;
        }

        .application-item {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 15px;
            border-left: 4px solid #667eea;
            transition: transform 0.2s;
        }

        .application-item:hover {
            transform: translateX(5px);
            background: #f0f2f5;
        }

        .app-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
            flex-wrap: wrap;
            gap: 10px;
        }

        .app-name {
            font-size: 1.1rem;
            font-weight: bold;
            color: #333;
        }

        .app-id {
            font-size: 0.75rem;
            color: #888;
            background: #e9ecef;
            padding: 2px 8px;
            border-radius: 20px;
        }

        .app-date {
            font-size: 0.75rem;
            color: #888;
        }

        .app-field {
            margin: 8px 0;
            font-size: 0.85rem;
        }

        .app-label {
            font-weight: 600;
            color: #555;
            width: 100px;
            display: inline-block;
        }

        .app-value {
            color: #333;
        }

        .languages-badge {
            display: inline-block;
            background: #e8f0fe;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 0.75rem;
            margin: 2px;
        }

        .empty-list {
            text-align: center;
            padding: 40px;
            color: #888;
        }

        .btn-link {
            display: inline-block;
            margin-top: 15px;
            padding: 8px 16px;
            background: #6c757d;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-size: 0.85rem;
            text-align: center;
        }

        hr {
            margin: 15px 0;
            border: none;
            border-top: 1px solid #e0e0e0;
        }

        @media (max-width: 900px) {
            .split-layout {
                flex-direction: column;
            }
            .form-card {
                position: static;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="split-layout">
        <!-- ЛЕВАЯ КОЛОНКА: ФОРМА -->
        <div class="form-section">
            <div class="form-card">
                <div class="form-header">
                    <h1>📝 Заполнить анкету</h1>
                    <p style="font-size: 0.8rem;">Курс "Веб-разработчик"</p>
                </div>
                <div class="form-body">

                    <?php if ($hasCookies && empty($showErrors) && empty($_POST)): ?>
                        <div class="alert alert-success">
                            ✨ Ваши данные подставлены из Cookies
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($showErrors)): ?>
                        <div class="global-errors">
                            <strong>⚠️ Исправьте ошибки:</strong>
                            <ul>
                                <?php foreach ($showErrors as $field => $message): ?>
                                    <li><strong><?= htmlspecialchars($fields[$field]['label']) ?>:</strong> <?= htmlspecialchars($message) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <div class="form-group">
                            <label class="required"><?= htmlspecialchars($fields['full_name']['label']) ?></label>
                            <input type="text" name="full_name" value="<?= htmlspecialchars($fieldValues['full_name'] ?? '') ?>"
                                   placeholder="<?= htmlspecialchars($fields['full_name']['placeholder']) ?>"
                                   class="<?= in_array('full_name', $showErrorFields) ? 'error-input' : '' ?>">
                            <?php if (isset($showErrors['full_name'])): ?>
                                <div class="error-message"><?= htmlspecialchars($showErrors['full_name']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label class="required"><?= htmlspecialchars($fields['phone']['label']) ?></label>
                            <input type="tel" name="phone" value="<?= htmlspecialchars($fieldValues['phone'] ?? '') ?>"
                                   placeholder="<?= htmlspecialchars($fields['phone']['placeholder']) ?>"
                                   class="<?= in_array('phone', $showErrorFields) ? 'error-input' : '' ?>">
                            <?php if (isset($showErrors['phone'])): ?>
                                <div class="error-message"><?= htmlspecialchars($showErrors['phone']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label class="required"><?= htmlspecialchars($fields['email']['label']) ?></label>
                            <input type="email" name="email" value="<?= htmlspecialchars($fieldValues['email'] ?? '') ?>"
                                   placeholder="<?= htmlspecialchars($fields['email']['placeholder']) ?>"
                                   class="<?= in_array('email', $showErrorFields) ? 'error-input' : '' ?>">
                            <?php if (isset($showErrors['email'])): ?>
                                <div class="error-message"><?= htmlspecialchars($showErrors['email']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label class="required"><?= htmlspecialchars($fields['birth_date']['label']) ?></label>
                            <input type="date" name="birth_date" value="<?= htmlspecialchars($fieldValues['birth_date'] ?? '') ?>"
                                   class="<?= in_array('birth_date', $showErrorFields) ? 'error-input' : '' ?>">
                            <?php if (isset($showErrors['birth_date'])): ?>
                                <div class="error-message"><?= htmlspecialchars($showErrors['birth_date']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label class="required"><?= htmlspecialchars($fields['gender']['label']) ?></label>
                            <div class="radio-group">
                                <label><input type="radio" name="gender" value="male" <?= ($fieldValues['gender'] ?? '') == 'male' ? 'checked' : '' ?>> Мужской</label>
                                <label><input type="radio" name="gender" value="female" <?= ($fieldValues['gender'] ?? '') == 'female' ? 'checked' : '' ?>> Женский</label>
                            </div>
                            <?php if (isset($showErrors['gender'])): ?>
                                <div class="error-message"><?= htmlspecialchars($showErrors['gender']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label class="required"><?= htmlspecialchars($fields['programming_languages']['label']) ?></label>
                            <select name="programming_languages[]" multiple class="<?= in_array('programming_languages', $showErrorFields) ? 'error-input' : '' ?>">
                                <?php foreach ($fields['programming_languages']['options'] as $lang): ?>
                                    <?php $selected = in_array($lang, $fieldValues['programming_languages'] ?? []) ? 'selected' : ''; ?>
                                    <option value="<?= htmlspecialchars($lang) ?>" <?= $selected ?>><?= htmlspecialchars($lang) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <small>Ctrl + клик для выбора нескольких</small>
                            <?php if (isset($showErrors['programming_languages'])): ?>
                                <div class="error-message"><?= htmlspecialchars($showErrors['programming_languages']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label class="required"><?= htmlspecialchars($fields['experience']['label']) ?></label>
                            <select name="experience" class="<?= in_array('experience', $showErrorFields) ? 'error-input' : '' ?>">
                                <option value="">Выберите опыт</option>
                                <option value="0-1" <?= ($fieldValues['experience'] ?? '') == '0-1' ? 'selected' : '' ?>>Нет опыта (0-1 год)</option>
                                <option value="1-3" <?= ($fieldValues['experience'] ?? '') == '1-3' ? 'selected' : '' ?>>Начинающий (1-3 года)</option>
                                <option value="3-5" <?= ($fieldValues['experience'] ?? '') == '3-5' ? 'selected' : '' ?>>Уверенный (3-5 лет)</option>
                                <option value="5-10" <?= ($fieldValues['experience'] ?? '') == '5-10' ? 'selected' : '' ?>>Опытный (5-10 лет)</option>
                                <option value="10+" <?= ($fieldValues['experience'] ?? '') == '10+' ? 'selected' : '' ?>>Эксперт (10+ лет)</option>
                            </select>
                            <?php if (isset($showErrors['experience'])): ?>
                                <div class="error-message"><?= htmlspecialchars($showErrors['experience']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label><?= htmlspecialchars($fields['about']['label']) ?></label>
                            <textarea name="about" rows="4" placeholder="<?= htmlspecialchars($fields['about']['placeholder']) ?>"
                                      class="<?= in_array('about', $showErrorFields) ? 'error-input' : '' ?>"><?= htmlspecialchars($fieldValues['about'] ?? '') ?></textarea>
                            <?php if (isset($showErrors['about'])): ?>
                                <div class="error-message"><?= htmlspecialchars($showErrors['about']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="checkbox-group">
                            <label>
                                <input type="checkbox" name="contract_accepted" value="1" <?= ($fieldValues['contract_accepted'] ?? '') == '1' ? 'checked' : '' ?>>
                                Я принимаю условия обработки персональных данных
                            </label>
                            <?php if (isset($showErrors['contract_accepted'])): ?>
                                <div class="error-message"><?= htmlspecialchars($showErrors['contract_accepted']) ?></div>
                            <?php endif; ?>
                        </div>

                        <button type="submit">✉️ Отправить заявку</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- ПРАВАЯ КОЛОНКА: СПИСОК АНКЕТ -->
        <div class="list-section">
            <div class="list-card">
                <div class="list-header">
                    <h2>📋 Сохранённые анкеты</h2>
                    <p style="font-size: 0.8rem;">Всего: <?= count($allApplications) ?></p>
                </div>
                <div class="list-body">
                    <?php if (empty($allApplications)): ?>
                        <div class="empty-list">
                            <p>😕 Нет сохранённых анкет</p>
                            <p style="font-size: 0.8rem;">Заполните форму слева — анкета появится здесь</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($allApplications as $app): ?>
                            <div class="application-item">
                                <div class="app-header">
                                    <span class="app-name"><?= htmlspecialchars($app['full_name'] ?? '—') ?></span>
                                    <span class="app-id">ID: <?= htmlspecialchars(substr($app['id'] ?? '', -8)) ?></span>
                                </div>
                                <div class="app-date">📅 <?= htmlspecialchars($app['created_at'] ?? '—') ?></div>
                                <hr>
                                <div class="app-field">
                                    <span class="app-label">📞 Телефон:</span>
                                    <span class="app-value"><?= htmlspecialchars($app['phone'] ?? '—') ?></span>
                                </div>
                                <div class="app-field">
                                    <span class="app-label">✉️ Email:</span>
                                    <span class="app-value"><?= htmlspecialchars($app['email'] ?? '—') ?></span>
                                </div>
                                <div class="app-field">
                                    <span class="app-label">🎂 Дата рождения:</span>
                                    <span class="app-value"><?= htmlspecialchars($app['birth_date'] ?? '—') ?></span>
                                </div>
                                <div class="app-field">
                                    <span class="app-label">👤 Пол:</span>
                                    <span class="app-value"><?= ($app['gender'] ?? '') == 'male' ? 'Мужской' : 'Женский' ?></span>
                                </div>
                                <div class="app-field">
                                    <span class="app-label">💻 Языки:</span>
                                    <span class="app-value">
                                        <?php 
                                        $langs = explode(', ', $app['languages_display'] ?? '');
                                        foreach ($langs as $lang):
                                            if (!empty($lang)):
                                        ?>
                                            <span class="languages-badge"><?= htmlspecialchars($lang) ?></span>
                                        <?php 
                                            endif;
                                        endforeach;
                                        ?>
                                    </span>
                                </div>
                                <div class="app-field">
                                    <span class="app-label">⚡ Опыт:</span>
                                    <span class="app-value">
                                        <?php
                                        $expMap = [
                                            '0-1' => 'Нет опыта (0-1 год)',
                                            '1-3' => 'Начинающий (1-3 года)',
                                            '3-5' => 'Уверенный (3-5 лет)',
                                            '5-10' => 'Опытный (5-10 лет)',
                                            '10+' => 'Эксперт (10+ лет)'
                                        ];
                                        echo htmlspecialchars($expMap[$app['experience'] ?? ''] ?? $app['experience'] ?? '—');
                                        ?>
                                    </span>
                                </div>
                                <?php if (!empty($app['about'])): ?>
                                    <div class="app-field">
                                        <span class="app-label">📝 О себе:</span>
                                        <span class="app-value"><?= nl2br(htmlspecialchars(substr($app['about'], 0, 100))) ?><?= strlen($app['about'] ?? '') > 100 ? '...' : '' ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>