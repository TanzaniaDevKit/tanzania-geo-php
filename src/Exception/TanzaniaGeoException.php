<?php

declare(strict_types=1);

namespace TanzaniaDevKit\TanzaniaGeo\Exception;

/**
 * Base class of every exception this library throws on purpose, other than
 * PHP's own `InvalidArgumentException` and `TypeError`.
 */
class TanzaniaGeoException extends \RuntimeException {}
