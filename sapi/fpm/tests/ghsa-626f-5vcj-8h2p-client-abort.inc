<?php
/* PHP 5 does not have FPM\Tester. Run one worker on a private Unix socket. */
function wait_for_fpm($log, $pattern)
{
    $deadline = microtime(true) + 5;
    do {
        if (preg_match($pattern, file_get_contents($log))) {
            return;
        }
        usleep(10000);
    } while (microtime(true) < $deadline);
    die("Missing FPM log entry: " . $pattern . "\n" . file_get_contents($log));
}

function start_fpm($uploadDir)
{
    $fpm = getenv('TEST_PHP_FPM_EXECUTABLE') ?: dirname(__DIR__) . '/php-fpm';
    $base = sys_get_temp_dir() . '/fpm-' . getmypid();
    if (!mkdir($base, 0700)) {
        die("Cannot create FPM test directory");
    }
    $base .= '/test';
    $cfg = $base . '.conf';
    $log = $base . '.log';
    $socket = $base . '.sock';
    $script = $base . '.php';
    $user = getenv("TEST_FPM_RUN_AS_ROOT") ? "user = root" : "";
    file_put_contents($script, '<?php echo "script ran\n";');
    file_put_contents($cfg, <<<CFG
[global]
error_log = $log
[unconfined]
$user
listen = $socket
pm = static
pm.max_children = 1
php_admin_value[upload_tmp_dir] = $uploadDir
php_admin_flag[display_errors] = On
php_admin_flag[display_startup_errors] = On
php_admin_flag[log_errors] = Off
php_admin_flag[implicit_flush] = On
php_admin_value[max_file_uploads] = 1
CFG
    );
    $cmd = 'exec ' . escapeshellarg($fpm) . ' -n -F -y ' . escapeshellarg($cfg);
    if (getenv('TEST_FPM_RUN_AS_ROOT')) {
        $cmd .= ' -R';
    }
    $proc = proc_open($cmd, array(2 => array('file', $log, 'a')), $pipes);
    register_shutdown_function(function () use ($proc, $cfg, $script, $socket, $log) {
        proc_terminate($proc);
        proc_close($proc);
        foreach (array($cfg, $script, $socket, $log) as $path) {
            @unlink($path);
        }
        @rmdir(dirname($cfg));
    });
    wait_for_fpm($log, '/ready to handle connections/');
    return array($script, $socket, $log);
}
