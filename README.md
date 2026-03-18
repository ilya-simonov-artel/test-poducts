## API сервиса управления заказами

Backend-сервис для интернет-магазина запчастей. Каталог товаров заполняется через сидер, CRUD товаров не реализуется.

## Стек

- PHP 8.4+, Laravel 12
- PostgreSQL, Redis
- Docker (app + nginx + postgres + redis)

## Быстрый старт (Docker)

```bash
docker compose up -d --build
docker compose exec app php artisan migrate --seed
```

Альтернативный вариант одной командой:

```bash
docker compose up -d --build && docker compose exec app php artisan migrate --seed
```

Приложение будет доступно на `http://localhost`.

При первом запуске через Docker ключ приложения (`APP_KEY`) генерируется автоматически, если поле пустое в `.env`.

## Конфигурация

- `ORDER_EXPORT_URL` — URL внешней системы для экспорта заказов (по умолчанию `https://httpbin.org/post`).
- `QUEUE_CONNECTION` — рекомендуется `redis`.
- `DB_CONNECTION` — `pgsql` для локального запуска.
- `CACHE_STORE` — рекомендуется `redis`.

## REST API `/api/v1`

### Товары

- `GET /products` — список товаров. Фильтры: `category_id`, `query` (по `name`/`sku`), `per_page`, `page`.

### Заказы

- `POST /orders` — создание заказа. Поля: `customer_id`, `items`.
- `GET /orders` — список заказов. Фильтры: `status`, `customer_id`, `date_from`, `date_to`, `per_page`, `page`.
- `GET /orders/{id}` — детали заказа.
- `PATCH /orders/{id}/status` — смена статуса.

Лимит на создание заказов: 10 запросов в минуту на IP.

## Очереди

При переходе заказа в `confirmed` диспатчится событие `OrderConfirmed`, слушатель ставит `ExportOrderJob` в очередь. Экспорт фиксируется в таблице `order_exports`.

## Кеширование

Список товаров кешируется через Redis (теги `products`) с инвалидацией при изменении товаров.

## Swagger

Автодокументация генерируется во время прогона тестов.

### Просмотр

- `http://localhost/docs` — страница документации.
- JSON складывается в `storage/documentation.json` и игнорируется в git.
- Для генерации (в том числе локально):

Тесты в Docker:

```bash
docker compose exec app php artisan test
```
