<?php
/** Public story blocking and direct-message protection. Disposable loopback database only. */
declare(strict_types=1);
[$_, $api, $dbPath] = $argv + [null,null,null];
if (!$api || !str_starts_with($api,'http://127.0.0.1:') || !$dbPath || !is_file($dbPath)) exit(2);
$db=new PDO('sqlite:'.$dbPath,null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$checks=0;
function check(bool $ok,string $label):void {global $checks;if(!$ok){fwrite(STDERR,"FAIL $label\n");exit(1);}++$checks;echo "PASS $label\n";}
function req(string $action,?array $body=null,?array $who=null,array $query=[],string $device=''):array {
    global $api;
    $h=['X-Requested-With: impact','X-Impact-App: 1','Content-Type: application/json'];
    if($who){$h[]='X-Impact-Token: '.$who['token'];$h[]='X-CSRF: '.$who['csrf'];}
    if($device!=='') $h[]='X-Impact-Device: '.$device;
    $c=curl_init($api.'?'.http_build_query(['action'=>$action]+$query));
    curl_setopt_array($c,[CURLOPT_HTTPHEADER=>$h,CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>10]);
    if($body!==null)curl_setopt_array($c,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($body)]);
    $raw=curl_exec($c);return [(int)curl_getinfo($c,CURLINFO_HTTP_CODE),json_decode((string)$raw,true)];
}
function account(string $name):array { global $db;
    $email=strtolower($name).'@example.test';$pass='fixture-account-pass-42';
    $db->prepare('INSERT INTO users(email,name,pass,lang,created,verified,utoken,opt_msg) VALUES(?,?,?,?,?,1,?,0)')->execute([$email,$name,password_hash($pass,PASSWORD_DEFAULT),'fr',time(),bin2hex(random_bytes(8))]);
    $uid=(int)$db->lastInsertId();$token=bin2hex(random_bytes(24));$csrf=bin2hex(random_bytes(16));
    $db->prepare('INSERT INTO sessions(hash,uid,csrf,exp) VALUES(?,?,?,?)')->execute([hash('sha256',$token),$uid,$csrf,time()+3600]);
    return compact('uid','token','csrf','email','pass');
}
function story(array $user,int $qid,string $status='published'):int {global $db;
    $db->prepare("INSERT INTO stories(qid,uid,author,exp,imp,lang,status,ehash,created,updated) VALUES(?,?,'','Example story','Example impact','fr',?,?,?,?)")->execute([$qid,$user['uid'],$status,bin2hex(random_bytes(16)),time(),time()]);
    return (int)$db->lastInsertId();
}
function ids(array $res):array {return array_map(fn($x)=>(int)$x['id'],$res[1]['items']??[]);}
function val(string $sql,array $params=[]):int {global $db;$s=$db->prepare($sql);$s->execute($params);return (int)$s->fetchColumn();}
$a=account('Alpha');$b=account('Bravo');$c=account('Charlie');
$x=story($a,1);$y=story($a,2);$other=story($c,1);$hidden=story($a,3,'private');$bs=story($b,4);
check(val('PRAGMA user_version')===21,'schema v21');
$pre=req('msg_send',['sid'=>$x,'body'=>'fixture initial message'],$b);
check($pre[0]===200,'ordinary message before block');
$tid=(int)$pre[1]['thread']['id'];
$d=bin2hex(random_bytes(16));$e=bin2hex(random_bytes(16));
check(in_array($x,ids(req('feed',null,null,[],$d)),true),'guest sees public stories');
$block=req('story_block',['id'=>$x,'device'=>$d]);
check($block[0]===200 && !empty($block[1]['blocked']),'guest author block acknowledged');
check(!isset($block[1]['story_ids']) && !isset($block[1]['uid']) && !isset($block[1]['target']),'block discloses no sibling story IDs or accounts');
$new=story($a,5);
$meta=req('feed',null,null,[],$d)[1];
check(($meta['story_safety']??false)===true && !isset($meta['blocked_ids']),'capability does not reveal story associations');
$known=req('story_visibility',['device'=>$d,'ids'=>[$x,$other,$hidden,999999]])[1]['unavailable_ids']??[];
check($known===[$x,$hidden,999999],'cache check only answers known IDs and conflates hidden/nonexistent');
check(req('story_visibility',['device'=>$e,'ids'=>[$x,$other]])[1]['unavailable_ids']===[],'cache revalidation scoped to requesting guest');
check(req('story_visibility',['device'=>$d,'ids'=>array_fill(0,251,$x)])[0]===400,'cache request bounded');
check(!isset(req('feed')[1]['story_safety']),'legacy clients receive no safety capability');
check(!array_intersect([$x,$y,$new],ids(req('feed',null,null,[],$d))),'blocked author hidden including later stories');
check(in_array($other,ids(req('feed',null,null,[],$d)),true),'unrelated authors visible');
check(in_array($new,ids(req('feed',null,null,[],$e)),true),'guest block scoped to device');
check(!in_array($x,ids(req('stories',null,null,['q'=>1],$d)),true),'question stories filtered');
$picks=req('picks',null,null,['q'=>'2,5'],$d);
check(($picks[1]['counts']['2']??-1)===0 && ($picks[1]['counts']['5']??-1)===0,'personal picks filtered');
check(req('react',['id'=>$x,'v'=>1,'device'=>$d])[0]===404,'blocked cached story reaction denied');
check(req('story_block',['id'=>$hidden,'device'=>$d])[0]===404,'cannot block via private story');
check(req('story_report_author',['id'=>$x,'device'=>$d])[0]===200,'guest can report user');
check(val("SELECT COUNT(*) FROM social_reports WHERE uid IS NULL AND kind='user' AND ref=?",[$a['uid']])===1,'guest report in existing moderator queue');
check(req('story_report_author',['id'=>$x,'device'=>$d])[0]===429,'duplicate user report rate limited');
check(req('story_report_author',['id'=>$other,'device'=>$e],$c)[0]===400,'cannot report own account');
check(req('story_report_author',['id'=>$other,'device'=>$e],$b)[0]===200,'account author report');
check(val("SELECT COUNT(*) FROM social_reports WHERE uid=? AND kind='user' AND ref=?",[$b['uid'],$c['uid']])===1,'account report recorded');
$login=req('login',['email'=>$b['email'],'password'=>$b['pass'],'device'=>$d,'stories'=>[]]);
check($login[0]===200,'synthetic login links guest device');
check(val('SELECT COUNT(*) FROM blocks WHERE uid=? AND target=?',[$b['uid'],$a['uid']])===1,'guest block transferred to account');
check(val('SELECT COUNT(*) FROM story_guest_blocks WHERE device_hash=?',[hash('sha256',$d)])===0,'guest block row removed after merge');
check(!in_array($x,ids(req('feed',null,$b)),true) && !in_array($bs,ids(req('feed',null,$a)),true),'account visibility is symmetric');
check(req('msg_send',['sid'=>$new,'body'=>'blocked attempt'],$b)[0]===403,'cannot start another conversation with blocked author');
check(req('msg_send',['tid'=>$tid,'body'=>'blocked attempt'],$a)[0]===403,'blocked sender cannot use existing conversation');
check(req('thread',null,$b,['id'=>$tid])[1]['thread']['blocked']==='me','block displayed to blocker');
check(req('thread',null,$a,['id'=>$tid])[1]['thread']['blocked']==='other','block displayed to other account');
check(req('thread_block',['tid'=>$tid,'on'=>false],$a)[0]===200 && req('msg_send',['tid'=>$tid,'body'=>'blocked attempt'],$a)[0]===403,'other account cannot undo block');
check(req('thread_block',['tid'=>$tid,'on'=>false],$b)[0]===200,'blocker can unblock');
check(req('msg_send',['tid'=>$tid,'body'=>'fixture after unblock'],$a)[0]===200,'conversation restored by blocker');
check(req('thread_block',['tid'=>$tid,'on'=>true],$a)[0]===200 && val('SELECT COUNT(*) FROM blocks WHERE uid=? AND target=?',[$a['uid'],$b['uid']])===1,'thread block updates global user block');
check(req('msg_send',['sid'=>$new,'body'=>'another blocked attempt'],$b)[0]===403,'thread block prevents new thread');
check(req('story_block',['id'=>$other,'device'=>$e],array_replace($b,['csrf'=>'invalid']))[0]===401,'invalid CSRF rejected');
echo "BLOCKING_REGRESSION_OK $checks\n";
