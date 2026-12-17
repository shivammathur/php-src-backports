--TEST--
A hard memory limit removes open temporary files and preserves user files
--SKIPIF--
<?php
if (!getenv('TEST_PHP_EXECUTABLE') || !function_exists('exec')) die('skip requires CLI and exec');
if (getenv('USE_ZEND_ALLOC') === '0') die('skip requires Zend memory manager');
?>
--FILE--
<?php
$dir = __DIR__ . '/memory-limit-' . getmypid();
if (!mkdir($dir, 0700)) {
    die('Cannot create test directory');
}
$code = <<<'PHP'
$dir = sys_get_temp_dir();
$kept = tempnam($dir, "keep");
file_put_contents($kept, "saved");
$closed = tmpfile();
$path = stream_get_meta_data($closed)['uri'];
fclose($closed);
file_put_contents($path, "reused");
$fp = tmpfile();
$body = fopen("php://temp/maxmemory:1", "w+");
fwrite($body, "body");
echo count(glob($dir . "/*")), "\n";
fflush(STDOUT);
str_repeat("x", 32 * 1024 * 1024);
PHP;
$script = $dir . '.php';
file_put_contents($script, "<?php\n" . $code);
putenv("TMPDIR=$dir");
putenv("TMP=$dir");
putenv("TEMP=$dir");
$command = escapeshellarg(getenv('TEST_PHP_EXECUTABLE'))
    . ' -n -d memory_limit=8M -d sys_temp_dir=' . escapeshellarg($dir)
    . ' ' . escapeshellarg($script) . ' 2>&1';
exec($command, $lines, $status);
unlink($script);
var_dump($status, $lines[0], strpos(implode("\n", $lines), 'Allowed memory size') !== false);
$paths = glob($dir . '/*');
$contents = array_map('file_get_contents', $paths);
sort($contents);
var_dump($contents);
foreach ($paths as $path) unlink($path);
rmdir($dir);
?>
--EXPECT--
int(1)
string(1) "4"
bool(true)
array(2) {
  [0]=>
  string(6) "reused"
  [1]=>
  string(5) "saved"
}
