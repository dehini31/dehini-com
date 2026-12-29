"""Isolated A/B benchmark for empty Between Us read polls (no production traffic).

Usage: python tests/impact/benchmark_poll.py path/to/php [100,500,1000,2500,5000,10000]
Four local PHP CLI servers sharing one disposable SQLite DB; at most 32 in-flight
HTTP requests. Request count is NOT concurrent user capacity. Seeded accounts are
synthetic. Compare rows touched by an otherwise idle read poll and local latency.
"""
from concurrent.futures import ThreadPoolExecutor
from pathlib import Path
import contextlib, hashlib, io, json, math, shutil, socket, sqlite3, statistics, subprocess, sys, tarfile, tempfile, time, urllib.request, urllib.error
from media_local import args, repo
from migration_v17 import config, init

def available_port():
    with socket.socket() as s:
        s.bind(("127.0.0.1",0));return s.getsockname()[1]

def seed(db, count):
    with contextlib.closing(sqlite3.connect(db)) as conn:
        conn.execute("PRAGMA foreign_keys=ON")
        now=int(time.time()); marker=now*1000-60_000
        phones=[]
        for i in range(0,count+(count%2),2):
            pair=[]
            for j in (i,i+1):
                token=hashlib.sha256(("bench-token-"+str(j)).encode()).hexdigest()[:48]
                uid=conn.execute("INSERT INTO users(email,name,pass,lang,created,verified,utoken) VALUES(?,?,'','fr',?,1,?)",(f"bench-{j}@example.test",f"Benchmark {j}",now,f"bench-{j}")).lastrowid
                conn.execute("INSERT INTO profiles(uid,handle,avatar,birth_date,social_ok,updated) VALUES(?,?,'a2','1990-01-01',1,?)",(uid,f"bench_{j}",now))
                conn.execute("INSERT INTO sessions(hash,uid,csrf,exp) VALUES(?,?,?,?)",(hashlib.sha256(token.encode()).hexdigest(),uid,"fixture",now+365*86400))
                pair.append((uid,token))
            sid=conn.execute("INSERT INTO duo_sessions(code,host_uid,mode,play_mode,lang,status,created,updated,flow,cur_ord) VALUES(?,?,'mixed','direct','fr','in_progress',?,?,1,1)",(f"BENCH{i}",pair[0][0],now,now)).lastrowid
            conn.executemany("INSERT INTO duo_participants(session_id,role,uid,joined,chat_seen) VALUES(?,?,?,?,?)",[(sid,"A",pair[0][0],now,marker),(sid,"B",pair[1][0],now,marker)])
            phones.extend((sid,token) for _,token in pair)
        conn.commit()
        return phones,marker

def bench(label, pub, root, counts):
    db=root/"impact.sqlite"; ports=[available_port() for _ in range(4)]
    config(pub,db,ports[0],True)
    cf=pub/"impact/config.php"
    cf.write_text(cf.read_text(encoding="utf-8").replace("IMPACT_BETWEEN_US_ENABLED',false","IMPACT_BETWEEN_US_ENABLED',true"),encoding="utf-8")
    schema=init(pub)
    phones,marker=seed(db,max(counts))
    procs=[]; files=[]
    try:
        for port in ports:
            log=(root/f"php-{port}.log").open("wb");files.append(log)
            proc=subprocess.Popen(args+["-S",f"127.0.0.1:{port}","-t",str(pub)],stdout=log,stderr=log);procs.append(proc)
        for port in ports:
            for _ in range(100):
                try:
                    with urllib.request.urlopen(f"http://127.0.0.1:{port}/impact/api.php?action=me",timeout=2):break
                except OSError:time.sleep(.1)
            else:raise RuntimeError("local PHP worker did not start")
        def poll(pair):
            i,(sid,token)=pair
            url=f"http://127.0.0.1:{ports[i%len(ports)]}/impact/api.php?action=duo_msgs&session={sid}&read=1"
            req=urllib.request.Request(url,headers={"X-Impact-App":"1","X-Impact-Token":token,"X-Impact-Duo":"2","X-Impact-Media":"1"})
            start=time.perf_counter()
            try:
                with urllib.request.urlopen(req,timeout=20) as r:
                    payload=json.load(r); ok=r.status==200 and payload.get("ok") is True
            except (OSError,ValueError,urllib.error.URLError):ok=False
            return ok,(time.perf_counter()-start)*1000
        for count in counts:
            with contextlib.closing(sqlite3.connect(db)) as c:
                c.execute("UPDATE duo_participants SET chat_seen=?",(marker,));c.commit()
            start=time.perf_counter()
            with ThreadPoolExecutor(max_workers=32) as pool:
                result=list(pool.map(poll,enumerate(phones[:count])))
            elapsed=time.perf_counter()-start
            good=[v for ok,v in result if ok]
            with contextlib.closing(sqlite3.connect(db)) as c:
                touched=c.execute("SELECT COUNT(*) FROM duo_participants WHERE chat_seen>?",(marker,)).fetchone()[0]
            print(json.dumps({"variant":label,"schema":schema,"requests":count,"max_in_flight":32,"php_workers":4,"success":len(good),"failed":count-len(good),"seconds":round(elapsed,2),"rps":round(count/elapsed,1),"p50_ms":round(statistics.median(good),1) if good else None,"p95_ms":round(sorted(good)[math.ceil(len(good)*.95)-1],1) if good else None,"chat_seen_rows_written":touched}),flush=True)
    finally:
        for p in procs:p.terminate()
        for p in procs:
            try:p.wait(timeout=5)
            except subprocess.TimeoutExpired:p.kill();p.wait()
        for f in files:f.close()

def main():
    counts=[int(v) for v in (sys.argv[2] if len(sys.argv)>2 else "100,500,1000").split(",")]
    if not counts or min(counts)<1 or max(counts)>10000:raise ValueError("1..10000 requests")
    with tempfile.TemporaryDirectory(prefix="impact-poll-bench-") as tmp:
        root=Path(tmp)
        for label in ("baseline","patched"):
            folder=root/label;folder.mkdir();pub=folder/"public_html";pub.mkdir()
            if label=="baseline":
                archive=subprocess.check_output(["git","-C",str(repo),"archive","033ce21894b7a36cfbd60335dee82827a5670ef1","impact"])
                with tarfile.open(fileobj=io.BytesIO(archive)) as tar:tar.extractall(pub,filter="data")
            else:shutil.copytree(repo/"impact",pub/"impact",ignore=shutil.ignore_patterns("config.php","*.sqlite","*.sqlite-wal","*.sqlite-shm"))
            bench(label,pub,folder,counts)
if __name__=="__main__":main()
