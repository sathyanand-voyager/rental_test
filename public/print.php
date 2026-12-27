<?php
declare(strict_types=1);
require __DIR__.'/../app/domain.php';
session_start_secure();
header('Cache-Control: no-store');header('X-Frame-Options: DENY');header('X-Content-Type-Options: nosniff');
$u=current_user();$module= (string)($_GET['module']??'');$id=(int)($_GET['id']??0);
try{must($u!==null&&in_array($module,['invoices','contracts','supplier_bills','payments'],true)&&permit($u,$module),'Permission denied.');$r=row_for($u,$module,$id);}catch(Throwable $e){http_response_code(403);exit('Document unavailable.');}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><title><?=esc(spec($module)['label'])?> #<?=esc($id)?></title><link rel="stylesheet" href="assets/app.css"></head><body><main><section class="card"><h1><?=esc($u['tenant_name'])?></h1><h2><?=esc(spec($module)['label'])?> #<?=esc($id)?></h2><p>Status: <?=esc($r['status'])?> · Currency: <?=esc($u['currency'])?></p><dl class="detail"><?php foreach(spec($module)['fields'] as $key=>$f):?><div><dt><?=esc($f['label'])?></dt><dd><?=esc($r[$key]??'—')?></dd></div><?php endforeach;?></dl><?php if(in_array($module,['invoices','supplier_bills'],true)):?><h2>Total: <?=esc($u['currency'].' '.money(invoice_total($r)))?></h2><?php endif;?><p>Use your browser's Print command to save or print. Draft documents are not posted transactions.</p></section></main></body></html>
