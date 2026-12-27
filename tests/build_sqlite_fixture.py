import re,pathlib
root=pathlib.Path(__file__).resolve().parents[1]; src=(root/'database/schema.sql').read_text()
def split(s):
 depth=0;start=0;out=[];quote=False
 for i,c in enumerate(s):
  if c=="'":quote=not quote
  if not quote:
   if c=='(':depth+=1
   if c==')':depth-=1
   if c==',' and depth==0:out.append(s[start:i].strip());start=i+1
 out.append(s[start:].strip());return out
tables={}
for m in re.finditer(r'CREATE TABLE (\w+)\s*\((.*?)\)\s*ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;',src,re.S):tables[m[1]]=split(m[2])
for m in re.finditer(r'ALTER TABLE (\w+)\s+(.*?);',src,re.S):
 for item in split(m[2]):
  item=re.sub(r'^ADD CONSTRAINT \w+ ','',item)
  item=re.sub(r'^ADD (?:COLUMN )?','',item)
  tables[m[1]].append(item)
out=['PRAGMA foreign_keys=ON;']
for tb,cols in tables.items():
 new=[];constraints=[]
 for c in cols:
  if c.startswith('KEY '):continue
  if c.startswith('UNIQUE KEY '):constraints.append(re.sub(r'^UNIQUE KEY \w+','UNIQUE',c));continue
  if c.startswith('FOREIGN KEY'):constraints.append(c);continue
  c=c.replace('BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY','INTEGER PRIMARY KEY AUTOINCREMENT')
  c=c.replace(' UNSIGNED','').replace(' ON UPDATE CURRENT_TIMESTAMP','')
  new.append(c)
 out.append(f'CREATE TABLE {tb} (\n '+',\n '.join(new+constraints)+'\n);')
(root/'tests/schema.sqlite.sql').write_text('\n'.join(out)+'\n')
print(len(tables),'tables translated for portable tests (not a production migration)')
