--TEST--
Apache: virtual() preserves the caller line number
--SKIPIF--
<?php include "skipif.inc"; ?>
--FILE--
<?php

require_once "tester.inc";

$code = array(
    'index.php' => <<<EOT
<?php
virtual('/included.php');
try {
    throw new Exception('caller');
} catch (Exception \$e) {
    echo \$e->getLine(), "\n";
}
EOT
    ,
    'included.php' => '<?php return;',
);

$tester = new Apache2Handler\Tester('', $code);
$tester->start();
$tester->expectLogStartNotices();
$tester->request()->expectBody('4');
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
Apache2Handler\Tester::clean();
?>
