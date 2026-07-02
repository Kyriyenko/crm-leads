# CRM Leads & Calls API

Тестове завдання на Laravel, невеликий API для лідів та дзвінків. Код застосунку лежить у `src/`.

## Стек

Laravel 13, PHP 8.3, MySQL 8.4, Docker (nginx + php-fpm).

## Запуск

```bash
docker compose up -d
docker compose exec app php artisan migrate
```

API доступне на `http://localhost:8081/api`.

## Ендпоінти

- `POST /api/leads` створює ліда (`name`, `phone`)
- `POST /api/leads/{lead}/calls` додає дзвінок (`duration`, `result`, `manager_id`)
- `GET /api/managers/{manager}/leads` повертає список лідів менеджера з `calls_count` та `total_call_duration`

## Тести

```bash
docker compose exec app php artisan test
```

## Де бізнес-логіка

Вся логіка зміни статусу ліда (перший дзвінок переводить його в in_progress, менеджер призначається автоматично, success переводить у won, три no_answer підряд переводять у lost) винесена в окремий сервіс `app/Services/LeadCallService.php`, який явно викликається з `CallController`. Поля `status` та `manager_id` прибрані з `$fillable` у моделі Lead, тому змінити їх напряму через API неможливо, тільки через сервіс. Всі ці сценарії перевірені feature-тестами в `tests/Feature/CallApiTest.php`.

## Що можна покращити

Manager_id передається на кожному дзвінку, але не зберігається в таблиці calls, бо в умові завдання його немає серед полів Call. Через це немає історії, хто саме дзвонив кожен раз, зберігається тільки перше призначення на ліда. Окремого ендпоінта для створення менеджерів немає, бо в завданні його не просили, зараз їх додають напряму в базу. Ще варто додати пагінацію в список лідів менеджера і rate limiting на ендпоінти запису, якщо проєкт піде далі тестового завдання.
