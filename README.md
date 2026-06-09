# Notification Service

Микросервис уведомлений: массовая **приоритизированная** рассылка SMS/Email с гарантиями доставки, идемпотентностью и автоматическими ретраями. Тестовое задание (PHP/Laravel).

Весь проект (БД, брокер, кэш, приложение, воркер, планировщик) поднимается **одной командой**:

```bash
docker compose up --build
```

После старта:

| Что | Адрес |
|---|---|
| API | `http://localhost:8080/api/v1` |
| Swagger / OpenAPI (Scramble) | `http://localhost:8080/docs/api` |
| RabbitMQ Management UI | `http://localhost:15672` (guest / guest) |
| Health | `http://localhost:8080/up` |

API защищён статичным bearer-токеном: `Authorization: Bearer local-dev-token`.

---

## Возможности (соответствие ТЗ)

- **Массовая рассылка** SMS/Email — один запрос разворачивается (fan-out) на массив получателей.
- **Приоритизация трафика** — транзакционные уведомления (коды, срочные изменения маршрутов) идут в очередь `high` и **обгоняют** маркетинг в очереди `default`.
- **Статусы доставки** — `queued → sent → delivered` / `rejected`, с историей переходов и API запроса по подписчику.
- **Надёжность** — durable-очереди RabbitMQ (персистентность), семантика **at-least-once** (ack только после успеха), **effectively-once** на уровне бизнес-логики (бонус), автоматический **retry** с backoff.
- **Идемпотентность** — заголовок `Idempotency-Key` защищает от дублей запросов (Redis + уникальный ключ в БД).
- **Контроль лимитов** — Redis-ограничитель на каждый шлюз.
- **Моки шлюзов** — внешние провайдеры заменены классами-заглушками.
- **Интеграционные тесты всей цепочки** + Docker + Swagger/Postman.

## Стек

PHP 8.4+ · Laravel 12 · PostgreSQL 18 · RabbitMQ 3 · Redis 7 · Docker.

---

## Поток обработки

```
POST /notifications ──► [Idempotency] ──► tx{ batch + N notifications(queued) } ──► publish afterCommit
        │                                                                              │
        └─ 202 {batch_id, accepted}                                      high │ default (durable)
                                                                               ▼
   worker: queue:work --queue=high,default   (ack = at-least-once)
        │  guard: статус ещё "queued"? нет → пропуск (идемпотентность редоставки)
        │  rate-limit шлюза? превышен → пере-постановка с задержкой
        ▼
   GatewayManager->for(channel)->send(recipient, payload, dedupKey)
        ├─ невалидный получатель ─► rejected (без ретраев)
        ├─ временная ошибка ──────► retry с backoff ─► исчерпано ─► rejected
        └─ успех ─────────────────► sent (+ provider_message_id, событие в истории)
                                       │
                                       └─ отложенный SimulateDeliveryReceipt (имитация DLR провайдера)
                                              ▼
   POST /webhooks/{provider}/delivery ─► StatusMachine: sent → delivered / rejected
```

---

## API

| Метод | Путь | Назначение |
|---|---|---|
| `POST` | `/api/v1/notifications` | Запуск рассылки. Заголовки: `Authorization`, `Idempotency-Key` |
| `GET`  | `/api/v1/notifications/{id}` | Одно уведомление + история статусов |
| `GET`  | `/api/v1/subscribers/{recipient}/notifications` | Все уведомления подписчика (фильтры `status`, `channel`, курсорная пагинация) |
| `POST` | `/api/v1/webhooks/{provider}/delivery` | Callback провайдера (DLR) |

Пример запуска рассылки:

```bash
curl -X POST http://localhost:8080/api/v1/notifications \
  -H "Authorization: Bearer local-dev-token" \
  -H "Idempotency-Key: $(uuidgen)" \
  -H "Content-Type: application/json" \
  -d '{
        "channel": "sms",
        "type": "transactional",
        "message": { "text": "Маршрут изменён: рейс 42" },
        "recipients": ["+79991234567"]
      }'
# 202 Accepted → { "batch_id": "...", "accepted": 1, "status": "queued" }
```

Статус по подписчику:

```bash
curl http://localhost:8080/api/v1/subscribers/+79991234567/notifications \
  -H "Authorization: Bearer local-dev-token"
```

Полное описание — в Swagger (`/docs/api`) и Postman-коллекции (`docs/postman_collection.json`). Ошибки отдаются в формате **RFC 7807** (`application/problem+json`).

---

## Тесты

Интеграционные тесты прогоняют **всю цепочку против реальных** Postgres/Redis/RabbitMQ — поэтому запускаются внутри стека:

```bash
make test
# либо вручную:
docker compose stop worker scheduler   # so the live worker doesn't race the test worker
docker compose exec -e DB_DATABASE=notifications_test app php artisan migrate --force
docker compose exec -e APP_ENV=testing -e DB_DATABASE=notifications_test app php artisan test
docker compose start worker scheduler
```

Покрытие основных сценариев: полная цепочка (запрос → очередь → воркер → провайдер → статус в БД → доставка), идемпотентность запроса, идемпотентность редоставки (effectively-once), приоритет high→default, retry при временном сбое и reject при исчерпании/невалидном получателе, status-API и webhook-переходы со state-machine.

Качество кода:

```bash
make lint   # Pint (PSR-12)
make stan   # Larastan / PHPStan
```

---

## Решения и компромиссы

Главное, что хотелось показать — корректную работу с распределёнными процессами, а не объём инфраструктуры. Поэтому решение намеренно **right-sized**: идиоматичный Laravel, абстрагированы только настоящие швы интеграции (шлюзы провайдеров), без лишних слоёв.

