all: help

.PHONY: help start install stress-test test

help: Makefile
	@sed -n 's/^##//p' $<

start:
	docker compose up -d

install:
	docker compose build --no-cache

test:
	docker compose run fpm.kata ./vendor/bin/phpunit

stress-test:
	docker compose run --rm stress-test.kata
