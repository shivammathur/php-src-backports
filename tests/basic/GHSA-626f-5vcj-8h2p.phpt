--TEST--
GHSA-626f-5vcj-8h2p: uploaded files are removed when the request startup runs out of memory
--SKIPIF--
<?php require dirname(__FILE__) . "/oom_rfc1867_skipif.inc"; ?>
--FILE--
<?php
require dirname(__FILE__) . '/oom_rfc1867.inc';

$dir = dirname(__FILE__) . '/GHSA-626f-5vcj-8h2p';
@mkdir($dir);

function write_body($fh) {
    oom_rfc1867_part($fh,
        "Content-Disposition: form-data; name=\"file\"; filename=\"file.txt\"\r\nContent-Type: text/plain",
        'x');
    fwrite($fh, '--' . OOM_RFC1867_BOUNDARY . "\r\n"
        . "Content-Disposition: form-data; name=\"f\"\r\n\r\n");
    oom_rfc1867_fill($fh, 6 * 1024 * 1024, 'x');
    fwrite($fh, "\r\n");
}
oom_rfc1867_request('write_body', '8M', array('upload_tmp_dir=' . $dir));

var_dump(glob($dir . '/*'));
?>
--CLEAN--
<?php
$dir = dirname(__FILE__) . '/GHSA-626f-5vcj-8h2p';
foreach (glob($dir . '/*') as $file) {
    unlink($file);
}
@rmdir($dir);
?>
--EXPECTF--
Fatal error: Allowed memory size of 8388608 bytes exhausted %S(tried to allocate %d bytes) in Unknown on line 0
array(0) {
}
