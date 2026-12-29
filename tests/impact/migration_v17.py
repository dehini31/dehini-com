"""Verify v16 -> v17 and code rollback using disposable synthetic fixtures, not production.
Run: python tests/impact/migration_v17.py path/to/php.exe
2.5.1 : le code courant migre désormais jusqu'à LATEST (v18, colonnes `deleted` + table `user_hidden`) ;
les lignes existantes sont comparées sur les colonnes d'avant la migration. Voir aussi migration_v18.py.
"""
import contextlib, hashlib, io, json, shutil, socket, sqlite3, subprocess, sys, tarfile, tempfile, time, urllib.request
from pathlib import Path
from media_local import args, account, repo

OLD = "7946bf12b364bc377bc46e3d59d3a495da1d4d33"
LATEST = 20
checks = 0

def check(condition, message):
    global checks
    if not condition: raise AssertionError(message)
    checks += 1
    print("ok - " + message, flush=True)

def q(name): return '"' + name.replace('"','""') + '"'

def columns(path):
    """Colonnes de chaque table : pour comparer les lignes sur le schéma d'avant une migration additive."""
    with contextlib.closing(sqlite3.connect(path)) as db:
        names = [r[0] for r in db.execute("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'")]
        return {n: [c[1] for c in db.execute("PRAGMA table_info(" + q(n) + ")")] for n in names}

def snapshot(path, tables=None, cols=None):
    with contextlib.closing(sqlite3.connect(path)) as db:
        names = [r[0] for r in db.execute("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name")]
        out = {}
        for name in (tables if tables is not None else names):
            sel = ",".join(q(c) for c in cols[name]) if cols and name in cols else "*"
            rows = db.execute("SELECT " + sel + " FROM " + q(name)).fetchall()
            out[name] = sorted(repr(row) for row in rows)
        return out

def version(path):
    with contextlib.closing(sqlite3.connect(path)) as db:
        return db.execute("PRAGMA user_version").fetchone()[0]

def init(root):
    script=root/"fixture-init.php"
    script.write_text("<?php require __DIR__ . '/impact/lib/bootstrap.php'; echo db()->query('PRAGMA user_version')->fetchColumn();",encoding="utf-8")
    return int(subprocess.check_output(args+[str(script)],timeout=30))

@contextlib.contextmanager
def server(root, port, log):
    with log.open("wb") as output:
        p=subprocess.Popen(args+["-S",f"127.0.0.1:{port}","-t",str(root)],stdout=output,stderr=output)
        try:
            url=f"http://127.0.0.1:{port}/impact/api.php?action=me"
            opener=urllib.request.build_opener(urllib.request.ProxyHandler({}))
            for i in range(100):
                if p.poll() is not None: raise RuntimeError("Fixture server exited")
                try:
                    with opener.open(url,timeout=2) as r:
                        if r.status==200:break
                except OSError:time.sleep(.1)
            else:raise RuntimeError("Fixture server did not start")
            yield url.split("?")[0]
        finally:
            p.terminate()
            try:p.wait(timeout=5)
            except subprocess.TimeoutExpired:p.kill();p.wait()
    if "PHP Fatal error" in log.read_text(errors="replace"): raise RuntimeError("Fixture PHP fatal error")

def config(root, db, port, enabled=False):
    (root/"impact/config.php").write_text("<?php\ndefine('IMPACT_DB_PATH',"+repr(db.as_posix())+");\ndefine('IMPACT_SITE_URL','http://127.0.0.1:"+str(port)+"/impact/');\ndefine('IMPACT_BETWEEN_US_ENABLED',false);\ndefine('IMPACT_MEDIA_ENABLED',"+("true" if enabled else "false")+");\ndefine('IMPACT_NOTIFY_EMAIL','');\n", encoding="utf-8")
    (root/"test-admin.php").write_text("<?php session_name('dehini_admin');session_start();$_SESSION['admin']=true;$_SESSION['login_at']=time();$_SESSION['csrf']='test-admin-csrf';echo session_id();",encoding="utf-8")

