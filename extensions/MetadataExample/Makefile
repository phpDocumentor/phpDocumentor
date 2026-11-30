ROOT_DIR := $(abspath $(dir $(lastword $(MAKEFILE_LIST)))/../..)
EXTENSION_DIR := $(ROOT_DIR)/extensions/MetadataExample
CYPRESS_VERSION ?= 15.6.0

.PHONY: FORCE e2e-test
FORCE:

$(ROOT_DIR)/node_modules/.bin/cypress:
	docker run -it --rm -eCYPRESS_CACHE_FOLDER="/opt/phpdoc/var/cache/.cypress" -v $(ROOT_DIR):/opt/phpdoc -w /opt/phpdoc node npm install

e2e-test: $(ROOT_DIR)/node_modules/.bin/cypress $(ROOT_DIR)/build/metadata-example/index.html
	docker run -it --rm -eCYPRESS_CACHE_FOLDER="/e2e/var/cache/.cypress" -v $(ROOT_DIR):/e2e -w /e2e cypress/included:$(CYPRESS_VERSION) --config-file extensions/MetadataExample/cypress.config.js

$(ROOT_DIR)/build/metadata-example/index.html: $(EXTENSION_DIR)/**/* $(ROOT_DIR)/data/templates/default/**/* FORCE
	docker compose run --rm --entrypoint=/bin/bash phpdoc -c "cd extensions/MetadataExample/tests/e2e/fixture-project && ../../../../../bin/phpdoc --config=phpdoc.xml --target=/opt/phpdoc/build/metadata-example --extensions-dir=/opt/phpdoc/extensions/MetadataExample --template=default --force"

.PHONY: test
test: e2e-test
