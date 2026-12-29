"""Isolated scheduled virtual-user capacity test. NO production network or data.
Usage: python tests/impact/load_virtual_users.py path/to/php.exe
Optional --mixed: 60% reads, 20% pull, 10% me, 10% synthetic sends.
Default: one idle authenticated Duo poll per virtual user in a 20s window, evenly phased.
Drops at the 20 in-flight cap count as failed demand, not successful users.
Four CLI workers, Windows PC, no web-SAPI OPcache: not hosting certification.
"""
from concurrent.futures import ThreadPoolExecutor
from pathlib import Path
import sys
import contextlib, json, math, shutil, sqlite3, subprocess, tempfile, threading, time, urllib.request, urllib.error
from benchmark_poll import available_port, seed
from media_local import args, repo
from migration_v17 import config, init

WINDOW=20.0
CAP=20
COUNTS=(100,500,1000,2500,5000,10000)
def percentile(vals,p):
    return round(sorted(vals)[math.ceil(len(vals)*p)-1],1) if vals else None

def main():
    mixed = "--mixed" in sys.argv[2:]
    with tempfile.TemporaryDirectory(prefix="impact-load-virtual-") as tmp:
        root=Path(tmp); pub=root/"public_html";pub.mkdir()
        shutil.copytree(repo/"impact",pub/"impact",ignore=shutil.ignore_patterns("config.php","*.sqlite","*.sqlite-wal","*.sqlite-shm"))
        db=root/"impact.sqlite"
        ports=[available_port() for _ in range(4)]
        config(pub,db,ports[0],True)
        cf=pub/"impact/config.php"
        cf.write_text(cf.read_text(encoding="utf-8").replace("IMPACT_BETWEEN_US_ENABLED',false","IMPACT_BETWEEN_US_ENABLED',true"),encoding="utf-8")
        schema=init(pub)
        phones,marker=seed(db,max(COUNTS))
        print(json.dumps({"mixed":mixed,"fixture_accounts":len(phones),"schema":schema,"workers":4,"cap":CAP,"window_s":WINDOW,"opcache":False}),flush=True)
        procs=[]; logs=[]
        try:
            for port in ports:
                log=(root/f"worker-{port}.log").open("wb");logs.append(log)
                procs.append(subprocess.Popen(args+["-S",f"127.0.0.1:{port}","-t",str(pub)],stdout=log,stderr=log))
            for port in ports:
                for _ in range(100):
                    try:
                        with urllib.request.urlopen(f"http://127.0.0.1:{port}/impact/api.php?action=me",timeout=2):break
                    except OSError:time.sleep(.1)
                else:raise RuntimeError("worker not ready")
            for count in COUNTS:
                slots=threading.BoundedSemaphore(CAP)
                active=peak=dropped=0
                lock=threading.Lock(); futures=[]
                def poll(i,who):
                    nonlocal active
                    sid,token=who
                    start=time.perf_counter()
                    try:
                        url=f"http://127.0.0.1:{ports[i%4]}/impact/api.php?action=duo_msgs&session={sid}&read=1"
                        req=urllib.request.Request(url,headers={"X-Impact-App":"1","X-Impact-Token":token,"X-Impact-Duo":"2","X-Impact-Media":"1"})
                        if mixed:
                            api = url.split("?", 1)[0]
                            if i % 10 == 0:
                                data = json.dumps({"session":sid,"body":"fixture","nonce":f"{count*100000+i:032x}"}).encode()
                                req = urllib.request.Request(api+"?action=duo_msg_send",data=data,headers={
                                    **req.headers,"X-Requested-With":"impact","X-CSRF":"fixture","Content-Type":"application/json"})
                            elif i % 10 in (1,2,3):
                                action = "me" if i % 10 == 1 else "pull"
                                req = urllib.request.Request(api+"?action="+action,headers=req.headers)
                        with urllib.request.urlopen(req,timeout=8) as res:
                            ok=res.status==200 and json.load(res).get("ok") is True
                        status="ok" if ok else "invalid_payload"
                    except urllib.error.HTTPError as e:status=f"http_{e.code}"
                    except (OSError,ValueError,urllib.error.URLError):status="transport_error"
                    finally:
                        with lock:active-=1
                        slots.release()
                    return status,(time.perf_counter()-start)*1000
                start=time.perf_counter()
                with ThreadPoolExecutor(max_workers=CAP) as pool:
                    for i,who in enumerate(phones[:count]):
                        deadline=start+WINDOW*i/count
                        delay=deadline-time.perf_counter()
                        if delay>0:time.sleep(delay)
                        if not slots.acquire(blocking=False):
                            dropped+=1;continue
                        with lock:
                            active+=1;peak=max(peak,active)
                        futures.append(pool.submit(poll,i,who))
                    result=[f.result() for f in futures]
                elapsed=time.perf_counter()-start
                good=[v for status,v in result if status=="ok"]
                errors={}
                for status,_ in result:
                    if status!="ok":errors[status]=errors.get(status,0)+1
                with contextlib.closing(sqlite3.connect(db)) as c:
                    touched=c.execute("SELECT COUNT(*) FROM duo_participants WHERE chat_seen>?",(marker,)).fetchone()[0]
                print(json.dumps({"virtual_users":count,"offered_rps":count/WINDOW,"window_s":WINDOW,"elapsed_s":round(elapsed,2),"peak_in_flight":peak,"sent":len(result),"success":len(good),"dropped":dropped,"errors":errors,"success_percent":round(100*len(good)/count,2),"p50_ms":percentile(good,.5),"p95_ms":percentile(good,.95),"within_2s":sum(v<=2000 for v in good),"receipt_rows_written":touched}),flush=True)
            with contextlib.closing(sqlite3.connect(db)) as c:
                print(json.dumps({"db_integrity":c.execute("PRAGMA quick_check").fetchone()[0],"fk_errors":len(c.execute("PRAGMA foreign_key_check").fetchall())}),flush=True)
        finally:
            for p in procs:p.terminate()
            for p in procs:
                try:p.wait(timeout=5)
                except subprocess.TimeoutExpired:p.kill();p.wait()
            for log in logs:log.close()
if __name__=="__main__":main()
