<?php
// Образец настроек. На сервере файл inc/config.php создаёт GitHub Actions из секретов репозитория.
// Для ручной установки скопируйте этот файл в config.php и впишите данные базы с hoster.kz.
return [
    'db' => [
        'driver' => 'mysql',          // 'mysql' на хостинге, 'sqlite' для локальной проверки
        'host'   => 'localhost',
        'name'   => 'имя_базы',
        'user'   => 'пользователь_базы',
        'pass'   => 'пароль_базы',
        'sqlite' => __DIR__ . '/../../data/mstom.sqlite',
    ],
    'site_url' => 'https://mstom.kz', // адрес сайта без слэша в конце
];
