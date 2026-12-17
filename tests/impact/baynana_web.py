"""Disposable integration test. Never opens an existing database or public site."""
import json, os, shutil, sqlite3, subprocess, time, hashlib, secrets, socket, tempfile, http.cookiejar
from pathlib import Path
from urllib import request, parse, error

php = Path(shutil.which('php')).resolve()
args=[str(php), '-n', '-d','extension_dir='+str(php.parent/'ext')]
for ext in ('pdo_sqlite','mbstring','openssl','fileinfo','intl','curl'):
 if (php.parent/'ext'/('php_'+ext+'.dll')).exists():args+=['-d','extension='+ext]
with tempfile.TemporaryDirectory() as tmp:
 base=Path(tmp)
 db=base/'qa.sqlite'
 site=base/'public/impact'
 site.mkdir(parents=True)
 for f in ['api.php','go.php','questions.json']:
  shutil.copy2(Path('impact')/f,site/f)
 shutil.copytree('impact/lib',site/'lib')
 with socket.socket() as sock:
  sock.bind(('127.0.0.1',0))
  port=sock.getsockname()[1]
 url='http://127.0.0.1:%d/impact/'%port
 (site/'config.php').write_text("<?php define('IMPACT_DB_PATH','"+db.as_posix()+"');define('IMPACT_SITE_URL','"+url+"');define('IMPACT_BETWEEN_US_ENABLED',true);")
 subprocess.run(args+['-r',"require 'lib/bootstrap.php';db();"],cwd=site,check=True)
 assert db.exists()
 conn=sqlite3.connect(db)
 def who(name):
  t=secrets.token_hex(24)
  c=secrets.token_hex(16)
  uid=conn.execute("INSERT INTO users(email,name,pass,lang,created,verified,utoken) VALUES(?,?, '', 'fr', ?,1,?)",(name+'@example.test',name,int(time.time()),secrets.token_hex(8))).lastrowid
  conn.execute("INSERT INTO sessions(hash,uid,csrf,exp) VALUES(?,?,?,?)",(hashlib.sha256(t.encode()).hexdigest(),uid,c,int(time.time())+3600))
  conn.commit()
  return {'X-Impact-Token':t,'X-CSRF':c}
 A,B=who('Alpha'),who('Beta')
 log=open(base/'php.log','w')
 server=subprocess.Popen(args+['-S','127.0.0.1:'+str(port),'-t',str(site.parent)],stdout=log,stderr=log)
 try:
  time.sleep(1)
  assert server.poll() is None
  def req(user,action,body=None,status=200,**query):
   headers={'X-Requested-With':'impact','X-Impact-Duo':'2','Content-Type':'application/json',**user}
   r=request.Request(url+'api.php?'+parse.urlencode(dict(action=action,**query)),json.dumps(body).encode() if body is not None else None,headers)
   try:res=request.urlopen(r,timeout=10)
   except error.HTTPError as e:res=e
   raw=res.read()
   if res.status!=status:raise RuntimeError((action,res.status,raw[:160]))
   return json.loads(raw)
  assert request.urlopen(url+'go.php').status==200
  sid=req(A,'duo_create',dict(mode='impact_compare',play_mode='async',pack_id=810005,lang='ar'))['session']['id']
  link=req(A,'duo_invite_external',dict(session=sid))['link']
  child=subprocess.Popen(['node','tests/impact/baynana_guest.js',link])
  for _ in range(65):
   time.sleep(.4)
   if child.poll() is not None:break
   if req(A,'duo_state',session=sid)['journey']['phase']=='answer':
    req(A,'duo_answer',dict(session=sid,ord=1,option_key='positive',text='private-check'))
    break
  assert child.wait(timeout=35)==0
 finally:
  conn.close()
  server.terminate()
  server.wait()
  log.close()
  for line in (base/'php.log').read_text(errors='replace').splitlines():
   if 'Fatal error' in line or 'Uncaught' in line or 'Warning:' in line:print(line[:175])