def main():
    with tempfile.TemporaryDirectory(prefix="impact-v17-release-") as tmp:
        t=Path(tmp);old=t/"old";new=t/"public_html";old.mkdir();new.mkdir()
        archive=subprocess.check_output(["git","-C",str(repo),"archive",OLD,"impact"])
        with tarfile.open(fileobj=io.BytesIO(archive)) as tar:tar.extractall(old,filter="data")
        shutil.copytree(repo/"impact",new/"impact",ignore=shutil.ignore_patterns("config.php","*.sqlite","*.sqlite-wal","*.sqlite-shm"))
        data=t/"impact-data";data.mkdir();db=data/"impact.sqlite";bk=t/"backup";bk.mkdir(mode=0o700)
        with socket.socket() as s:s.bind(("127.0.0.1",0));port=s.getsockname()[1]
        config(old,db,port);config(new,db,port)
        check(init(old)==16,"previous production code creates v16")
        with contextlib.closing(sqlite3.connect(db)) as conn:
            conn.execute("PRAGMA foreign_keys=ON")
            a,b=account(conn),account(conn)
            cid=conn.execute("INSERT INTO circles(kind,owner,name,voice,chat,created,invite) VALUES('personal',?,'Migration fixture',1,1,?,?)",(a["id"],int(time.time()),"MIGR"+hashlib.sha1(str(time.time()).encode()).hexdigest()[:6])).lastrowid
            conn.executemany("INSERT INTO circle_members(circle_id,uid,role,joined) VALUES(?,?,?,?)",[(cid,a["id"],"owner",int(time.time())),(cid,b["id"],"member",int(time.time()))])
            conn.commit()
        before=snapshot(db);oldcols=columns(db)
        subprocess.run(args+[str(repo/"tools/impact/sauvegarde.php"),str(db),str(bk)],check=True,timeout=30)
        backups=list(bk.glob("*.sqlite"))
        check(len(backups)==1 and version(backups[0])==16,"coherent v16 backup created")
        check(snapshot(backups[0])==before,"backup preserves every existing table")
        check(init(new)==LATEST,f"v16 upgraded to v{LATEST}")
        check(snapshot(db,list(before),oldcols)==before,"all existing rows preserved by migration")
        check(set(snapshot(db))-set(before)=={"profile_photos","voice_notes","user_hidden","duo_msgs"},"only the new media and hiding tables")
        check(init(new)==LATEST and snapshot(db,list(before),oldcols)==before,"migration is idempotent")
        check(init(old)==LATEST and snapshot(db,list(before),oldcols)==before,f"old code can open v{LATEST} without downgrade")
        with server(old,port,t/"old.log") as api:
            req=urllib.request.Request(api+"?action=me",headers={"X-Impact-App":"1","X-Impact-Token":a["token"]})
            with urllib.request.urlopen(req,timeout=15) as res:
                result=json.load(res)
            check(result.get("user") is not None and "voice_notes" not in result["user"],"old API can read existing account on v17")
        restored=t/"restored.sqlite";shutil.copy2(backups[0],restored)
        check(version(restored)==16 and snapshot(restored)==before,"backup restoration exact")
        with contextlib.closing(sqlite3.connect(db)) as conn:
            check(conn.execute("PRAGMA integrity_check").fetchone()[0]=="ok","v17 integrity_check")
            check(conn.execute("PRAGMA foreign_key_check").fetchall()==[],"v17 foreign_key_check")
        print(f"MIGRATION_V17_OK {checks} checks",flush=True)
        # Reuse the original legacy API suites against a fresh v17 database.
        reg=t/"regression";reg.mkdir();regdb=reg/"impact.sqlite"
        config(new,regdb,port)
        check(init(new)==LATEST,f"legacy regression fixture v{LATEST}")
        # Only suites without Unix-only secondary server/parallel worker dependencies.
        with server(new,port,t/"regression.log") as api:
            for f,extra in [("play.php",[]),("google.php",[]),("v230.php",[str(t)])]:
                print("REGRESSION",f,flush=True)
                subprocess.run(args+[str(repo/"tests/impact"/f),api,str(regdb),*extra],check=True,timeout=150)
        print("LEGACY_REGRESSION_OK play/google/v230",flush=True)

if __name__=="__main__":main()
