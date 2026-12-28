<?php

declare(strict_types=1);

namespace TanzaniaDevKit\TanzaniaGeo\Exception;

use TanzaniaDevKit\TanzaniaGeo\Location;

/**
 * Thrown by a by-name lookup when several records share the name.
 *
 * The library never picks one for you. Narrow the lookup with `within:`, or
 * read the candidates from {@see $matches}.
 */
final class AmbiguousNameException extends TanzaniaGeoException
{
    /**
     * @param string         $query   the name that was looked up, as given
     * @param list<Location> $matches every record with that name, in name order
     */
    public function __construct(
        public readonly string $query,
        public readonly array $matches,
    ) {
        $level = $matches === [] ? 'location' : $matches[0]->level;
        parent::__construct(sprintf(
            '%d %ss are named "%s". Pass within: to choose one, or read $exception->matches.',
            count($matches),
            $level,
            $query,
        ));
    }
}
