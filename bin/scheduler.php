<?php
declare(strict_types=1);
// One scheduled job for all companies. Cron: */15 * * * * php /path/bin/scheduler.php
require __DIR__.'/../app/web.php';
if(PHP_SAPI!=='cli')exit(1);
$lock=fopen(sys_get_temp_dir().'/artify_scheduler_'.md5(__DIR__).'.lock','c');
if(!$lock||!flock($lock,LOCK_EX|LOCK_NB)){fwrite(STDERR,"Previous run still busy.\n");exit(0);}
$only=(int)($argv[1]??0);$failed=0;
foreach(query('SELECT id FROM tenants ORDER BY id')->fetchAll() as $t){
    if($only&&(int)$t['id']!==$only)continue;
    try{$r=automation_run((int)$t['id']);$failed+=$r['errors'];echo 'Company '.$t['id'].': '.json_encode($r['done']).' errors: '.$r['errors']."\n";}
    catch(Throwable $e){$failed++;fwrite(STDERR,'Company '.$t['id'].': '.$e->getMessage()."\n");}
}
exit($failed?1:0);
