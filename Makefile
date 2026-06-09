.PHONY: up down build logs test stan lint fix shell migrate fresh

## Build and start the whole stack (Postgres, RabbitMQ, Redis, app, worker, scheduler)
up:
	docker compose up -d --build

## Stop everything and remove volumes
down:
	docker compose down -v

## Follow logs from all services
logs:
	docker compose logs -f

## Run the full test suite (stops the live worker so it doesn't race the test
## worker for the queue, migrates the dedicated test database, then restores it)
test:
	docker compose stop worker scheduler
	docker compose exec -e DB_DATABASE=notifications_test app php artisan migrate --force
	-docker compose exec -e APP_ENV=testing -e DB_DATABASE=notifications_test app php artisan test
	docker compose start worker scheduler

## Static analysis (Larastan / PHPStan)
stan:
	docker compose exec app composer stan

## Code style check (Pint, PSR-12)
lint:
	docker compose exec app composer lint

## Auto-fix code style
fix:
	docker compose exec app composer fix

## Open a shell in the app container
shell:
	docker compose exec app sh
