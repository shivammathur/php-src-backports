--TEST--
Apache: virtual() fatal error must not resume with stale shared variables
--SKIPIF--
<?php include "skipif.inc"; ?>
--FILE--
<?php

require_once "tester.inc";

$cfg = <<<EOT
php_admin_flag display_errors Off
EOT;

$code = array(
    'index.php' => <<<PHP
<?php
class Box { public \$data; }
function render() {
    \$text = str_repeat('V', 24);
    echo "before\\n";
    virtual('/fatal.php');
    \$replacement = new Box;
    \$replacement->data = 42;
    \$text[16] = chr(123);
    echo "after:{\$replacement->data}\\n";
}
function on_shutdown() {
    echo "shutdown\\n";
}
register_shutdown_function('on_shutdown');
render();
PHP
    ,
    'fatal.php' => <<<PHP
<?php
\$text = null;
trigger_error('fatal', E_USER_ERROR);
PHP
    ,
    'health.php' => '<?php echo "ok\n";',
);

$tester = new Tester($cfg, $code);
$tester->start();
$tester->expectLogStartNotices();
$tester->request()->expectBody(array('before', 'shutdown'));
$tester->request('', array(), '/health.php')->expectBody('ok');
$tester->terminate();
$tester->expectLogTerminatingNotices();
$tester->close();

?>
Done
--EXPECT--
Done
--CLEAN--
<?php
require_once "tester.inc";
Tester::clean();
?>
