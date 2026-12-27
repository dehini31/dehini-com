"""Disposable loopback integration tests for Impact media/password changes.
Usage: python tests/impact/media_local.py C:/.../php.exe
Never contacts the real site, creates only synthetic accounts in a new temporary DB.
"""
from pathlib import Path
import base64, hashlib, json, os, re, shutil, socket, sqlite3, struct, subprocess, sys, tempfile, time, urllib.request, urllib.error, uuid

repo=Path(__file__).resolve().parents[2]
php=Path(sys.argv[1]).resolve()
args=[str(php),"-n","-d",f"extension_dir={php.parent/'ext'}"]
for ext in ("pdo_sqlite","sqlite3","mbstring","gd","curl","openssl","fileinfo"):
    args+=["-d",f"extension={ext}"]
args+=["-d","display_errors=0","-d","log_errors=1","-d","memory_limit=256M","-d","opcache.enable=0","-d","opcache.enable_cli=0"]
checks=0
def check(ok,label):
    global checks
    if not ok: raise AssertionError(label)
    checks+=1;print("ok - "+label,flush=True)
def token(n=16): return os.urandom(n).hex()
def account(db,consent=True,guest=False):
    uid=db.execute("INSERT INTO users(email,name,pass,lang,created,verified,utoken,guest) VALUES(?,?,?,?,?,1,?,?)",
        ("fixture-"+token(8)+"@test.invalid","Fixture "+token(2),"","fr",int(time.time()),token(),int(guest))).lastrowid
    db.execute("INSERT INTO profiles(uid,handle,avatar,birth_date,social_ok,updated) VALUES(?,?,'a2','1992-05-12',?,?)",(uid,"fixture_"+token(4),int(consent),int(time.time())))
    raw=token(24);csrf=token()
    db.execute("INSERT INTO sessions(hash,uid,csrf,exp) VALUES(?,?,?,?)",(hashlib.sha256(raw.encode()).hexdigest(),uid,csrf,int(time.time())+3600))
    db.commit()
    return {"id":uid,"token":raw,"csrf":csrf}
def wav():
    pcm=bytes(32000)
    return b"RIFF"+struct.pack("<I",36+len(pcm))+b"WAVEfmt "+struct.pack("<IHHIIHH",16,1,1,16000,32000,2,16)+b"data"+struct.pack("<I",len(pcm))+pcm

