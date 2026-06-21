<?php

declare(strict_types=1);

use Demo\Store\LoteStore;

require __DIR__.'/vendor/autoload.php';

$dataDir = __DIR__.'/.data';
if (! is_dir($dataDir)) {
    mkdir($dataDir, 0777, true);
}

$pdo = new PDO('sqlite:'.$dataDir.'/demo.sqlite');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

return ['store' => new LoteStore($pdo)];
