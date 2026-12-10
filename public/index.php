<?php

use App\Kernel;

// Подключаем автозагрузчик Composer и запуск Symfony Runtime.
require_once dirname(__DIR__).'/vendor/autoload_runtime.php';

// Создаём ядро приложения с настройками текущего окружения.
return static function (array $context) {
    return new Kernel($context['APP_ENV'], (bool) $context['APP_DEBUG']);
};