def main():
    for f in ["impact/api.php","impact/lib/bootstrap.php","impact/lib/play.php","impact/lib/media.php","impact/config.example.php","tests/impact/password_change.php"]:
        subprocess.run(args+["-l",str(repo/f)],check=True)
    with tempfile.TemporaryDirectory(prefix="impact-media-fixtures-") as tmp:
        host=Path(tmp); pub=host/"public_html";pub.mkdir()
        shutil.copytree(repo/"impact",pub/"impact",ignore=shutil.ignore_patterns("config.php","*.sqlite","*.sqlite-wal","*.sqlite-shm"))
        data=host/"impact-data";data.mkdir();dbpath=data/"impact.sqlite"
        with socket.socket() as s:s.bind(("127.0.0.1",0));port=s.getsockname()[1]
        base=f"http://127.0.0.1:{port}"
        api=base+"/impact/api.php"
        config=pub/"impact/config.php"
        conf=f"<?php\ndefine('IMPACT_DB_PATH','{dbpath.as_posix()}');\ndefine('IMPACT_SITE_URL','{base}/impact/');\ndefine('IMPACT_BETWEEN_US_ENABLED',true);\ndefine('IMPACT_MEDIA_ENABLED',true);\ndefine('IMPACT_NOTIFY_EMAIL','');\n"
        config.write_text(conf,encoding="utf-8")
        (pub/"test-admin.php").write_text("<?php session_name('dehini_admin'); session_start(); $_SESSION['admin']=true; $_SESSION['login_at']=time(); $_SESSION['csrf']='fixture-admin'; echo session_id();",encoding="utf-8")
        jpeg_script=host/"jpeg.php"
        jpeg_script.write_text("<?php $i=imagecreatetruecolor(64,48); imagefilledrectangle($i,0,0,63,47,0x237352); imagejpeg($i);",encoding="utf-8")
        jpeg=subprocess.check_output(args+[str(jpeg_script)])
        comment=b"PRIVATE_FIXTURE_EXIF_LOCATION"
        jpeg=jpeg[:2]+b"\xff\xfe"+struct.pack(">H",len(comment)+2)+comment+jpeg[2:]
        audio=wav()
        opener=urllib.request.build_opener(urllib.request.ProxyHandler({}))
        def request(url,body=None,who=None,media=True,extra=None):
            h={"X-Requested-With":"impact","X-Impact-App":"1","X-Impact-Duo":"2"}
            if media:h["X-Impact-Media"]="1"
            if who:h.update({"X-Impact-Token":who["token"],"X-CSRF":who["csrf"]})
            if extra:h.update(extra)
            payload=None
            if body is not None:
                h["Content-Type"]="application/json";payload=json.dumps(body,separators=(",",":")).encode()
            try:
                with opener.open(urllib.request.Request(url,data=payload,headers=h),timeout=30) as res:return res.status,res.read()
            except urllib.error.HTTPError as e:return e.code,e.read()
        def req(action,body=None,who=None,query=None,media=True,extra=None):
            from urllib.parse import urlencode
            url=api+"?"+urlencode({"action":action,**(query or {})})
            code,raw=request(url,body,who,media,extra)
            try:out=json.loads(raw)
            except Exception:out={"not_json":raw[:200].decode(errors="replace")}
            if code>=500:raise RuntimeError(f"Server {action} returned {code}: {out}")
            return code,out
        logpath=host/"server.log"
        with logpath.open("wb") as log:
            proc=subprocess.Popen(args+["-S",f"127.0.0.1:{port}","-t",str(pub)],stdout=log,stderr=log)
            db=None
            try:
                for _ in range(100):
                    try:
                        if req("me")[0]==200:break
                    except (OSError,urllib.error.URLError):time.sleep(.1)
                else:raise RuntimeError("Fixture server did not start")
                db=sqlite3.connect(dbpath)
                db.execute("PRAGMA foreign_keys=ON")
                db.execute("PRAGMA busy_timeout=5000")
                check(db.execute("PRAGMA user_version").fetchone()[0]==21,"fresh migration v21")
                a,b,c,no,guest=[account(db),account(db),account(db),account(db,False),account(db,True,True)]
                check(req("me",who=a)[1]["user"]["profile_photo"] and req("me",who=a)[1]["user"]["voice_notes"],"media capabilities advertised")
                digest_header = {"X-Impact-Answers-SHA256": hashlib.sha256(b"").hexdigest()}
                check(req("pull",who=a)[1]["answers"] == {}, "legacy pull has full answers")
                check(req("pull",who=a,extra=digest_header)[1]["answers"] is None, "matching digest skips answers")
                check(req("pull",who=a,extra={"X-Impact-Answers-SHA256":"a"*64})[1]["answers"] == {}, "stale digest preserves deletion")
                check(req("pull",extra=digest_header)[0] in (401,403), "digest requires auth")
                pid="u"+str(a["id"])
                db.executemany("INSERT INTO answers(pid,qid,v,t) VALUES(?,?,?,?)",[(pid,i,i%3-1,1700000000000+i) for i in range(1000,0,-1)])
                db.commit()
                canonical="".join(f"{i},{i%3-1},{1700000000000+i};" for i in range(1,1001))
                hdr={"X-Impact-Answers-SHA256":hashlib.sha256(canonical.encode()).hexdigest()}
                full=req("pull",who=a)[1]
                short=req("pull",who=a,extra=hdr)[1]
                check(len(full["answers"])==1000 and short["answers"] is None,"1000 unchanged answers skipped")
                print("PULL_JSON_BYTES",*(len(json.dumps(x,separators=(",",":")).encode()) for x in (full,short)))
                db.execute("DELETE FROM answers WHERE pid=? AND qid=12",(pid,));db.commit()
                changed=req("pull",who=a,extra=hdr)[1]["answers"]
                check(len(changed)==999 and "12" not in changed,"remote deletion invalidates digest")
                db.execute("DELETE FROM answers WHERE pid=?",(pid,));db.commit()
                check(not req("me",who=guest)[1]["user"]["voice_notes"],"guest capabilities disabled")
                enc=base64.b64encode(jpeg).decode()
                check(req("media_photo_put",{"data":enc})[0]==401,"anonymous upload denied")
                check(req("media_photo_put",{"data":enc},who={**a,"csrf":"bad"})[0]==401,"bad CSRF denied")
                check(req("media_photo_put",{"data":enc},who=no)[0]==403,"photo requires social consent")
                check(req("media_photo_put",{"data":enc},who=guest)[0]==403,"guest upload denied")
                check(req("media_photo_put",{"data":"AAAA"},who=a)[0]==415,"invalid image denied")
                code,result=req("media_photo_put",{"data":enc},who=a)
                check(code==200 and re.fullmatch(r"p_[a-f0-9]{32}",result["avatar"]),"photo upload succeeds")
                key=result["avatar"]
                check(req("social_me",who=a)[1]["me"]["avatar"]==key,"new client receives photo key")
                check(req("social_me",who=a,media=False)[1]["me"]["avatar"]=="a2","old client receives built-in avatar")
                check(req("media_photo_get",query={"key":key})[0]==401,"anonymous photo download denied")
                check(req("media_photo_get",who=no,query={"key":key})[0]==403,"non-social photo viewer denied")
                code,result=req("media_photo_get",who=b,query={"key":key})
                got=base64.b64decode(result["data"])
                check(code==200 and got[:2]==b"\xff\xd8" and comment not in got,"photo returned after metadata stripping")
                db.execute("INSERT INTO blocks(uid,target,created) VALUES(?,?,?)",(a["id"],b["id"],int(time.time())));db.commit()
                check(req("media_photo_get",who=b,query={"key":key})[0]==404,"blocked photo denied")
                db.execute("DELETE FROM blocks WHERE uid=? AND target=?",(a["id"],b["id"]));db.commit()
                key2=req("media_photo_put",{"data":enc},who=a)[1]["avatar"]
                check(key!=key2 and req("media_photo_get",who=a,query={"key":key})[0]==404,"photo replacement invalidates old key")
                check(req("media_photo_remove",{},who=a)[0]==200 and req("media_photo_get",who=a,query={"key":key2})[0]==404,"photo removal")
                check(req("media_photo_put",{"data":"A"*700000},who=a)[0]==413,"oversize photo denied")
                cid=db.execute("INSERT INTO circles(kind,owner,name,voice,chat,created,invite) VALUES('personal',?,'Fixture circle',1,1,?,?)",(a["id"],int(time.time()),token(5).upper())).lastrowid
                db.executemany("INSERT INTO circle_members(circle_id,uid,role,joined) VALUES(?,?,?,?)",[(cid,a["id"],"owner",int(time.time())),(cid,b["id"],"member",int(time.time()))]);db.commit()
                check(req("media_voice_list",who=c,query={"scope":"circle","id":cid})[0]==403,"nonmember voice list denied")
                check(req("media_voice_list",who=b,query={"scope":"circle","id":cid})[1]["can_send"],"voice enabled for member")
                body={"scope":"circle","id":cid,"nonce":token(),"data":base64.b64encode(audio).decode()}
                check(req("media_voice_send",body,who=c)[0]==403,"nonmember send denied")
                check(req("media_voice_send",{**body,"data":"AAAA"},who=a)[0]==415,"malformed audio denied")
                code,result=req("media_voice_send",body,who=a)
                check(code==200 and result["note"]["duration_ms"]==1000,"WAV upload and measured duration")
                mid=result["note"]["id"]
                check(req("media_voice_send",body,who=a)[1]["note"]["id"]==mid,"retry idempotent")
                check(len(req("media_voice_list",who=b,query={"scope":"circle","id":cid})[1]["items"])==1,"receiver sees note metadata only")
                check(req("media_voice_get",who=c,query={"mid":mid})[0]==403,"nonmember download denied")
                check(base64.b64decode(req("media_voice_get",who=b,query={"mid":mid})[1]["data"])==audio,"receiver downloads exact WAV")
                check(req("media_voice_delete",{"mid":mid},who=b)[0]==403,"non-owner cannot delete another note")
                db.execute("UPDATE circle_members SET muted=1 WHERE circle_id=? AND uid=?",(cid,b["id"]));db.commit()
                check(not req("media_voice_list",who=b,query={"scope":"circle","id":cid})[1]["can_send"],"muted member read-only")
                check(req("media_voice_send",{**body,"nonce":token()},who=b)[0]==403,"muted sender denied")
                db.execute("UPDATE circle_members SET muted=0 WHERE circle_id=? AND uid=?",(cid,b["id"]));db.commit()
                db.execute("INSERT INTO blocks(uid,target,created) VALUES(?,?,?)",(a["id"],b["id"],int(time.time())));db.commit()
                check(req("media_voice_get",who=b,query={"mid":mid})[0]==404,"blocked voice download denied")
                db.execute("DELETE FROM blocks WHERE uid=? AND target=?",(a["id"],b["id"]));db.commit()
                check(req("media_voice_report",{"mid":mid},who=b)[0]==200,"participant can report voice")
                report=db.execute("SELECT id FROM social_reports WHERE kind='voice_note' AND ref=?",(mid,)).fetchone()[0]
                check(req("media_voice_report",{"mid":mid},who=c)[0]==403,"outsider cannot report voice")
                check(req("media_reported_voice",query={"report":report},media=False)[0]==401,"reported audio requires admin session")
                admin_status,admin_id=request(base+"/test-admin.php",media=False)
                assert admin_status==200
                admin={"Cookie":"dehini_admin="+admin_id.decode(),"X-CSRF":"fixture-admin"}
                status,raw=request(api+"?action=media_reported_voice&report="+str(report),extra=admin,media=False)
                check(status==200 and raw==audio,"admin can review only reported audio")
                check(req("media_reported_voice",query={"report":report+10000},extra=admin,media=False)[0]==404,"admin cannot use nonexistent report to access audio")
                check(req("mod_social_set",{"id":report,"hide":True},extra=admin,media=False)[0]==200,"admin can delete reported voice")
                check(req("media_voice_get",who=a,query={"mid":mid})[0]==404,"moderation removes recording")
                mid2=req("media_voice_send",{**body,"nonce":token()},who=a)[1]["note"]["id"]
                db.execute("DELETE FROM circle_members WHERE circle_id=? AND uid=?",(cid,b["id"]));db.commit()
                check(req("media_voice_get",who=b,query={"mid":mid2})[0]==403,"removed member loses audio access")
                check(req("media_voice_delete",{"mid":mid2},who=a)[0]==200,"sender can delete own note")
                duo=db.execute("INSERT INTO duo_sessions(code,host_uid,mode,play_mode,lang,status,created,updated,flow,cur_ord) VALUES(?,?,'impact_compare','direct','fr','in_progress',?,?,1,1)",(token(4).upper(),a["id"],int(time.time()),int(time.time()))).lastrowid
                db.executemany("INSERT INTO duo_participants(session_id,role,uid,joined) VALUES(?,?,?,?)",[(duo,"A",a["id"],int(time.time())),(duo,"B",b["id"],int(time.time()))]);db.commit()
                duo_body={**body,"scope":"duo","id":duo,"nonce":token()}
                duo_query={"scope":"duo","id":duo}
                check(not req("media_voice_list",who=a,query=duo_query)[1]["can_send"],"duo defaults to voice off")
                check(req("media_voice_send",duo_body,who=a)[0]==403,"default-off send denied")
                check(req("media_duo_voice_set",{"id":duo,"enabled":True},who=b)[0]==403,"partner cannot enable voice")
                check(req("media_duo_voice_set",{"id":duo,"enabled":True},who=c)[0]==403,"outsider cannot enable voice")
                check(req("media_duo_voice_set",{"id":duo,"enabled":True},who=a)[0]==200,"adult host enables voice")
                check(req("media_voice_list",who=a,query=duo_query)[1]["can_send"],"duo conversation open before reveal")
                db.executemany("INSERT INTO duo_answers(session_id,ord,uid,kind,share,locked,created,updated) VALUES(?,1,?,'answer','private',1,?,?)",[(duo,a["id"],int(time.time()),int(time.time())),(duo,b["id"],int(time.time()),int(time.time()))]);db.commit()
                check(req("media_voice_list",who=a,query=duo_query)[1]["can_send"],"duo after both lock can send")
                dmid=req("media_voice_send",duo_body,who=a)[1]["note"]["id"]
                check(req("media_voice_get",who=c,query={"mid":dmid})[0]==403,"duo outsider denied")
                check(base64.b64decode(req("media_voice_get",who=b,query={"mid":dmid})[1]["data"])==audio,"duo partner receives voluntary note")
                partner_mid=req("media_voice_send",{**duo_body,"nonce":token()},who=b)[1]["note"]["id"]
                check(req("media_voice_delete",{"mid":dmid},who=b)[0]==403,"partner cannot erase host note")
                check(req("media_duo_voice_set",{"id":duo,"enabled":False},who=a)[0]==200,"host disables voice")
                check(req("media_voice_get",who=b,query={"mid":dmid})[0]==403,"disabled voice cannot be played")
                check(req("media_voice_send",{**duo_body,"nonce":token()},who=b)[0]==403,"disabled voice cannot send")
                host_notes=req("media_voice_list",who=a,query=duo_query)[1]["items"]
                check(any(n["id"]==partner_mid and n["can_delete"] and not n["can_play"] for n in host_notes),"host sees deletion-only metadata after disable")
                check(req("media_voice_delete",{"mid":partner_mid},who=a)[0]==200,"host can erase partner note after disable")
                check(req("media_duo_voice_set",{"id":duo,"enabled":True},who=a)[0]==200,"host re-enables for adults")
                minor_date=str(int(time.strftime("%Y"))-17)+"-01-01"
                db.execute("UPDATE profiles SET birth_date=? WHERE uid=?",(minor_date,b["id"]));db.commit()
                check(not req("media_voice_list",who=b,query=duo_query)[1]["can_send"],"minor cannot send")
                check(not req("media_voice_list",who=a,query=duo_query)[1]["can_send"],"adult cannot send to minor")
                check(req("media_voice_send",{**duo_body,"nonce":token()},who=b)[0]==403,"minor direct API send denied")
                check(req("media_voice_get",who=b,query={"mid":dmid})[0]==403,"minor playback denied")
                db.execute("INSERT INTO circle_members(circle_id,uid,role,joined) VALUES(?,?,?,?)",(cid,b["id"],"member",int(time.time())));db.commit()
                check(not req("media_voice_list",who=b,query={"scope":"circle","id":cid})[1]["can_send"],"circle minor cannot send")
                check(req("media_voice_send",{**body,"nonce":token()},who=b)[0]==403,"circle direct minor send denied")
                db.execute("DELETE FROM circle_members WHERE circle_id=? AND uid=?",(cid,b["id"]));db.commit()

                check(req("media_duo_voice_set",{"id":duo,"enabled":True},who=a)[0]==403,"host cannot enable for minor")
                db.execute("UPDATE profiles SET birth_date='' WHERE uid=?",(b["id"],));db.commit()
                check(req("media_voice_send",{**duo_body,"nonce":token()},who=a)[0]==403,"unknown age fails closed")
                db.execute("UPDATE profiles SET birth_date='1992-05-12' WHERE uid=?",(b["id"],));db.commit()
                # The web API resolves the chat partner, never accepts caller-supplied user IDs.
                check(req("duo_msgs",who=a,query={"session":duo})[1].get("partner_safety") is True,"chat advertises safety actions")
                check(req("duo_msg_send",{"session":duo,"body":"fixture message","nonce":token()},who=a)[0]==200,"ordinary duo text before block")
                check(req("duo_partner_report",{"session":duo},who=c)[0]==403,"outsider cannot report partner")
                check(req("duo_partner_block",{"session":duo},who=c)[0]==403,"outsider cannot block partner")
                check(req("duo_partner_report",{"session":duo},who=b)[0]==200,"participant reports conversation partner")
                check(db.execute("SELECT COUNT(*) FROM social_reports WHERE uid=? AND kind='user' AND ref=?",(b["id"],a["id"])).fetchone()[0]==1,"partner report reaches moderation queue")
                check(req("duo_partner_report",{"session":duo},who=b)[0]==429,"repeat partner report limited")
                check(req("duo_partner_block",{"session":duo},who=b)[0]==200,"participant blocks conversation partner")
                check(req("duo_msg_send",{"session":duo,"body":"blocked message","nonce":token()},who=a)[0]==403,"blocked partner cannot send text")
                check(req("duo_msgs",who=b,query={"session":duo})[0]==403,"blocked chat cannot read text")
                check(req("media_voice_send",{**duo_body,"nonce":token()},who=a)[0]==403,"blocked partner cannot send voice")
                check(req("media_voice_get",who=b,query={"mid":dmid})[0]==404,"block prevents partner audio playback")
                db.execute("DELETE FROM blocks WHERE uid=? AND target=?",(b["id"],a["id"]));db.commit()
                db.execute("UPDATE duo_sessions SET status='canceled' WHERE id=?",(duo,));db.commit()
                check(req("media_voice_get",who=b,query={"mid":dmid})[0]==403,"canceled duo audio inaccessible")
                db.execute("DELETE FROM duo_sessions WHERE id=?",(duo,));db.commit()
                check(db.execute("SELECT COUNT(*) FROM voice_notes WHERE id=?",(dmid,)).fetchone()[0]==0,"session deletion cascades media")
                check(req("media_voice_send",{"data":"A"*1500000},who=a)[0]==413,"request size limited before JSON decoding")
                key3=req("media_photo_put",{"data":enc},who=a)[1]["avatar"]
                check(req("social_profile",{"social_ok":False},who=a)[0]==200,"withdraw consent")
                check(req("media_photo_get",who=a,query={"key":key3})[0]==404,"withdrawal deletes photo")
                status,_=request(base+"/impact/defi.php?cercle="+db.execute("SELECT invite FROM circles WHERE id=?",(cid,)).fetchone()[0],media=False)
                check(status==200,"legacy public invite page works")
                subprocess.run(args+[str(repo/"tests/impact/password_change.php"),api,str(dbpath)],check=True)
                proc.terminate();proc.wait(timeout=5)
                disabled_conf=conf.replace("define('IMPACT_MEDIA_ENABLED',true)","define('IMPACT_MEDIA_ENABLED',false)")
                assert disabled_conf!=conf
                config.write_text(disabled_conf,encoding="utf-8")
                proc=subprocess.Popen(args+["-S",f"127.0.0.1:{port}","-t",str(pub)],stdout=log,stderr=log)
                for _ in range(50):
                    try:
                        if req("me")[0]==200:break
                    except (OSError,urllib.error.URLError):time.sleep(.1)
                else:raise RuntimeError("Disabled fixture server did not start")
                check(not req("me",who=b)[1]["user"]["voice_notes"],"feature can be disabled without breaking account")
                check(req("media_voice_list",who=b,query={"scope":"circle","id":cid})[0]==404,"disabled media route fails closed")
                # A disabled flag must not trap personal audio. Synthetic note for deletion-only path.
                oldmid=db.execute("INSERT INTO voice_notes(circle_id,uid,nonce,wav,duration_ms,created) VALUES(?,?,?,?,?,?)",(cid,b["id"],token(),audio,1000,int(time.time()*1000))).lastrowid
                db.commit()
                check(req("media_voice_delete",{"mid":oldmid},who=c)[0]==403,"disabled feature: outsider cannot erase")
                check(req("media_voice_delete",{"mid":oldmid},who=b)[0]==200,"disabled feature: sender can erase")
                # Account erasure is atomic and cascades profile, sessions and stored recordings.
                doomed=account(db)
                doomed_id=doomed["id"]
                db.execute("INSERT INTO voice_notes(circle_id,uid,nonce,wav,duration_ms,created) VALUES(?,?,?,?,?,?)",(cid,doomed_id,token(),audio,1000,int(time.time()*1000)))
                db.execute("INSERT INTO answers(pid,qid,v,t) VALUES(?,?,?,?)",("u"+str(doomed_id),1,1,int(time.time()*1000)))
                db.commit()
                check(req("delete_account",{"confirm":True},who=doomed)[0]==200,"account deletion succeeds")
                for table,col in (("users","id"),("profiles","uid"),("sessions","uid"),("voice_notes","uid")):
                    check(db.execute("SELECT COUNT(*) FROM "+table+" WHERE "+col+"=?",(doomed_id,)).fetchone()[0]==0,"account deletion removes "+table)
                check(db.execute("SELECT COUNT(*) FROM answers WHERE pid=?",("u"+str(doomed_id),)).fetchone()[0]==0,"account deletion removes answers")
                check(req("media_voice_delete",{"mid":oldmid},who=doomed)[0]==401,"deleted session revoked")
                check(db.execute("PRAGMA foreign_key_check").fetchall()==[],"foreign keys valid after account deletion")

                db.close()
                print(f"MEDIA_INTEGRATION_OK {checks} checks plus password suite",flush=True)
            except BaseException:
                log.flush()
                print("FIXTURE LOG (last 5000 bytes):",logpath.read_bytes()[-5000:].decode(errors="replace"),flush=True)
                raise
            finally:
                if db is not None:db.close()
                proc.terminate()
                try:proc.wait(timeout=5)
                except subprocess.TimeoutExpired:proc.kill();proc.wait()

if __name__=="__main__":main()
