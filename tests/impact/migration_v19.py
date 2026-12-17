"""v18 -> v19, backup permissions/retention/restore, synthetic data only.
Usage: python tests/impact/migration_v19.py /path/to/php
"""
import contextlib, io, os, shutil, sqlite3, subprocess, tarfile, tempfile, time
from pathlib import Path
from media_local import args, account, repo, wav
from migration_v17 import check, columns, snapshot, version, init, config

def main():
    with tempfile.TemporaryDirectory(prefix="impact-v19-release-") as tmp:
        root=Path(tmp); old=root/"old"; new=root/"public_html"; backup=root/"backup"
        old.mkdir(); new.mkdir(); backup.mkdir(mode=0o700)
        archive=subprocess.check_output(["git","-C",str(repo),"archive","033ce21894b7a36cfbd60335dee82827a5670ef1","impact"])
        with tarfile.open(fileobj=io.BytesIO(archive)) as tar: tar.extractall(old,filter="data")
        shutil.copytree(repo/"impact",new/"impact",ignore=shutil.ignore_patterns("config.php","*.sqlite","*.sqlite-wal","*.sqlite-shm"))
        db=root/"impact.sqlite"
        config(old,db,18191,True);config(new,db,18191,True)
        check(init(old)==18,"exact production baseline v18")
        with contextlib.closing(sqlite3.connect(db)) as conn:
            conn.execute("PRAGMA foreign_keys=ON")
            a,b=account(conn),account(conn); now=int(time.time())
            sid=conn.execute("INSERT INTO duo_sessions(code,host_uid,mode,play_mode,lang,status,created,updated,flow,cur_ord) VALUES(?,?,'mixed','direct','fr','in_progress',?,?,1,1)",("V19FIX",a["id"],now,now)).lastrowid
            conn.executemany("INSERT INTO duo_participants(session_id,role,uid,joined) VALUES(?,?,?,?)",[(sid,"A",a["id"],now),(sid,"B",b["id"],now)])
            conn.execute("INSERT INTO duo_msgs(session_id,uid,nonce,body,at) VALUES(?,?,?,?,?)",(sid,b["id"],"v19-msg","fixture",now*1000))
            conn.execute("INSERT INTO voice_notes(duo_id,uid,nonce,wav,duration_ms,created) VALUES(?,?,?,?,?,?)",(sid,b["id"],"v19-note",wav(),1000,now*1000))
            conn.commit()
        before=snapshot(db); before_cols=columns(db)
        cmd=args+[str(repo/"tools/impact/sauvegarde.php"),str(db),str(backup)]
        subprocess.run(cmd,check=True,timeout=30)
        first=list(backup.glob("*.sqlite"));check(len(first)==1,"one verified backup")
        check(version(first[0])==18 and snapshot(first[0])==before,"backup preserves existing text and audio")
        if os.name=="posix":
            check(first[0].stat().st_mode & 0o777==0o600,"backup file 0600")
            check(backup.stat().st_mode & 0o777==0o700,"backup directory 0700")
        else: print("SKIP POSIX permission checks on Windows; production verification required",flush=True)
        subprocess.run(cmd,check=True,timeout=30)
        copies=list(backup.glob("*.sqlite"))
        check(len(copies)==2 and all(snapshot(x)==before for x in copies),"consecutive backups never overwrite")
        old_copy=first[0]; os.utime(old_copy,(time.time()-40*86400,)*2)
        unrelated=backup/"keep-me.txt";unrelated.write_text("fixture",encoding="utf-8");os.utime(unrelated,(time.time()-40*86400,)*2)
        subprocess.run(cmd+["--retention-days=30"],check=True,timeout=30)
        check(not old_copy.exists() and unrelated.exists() and len(list(backup.glob("*.sqlite")))==2,"retention prunes only matching expired backup after success")
        blocked=new/"backups"
        result=subprocess.run(args+[str(repo/"tools/impact/sauvegarde.php"),str(db),str(blocked)],capture_output=True,timeout=30)
        check(result.returncode!=0 and not list(blocked.glob("*.sqlite")),"no backups in public_html")
        check(init(new)==20,"migration to v20")
        check(snapshot(db,list(before),before_cols)==before,"no existing row or BLOB changed")
        with contextlib.closing(sqlite3.connect(db)) as conn:
            check(conn.execute("SELECT voice_enabled FROM duo_sessions WHERE id=?",(sid,)).fetchone()[0]==0,"existing session voice defaults off")
            check(conn.execute("SELECT COUNT(*) FROM sqlite_master WHERE type='index' AND name IN ('duo_msgs_receipts','voice_duo_receipts')").fetchone()[0]==2,"receipt indexes exist")
            check(conn.execute("PRAGMA integrity_check").fetchone()[0]=="ok","integrity check")
            check(conn.execute("PRAGMA foreign_key_check").fetchall()==[],"foreign keys")
        check(init(new)==20 and snapshot(db,list(before),before_cols)==before,"migration idempotent")
        restored=root/"restored.sqlite"; shutil.copy2(next(backup.glob("*.sqlite")),restored)
        check(version(restored)==18 and snapshot(restored)==before,"exact v18 restoration")
        print("MIGRATION_V19_BACKUP_OK",flush=True)

if __name__=="__main__": main()
