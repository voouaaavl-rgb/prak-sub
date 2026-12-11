# WorldSkills Event Platform

## Запуск в OSPanel 6 (PHP 8.2+)
1. Распакуйте папку в `OSPanel\home\worldskills.local`.
2. Перезапустите OSPanel.
3. В меню проекта worldskills.local выберите PHP 8.3 и веб-сервер, нажмите «Включить модули проекта».
4. В «Модули» включите MySQL.
5. Кнопка запуска: «Открыть в браузере» в меню проекта (или START.bat).
   При первом открытии база создаётся и импортируется сама.

Если открылась ошибка расширения, включите `pdo_mysql`, `mbstring`, `openssl`, `fileinfo` в php.ini модуля.

## Вход организатора
demo1@worldskills.org / demopass1, demo2@worldskills.org / demopass2

## API
Базовый адрес `http://worldskills.local/api/v1`. Участник для проверки: lastname `Yakovich`, registration_code `35DGZX`.

Все события в дампе - 2019-2020 годов, поэтому `/events` вернёт пустой список.
Для демонстрации укажите в `.env` `UPCOMING_FROM=2019-01-01`.

## Допущения
- Для talk число участников = все регистрации на событие, для workshop = записавшиеся на сессию.
- Таблицы оценок: `database/ratings.sql` (API для оценок в задании не описан).
