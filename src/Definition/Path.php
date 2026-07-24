<?php

namespace LaraBoom\Definition;

use LaraBoom\Concerns\DiscoversHttpRoutes;
use LaraBoom\Concerns\RunsRoutes;

abstract class Path
{
    use DiscoversHttpRoutes;
    use RunsRoutes;

    /**
     * @return list<Route|RouteGroup>
     */
    public function routes(): array
    {
        return $this->attributedRoutes();
    }
}
