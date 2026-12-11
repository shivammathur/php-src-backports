<?php

/* Helpers for the oom_rfc1867_*.phpt tests.
 *
 * Each test posts a multipart/form-data body to php-cgi with a small
 * memory_limit and every input limit raised, so that only the memory limit
 * bounds what the parser accumulates. */

define('OOM_RFC1867_BOUNDARY', '---------------------------12345');

function oom_rfc1867_part($fh, $headers, $body)
{
    fwrite($fh, '--' . OOM_RFC1867_BOUNDARY . "\r\n" . $headers . "\r\n\r\n" . $body . "\r\n");
}

/* Writes $bytes bytes of $char, a chunk at a time, so the test itself doesn't
 * need a multi-megabyte string in memory. */
function oom_rfc1867_fill($fh, $bytes, $char = 'A')
{
    while ($bytes > 0) {
        $chunk = min($bytes, 1024 * 1024);
        fwrite($fh, str_repeat($char, $chunk));
        $bytes -= $chunk;
    }
}

/* Calls $writeBody() to write the body parts, appends the closing boundary,
 * posts the result and prints what php-cgi reported.
 *
 * $extraIni is passed as additional -d options, for the paths that only run
 * with a given extension configured (mbstring translation, upload progress). */
function oom_rfc1867_request($writeBody, $memoryLimit = '8M', array $extraIni = array(), $target = null)
{
    $bodyFile = tempnam(sys_get_temp_dir(), 'oom_rfc1867');
    $fh = fopen($bodyFile, 'wb');
    $writeBody($fh);
    fwrite($fh, '--' . OOM_RFC1867_BOUNDARY . "--\r\n");
    fclose($fh);

    $cmd = array(
        getenv('TEST_PHP_CGI_EXECUTABLE'),
        '-C',
        '-n',
        '-d', 'memory_limit=' . $memoryLimit,
        '-d', 'post_max_size=1G',
        '-d', 'upload_max_filesize=1G',
        '-d', 'max_input_vars=10000000',
        '-d', 'max_file_uploads=1000000',
        '-d', 'max_multipart_body_parts=10000000',
        '-d', 'max_input_time=-1',
        '-d', 'html_errors=0',
        '-d', 'display_startup_errors=1',
    );

    foreach ($extraIni as $ini) {
        $cmd[] = '-d';
        $cmd[] = $ini;
    }

    $env = array_merge($_ENV, array(
        'REDIRECT_STATUS' => '1',
        'CONTENT_TYPE' => 'multipart/form-data; boundary=' . OOM_RFC1867_BOUNDARY,
        'CONTENT_LENGTH' => filesize($bodyFile),
        'REQUEST_METHOD' => 'POST',
        'SCRIPT_FILENAME' => $target ? $target : dirname(__FILE__) . '/oom_rfc1867_target.inc',
    ));

    $spec = array(
        0 => array('file', $bodyFile, 'r'),
        1 => array('pipe', 'w'),
        2 => array('pipe', 'w'),
    );

    $pipes = array();
    $cmd = implode(' ', array_map('escapeshellarg', $cmd));
    $handle = proc_open($cmd, $spec, $pipes, getcwd(), $env, array('bypass_shell' => true));
    $out = stream_get_contents($pipes[1]);
    $err = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($handle);
    unlink($bodyFile);

    /* Drop the CGI headers, keep the body. */
    $out = preg_replace("/^.*?\r\n\r\n/s", '', $out);
    echo trim(str_replace("\r\n", "\n", $out)), "\n";
    if ($err !== '') {
        echo 'stderr: ', trim($err), "\n";
    }
}
