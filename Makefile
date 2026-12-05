.PHONY        :

SYMFONY       = symfony
CONSOLE       = $(SYMFONY) console
BIN     	  = ./vendor/bin
RECTOR        = $(BIN)/rector
PHPSTAN       = $(BIN)/phpstan
PHP_CS_FIXER  = $(BIN)/php-cs-fixer
DEPLOYER      = $(BIN)/dep
PHP_UNIT      = $(BIN)/phpunit

cs: rector fixer stan

stan:
	@$(PHPSTAN) analyse -c phpstan.dist.neon --memory-limit=-1

rector:
	@$(RECTOR) process --clear-cache

fixer:
	php ./vendor/bin/php-cs-fixer fix src --allow-risky=yes --using-cache=no --allow-unsupported-php-version=yes

deploy:
	@$(DEPLOYER) deploy

test:
	@$(PHP_UNIT)

# Needs the pcov or xdebug extension
coverage:
	@XDEBUG_MODE=coverage $(PHP_UNIT) --coverage-html var/coverage --coverage-text

# ponytail: mirrors the CI setup steps (.github/workflows/symfony.yml)
test-db:
	rm -f var/data.test.db
	php bin/console doctrine:mig:mig -n --env=test
	php bin/console app:enable-app --env=test
	php bin/console app:load-data --all --env=test
