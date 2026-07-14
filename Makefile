SHELL := /bin/sh

.PHONY: setup lock up down restart logs shell test quality migrate seed fresh demo build-prod

setup:
	@test -f .env || cp .env.example .env
	docker compose build
	docker compose up -d mysql redis
	docker compose run --rm app ./scripts/generate-lock.sh
	docker compose run --rm app php artisan key:generate
	docker compose run --rm app php artisan migrate --seed
	docker compose up -d

lock:
	docker compose run --rm app ./scripts/generate-lock.sh

up:
	docker compose up -d

down:
	docker compose down

restart:
	docker compose restart

logs:
	docker compose logs -f --tail=200

shell:
	docker compose exec app sh

test:
	docker compose exec app php artisan test

quality:
	docker compose exec app composer quality

migrate:
	docker compose exec app php artisan migrate

seed:
	docker compose exec app php artisan db:seed

fresh:
	docker compose exec app php artisan migrate:fresh --seed

demo:
	./scripts/demo.sh

build-prod:
	@test -f composer.lock || (echo "composer.lock is required. Run 'make lock' first." >&2; exit 1)
	docker build --target production -t orderforge-api:local .
