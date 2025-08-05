.PHONY: help build up down logs shell db-shell composer migrate

help:
	@echo "Git Analytics Tool - Make Commands"
	@echo "  make build    - Build Docker containers"
	@echo "  make up       - Start all services"
	@echo "  make down     - Stop all services"
	@echo "  make logs     - Show container logs"
	@echo "  make shell    - Open PHP container shell"
	@echo "  make db-shell - Open MySQL shell"
	@echo "  make composer - Run composer install"
	@echo "  make migrate  - Run database migrations"

build:
	docker-compose build

up:
	docker-compose up -d

down:
	docker-compose down

logs:
	docker-compose logs -f

shell:
	docker-compose exec app bash

db-shell:
	docker-compose exec db mysql -uroot -psecret git_analytics

composer:
	docker-compose exec app composer install

migrate:
	docker-compose exec db mysql -uroot -psecret git_analytics < docker/mysql/init.sql