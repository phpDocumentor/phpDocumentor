const { defineConfig } = require('cypress')

module.exports = defineConfig({
    e2e: {
        projectId: 'ifc328',
        supportFile: false,
        specPattern: 'extensions/GuidesDirectives/tests/e2e/cypress/integration/**/*.spec.js',
        retries: 2,
        defaultCommandTimeout: 10000,
    },
})
