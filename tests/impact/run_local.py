"""Portable isolated regression runner. No production URL or database is used.
Usage: python tests/impact/run_local.py C:/path/to/php.exe [--android C:/path/to/android]
Windows CLI PHP is single-worker: this validates behavior, not hosting concurrency.
"""
import argparse, os, shutil, socket, subprocess, tempfile, time, urllib.request
from pathlib import Path

REPO=Path(__file__).resolve().parents[2]
def ports():
    # Each suite may allocate a secondary port from base+10..18.
    for base in range(18300,19000,20):
        sockets=[]
        try:
            for port in (base,*range(base+10,base+19)):
                s=socket.socket();sockets.append(s);s.bind(("127.0.0.1",port))
            return base
        except OSError: pass
        finally:
            for s in sockets:s.close()
    raise RuntimeError("No fixture port block")
def main():
    parser=argparse.ArgumentParser()
    parser.add_argument("php",type=Path);parser.add_argument("--android",type=Path)
    parser.add_argument("--android-disabled",action="store_true")
    parser.add_argument("--android-filter",action="append",default=[])
    parser.add_argument("--suite",action="append",choices=("play","library","duo","duo_sync","ourimpact","notify","group_pack","delete","google","password_change","v230","web","report","account_deletion","blocking"))
    args=parser.parse_args()
    php=args.php.resolve()
    with tempfile.TemporaryDirectory(prefix="impact-regression-rc-") as tmp:
        root=Path(tmp); pub=root/"public_html";pub.mkdir()
        data=root/"impact-data";data.mkdir()
        sess=root/"sessions";sess.mkdir()
        shutil.copytree(REPO/"impact",pub/"impact",ignore=shutil.ignore_patterns("config.php","*.sqlite","*.sqlite-wal","*.sqlite-shm"))
        port=ports(); db=data/"impact.sqlite"
        api=f"http://127.0.0.1:{port}/impact/api.php"
        config="<?php\ndefine('IMPACT_DB_PATH',"+repr(db.as_posix())+");\ndefine('IMPACT_SITE_URL','http://127.0.0.1:"+str(port)+"/impact/');\ndefine('IMPACT_NOTIFY_EMAIL','');\n"
        config=config.replace("\\\n","\n")
        # Primary suite uses feature flags off. The Android suite uses an enabled local fixture.
        if args.android and not args.android_disabled:config+="define('IMPACT_BETWEEN_US_ENABLED',true);\ndefine('IMPACT_MEDIA_ENABLED',true);\n"
        config=config.replace("\\\n","\n")
        (pub/"impact/config.php").write_text(config,encoding="utf-8")
        (pub/"test-admin.php").write_text("<?php session_name('dehini_admin');session_start();$_SESSION['admin']=true;$_SESSION['login_at']=time();$_SESSION['csrf']='test-admin-csrf';echo session_id();",encoding="utf-8")
        # Isolated PHP extensions for the child server and LocalServer.kt's PHP subprocesses.
        ini=root/"php.ini"
        extensions=("pdo_sqlite","sqlite3","mbstring","gd","curl","openssl","fileinfo")
        ini.write_text("extension_dir=\""+php.parent.joinpath("ext").as_posix()+"\"\n"+ "".join("extension="+e+"\n" for e in extensions)
            +"display_errors=0\nlog_errors=1\nmemory_limit=256M\nsession.save_path=\""+sess.as_posix()+"\"\ndate.timezone=Africa/Algiers\n",encoding="utf-8")
        # Minimal OpenSSL configuration for synthetic certificates.
        openssl=root/"openssl.cnf"
        openssl.write_text("[req]\ndistinguished_name=dn\n[dn]\n",encoding="utf-8")
        env=os.environ.copy();env["PHPRC"]=str(root);env["OPENSSL_CONF"]=str(openssl)
        env["PATH"]=str(php.parent)+os.pathsep+env.get("PATH","")
        env.pop("PHP_CLI_SERVER_WORKERS",None)
        admin=pub/"admin";admin.mkdir()
        (admin/"api.php").write_bytes(subprocess.check_output(["git","-C",str(REPO),"show","HEAD:admin/api.php"]))
        hashed=subprocess.check_output([str(php),"-r","echo password_hash('essai-local',PASSWORD_DEFAULT);"],env=env).decode().strip()
        (admin/"config.php").write_text("<?php define('ADMIN_PASSWORD_HASH',"+repr(hashed)+");",encoding="utf-8")

        opener=urllib.request.build_opener(urllib.request.ProxyHandler({}))
        logpath=root/"server.log"
        with logpath.open("wb") as log:
            proc=subprocess.Popen([str(php),"-S",f"127.0.0.1:{port}","-t",str(pub)],stdout=log,stderr=log,env=env)
            try:
                for _ in range(120):
                    try:
                        with opener.open(api+"?action=me",timeout=3) as r:
                            if r.status==200:break
                    except OSError:time.sleep(.1)
                else:raise RuntimeError("Fixture did not start")
                if args.android:
                    env["IMPACT_E2E_API"]=api.rsplit("/",1)[0]+"/"
                    env["IMPACT_E2E_DB"]=str(db)
                    env.pop("REVIEWER_EMAIL",None);env.pop("REVIEWER_PASSWORD",None)
                    command=[str(args.android/"gradlew.bat"),":app:testDebugUnitTest","--rerun","--console=plain","--offline","--max-workers=2"]
                    for pattern in args.android_filter:command.extend(["--tests",pattern])
                    # Use a shell only for the known Windows .bat file.
                    subprocess.run(command,cwd=args.android,env=env,check=True,timeout=1500,shell=(os.name=="nt"))
                    print("ANDROID_E2E_OK",flush=True)
                else:
                    outcomes=[]
                    for name in (args.suite or ("play","library","duo","duo_sync","ourimpact","notify","group_pack","delete","google","password_change","v230")):
                        extra=[str(root),str(port)] if name in ("library","duo","duo_sync","ourimpact","notify","group_pack","delete","web") else ([str(root)] if name=="v230" else [])
                        print("SUITE",name,flush=True)
                        result=subprocess.run([str(php),str(REPO/"tests/impact"/(name+".php")),api,str(db),*extra],env=env,timeout=180)
                        outcomes.append((name,result.returncode))
                        print("SUITE_RESULT",name,result.returncode,flush=True)
                    print("REGRESSION_SUMMARY",outcomes,flush=True)
                    if any(c!=0 for _,c in outcomes):raise SystemExit(1)
            except BaseException:
                log.flush();print("FIXTURE LOG tail:",logpath.read_bytes()[-4000:].decode(errors="replace"),flush=True);raise
            finally:
                proc.terminate()
                try:proc.wait(timeout=5)
                except subprocess.TimeoutExpired:proc.kill();proc.wait()
if __name__=="__main__":main()
