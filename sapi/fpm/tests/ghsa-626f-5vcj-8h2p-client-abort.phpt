--TEST--
FPM: GHSA-626f-5vcj-8h2p - uploaded files are removed when the client aborts during request startup
--SKIPIF--
<?php
if (PHP_OS === 'WINNT') die('skip FPM requires Unix');
if (!function_exists('proc_open')) die('skip requires proc_open');
if (!is_executable(getenv('TEST_PHP_FPM_EXECUTABLE') ?: dirname(__DIR__) . '/php-fpm')) die('skip FPM not available');
?>
--FILE--
<?php

require_once "ghsa-626f-5vcj-8h2p-client-abort.inc";

function record($type, $content)
{
    return pack('CCnnCC', 1, $type, 1, strlen($content), 0, 0) . $content;
}

function params(array $params)
{
    $encoded = '';
    $encodeLength = static function ($length) {
        return $length < 128 ? chr($length) : pack('N', $length | 0x80000000);
    };
    foreach ($params as $name => $value) {
        $encoded .= $encodeLength(strlen($name)) . $encodeLength(strlen($value)) . $name . $value;
    }
    return $encoded;
}

$uploadDir = sys_get_temp_dir() . '/fpm-ghsa-626f-5vcj-8h2p';
@mkdir($uploadDir);

list($script, $socketPath, $log) = start_fpm($uploadDir);

/* Each field nested too deep logs a warning to the FastCGI stderr stream while
 * the body is parsed, and writing it to the closed connection aborts startup */
$body = "--B\r\nContent-Disposition: form-data; name=\"f\"; filename=\"f.txt\"\r\n\r\nx\r\n";
$field = "--B\r\nContent-Disposition: form-data; name=\"a" . str_repeat('[]', 65) . "\"\r\n\r\n1\r\n";
$body .= str_repeat($field, 1000) . "--B--\r\n";

$request = record(1, pack('nCxxxxx', 1, 0)) . record(4, params([
    'GATEWAY_INTERFACE' => 'FastCGI/1.0',
    'REQUEST_METHOD' => 'POST',
    'SCRIPT_FILENAME' => $script,
    'SERVER_PROTOCOL' => 'HTTP/1.1',
    'CONTENT_TYPE' => 'multipart/form-data; boundary=B',
    'CONTENT_LENGTH' => (string) strlen($body),
])) . record(4, '');
foreach (str_split($body, 65535) as $chunk) {
    $request .= record(5, $chunk);
}
$request .= record(5, '');

$socket = stream_socket_client('unix://' . $socketPath);
fwrite($socket, $request);
fclose($socket);

wait_for_fpm($log, '/child \d+ exited with code \d+/');
var_dump(glob($uploadDir . '/*'));
?>
--EXPECT--
array(0) {
}
--CLEAN--
<?php
$uploadDir = sys_get_temp_dir() . '/fpm-ghsa-626f-5vcj-8h2p';
foreach (glob($uploadDir . '/*') as $file) {
    unlink($file);
}
@rmdir($uploadDir);
?>
