<?php
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$c = app("blade.compiler");
$root = dirname(__DIR__);
$dir = $root . "/storage/framework/views/_dbg";
if (!is_dir($dir)) mkdir($dir, 0777, true);
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . "/resources/views"));
$bad = 0;
foreach ($files as $f) {
    if (!$f->isFile() || !str_ends_with($f->getFilename(), ".blade.php")) continue;
    $rel = str_replace($root . DIRECTORY_SEPARATOR, "", $f->getPathname());
    $out = $c->compileString(file_get_contents($f->getPathname()));
    $tmp = $dir . "/" . md5($rel) . ".php";
    file_put_contents($tmp, $out);
    $o = [];
    exec("php -l " . escapeshellarg($tmp) . " 2>&1", $o, $code);
    if ($code !== 0) { $bad++; echo "FAIL $rel\n  " . implode("\n  ", array_slice($o, 0, 3)) . "\n"; }
}
echo $bad === 0 ? "ALL BLADE OK\n" : "$bad view(s) gagal\n";
