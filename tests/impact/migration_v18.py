"""2.5.1 — migration v17 -> v18 (suppression douce) et retour arrière du code, sur des données de test jetables
(jamais la production). Ancien code = 2.5.0 en production (6e33a23, base v17) ; nouveau code = cette copie.
Run: python3 tests/impact/migration_v18.py chemin/vers/php
(sous Linux, `php` doit avoir ses extensions dans <dossier de php>/ext, comme media_local.py l'attend).
"""
import contextlib, io, json, shutil, socket, sqlite3, subprocess, tarfile, tempfile, time, urllib.request
from pathlib import Path
from media_local import args, account, repo
from migration_v17 import check, snapshot, columns, version, init, server, config

def api(url, action, who, body=None):
    h = {"X-Impact-App": "1", "X-Requested-With": "impact", "X-Impact-Token": who["token"]}
    data = None
    if body is not None:
        h["Content-Type"] = "application/json"; h["X-CSRF"] = who["csrf"]; data = json.dumps(body).encode()
    req = urllib.request.Request(url + "?action=" + action, data=data, headers=h)
    opener = urllib.request.build_opener(urllib.request.ProxyHandler({}))
    with opener.open(req, timeout=15) as r:
        return json.load(r)

def main():
    old_ref = subprocess.check_output(["git", "-C", str(repo), "rev-parse", "6e33a23"], text=True).strip()
    with tempfile.TemporaryDirectory(prefix="impact-v18-release-") as tmp:
        t = Path(tmp); old = t / "old"; new = t / "public_html"; old.mkdir(); new.mkdir()
        archive = subprocess.check_output(["git", "-C", str(repo), "archive", old_ref, "impact"])
        with tarfile.open(fileobj=io.BytesIO(archive)) as tar: tar.extractall(old, filter="data")
        shutil.copytree(repo / "impact", new / "impact", ignore=shutil.ignore_patterns("config.php", "*.sqlite", "*.sqlite-wal", "*.sqlite-shm"))
        data = t / "impact-data"; data.mkdir(); db = data / "impact.sqlite"; bk = t / "backup"; bk.mkdir(mode=0o700)
        with socket.socket() as s: s.bind(("127.0.0.1", 0)); port = s.getsockname()[1]
        config(old, db, port, True); config(new, db, port, True)
        check(init(old) == 17, "code 2.5.0 (production) : base v17")
        now = int(time.time())
        with contextlib.closing(sqlite3.connect(db)) as conn:
            conn.execute("PRAGMA foreign_keys=ON")
            a, b = account(conn), account(conn)
            cid = conn.execute("INSERT INTO circles(kind,owner,name,voice,chat,created,invite) VALUES('personal',?,'Cercle v17',1,1,?,'MIGR18AB')", (a["id"], now)).lastrowid
            conn.executemany("INSERT INTO circle_members(circle_id,uid,role,joined) VALUES(?,?,?,?)", [(cid, a["id"], "owner", now), (cid, b["id"], "member", now)])
            conn.execute("INSERT INTO voice_notes(circle_id,uid,nonce,wav,duration_ms,created) VALUES(?,?,?,?,?,?)", (cid, a["id"], "n18", b"RIFF", 900, now))
            conn.commit()
        before = snapshot(db); oldcols = columns(db)
        subprocess.run(args + [str(repo / "tools/impact/sauvegarde.php"), str(db), str(bk)], check=True, timeout=30)
        backups = list(bk.glob("*.sqlite"))
        check(len(backups) == 1 and version(backups[0]) == 17 and snapshot(backups[0]) == before, "sauvegarde v17 cohérente et complète")
        check(init(new) == 20, "nouveau code : v17 -> v20")
        check(snapshot(db, list(before), oldcols) == before, "toutes les lignes existantes conservées (colonnes d'avant)")
        check(set(snapshot(db)) - set(before) == {"user_hidden", "duo_msgs"}, "nouvelles tables : user_hidden et duo_msgs seulement")
        cols = columns(db)
        check(all("deleted" in cols[tb] for tb in ("circles", "games", "duo_sessions")) and "chat_seen" in cols["duo_participants"] and "voice_enabled" in cols["duo_sessions"], "colonnes deleted, chat_seen et voice_enabled ajoutées")
        with contextlib.closing(sqlite3.connect(db)) as conn:
            check(conn.execute("SELECT deleted FROM circles WHERE id=?", (cid,)).fetchone()[0] == 0, "éléments existants visibles (deleted = 0)")
        check(init(new) == 20 and snapshot(db, list(before), oldcols) == before, "migration idempotente")
        # Suppression par le nouveau code, puis retour au code 2.5.0 : rien n'est perdu, l'élément réapparaît.
        with server(new, port, t / "new.log") as url:
            r = api(url, "circle_list", a)
            check(any(i["id"] == cid and i.get("can_delete") is True for i in r["items"]), "nouveau code : can_delete pour le propriétaire")
        with contextlib.closing(sqlite3.connect(db)) as conn:
            conn.execute("UPDATE circles SET deleted=?, status='archived', archived=? WHERE id=?", (now, now, cid)); conn.commit()
        check(init(old) == 20, "code 2.5.0 sur la base v20 : aucune migration descendante")
        with server(old, port, t / "old.log") as url:
            r = api(url, "circle_list", a)
            check(any(i["id"] == cid for i in r["items"]), "retour arrière : le cercle supprimé réapparaît (archivé), aucune donnée perdue")
            r = api(url, "me", a)
            check(r.get("user") is not None, "code 2.5.0 : compte lisible sur v20")
        restored = t / "restored.sqlite"; shutil.copy2(backups[0], restored)
        check(version(restored) == 17 and snapshot(restored) == before, "restauration de la sauvegarde exacte")
        with contextlib.closing(sqlite3.connect(db)) as conn:
            check(conn.execute("PRAGMA integrity_check").fetchone()[0] == "ok", "v20 integrity_check")
            check(conn.execute("PRAGMA foreign_key_check").fetchall() == [], "v20 foreign_key_check")
        print("MIGRATION_V17_TO_V20_OK", flush=True)

if __name__ == "__main__": main()
