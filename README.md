# HamStore — Laravel API

Бэкенд интернет-магазина. Пет-проект, на котором я разбираю реальные задачи e-commerce: авторизацию, работу с заказами и приём оплаты.

- Фронтенд (Next.js): [code-hamster-09/ham-store](https://github.com/code-hamster-09/ham-store) · демо: [ham-store.vercel.app](https://ham-store.vercel.app)

## Стек

- PHP 8.4, Laravel 13, Laravel Sanctum
- PostgreSQL 16
- Очереди Laravel (драйвер database)
- Docker (php-fpm, nginx, postgres)

## Реализовано

- **Авторизация** через Sanctum-токены: регистрация, логин, выход с текущего или со всех устройств.
- **Товары**: CRUD с бренд-, категорийными и цветовыми связями. Изменять и удалять товар может только его продавец. Удаление мягкое (soft delete), поэтому старые заказы не ломаются.
- **Корзина**: CRUD позиций с проверкой владельца. Уникальность позиции задаётся связкой товар + цвет.
- **Оформление заказа (checkout)** в одной транзакции:
  - строки товаров блокируются `lockForUpdate` в порядке id, чтобы два покупателя не купили последний товар и не поймали дедлок;
  - проверка остатков, списание stock, очистка корзины — всё или ничего;
  - в позиции заказа сохраняется снимок названия и цены со скидкой на момент покупки.
- **Оплата**:
  - провайдер подключён через интерфейс `PaymentGateway` и DI-контейнер, новый провайдер добавляется без правок бизнес-логики;
  - тестовый провайдер FakePay: страница оплаты и отправка подписанного вебхука;
  - вебхук проверяет HMAC-подпись через `hash_equals`;
  - идемпотентность: строка платежа блокируется `lockForUpdate`, повторно проверяется статус, сверяется сумма;
  - деньги хранятся целым числом в минимальных единицах.
- **Очереди**: уведомление об оплате уходит в фоне через job. Задание ставится только после коммита транзакции (`afterCommit`), с повторами и экспоненциальным backoff.

## В планах

- Сверка зависших платежей по расписанию (Scheduler)
- API Resources для ответов
- Кэш и Redis
- Feature-тесты вебхука, checkout и корзины

## Запуск

```bash
git clone https://github.com/code-hamster-09/hamstore_laravel.git
cd hamstore_laravel
cp .env.example .env   # БД уже настроена под docker, задай FAKEPAY_SECRET

docker compose -f docker/docker-compose.yml up -d --build
docker compose -f docker/docker-compose.yml exec app composer install
docker compose -f docker/docker-compose.yml exec app php artisan key:generate
docker compose -f docker/docker-compose.yml exec app php artisan migrate --seed

# worker для очередей (уведомления об оплате)
docker compose -f docker/docker-compose.yml exec app php artisan queue:work
```

API доступно на `http://localhost:8080/api`.

## Основные эндпоинты

| Метод | Путь | Доступ |
|---|---|---|
| POST | `/api/auth/register`, `/api/auth/login` | публичный |
| POST | `/api/auth/logout`, `/api/auth/logoutAll` | токен |
| GET | `/api/products`, `/api/products/{id}` | публичный |
| POST / PUT / DELETE | `/api/products`, `/api/products/{id}` | токен, только продавец |
| GET / POST / PATCH / DELETE | `/api/cart-items` | токен, только владелец |
| POST | `/api/orders` | токен, заказ из корзины |
| POST | `/api/orders/{order}/pay` | токен, только владелец |
| GET / POST | `/fakepay/{paymentId}` | страница тестовой оплаты |
| POST | `/api/webhooks/fakepay` | подпись HMAC |
