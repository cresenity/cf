<?php

/**
 * Trim whitespace, including non-breaking spaces, from string cell values.
 */
class CExporter_Middleware_TrimCellValue implements CExporter_Middleware_CellMiddlewareInterface {
    /**
     * @param mixed    $value
     * @param callable $next
     *
     * @return mixed
     */
    public function __invoke($value, $next) {
        if (is_string($value)) {
            $value = preg_replace('/^[\s\x{00A0}]+|[\s\x{00A0}]+$/u', '', $value);
        }

        return $next($value);
    }
}
