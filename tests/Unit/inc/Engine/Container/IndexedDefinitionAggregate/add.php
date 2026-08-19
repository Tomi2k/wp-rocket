<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\Container\IndexedDefinitionAggregate;

use WP_Rocket\Engine\Container\IndexedDefinitionAggregate;
use WP_Rocket\Dependencies\League\Container\Container;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Container\IndexedDefinitionAggregate::add
 *
 * @group Container
 * @group IndexedDefinitionAggregate
 */
class Test_Add extends TestCase {
	/**
	 * Aggregate under test.
	 *
	 * @var IndexedDefinitionAggregate
	 */
	private $aggregate;

	/**
	 * Sets up a fresh aggregate, bound to a container, before each test.
	 */
	public function setUp(): void {
		parent::setUp();

		$this->aggregate = new IndexedDefinitionAggregate();
		$this->aggregate->setContainer( new Container() );
	}

	/**
	 * A definition added via add() should immediately be retrievable through has()
	 * and getDefinition().
	 */
	public function testShouldMakeDefinitionRetrievableAfterAdd() {
		$definition = $this->aggregate->add( 'foo', 'FooConcrete' );

		$this->assertTrue( $this->aggregate->has( 'foo' ) );
		$this->assertSame( $definition, $this->aggregate->getDefinition( 'foo' ) );
	}

	/**
	 * Adding the same id twice must keep the first-registered definition in the index,
	 * matching the linear-scan first-match-wins behaviour of the parent class.
	 */
	public function testShouldKeepFirstDefinitionOnDuplicateAdd() {
		$first  = $this->aggregate->add( 'foo', 'FirstConcrete' );
		$second = $this->aggregate->add( 'foo', 'SecondConcrete' );

		$this->assertNotSame( $first, $second );
		$this->assertSame( $first, $this->aggregate->getDefinition( 'foo' ) );
	}

	/**
	 * Inherited addShared() must still populate the index without being overridden,
	 * since the parent's addShared() calls $this->add() internally, which polymorphs
	 * into our override.
	 */
	public function testShouldIndexDefinitionAddedViaAddShared() {
		$definition = $this->aggregate->addShared( 'foo', 'FooConcrete' );

		$this->assertTrue( $this->aggregate->has( 'foo' ) );
		$this->assertSame( $definition, $this->aggregate->getDefinition( 'foo' ) );
		$this->assertTrue( $this->aggregate->getDefinition( 'foo' )->isShared() );
	}

	/**
	 * Adding an id must normalise a leading backslash the same way the parent does,
	 * so lookups with or without the leading backslash both resolve.
	 */
	public function testShouldNormaliseLeadingBackslashOnAdd() {
		$definition = $this->aggregate->add( '\\Foo\\Bar', 'FooBarConcrete' );

		$this->assertTrue( $this->aggregate->has( 'Foo\\Bar' ) );
		$this->assertSame( $definition, $this->aggregate->getDefinition( 'Foo\\Bar' ) );
	}
}
