<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\Container\IndexedDefinitionAggregate;

use WP_Rocket\Engine\Container\IndexedDefinitionAggregate;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Container\IndexedDefinitionAggregate::has
 *
 * @group Container
 * @group IndexedDefinitionAggregate
 */
class Test_Has extends TestCase {
	/**
	 * Aggregate under test.
	 *
	 * @var IndexedDefinitionAggregate
	 */
	private $aggregate;

	/**
	 * Sets up a fresh aggregate before each test.
	 */
	public function setUp(): void {
		parent::setUp();

		$this->aggregate = new IndexedDefinitionAggregate();
	}

	/**
	 * Checking has() must return true for a registered id.
	 */
	public function testShouldReturnTrueForRegisteredId() {
		$this->aggregate->add( 'foo', 'FooConcrete' );

		$this->assertTrue( $this->aggregate->has( 'foo' ) );
	}

	/**
	 * Checking has() must return false for an id that was never registered, in O(1) via
	 * the index rather than looping through every definition.
	 */
	public function testShouldReturnFalseForUnknownId() {
		$this->assertFalse( $this->aggregate->has( 'unknown' ) );
	}

	/**
	 * An id registered with a leading backslash must be found when looked up without one.
	 */
	public function testShouldFindDefinitionRegisteredWithLeadingBackslashWhenLookedUpWithout() {
		$this->aggregate->add( '\\Foo\\Bar', 'FooBarConcrete' );

		$this->assertTrue( $this->aggregate->has( 'Foo\\Bar' ) );
	}

	/**
	 * An id registered without a leading backslash must be found when looked up with one.
	 */
	public function testShouldFindDefinitionRegisteredWithoutLeadingBackslashWhenLookedUpWith() {
		$this->aggregate->add( 'Foo\\Bar', 'FooBarConcrete' );

		$this->assertTrue( $this->aggregate->has( '\\Foo\\Bar' ) );
	}
}
