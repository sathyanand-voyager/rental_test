<?php
declare(strict_types=1);
// Links between workflow steps. Runs inside apply_action's transaction.
function movement_charges(array $u,array $contract): int {
    $t=0;foreach(query("SELECT charge FROM vehicle_movements WHERE tenant_id=? AND reservation_id=? AND status<>'cancelled'",[$u['tenant_id'],(int)($contract['reservation_id']??0)])->fetchAll() as $x)$t+=cents($x['charge']??'0');return $t;
}
function vehicle_ready_gate(array $u,int $vehicle): void {
    must(!one("SELECT id FROM vehicle_readiness WHERE tenant_id=? AND vehicle_id=? AND status='pending'",[$u['tenant_id'],$vehicle]),'Vehicle is not ready. Complete its readiness check first.');
    must(!one("SELECT id FROM work_orders WHERE tenant_id=? AND vehicle_id=? AND (status='in_progress' OR (status='approved' AND kind IN('repair','damage','accident','breakdown')))",[$u['tenant_id'],$vehicle]),'Vehicle has an open repair job. Close the job card first.');
}
function flow_links(array $u,string $m,array $r,string $a): void {
    if(($m==='contracts'&&$a==='activate')||($m==='trips'&&$a==='start'))vehicle_ready_gate($u,(int)$r['vehicle_id']);
    if($m==='contracts'&&$a==='return'&&$r['kind']==='rental'){
        $i=one("SELECT * FROM inspections WHERE tenant_id=? AND contract_id=? AND direction='in' AND status='completed' ORDER BY id DESC LIMIT 1",[$u['tenant_id'],$r['id']]);
        if($i===null)return; // the return step itself reports the missing inspection
        $bad=[];foreach(['exterior','interior','tyres','lights','documents','spare_tyre','tools','accessories'] as $k)if(in_array($i['chk_'.$k]??'',['damaged','missing'],true))$bad[]=str_replace('_',' ',$k).' '.$i['chk_'.$k];
        $job=null;
        if($bad||cents($i['damage_charge']??'0')>0)$job=insert_internal($u,'work_orders',['vehicle_id'=>$r['vehicle_id'],'kind'=>'damage','description'=>'Return of agreement #'.$r['id'].': '.($bad?implode(', ',$bad):'damage charged').'. '.($i['condition_notes']??''),'estimated_cost'=>'0.000','scheduled_on'=>date('Y-m-d')]);
        insert_internal($u,'vehicle_readiness',['vehicle_id'=>$r['vehicle_id'],'contract_id'=>$r['id'],'cleaned'=>'no','fuel_ok'=>'no','safety_ok'=>'no','work_order_id'=>$job]);
    }
    if($m==='vehicle_readiness'&&$a==='ready'){
        must($r['cleaned']==='yes'&&$r['fuel_ok']==='yes'&&$r['safety_ok']==='yes','Set all three checks to yes and save first.');
        if($r['work_order_id'])must(in_array(row_for($u,'work_orders',(int)$r['work_order_id'])['status'],['completed','cancelled'],true),'Complete or cancel the damage job card first.');
    }
    if($m==='spare_requisitions'&&$a==='issue'){
        must(!empty($r['job_id']),'Choose the job card before issuing.');
        must(row_for($u,'parts',(int)$r['part_id'])['branch_id']==$r['branch_id'],'Part belongs to another store.');
        $job=row_for($u,'work_orders',(int)$r['job_id']);must(in_array($job['status'],['approved','in_progress'],true),'Job card must be approved or in progress.');
        $s=save_record($u,'stock_moves',['part_id'=>$r['part_id'],'move_kind'=>'issue','quantity'=>$r['quantity'],'reference'=>'REQ-'.$r['id'],'job_id'=>$r['job_id'],'move_date'=>date('Y-m-d')]);
        flow_step($u,'stock_moves',$s,'post');
    }
}
