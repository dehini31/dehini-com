"""Isolated migration regression: populated v20 -> v21. Never reads production data."""
import contextlib, pathlib, sqlite3, subprocess, sys, tempfile, shutil, os
repo=pathlib.Path(__file__).resolve().parents[2]
php=pathlib.Path(sys.argv[1]).resolve()
with tempfile.TemporaryDirectory(prefix="impact-migration-v21-") as t:
    root=pathlib.Path(t)
    app=root/"public"/"impact"
    shutil.copytree(repo/"impact",app,ignore=shutil.ignore_patterns("config.php","*.sqlite","*.sqlite-wal","*.sqlite-shm"))
    database=root/"db"/"fixture.sqlite"
    (app/"config.php").write_text("<?php define('IMPACT_DB_PATH','"+database.as_posix()+"'); define('IMPACT_NOTIFY_EMAIL','');",encoding="utf-8")
    boot=app/"lib/bootstrap.php"
    current=boot.read_bytes()
    boot.write_bytes(subprocess.check_output(["git","-C",str(repo),"show","b73b41d:impact/lib/bootstrap.php"]))
    ini=root/"php.ini"
    ini.write_text('extension_dir="'+php.parent.joinpath("ext").as_posix()+'"\nextension=pdo_sqlite\nextension=sqlite3\nextension=mbstring\nextension=openssl\n',encoding="utf-8")
    env=os.environ.copy()
    env["PHPRC"]=str(root)
    def init(version):
        output=subprocess.check_output([str(php),"-r","require '"+boot.as_posix()+"'; echo db()->query('PRAGMA user_version')->fetchColumn();"],env=env).decode().strip()
        assert output==str(version),output
    init(20)
    with contextlib.closing(sqlite3.connect(database)) as db, db:
        db.execute("PRAGMA foreign_keys=ON")
        for i in (1,2,3):
            db.execute("INSERT INTO users(id,email,name,pass,lang,created,verified,utoken,opt_msg) VALUES(?,?,?,?,?,1,1,?,0)",(i,f"fixture-{i}@example.test",f"Fixture {i}","not-a-real-password","fr",f"fixture-token-{i}"))
        db.execute("INSERT INTO stories(id,qid,uid,author,exp,imp,lang,status,ehash,created,updated) VALUES(1,1,1,'','fixture experience','fixture impact','fr','published','fixture',1,1)")
        db.execute("INSERT INTO threads(id,sid,owner,guest,created,updated,blocked) VALUES(1,1,1,2,1,2,2)")
        db.execute("INSERT INTO messages(tid,uid,body,created) VALUES(1,2,'fixture message',1)")
        db.executemany("INSERT INTO follows(uid,target,created) VALUES(?,?,1)",[(1,2),(2,1),(1,3)])
        db.execute("INSERT INTO social_reports(id,uid,kind,ref,reason,created,status) VALUES(17,2,'user',1,'fixture report',1,'open')")
    boot.write_bytes(current)
    init(21)
    init(21)  # safe reopen
    with contextlib.closing(sqlite3.connect(database)) as db, db:
        db.execute("PRAGMA foreign_keys=ON")
        checks=[
            (db.execute("SELECT uid,target FROM blocks").fetchall()==[(2,1)],"legacy thread block converted"),
            (db.execute("SELECT blocked FROM threads").fetchone()==(0,),"legacy flag cleared"),
            (db.execute("SELECT uid,target FROM follows").fetchall()==[(1,3)],"only blocked pair follows removed"),
            (db.execute("SELECT body FROM messages").fetchone()==("fixture message",),"existing message preserved"),
            (db.execute("SELECT exp FROM stories").fetchone()==("fixture experience",),"existing story preserved"),
            (db.execute("SELECT id,uid,kind,ref,reason,status FROM social_reports").fetchone()==(17,2,"user",1,"fixture report","open"),"existing moderation record preserved"),
            (db.execute("PRAGMA foreign_key_check").fetchall()==[],"foreign keys intact"),
        ]
        db.execute("INSERT INTO social_reports(uid,kind,ref,reason,created) VALUES(NULL,'user',1,'guest report',1)")
        checks.append((db.execute("SELECT count(*) FROM social_reports WHERE uid IS NULL").fetchone()==(1,),"guest report does not create fictitious user"))
        for ok,label in checks:
            assert ok,label
            print("PASS",label)
        db.execute("INSERT INTO story_guest_blocks(device_hash,target,created) VALUES('fixture-device',3,1)")
        db.execute("DELETE FROM users WHERE id=3")
        assert db.execute("SELECT count(*) FROM story_guest_blocks").fetchone()==(0,)
        print("PASS guest block cascades upon account deletion")
    print("MIGRATION_V21_OK 9 checks")
