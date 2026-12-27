<?php
declare(strict_types=1);
require __DIR__.'/../app/bootstrap.php';
if(PHP_SAPI!=='cli')exit(1);
try {
 $n=one("SELECT COUNT(*) n FROM information_schema.tables WHERE table_schema=DATABASE()");
 must((int)$n['n']===0,'Installer requires an empty dedicated database; existing databases are never modified.');
 // SQL DDL is not transactional in MySQL. If installation fails, create a fresh empty schema and retry.
 $sql=file_get_contents(ROOT.'/database/schema.sql');$sql=preg_replace('/^\s*--[^\r\n]*$/m','',$sql);
 foreach(explode(';',$sql) as $stmt)if(trim($stmt)!=='')db()->exec($stmt);
 echo "Standalone schema installed. Provision company and accounts next.\n";
}catch(Throwable $e){fwrite(STDERR,"Install failed: ".$e->getMessage().PHP_EOL);exit(1);}
