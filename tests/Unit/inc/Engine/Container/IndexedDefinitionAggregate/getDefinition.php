<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\Container\IndexedDefinitionAggregate;

use WP_Rocket\Engine\Container\IndexedDefinitionAggregate;
use WP_Rocket\Dependencies\League\Container\Container;
use WP_Rocket\Dependencies\League\Container\Exception\NotFoundException;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Container\IndexedDefinitionAggregate::getDefinition
 *
 * @group Container
 * @group IndexedDefinitionAggregate
 */
class Test_GetDefinition extends TestCase {
	/**
	 * Aggregate under test.
	 *
	 * @var IndexedDefinitionAggregate
	 */
	private $aggregate;

	/**
	 * Container the aggregate is bound to.
	 *
	 * @var Container
	 */
	private $container;

	/**
	 * Sets up a fresh aggregate bound to a real container before each test.
	 */
	public function setUp(): void {
		parent::setUp();

		$this->aggregate = new IndexedDefinitionAggregate();
		// Container::__construct() calls setContainer() on ContainerAwareInterface
		// definition aggregates, mirroring how the real bootstrap wires it.
		$this->container = new Container( $this->aggregate );
	}

	/**
	 * Reading getDefinition() must return the registered definition and bind it to the
	 * aggregate's container, exactly like the parent implementation.
	 */
	public function testShouldReturnDefinitionAndSetContainer() {
		$definition = $this->aggregate->add( 'foo', 'FooConcrete' );

		$result = $this->aggregate->getDefinition( 'foo' );

		$this->assertSame( $definition, $result );
		$this->assertSame( $this->container, $result->getContainer() );
	}

	/**
	 * Looking up an unknown id must throw a NotFoundException with the exact same
	 * message format used by the vendored parent class, to preserve exception parity.
	 */
	public function testShouldThrowNotFoundExceptionForUnknownId() {
		$this->expectException( NotFoundException::class );
		$this->expectExceptionMessage( 'Alias (unknown) is not being handled as a definition.' );

		$this->aggregate->getDefinition( 'unknown' );
	}

	/**
	 * Reading getDefinition() must normalise a leading backslash the same way the
	 * parent does.
	 */
	public function testShouldNormaliseLeadingBackslashOnLookup() {
		$definition = $this->aggregate->add( '\\Foo\\Bar', 'FooBarConcrete' );

		$this->assertSame( $definition, $this->aggregate->getDefinition( 'Foo\\Bar' ) );
	}
}
