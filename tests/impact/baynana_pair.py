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
  for mode in ['impact_compare','impact_guess']:
   packs=req(A,'lib_packs',mode=mode,lang='ar')['items']
   assert [p['size'] for p in packs]==[5,10,20]
   sid=req(A,'duo_create',dict(mode=mode,play_mode='async',pack_id=packs[0]['id'],lang='ar'))['session']['id']
   link=req(A,'duo_invite_external',dict(session=sid))['link']
   token=parse.parse_qs(parse.urlparse(link).query)['duo'][0]
   assert parse.urlparse(link).hostname=='127.0.0.1'
   req(B,'duo_accept',dict(token=token))
   def state(w):return req(w,'duo_state',session=sid,lang='ar')
   seen=set()
   for j in range(1,packs[0]['size']+1):
    Q=state(A)['current']
    assert Q['text']==state(B)['current']['text'] and Q['stable_id'] not in seen
    seen.add(Q['stable_id'])
    data=dict(session=sid,ord=j)
    key=dict(option_key='positive')
    req(A,'duo_answer',dict(**data,**key,text=('alpha-note-'+str(j)),share='private' if j==3 else 'shared'))
    assert ('alpha-note-'+str(j)) not in str(state(B))
    if j==4:req(B,'duo_skip',data)
    else:req(B,'duo_answer',dict(**data,**key,text='beta-note'))
    a,b=state(A)['current'],state(B)['current']
    assert a['revealed'] and b['revealed']
    if j in [3,4]:assert not a['partner'] and not b['partner']
    else:assert a['partner'][0]['text']=='beta-note' and b['partner'][0]['text']==('alpha-note-'+str(j))
    if mode=='impact_guess':assert a['mine'][0]['kind']==('answer' if j%2 else 'guess')
    for w in [A,B]:req(w,'duo_ready',data)
   assert state(A)['journey']['phase']=='done'
   print(mode,len(seen),'rounds OK')
  assert req(A,'lib_packs',mode='what_connects_us')['items']==[]
  req(A,'duo_create',dict(mode='what_connects_us',play_mode='async',random=True),400)
  assert req(A,'lib_packs',mode='impact_letters')['items']==[]
  req(A,'duo_create',dict(mode='impact_letters',play_mode='async',random=True),400)
  sid=req(A,'duo_create',dict(mode='impact_compare',play_mode='async',random=True))['session']['id']
  tok=req(A,'duo_invite_external',dict(session=sid))['token']
  guest=dict(token=tok,pseudonym='Guest',birth_date='1990-01-01',terms=True)
  assert req({},'duo_guest_join',guest)['ok']
  req({},'duo_guest_join',guest,410)
  conn.execute("UPDATE duo_sessions SET mode='what_connects_us' WHERE id=?",(sid,))
  conn.commit()
  req(A,'duo_state',session=sid,status=409)
  req(A,'duo_answer',dict(session=sid,ord=1,text='test'),409)
  assert not any(x['id']==sid for x in req(A,'duo_my')['items'])
  assert conn.execute('SELECT COUNT(*) FROM duo_sessions WHERE id=?',(sid,)).fetchone()[0]==1
  print('Old session hidden, retained, unplayable')
  print('Guest accepted, invite reuse blocked, retired mode disabled')
 finally:
  conn.close()
  server.terminate()
  server.wait()
  log.close()
  for line in (base/'php.log').read_text(errors='replace').splitlines():
   if 'Fatal error' in line or 'Uncaught' in line or 'Warning:' in line:print(line[:175])
