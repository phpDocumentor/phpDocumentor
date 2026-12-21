import {getElementWithName} from "./helpers/elements.lib";

describe('Resolving generic member-level pizza types', function () {
    beforeEach(function () {
        cy.visit('build/default/classes/Marios-GenericPizzaMenu.html');
    });

    // AC-1, AC-2, AC-4
    it('resolves a bounded method template in method-local types', function () {
        getElementWithName('method', 'findPizza()')
            .find('.phpdocumentor-signature__argument__type')
            .should('contain.text', 'Pizza');

        getElementWithName('method', 'findPizza()')
            .find('.phpdocumentor-signature__response_type')
            .should('contain.text', 'list<Pizza>|null');

        getElementWithName('method', 'findPizza()')
            .find('.phpdocumentor-tag-list__definition')
            .should('contain.text', 'Pizza');
    });

    // AC-1, AC-3, AC-4
    it('resolves a bounded property template without leaking to a sibling', function () {
        getElementWithName('property', '$pizza')
            .find('.phpdocumentor-signature__type')
            .should('contain.text', 'Pizza');

        getElementWithName('property', '$topping')
            .find('.phpdocumentor-signature__type')
            .should('contain.text', 'T')
            .find('a')
            .should('not.exist');

        getElementWithName('property', '$topping')
            .find('.phpdocumentor-signature__type')
            .find('abbr')
            .should('not.exist');
    });

    // AC-1, AC-3, AC-4
    it('resolves a bounded constant template without leaking to another constant', function () {
        getElementWithName('constant', 'DEFAULT_PIZZA')
            .find('.phpdocumentor-signature__type')
            .should('contain.text', 'Pizza');

        getElementWithName('constant', 'TOPPING_COUNT')
            .find('.phpdocumentor-signature__type')
            .should('contain.text', 'T')
            .find('a')
            .should('not.exist');

        getElementWithName('constant', 'TOPPING_COUNT')
            .find('.phpdocumentor-signature__type')
            .find('abbr')
            .should('not.exist');
    });

    // AC-2, AC-4
    it('preserves an unbounded member template name', function () {
        getElementWithName('method', 'servePizza()')
            .find('.phpdocumentor-signature__argument__type')
            .should('contain.text', 'T')
            .find('a')
            .should('not.exist');

        getElementWithName('method', 'servePizza()')
            .find('.phpdocumentor-signature__argument__type')
            .find('abbr')
            .should('not.exist');

        getElementWithName('method', 'servePizza()')
            .find('.phpdocumentor-signature__response_type')
            .should('contain.text', 'T')
            .find('a')
            .should('not.exist');

        getElementWithName('method', 'servePizza()')
            .find('.phpdocumentor-signature__response_type')
            .find('abbr')
            .should('not.exist');
    });

    // AC-1, AC-2, AC-4
    it('resolves a member template inside nested supported type expressions', function () {
        getElementWithName('method', 'preparePizzas()')
            .find('.phpdocumentor-signature__argument__type')
            .should('contain.text', 'array<string, Pizza>');

        getElementWithName('method', 'preparePizzas()')
            .find('.phpdocumentor-signature__response_type')
            .should('contain.text', 'Pizza|null');
    });

    // AC-3
    it('keeps same-named member template scopes independent', function () {
        getElementWithName('property', '$pizza')
            .find('.phpdocumentor-signature__type')
            .should('contain.text', 'Pizza');

        getElementWithName('method', 'prepareTopping()')
            .find('.phpdocumentor-signature__response_type')
            .should('contain.text', 'Topping');
    });

    // AC-5
    it('resolves the same member-level type in the default and clean writers', function () {
        getElementWithName('method', 'selectPizza()')
            .find('.phpdocumentor-signature__response_type')
            .should('contain.text', 'Pizza');

        cy.visit('build/clean/classes/Marios-GenericPizzaMenu.html');
        cy.get('#method_selectPizza')
            .next('article')
            .find('.signature')
            .should('contain.text', 'Pizza');
    });

    // AC-5
    it('does not change a member without a template declaration', function () {
        getElementWithName('method', 'plainPizza()')
            .find('.phpdocumentor-signature__response_type')
            .should('contain.text', 'Pizza');
    });

    // AC-6
    it('keeps generating documentation for malformed member template information', function () {
        getElementWithName('method', 'malformedPizza()')
            .find('.phpdocumentor-signature__response_type')
            .should('contain.text', 'T');

        cy.visit('build/default/reports/errors.html');
        cy.contains('GenericPizzaMenu.php').should('exist');
    });
});
