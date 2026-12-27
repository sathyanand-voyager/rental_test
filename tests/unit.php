<?php
declare(strict_types=1);
require __DIR__.'/../app/domain.php';
function check($condition,string $message): void {if(!$condition)throw new RuntimeException($message);}
check(cents('10.250')===10250,'Decimal conversion');
check(money(10250)==='10.250','Money format');
check(invoice_total(['subtotal'=>'100.000','tax_percent'=>'10.000'])===110000,'Tax example only');
check(count(specs())===119,'Module count');
foreach(specs() as $k=>$s)foreach($s['transitions'] as $a=>$from){
  $target=($k==='deposits'&&$a==='hold')?'held':(($k==='tickets'&&$a==='assign')?'in_progress':action_target($a));
  check(in_array($target,$s['states'],true),"Invalid target $k/$a/$target");
  foreach($from as $f)check(in_array($f,$s['states'],true),"Invalid source $k/$a");
}
echo "Pure unit tests passed. Database integration tests still required.\n";
