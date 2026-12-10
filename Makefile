.DEFAULT_GOAL := help

.PHONY: help up down build restart ps logs shell db test pint artisan migrate seed analyze fresh

help: ## Показать список команд
	@grep -E '^[a-zA-Z_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-14s\033[0m %s\n", $$1, $$2}'

up: ## Запустить приложение (сборка образов + старт, http://localhost:8080)
	docker compose up -d --build

down: ## Остановить приложение
	docker compose down

build: ## Пересобрать образы
	docker compose build

restart: ## Перезапустить контейнеры
	docker compose restart

ps: ## Статус контейнеров
	docker compose ps

logs: ## Логи приложения (Ctrl+C для выхода)
	docker compose logs -f app

shell: ## Зайти в контейнер приложения
	docker compose exec app sh

db: ## Консоль PostgreSQL (psql)
	docker compose exec db psql -U dialogs -d dialogs

test: ## Запустить тесты PHPUnit (28 тестов, sqlite в памяти)
	docker compose exec -e APP_ENV=testing -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: app php artisan test

pint: ## Проверить и поправить стиль кода (Laravel Pint)
	docker compose exec app ./vendor/bin/pint

artisan: ## Выполнить artisan-команду: make artisan c="dialogs:analyze 3"
	docker compose exec app php artisan $(c)

migrate: ## Применить миграции с сидами
	docker compose exec app php artisan migrate --seed

seed: ## Запустить сиды (идемпотентно: не дублируют данные)
	docker compose exec app php artisan db:seed

analyze: ## Перезапустить анализ всех диалогов
	docker compose exec app php artisan dialogs:analyze

fresh: ## Полный сброс: остановить и удалить контейнеры с данными БД
	docker compose down -v
