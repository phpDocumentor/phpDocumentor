const { defineConfig } = require('cypress')

module.exports = defineConfig({
    e2e: {
        projectId: 'ifc328',
        supportFile: false,
        specPattern: 'extensions/MetadataExample/tests/e2e/cypress/integration/**/*.spec.js',
        retries: 2,
        defaultCommandTimeout: 10000,
    },
})
