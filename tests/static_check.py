import json,re,pathlib
p=pathlib.Path(__file__).resolve().parents[1]
m=json.loads((p/'config/modules.json').read_text())
sql=(p/'database/schema.sql').read_text()
actions=(p/'app/domain.php').read_text()
targets=dict(re.findall(r"'([a-z_]+)'=>'([a-z_]+)'",actions.split('function action_target')[1].split('function apply_action')[0]))
count=0
for k,s in m.items():
 assert f'CREATE TABLE {k} (' in sql,k
 assert json.loads((p/'modules'/k/'manifest.json').read_text())==s
 assert (p/'modules'/k/'controller.php').is_file()
 block=sql.split(f'CREATE TABLE {k} (')[1].split('ENGINE=InnoDB')[0]
 for f,d in s['fields'].items():
  assert re.search(r'\b'+f+r'\s',block) or re.search(r'ALTER TABLE '+k+r' [^;]*ADD COLUMN '+f+r'\s',sql),(k,f)
  if d['type'].startswith('ref('): assert d['type'][4:-1] in m
 for a,states in s['transitions'].items():
  assert all(x in s['states'] for x in states),(k,a)
  target='held' if k=='deposits' and a=='hold' else ('in_progress' if k=='tickets' and a=='assign' else targets[a])
  assert target in s['states'],(k,a,target)
  count+=1
print(f'Static schema, reference and state graph checks passed: {len(m)} modules, {count} action definitions.')
