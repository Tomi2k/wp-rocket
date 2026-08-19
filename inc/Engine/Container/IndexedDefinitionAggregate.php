<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\Container;

use WP_Rocket\Dependencies\League\Container\Definition\Definition;
use WP_Rocket\Dependencies\League\Container\Definition\DefinitionAggregate;
use WP_Rocket\Dependencies\League\Container\Definition\DefinitionInterface;
use WP_Rocket\Dependencies\League\Container\Exception\NotFoundException;

/**
 * WP Rocket-owned indexed variant of League Container v4's DefinitionAggregate.
 *
 * The vendored `DefinitionAggregate` (`inc/Dependencies/League/Container/Definition/DefinitionAggregate.php`)
 * answers `has()` and `getDefinition()` with an O(N) linear scan over every registered
 * definition. WP Rocket's `Plugin::load()` eagerly resolves ~150 subscribers per request,
 * which forces nearly all providers to register, producing hundreds of definitions and
 * hundreds of thousands of scans per request.
 *
 * This subclass maintains a hashmap `$index` keyed by the normalised alias, so `has()` and
 * `getDefinition()` become O(1) lookups. All other behaviour (first-match-wins on duplicate
 * `add()`, `setContainer()` on read, exception message parity, `hasTag()`) is preserved
 * unchanged from the parent.
 *
 * Invariant: mutating a `Definition`'s alias after it has been registered here (e.g. calling
 * `setAlias()` on a live definition obtained via `Container::extend()`, which is reachable
 * through the public `rocket_container` filter) is unsupported. Doing so desyncs `$index`
 * from the definition's real alias, because the index key is computed once, at registration
 * time, and is never recomputed from the object afterwards. No current WP Rocket caller
 * does this.
 *
 * @since 3.24
 */
class IndexedDefinitionAggregate extends DefinitionAggregate {
	/**
	 * Index of definitions keyed by their normalised alias.
	 *
	 * First-registered definition wins on duplicate aliases, matching the linear-scan
	 * behaviour of the parent class.
	 *
	 * @var array<string,DefinitionInterface>
	 */
	private $index = [];

	/**
	 * Constructor.
	 *
	 * @since 3.24
	 *
	 * @param DefinitionInterface[] $definitions Pre-seeded definitions.
	 */
	public function __construct( array $definitions = [] ) {
		parent::__construct( $definitions );

		foreach ( $this->definitions as $definition ) {
			$alias                 = $definition->getAlias();
			$this->index[ $alias ] = $this->index[ $alias ] ?? $definition;
		}
	}

	/**
	 * Adds a definition and indexes it by its normalised alias.
	 *
	 * @since 3.24
	 *
	 * @param string $id         Alias/id for the definition.
	 * @param mixed  $definition Concrete value or DefinitionInterface instance.
	 *
	 * @return DefinitionInterface
	 */
	public function add( string $id, $definition ): DefinitionInterface {
		$definition = parent::add( $id, $definition );

		$alias                 = Definition::normaliseAlias( $id );
		$this->index[ $alias ] = $this->index[ $alias ] ?? $definition;

		return $definition;
	}

	/**
	 * Checks whether an id is registered, via the index (O(1)).
	 *
	 * @since 3.24
	 *
	 * @param string $id Alias/id to check.
	 *
	 * @return bool
	 */
	public function has( string $id ): bool {
		return isset( $this->index[ Definition::normaliseAlias( $id ) ] );
	}

	/**
	 * Returns the definition registered for an id, via the index (O(1)).
	 *
	 * @since 3.24
	 *
	 * @param string $id Alias/id to look up.
	 *
	 * @return DefinitionInterface
	 *
	 * @throws NotFoundException When no definition is registered for the id.
	 */
	public function getDefinition( string $id ): DefinitionInterface {
		$id = Definition::normaliseAlias( $id );

		if ( isset( $this->index[ $id ] ) ) {
			$definition = $this->index[ $id ];
			$definition->setContainer( $this->getContainer() );

			return $definition;
		}

		throw new NotFoundException( sprintf( 'Alias (%s) is not being handled as a definition.', $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
	}
}
