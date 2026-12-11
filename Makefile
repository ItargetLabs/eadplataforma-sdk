.PHONY: help build up down install test test-integration cs-check cs-fix phpstan shell setup-env

CONTAINER_NAME = eadplataforma-sdk-php
IMAGE_NAME = eadplataforma-sdk-php

help: ## Mostra esta mensagem de ajuda
	@echo "Comandos disponíveis:"
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-18s\033[0m %s\n", $$1, $$2}'

build: ## Constrói a imagem Docker
	docker build -t $(IMAGE_NAME) .

up: ## Inicia o container
	@if [ -z "$$(docker ps -q -f name=$(CONTAINER_NAME))" ]; then \
		(docker image inspect $(IMAGE_NAME) >/dev/null 2>&1) || docker build -t $(IMAGE_NAME) .; \
		docker run -d --name $(CONTAINER_NAME) \
			-v "$$PWD:/var/www/html" \
			-w /var/www/html \
			--env-file $$( [ -f .env ] && echo .env || echo env.example ) \
			$(IMAGE_NAME); \
		echo "Container iniciado!"; \
	else \
		echo "Container já está rodando!"; \
	fi

down: ## Para e remove o container
	@if [ -n "$$(docker ps -aq -f name=$(CONTAINER_NAME))" ]; then \
		docker rm -f $(CONTAINER_NAME); \
		echo "Container parado e removido!"; \
	else \
		echo "Container não está rodando!"; \
	fi

install: ## Instala as dependências do projeto
	docker exec -it $(CONTAINER_NAME) composer install

test: ## Executa os testes unitários
	docker exec -it $(CONTAINER_NAME) composer test

test-integration: ## Executa os testes de integração (usa credenciais reais do .env)
	docker exec -it $(CONTAINER_NAME) composer test-integration

cs-check: ## Verifica o código com PHP_CodeSniffer
	docker exec -it $(CONTAINER_NAME) composer cs-check

cs-fix: ## Corrige o código com PHP_CodeSniffer
	docker exec -it $(CONTAINER_NAME) composer cs-fix

phpstan: ## Executa análise estática com PHPStan
	docker exec -it $(CONTAINER_NAME) composer phpstan

shell: ## Abre um shell no container
	docker exec -it $(CONTAINER_NAME) bash

setup-env: ## Cria o arquivo .env a partir do exemplo
	@if [ ! -f .env ]; then \
		cp env.example .env; \
		echo "Arquivo .env criado! Configure suas credenciais no arquivo .env"; \
	else \
		echo "Arquivo .env já existe!"; \
	fi
