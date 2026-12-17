"""Local-only v19 to v20, then run previous code against the upgraded database."""
import contextlib, io, shutil, sqlite3, subprocess, tarfile, tempfile
from pathlib import Path
from media_local import repo, account
from migration_v17 import snapshot, init, config

with tempfile.TemporaryDirectory() as tmp:
    root=Path(tmp)
    old=root/'before'
    new=root/'after'
    old.mkdir()
    new.mkdir()
    archive=subprocess.check_output(['git','archive','4e7b8a4dc0c4afaf53f8dbe6ca2e6b1a4b2ebcef','impact'])
    with tarfile.open(fileobj=io.BytesIO(archive)) as tar:tar.extractall(old,filter='data')
    shutil.copytree(repo/'impact',new/'impact',ignore=shutil.ignore_patterns('config.php','*.sqlite*'))
    db=root/'local.sqlite'
    config(old,db,18212,True)
    config(new,db,18212,True)
    assert init(old)==19
    with contextlib.closing(sqlite3.connect(db)) as c:
        account(c)
        c.commit()
        with contextlib.closing(sqlite3.connect(root/'rollback.sqlite')) as dest:c.backup(dest)
    before=snapshot(db)
    assert init(new)==20 and init(new)==20
    after=snapshot(db)
    assert all(after[k]==v for k,v in before.items() if k!='sqlite_sequence')
    assert init(old)==20
    with contextlib.closing(sqlite3.connect(db)) as c:
        assert c.execute('PRAGMA integrity_check').fetchone()[0]=='ok'
        assert not c.execute('PRAGMA foreign_key_check').fetchall()
        for table in ('bay_members','bay_rooms'):assert not c.execute('SELECT * FROM '+table).fetchall()
    assert snapshot(root/'rollback.sqlite')==before
    print('v19 -> v20, replay, old code, integrity, foreign keys and local backup OK')
