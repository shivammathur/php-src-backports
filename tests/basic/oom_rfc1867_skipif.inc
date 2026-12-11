<?php
if (!getenv('TEST_PHP_CGI_EXECUTABLE')) {
    die("skip php-cgi not available");
}
if (!function_exists('proc_open')) die("skip requires proc_open");
if (getenv('USE_ZEND_ALLOC') === '0') die("skip requires Zend memory manager");
