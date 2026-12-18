<?php
declare(strict_types=1);
$checks=[
 'PHP 8.1+' => PHP_VERSION_ID>=80100,
 'PDO' => extension_loaded('pdo'),
 'PDO MySQL' => extension_loaded('pdo_mysql'),
 'JSON' => extension_loaded('json'),
 'mbstring' => extension_loaded('mbstring'),
 'fileinfo' => extension_loaded('fileinfo'),
 'session' => extension_loaded('session'),
];
$failed=false;foreach($checks as $name=>$ok){echo ($ok?'[OK] ':'[FAIL] ').$name.PHP_EOL;if(!$ok)$failed=true;}exit($failed?1:0);
