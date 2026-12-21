<?php

declare(strict_types=1);

namespace Marios;

final class GenericPizzaMenu
{
    /**
     * Finds a pizza matching the requested value.
     *
     * @template T of Pizza
     * @param T $pizza
     * @return list<T>|null
     * @throws T
     */
    public function findPizza($pizza): ?array
    {
        return [$pizza];
    }

    /**
     * A pizza selected for the menu.
     *
     * @template T of Pizza
     * @var T
     */
    public $pizza;

    /**
     * A topping selected independently from the pizza property.
     *
     * @template T
     * @var T
     */
    public $topping;

    /**
     * The default pizza.
     *
     * @template T of Pizza
     * @var T
     */
    public const DEFAULT_PIZZA = 'margherita';

    /**
     * The number of toppings.
     *
     * @template T
     * @var T
     */
    public const TOPPING_COUNT = 1;

    /**
     * Serves a pizza of an unknown member-local type.
     *
     * @template T
     * @param T $pizza
     * @return T
     */
    public function servePizza($pizza)
    {
        return $pizza;
    }

    /**
     * Prepares a collection of pizzas.
     *
     * @template T of Pizza
     * @param array<string, T> $pizzas
     * @return T|null
     */
    public function preparePizzas(array $pizzas)
    {
        return $pizzas === [] ? null : reset($pizzas);
    }

    /**
     * Selects a pizza.
     *
     * @template T of Pizza
     * @return T
     */
    public function selectPizza()
    {
        return new Pizza();
    }

    /**
     * Selects a topping with a separate member-local scope.
     *
     * @template T of Pizza\Topping
     * @return T
     */
    public function prepareTopping()
    {
        return new Pizza\Topping();
    }

    /**
     * A normal pizza-returning method without a template declaration.
     *
     * @return Pizza
     */
    public function plainPizza(): Pizza
    {
        return new Pizza();
    }

    /**
     * A deliberately malformed member-level template declaration.
     *
     * @template
     * @return T
     */
    public function malformedPizza()
    {
        return new Pizza();
    }
}
