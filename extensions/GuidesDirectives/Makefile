ROOT_DIR := $(abspath $(dir $(lastword $(MAKEFILE_LIST)))/../..)
EXTENSION_DIR := $(ROOT_DIR)/extensions/GuidesDirectives
CYPRESS_VERSION ?= 15.6.0

.USER = CURRENT_UID=$(shell id -u):$(shell id -g)
.DOCKER_COMPOSE_RUN = $(.USER) docker compose run --rm

.PHONY: FORCE unit-test
FORCE:

$(ROOT_DIR)/node_modules/.bin/cypress:
	docker run -it --rm -eCYPRESS_CACHE_FOLDER="/opt/phpdoc/var/cache/.cypress" -v $(ROOT_DIR):/opt/phpdoc -w /opt/phpdoc node npm install

unit-test:
	$(.DOCKER_COMPOSE_RUN) --entrypoint=bin/phpunit phpdoc-pcov -c extensions/GuidesDirectives/phpunit.xml.dist --no-coverage

$(EXTENSION_DIR)/tests/e2e/fixture-project/vendor/autoload.php: $(EXTENSION_DIR)/composer.json $(EXTENSION_DIR)/tests/e2e/fixture-project/composer.json
	$(.DOCKER_COMPOSE_RUN) --entrypoint=/bin/bash phpdoc -c "cd extensions/GuidesDirectives/tests/e2e/fixture-project && composer install"

$(ROOT_DIR)/build/guides-directives/guide/index.html: $(EXTENSION_DIR)/**/*.php $(EXTENSION_DIR)/tests/e2e/fixture-project/**/* $(EXTENSION_DIR)/tests/e2e/fixture-project/vendor/autoload.php FORCE
	$(.DOCKER_COMPOSE_RUN) --entrypoint=/bin/bash phpdoc -c "cd extensions/GuidesDirectives/tests/e2e/fixture-project && ../../../../../bin/phpdoc --config=phpdoc.xml --target=/opt/phpdoc/build/guides-directives --force"

.PHONY: e2e-test
e2e-test: $(ROOT_DIR)/node_modules/.bin/cypress $(ROOT_DIR)/build/guides-directives/guide/index.html
	docker run -it --rm -eCYPRESS_CACHE_FOLDER="/e2e/var/cache/.cypress" -v $(ROOT_DIR):/e2e -w /e2e cypress/included:$(CYPRESS_VERSION) --config-file extensions/GuidesDirectives/cypress.config.js

.PHONY: test
test: unit-test e2e-test
