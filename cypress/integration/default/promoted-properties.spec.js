import {getElementWithName} from './helpers/elements.lib';

describe('Showing promoted properties', function () {
    it('Shows separate descriptions for a promoted property and its constructor parameter', function () {
        cy.visit('build/default/classes/Marios-Preferences.html');

        getElementWithName('property', '$locale')
            .contains('.phpdocumentor-description', 'Locale stored on the object.');

        getElementWithName('method', '__construct()')
            .contains('.phpdocumentor-argument-list__entry', '$locale')
            .next('.phpdocumentor-argument-list__definition')
            .contains('.phpdocumentor-description', 'Locale to use when creating the preferences.');
    });
});
