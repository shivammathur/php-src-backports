--TEST--
Apache: virtual() fatal error in the included script
--SKIPIF--
<?php include "skipif.inc"; ?>
--FILE--
<?php

require_once "tester.inc";

$cfg = <<<EOT
php_admin_flag display_errors Off
EOT;

// PHP 5.2 uses the native C stack for nested calls.
$code = array(
    'index.php' => <<<EOT
<?php
function deep(\$depth, \$fatal) {
    \$a = \$b = \$c = \$d = \$e = \$depth;
    if (\$depth) {
        return deep(\$depth - 1, \$fatal);
    }
    if (\$fatal) {
        trigger_error('fatal', E_USER_ERROR);
    }
}
function on_shutdown() {
    echo "shutdown\n";
}
register_shutdown_function('on_shutdown');
echo "before\n";
virtual('/' . (isset(\$_GET['include']) ? \$_GET['include'] : 'fatal') . '.php');
deep(512, false);
echo "after\n";
EOT
    ,
    'fatal.php' => <<<EOT
<?php
echo "fatal\n";
deep(512, true);
EOT
    ,
    'nested.php' => <<<EOT
<?php
echo "nested\n";
virtual('/fatal.php');
deep(512, false);
echo "nested after\n";
EOT
    ,
    'invalid.php' => <<<EOT
<?php
function deep() {}
echo "invalid\n";
EOT
    ,
    'success.php' => <<<EOT
<?php
echo "success\n";
EOT
    ,
);

$tester = new Tester($cfg, $code);
$tester->start();
$tester->expectLogStartNotices();
$tester->request()->expectBody(array('before', 'fatal', 'shutdown'));
$tester->request('include=nested')->expectBody(array('before', 'nested', 'fatal', 'shutdown'));
// The request continues if nothing of the included script was executed.
$tester->request('include=invalid')->expectBody(array('before', 'after', 'shutdown'));
$tester->request('include=success')->expectBody(array('before', 'success', 'after', 'shutdown'));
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
