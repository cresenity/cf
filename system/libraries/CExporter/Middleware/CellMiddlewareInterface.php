<?php

/**
 * Transforms an imported cell value; listed in config exporter.imports.cells.middleware.
 */
interface CExporter_Middleware_CellMiddlewareInterface {
    /**
     * @param mixed    $value
     * @param callable $next
     *
     * @return mixed
     */
    public function __invoke($value, $next);
}