- **Приоритет — раздельными очередями**, а не нативным `x-max-priority`. Воркер `--queue=high,default` гарантированно разбирает `high` первой; это предсказуемее priority-очередей RabbitMQ (которые не переупорядочивают уже зафетченные сообщения).
- **at-least-once → effectively-once.** Сквозной exactly-once с внешним вызовом шлюза недостижим (вызов провайдера не транзакционен с БД). Поэтому: статус-guard (`UPDATE … WHERE status='queued'` под блокировкой) + стабильный `dedup_key`, передаваемый шлюзу как ключ идемпотентности (idempotent receiver). Редоставка из брокера не приводит к повторной отправке.
- **Идемпотентность запросов** — атомарный claim в Redis (`SET NX`) + уникальный `idempotency_key` в БД как долговечный backstop. Повтор отдаёт сохранённый ответ; тот же ключ с другим телом → `422`.
- **Retry** — `transient` ошибки шлюза уходят на повтор с экспоненциальным backoff; `permanent` (невалидный номер/email) сразу → `rejected`. Исчерпание ретраев → `rejected` + запись в `failed_jobs`.
- **Dual-write (БД + брокер)** — публикация идёт `dispatch()->afterCommit()`; строка в статусе `queued` играет роль outbox, а команда `notifications:reconcile` (в планировщике) до-публикует «застрявшие» сообщения. Так ничего не теряется без отдельной outbox-инфраструктуры.
- **Delivered** достигается асинхронно: mock-провайдер планирует отложенный callback, который идёт через тот же use-case, что и реальный webhook. `StatusMachine` запрещает обратные/недопустимые переходы и идемпотентен к повторным DLR.
- **Наблюдаемость/безопасность** — логи в `stderr` (12-factor), health `/up`, bearer-токен на API, HMAC-подпись webhook (включается заданием секрета).

**Сознательно вне scope** (для масштаба прод-системы, но избыточно для задания): реальные интеграции провайдеров (по ТЗ — моки), вынесенный outbox-релей / CDC, mTLS/JWT в mesh, Kubernetes-манифесты, метрики Prometheus.

---

## Известные ограничения (прод-харденинг вне scope)

Это «небольшое тестовое», поэтому ряд прод-усилений намеренно не реализован — но зафиксирован осознанно:

- **Конкурентный дубль-сенд.** Гарантия — *effectively-once* через идемпотентного получателя. При двух дубликатах одного сообщения в очереди и параллельных воркерах теоретически возможна двойная отправка. В проде: блокировка строки (`SELECT … FOR UPDATE`) или `WithoutOverlapping` перед вызовом шлюза.
- **Rate-limit.** Fixed-window (check-then-act) может слегка превысить лимит под высокой конкуренцией; пере-постановка при троттлинге не ограничена сверху. В проде: атомарный Lua-лимитер + кап на число пере-постановок.
- **Webhook.** Подпись проверяется, только если задан `WEBHOOK_SECRET` (для удобства ревью эндпойнт открыт). В проде: fail-closed, защита от replay (timestamp/nonce), секрет на каждого провайдера.
- **API-граница.** Формат получателя проверяется на уровне шлюза, не на входе; нет HTTP-throttle и верхней границы размера тела сообщения.
- **Конфиг.** `APP_DEBUG=true` и общий демо-`APP_KEY` — только для демо; в проде `APP_DEBUG=false` и ключ из секрет-хранилища.
- **Reconcile.** Без капа на число пере-публикаций (полагается на идемпотентный guard); в проде — маркер попытки / `claim`.

---

## Почему брокер + Redis, а не «только Postgres»

Современный **PostgreSQL 18** мог бы забрать на себя обе вспомогательные технологии и схлопнуть стек до одного хранилища:

- **Очередь вместо RabbitMQ** — `SELECT … FOR UPDATE SKIP LOCKED` (или расширения `pgmq` / `PgQ`). Главный выигрыш — **транзакционный enqueue**: смена статуса и постановка в очередь в одной транзакции убирают dual-write и делают ненужными outbox/reconcile (см. «Известные ограничения»).
- **Дедуп/лимиты вместо Redis** — идемпотентность через `INSERT … ON CONFLICT` (атомарно, durable, в одной транзакции с батчем — гонка исчезает), rate-limit — таблицей-счётчиком.

Это убрало бы два сетевых хопа и два источника отказов (тренд «just use Postgres», 2026).

**Почему здесь оставлен RabbitMQ + Redis:** так рекомендует ТЗ, и цель задания — показать проектирование **распределённых асинхронных** систем. Выделенный брокер демонстрирует ровно эти навыки (приоритетные очереди, retry/DLQ, backpressure) и оправдан на большом объёме, где Postgres-очередь упирается в dead-tuples/VACUUM. То есть выбор стека — осознанный, и понятна точка, где он меняется.

---

## Структура

```
app/
  Enums/            Channel, NotificationType, NotificationStatus
  Models/           NotificationBatch, Notification, NotificationStatusEvent
  Contracts/        порты: NotificationGateway, IdempotencyStore, GatewayRateLimiter
  Gateways/         GatewayManager + моки SMS/Email
  Actions/          DispatchNotifications, RecordDeliveryReceipt
  Jobs/             SendNotification, SimulateDeliveryReceipt
  Support/          StatusMachine, NotificationStatusUpdater, Redis-реализации
  Http/             контроллеры, FormRequests, Resources, middleware
  Console/Commands/ ReconcileQueuedNotifications
tests/
  Unit/             StatusMachine
  Feature/          вся цепочка, идемпотентность, приоритет, retry, статусы, webhook
docker/             nginx + postgres init
```
