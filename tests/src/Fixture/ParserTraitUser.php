<?php

declare(strict_types=1);

namespace WaffleTests\Commons\Config\Fixture;

use Waffle\Commons\Config\Trait\ParserTrait;

/**
 * A class of an application that parses its values with the deprecated {@see ParserTrait}.
 *
 * @deprecated since 0.1.0-beta8: uses the deprecated ParserTrait (B15); removed with it in 1.0.0-RC1
 */
final class ParserTraitUser
{
    use ParserTrait;
}
