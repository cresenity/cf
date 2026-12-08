<?php

/**
 * Turn empty string cell values into null.
 */
class CExporter_Middleware_ConvertEmptyCellValuesToNull implements CExporter_Middleware_CellMiddlewareInterface {
    /**
     * @param mixed    $value
     * @param callable $next
     *
     * @return mixed
     */
    public function __invoke($value, $next) {
        return $next($value === '' ? null : $value);
    }
}
