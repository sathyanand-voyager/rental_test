<?php
declare(strict_types=1);
require_once __DIR__.'/reports.php';
final class ModuleController {
    private $name;
    public function __construct(string $name){spec($name);$this->name=$name;}
    public function index(array $u,int $p=1,string $status=''): array{return list_rows($u,$this->name,$p,$status);}
    public function show(array $u,int $id): array{must(permit($u,$this->name),'Permission denied.');return row_for($u,$this->name,$id);}
    public function save(array $u,array $data,?int $id=null): int{return save_record($u,$this->name,$data,$id);}
    public function transition(array $u,int $id,int $version,string $action): void {apply_action($u,$this->name,$id,$version,$action);}
}
function module_controller(string $name): ModuleController {spec($name);return require ROOT.'/modules/'.$name.'/controller.php';}
