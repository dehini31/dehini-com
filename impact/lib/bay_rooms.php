<?php
declare(strict_types=1);

// Separate from two-person journeys. Only the current round is retained.
function bay_room_route(string $action, bool $post, array $b): void
{
    if (!IMPACT_BETWEEN_US_ENABLED || !IMPACT_DUO_SYNC_ENABLED) fail('disabled',404);
    if (($action === 'state') === $post) fail('invalid',405);
    $uid = (int)social_user()['id'];
    $mode = ($post ? $b : $_GET)['mode'] ?? '';
    if (!in_array($mode, ['impact_compare','impact_guess'], true)) fail('invalid');
    $lang = $_GET['lang'] ?? $b['lang'] ?? 'fr';
    if (!in_array($lang,['ar','fr','en'],true)) $lang='fr';
    if ($post) rate('bay.room.'.$uid,90,60);
    $db = db();
    $db->exec($post ? 'BEGIN IMMEDIATE' : 'BEGIN');
    try {
        $now=time();
        $room=row1('SELECT r.* FROM bay_rooms r JOIN bay_members m ON r.id=m.room WHERE m.uid=? AND r.mode=? AND r.expires>?',[$uid,$mode,$now]);
        if ($action==='create' || $action==='join') {
            if ($room) fail('busy',409);
            run('DELETE FROM bay_rooms WHERE expires<=?',[$now]);
            $band=age_band(profile_of($uid));
            if ($action==='create') {
                $n=$b['size'] ?? 5;
                if (!in_array($n,[5,10,20],true)) fail('invalid');
                $qs=[];
                foreach (bay_draw($mode,$n) as $q) {
                    $qs[]=['ar'=>qtext($q,'ar'),'fr'=>qtext($q,'fr'),'en'=>qtext($q,'en')];
                }
                $code=strtoupper(bin2hex(random_bytes(6)));
                run('INSERT INTO bay_rooms(code,owner,mode,band,questions,expires) VALUES(?,?,?,?,?,?)',
                    [$code,$uid,$mode,$band,json_encode($qs,JSON_THROW_ON_ERROR),$now+86400]);
            } else {
                $code=strtoupper(trim((string)($b['code'] ?? '')));
                if (!preg_match('/^[0-9A-F]{12}$/D',$code)) fail('invalid');
            }
            $room=row1("SELECT * FROM bay_rooms WHERE code=? AND mode=? AND band=? AND phase='lobby'",[$code,$mode,$band]);
            if (!$room) fail('not_found',404);
            $id=(int)$room['id'];
            if ((int)val('SELECT COUNT(*) FROM bay_members WHERE room=?',[$id])>=100) fail('full',409);
            run('INSERT INTO bay_members(room,uid) VALUES(?,?)',[$id,$uid]);
        }
        if (!$room) {
            if ($post) fail('not_found',404);
            $result=['phase'=>'idle'];
        } else {
            $id=(int)$room['id'];
            $host=(int)$room['owner']===$uid;
            if ($post && !in_array($action,['create','join'],true) && ($b['id']??null)!==$id) fail('stale',409);
            if ($action==='leave') {
                if ($host) run('DELETE FROM bay_rooms WHERE id=?',[$id]);
                else run('DELETE FROM bay_members WHERE room=? AND uid=?',[$id,$uid]);
                $result=['phase'=>'idle'];
            } else {
                $result=bay_room_step($room,$action,$b,$uid,$host,$lang,$now);
            }
        }
        $db->exec('COMMIT');
    } catch (Throwable $e) {
        $db->exec('ROLLBACK');
        throw $e;
    }
    ok($result);
}

function bay_room_step(array $r,string $action,array $b,int $uid,bool $host,string $lang,int $now): array
{
    $id=(int)$r['id'];
    $ord=(int)$r['ord'];
    $phase=$r['phase'];
    $guess=$r['mode']==='impact_guess';
    $qs=json_decode($r['questions'],true,512,JSON_THROW_ON_ERROR);
    $members=rows('SELECT m.uid,m.choice,u.name,p.birth_date,p.social_ok FROM bay_members m JOIN users u ON u.id=m.uid LEFT JOIN profiles p ON p.uid=m.uid WHERE m.room=? ORDER BY m.seq',[$id]);
    $n=count($members);
    $choices=[];
    $names=[];
    foreach ($members as $m) {
        if (!$m['social_ok'] || age_band($m)!==$r['band']) fail('age',403);
        $names[$m['uid']]=display_name($m['name']);
        if ($m['choice']!==null) $choices[$m['uid']]=$m['choice'];
    }
    if (val('SELECT 1 FROM bay_members a JOIN blocks b ON b.uid=a.uid JOIN bay_members c ON c.uid=b.target AND c.room=a.room WHERE a.room=? LIMIT 1',[$id])) fail('blocked',403);
    $target=(int)$r['target'];
    $since=(int)$r['since'];
    $options=['positive','neutral','negative','unlived','skip'];
    if (!in_array($action,['state','join','create'],true)) {
        if (($b['ord']??null)!==$ord) fail('stale',409);
        if ($action==='answer') {
            if ($phase!=='play' || isset($choices[$uid])) fail('locked',409);
            $v=$b['choice']??null;
            if (!in_array($v,$options,true)) fail('invalid');
            run('UPDATE bay_members SET choice=? WHERE room=? AND uid=?',[$v,$id,$uid]);
            $choices[$uid]=$v;
        } else {
            if (!$host) fail('forbidden',403);
            if (($action==='start' && $phase==='lobby') || ($action==='next' && $phase==='result')) {
                if ($n<2 || $ord>=count($qs)) fail('invalid',409);
                $target=$guess ? (int)$members[$ord % $n]['uid'] : 0;
                $ord++;
                $phase='play';
                $since=$now;
                run('UPDATE bay_members SET choice=NULL WHERE room=?',[$id]);
                $choices=[];
            } elseif ($action==='reveal' && $phase==='play') {
                if (count($choices)<$n && $now-$since<30) fail('waiting',409);
                $phase='result';
            } else fail('stale',409);
            run('UPDATE bay_rooms SET phase=?,ord=?,target=?,since=? WHERE id=?',[$phase,$ord,$target,$since,$id]);
        }
    }
    $out=['id'=>$id,'host'=>$host,'phase'=>$phase,'ord'=>$ord,'size'=>count($qs),'count'=>$n,
        'answered'=>count($choices),'mine'=>$choices[$uid]??'','target'=>$names[$target]??'','turn'=>$target===$uid,
        'ready'=>count($choices)===$n || $now-$since>=30,'question'=>$ord ? $qs[$ord-1][$lang] : ''];
    if ($phase==='lobby' && $host) $out['code']=$r['code'];
    if ($phase==='result') {
        $truth=$choices[$target]??'skip';
        unset($choices[$target]);
        $votes=array_count_values($choices);
        unset($votes['skip']);
        if ($guess && $truth!=='skip') $out['truth']=$truth;
        $out['votes']=(object)($guess && $truth==='skip' ? [] : $votes);
    }
    return $out;
}
