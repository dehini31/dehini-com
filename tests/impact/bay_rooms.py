from pathlib import Path
# Run the same disposable PHP/SQLite fixture as the two-player suite.
fixture=Path(__file__).with_name('baynana_pair.py').read_text(encoding='utf8')
setup=fixture[:fixture.index("  for mode in [")]
cleanup=fixture[fixture.rindex(" finally:"):]
cases="""
  import concurrent.futures as cf
  people=[A,B]+[who('Member'+str(i)) for i in range(2,102)]
  conn.execute("INSERT INTO profiles(uid,birth_date,social_ok,updated) SELECT id,'1995-05-03',1,0 FROM users")
  conn.commit()
  assert conn.execute('PRAGMA user_version').fetchone()[0]==20
  for mode,num in [('impact_compare',100),('impact_guess',3),('impact_guess',100)]:
   # Independent scenarios, each gets a fresh quota in this disposable fixture.
   conn.execute("DELETE FROM rate WHERE k LIKE 'bay.room.%'")
   conn.commit()
   def call(w,act,status=200,**kwargs):
    return req(w,'bay_room_'+act,dict(mode=mode,**kwargs),status)
   def state(w):
    return req(w,'bay_room_state',mode=mode,lang='ar')
   assert state(A)['phase']=='idle'
   call(A,'create',400,size=6)
   room=call(A,'create',size=5)
   rid=room['id']
   assert state(B)=={'ok':True,'phase':'idle'}
   call(A,'start',409,id=rid,ord=0)
   call(B,'join',404,code='000000000000')
   conn.execute('INSERT INTO blocks VALUES(1,2,1)')
   conn.commit()
   call(B,'join',403,code=room['code'])
   conn.execute('DELETE FROM blocks')
   conn.execute("UPDATE profiles SET birth_date=date('now','-17 years') WHERE uid=2")
   conn.commit()
   call(B,'join',404,code=room['code'])
   conn.execute("UPDATE profiles SET birth_date='1995-05-03' WHERE uid=2")
   conn.commit()
   for w in people[1:num]:
    assert 'code' not in call(w,'join',code=room['code'])
   if num==100:call(people[100],'join',409,code=room['code'])
   call(B,'start',403,id=rid,ord=0)
   current=call(A,'start',id=rid,ord=0)
   call(people[101],'join',404,code=room['code'])
   assert current['count']==num
   for i in range(1,6):
    assert current['ord']==i and current['question']
    assert 'votes' not in current and 'truth' not in current
    call(A,'reveal',409,id=rid,ord=i)
    call(A,'answer',409,id=rid,ord=i-1,choice='negative')
    def respond(j):
     w=people[j]
     choice='skip' if i==3 else ('positive' if j%2==0 else 'negative')
     res=call(w,'answer',id=rid,ord=i,choice=choice)
     assert 'votes' not in res and 'truth' not in res and res['mine']==choice
     if mode=='impact_guess':assert res['turn']==(j==(i-1)%num)
    with cf.ThreadPoolExecutor(max_workers=4) as pool:list(pool.map(respond,range(num)))
    call(B,'answer',409,id=rid,ord=i,choice='negative')
    result=call(A,'reveal',id=rid,ord=i)
    assert state(B)['votes']==result['votes']
    assert sum(result['votes'].values())==(0 if i==3 else num-int(mode=='impact_guess'))
    if mode=='impact_guess':assert ('truth' in result)==(i!=3)
    if i<5:current=call(A,'next',id=rid,ord=i)
   call(A,'next',409,id=rid,ord=5)
   call(A,'leave',id=rid)
   assert state(B)['phase']=='idle'
   assert conn.execute('select count(*) from bay_members').fetchone()[0]==0
   if num==3:
    room=call(A,'create',size=10)
    rid=room['id']
    call(B,'join',code=room['code'])
    call(people[2],'join',code=room['code'])
    call(A,'start',id=rid,ord=0)
    call(B,'leave',id=rid)
    assert state(A)['count']==2
    assert state(B)['phase']=='idle'
    conn.execute('UPDATE bay_rooms SET since=since-31')
    conn.commit()
    assert call(A,'reveal',id=rid,ord=1)['votes']=={}
    conn.execute('UPDATE bay_rooms SET expires=0')
    conn.commit()
    assert state(A)['phase']=='idle'
    call(A,'leave',id=call(A,'create',size=20)['id'])
   print(mode,num,'members, 5 rounds, privacy, permissions, cleanup OK',flush=True)
"""
exec(compile(setup+cases+cleanup,'bay_rooms_fixture','exec'))
