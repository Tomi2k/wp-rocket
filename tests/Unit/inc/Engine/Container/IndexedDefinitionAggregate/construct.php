<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\Container\IndexedDefinitionAggregate;

use WP_Rocket\Engine\Container\IndexedDefinitionAggregate;
use WP_Rocket\Dependencies\League\Container\Container;
use WP_Rocket\Dependencies\League\Container\Definition\Definition;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Container\IndexedDefinitionAggregate::__construct
 *
 * @group Container
 * @group IndexedDefinitionAggregate
 */
class Test_Construct extends TestCase {
	/**
	 * Pre-seeded definitions passed to the constructor should be indexed and retrievable
	 * without any subsequent call to add().
	 */
	public function testShouldIndexPreSeededDefinitions() {
		$definition = new Definition( 'foo', 'FooConcrete' );

		$aggregate = new IndexedDefinitionAggregate( [ $definition ] );
		$aggregate->setContainer( new Container() );

		$this->assertTrue( $aggregate->has( 'foo' ) );
		$this->assertSame( $definition, $aggregate->getDefinition( 'foo' ) );
	}

	/**
	 * When two pre-seeded definitions share the same alias, the first one registered
	 * should win, matching the linear-scan behaviour of the parent class.
	 */
	public function testShouldKeepFirstDefinitionOnDuplicateAliasInConstructor() {
		$first  = new Definition( 'foo', 'FirstConcrete' );
		$second = new Definition( 'foo', 'SecondConcrete' );

		$aggregate = new IndexedDefinitionAggregate( [ $first, $second ] );

		// Bind a container so getDefinition() can call setContainer() on the read.
		$aggregate->setContainer( new Container() );

		$this->assertSame( $first, $aggregate->getDefinition( 'foo' ) );
	}

	/**
	 * Non-DefinitionInterface entries passed to the constructor are filtered out by the
	 * parent constructor and must not be indexed.
	 */
	public function testShouldIgnoreNonDefinitionInterfaceEntries() {
		$aggregate = new IndexedDefinitionAggregate( [ 'not-a-definition' ] );

		$this->assertFalse( $aggregate->has( 'not-a-definition' ) );
	}
}
