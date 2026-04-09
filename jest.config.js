module.exports = {
    testEnvironment: 'jsdom',
    testMatch: ['**/tests/js/**/*.test.js'],
    coverageThreshold: {
        global: { lines: 80 }
    },
    coveragePathIgnorePatterns: ['/node_modules/']
};
