<?php

defined('SYSPATH') or die('No direct access allowed.');

class CAjax_Engine_SelectSearch_Parameter {
    const DEFAULT_PAGE_SIZE = 10;

    protected $requestGet;

    protected $processor;

    public function __construct(CAjax_Engine_SelectSearch_Processor $processor) {
        $this->requestGet = $_GET;
        $this->processor = $processor;
    }

    public function pageSize() {
        $pageSize = carr::get($this->requestGet, 'limit');

        return is_numeric($pageSize) && $pageSize >= 1 ? (int) $pageSize : static::DEFAULT_PAGE_SIZE;
    }

    public function page() {
        $page = carr::get($this->requestGet, 'page', 1);

        return is_numeric($page) && $page >= 1 ? (int) $page : 1;
    }

    public function searchTerm() {
        $term = carr::get($this->requestGet, 'q', carr::get($this->requestGet, 'term', ''));

        return is_scalar($term) ? (string) $term : '';
    }

    public function callback() {
        $callback = carr::get($this->requestGet, 'callback');

        return is_string($callback) && preg_match('/^[A-Za-z_$][\w$.]*$/', $callback) ? $callback : null;
    }

    public function id() {
        return carr::get($this->requestGet, 'id');
    }
}
