<?php
/** Local synthetic account deletion test: never an actual user's data. */
declare(strict_types=1);
[$_, $api, $dbPath] = $argv + [null, null, null];
if (!$api || !str_starts_with($api, 'http://127.0.0.1:') || !$dbPath || !is_file($dbPath)) exit(2);
$db = new PDO('sqlite:' . $dbPath, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
function check(bool $ok, string $label): void { if (!$ok) {fwrite(STDERR, "FAIL $label\n");exit(1);} echo "PASS $label\n"; }
function req(string $action, ?array $body = null): array {
    global $api,$raw,$csrf;
    $c=curl_init($api.'?action='.$action);
    curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_HTTPHEADER=>['X-Impact-App: 1','X-Requested-With: impact','X-Impact-Token: '.$raw,'X-CSRF: '.$csrf,'Content-Type: application/json'],CURLOPT_TIMEOUT=>10]);
    if ($body !== null) { curl_setopt($c,CURLOPT_POST,true);curl_setopt($c,CURLOPT_POSTFIELDS,json_encode($body)); }
    $r=curl_exec($c);return [(int)curl_getinfo($c,CURLINFO_HTTP_CODE), json_decode((string)$r,true)];
}
function countWhere(string $table, string $clause, $value): int {
    global $db;$q=$db->prepare("SELECT COUNT(*) FROM $table WHERE $clause = ?");$q->execute([$value]);return (int)$q->fetchColumn();
}
$pass='synthetic-only-test-12';
$db->prepare('INSERT INTO users (email,name,pass,lang,created,verified,utoken) VALUES (?,?,?,?,?,1,?)')->execute(['delete-example@example.test','Test Delete',password_hash($pass,PASSWORD_DEFAULT),'fr',time(),bin2hex(random_bytes(8))]);
$uid=(int)$db->lastInsertId();$raw=bin2hex(random_bytes(24));$csrf=bin2hex(random_bytes(16));$hash=hash('sha256',$raw);
$db->prepare('INSERT INTO sessions (hash,uid,csrf,exp) VALUES (?,?,?,?)')->execute([$hash,$uid,$csrf,time()+86400]);
$db->prepare("INSERT INTO answers(pid,qid,v,t) VALUES(?,1,1,?)")->execute(['u'.$uid,time()*1000]);
$db->prepare("INSERT INTO stories(qid,uid,author,exp,imp,lang,status,ehash,created,updated) VALUES(1,?,'','Example','Example','fr','private',?,?,?)")->execute([$uid,bin2hex(random_bytes(16)),time(),time()]);
[$code,$body]=req('delete_account',['password'=>'wrong-password']);
check($code===401 && countWhere('users','id',$uid)===1,'incorrect password cannot delete');
[$code,$body]=req('delete_account',['password'=>$pass]);
check($code===200 && !empty($body['ok']),'confirmed deletion acknowledged');
check(countWhere('users','id',$uid)===0,'account removed');
check(countWhere('sessions','uid',$uid)===0,'sessions revoked');
check(countWhere('answers','pid','u'.$uid)===0,'personal answers removed');
check(countWhere('stories','uid',$uid)===0,'private stories removed');
[$code,$body]=req('me');
check($code===200 && empty($body['user']),'old session can no longer identify account');
echo "ACCOUNT_DELETION_REGRESSION_OK\n";
