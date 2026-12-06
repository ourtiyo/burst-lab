SHELL := /bin/bash
DC := docker compose -f docker-compose.yml

.PHONY: build up down dev seed-dump reset verify cooldown run status

build:    ; $(DC) build --build-arg GIT_SHA=$$(git rev-parse HEAD) app
up:       ; $(DC) up -d
down:     ; $(DC) down -v --remove-orphans
dev:      ; docker compose -f docker-compose.yml -f docker-compose.dev.yml up -d
seed-dump:; bash lab/seed-dump.sh
reset:    ; bash lab/reset.sh
verify:   ; bash lab/verify.sh
cooldown: ; bash lab/cooldown.sh
run:      ; bash lab/run.sh "$(RUN)"
status:   ; $(DC) exec -T -u www-data app php artisan lab:status
