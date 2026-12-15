<?php
declare(strict_types=1);

/**
 * 2.5.0 media preview. Explicitly enabled by IMPACT_MEDIA_ENABLED in private config
 * only after local tests; no public files or external URL uploads.
 * Tiny bounded BLOBs keep authorization and cascading deletion in the existing DB.
 */
const MEDIA_PHOTO_INPUT = 524288;
const MEDIA_PHOTO_MAX = 262144;
const MEDIA_VOICE_MAX = 960044; // 30 s, PCM16 mono 16 kHz + 44-byte WAV header
const MEDIA_USER_QUOTA = 10485760;
const MEDIA_TOTAL_QUOTA = 104857600;

function media_enabled(): bool
{
    return defined('IMPACT_MEDIA_ENABLED') && IMPACT_MEDIA_ENABLED === true;
}
function media_photo_enabled(): bool
{
    return media_enabled() && function_exists('imagecreatefromstring') && function_exists('imagejpeg');
}
function media_client(): bool
{
    return (int) ($_SERVER['HTTP_X_IMPACT_MEDIA'] ?? 0) >= 1;
}

/** Strictly bounded base64 with no arbitrary filename or URL. */
function media_decode($value, int $limit): string
{
    if (!is_string($value) || strlen($value) > 4 * (int) ceil($limit / 3)) fail('media_size', 413);
    $data = base64_decode($value, true);
    if ($data === false || $data === '') fail('media_invalid', 400);
    if (strlen($data) > $limit) fail('media_size', 413);
    return $data;
}

function media_jpeg(string $data): string
{
    $info = @getimagesizefromstring($data);
    if (!$info || $info[2] !== IMAGETYPE_JPEG || min($info[0], $info[1]) < 1 || max($info[0], $info[1]) > 1024) fail('media_invalid', 415);
    $source = @imagecreatefromstring($data);
    if (!$source) fail('media_invalid', 415);
    $image = imagecreatetruecolor(384, 384);
    if (!$image) { unset($source); fail('generic', 500); }
    $side = min($info[0], $info[1]);
    imagecopyresampled($image, $source, 0, 0, (int) (($info[0]-$side)/2), (int) (($info[1]-$side)/2), 384, 384, $side, $side);
    ob_start();
    $ok = imagejpeg($image, null, 82);
    $jpeg = (string) ob_get_clean();
    unset($source, $image);
    if (!$ok || $jpeg === '' || strlen($jpeg) > MEDIA_PHOTO_MAX) fail('media_invalid', 415);
    return $jpeg; // GD re-encoding strips EXIF and other supplied metadata.
}

/** Validate exact canonical WAV container, calculate real length, never trust client duration. */
function media_wav_duration(string $data): ?int
{
    $n = strlen($data);
    if ($n < 44 || $n > MEDIA_VOICE_MAX || substr($data, 0, 4) !== 'RIFF' ||
        substr($data, 8, 8) !== 'WAVEfmt ' || substr($data, 36, 4) !== 'data') return null;
    $riff = unpack('Vsize', substr($data, 4, 4));
    $fmt = unpack('Vsize/vformat/vchannels/Vrate/VbyteRate/valign/vbits', substr($data, 16, 20));
    $pcm = unpack('Vsize', substr($data, 40, 4));
    if ($riff['size'] !== $n-8 || $fmt['size'] !== 16 || $fmt['format'] !== 1 ||
        $fmt['channels'] !== 1 || $fmt['rate'] !== 16000 || $fmt['byteRate'] !== 32000 ||
        $fmt['align'] !== 2 || $fmt['bits'] !== 16 || $pcm['size'] !== $n-44 ||
        $pcm['size'] % 2 !== 0) return null;
    $ms = (int) floor($pcm['size'] / 32);
    return $ms >= 500 && $ms <= 30000 ? $ms : null;
}

/** Age is derived on the server, never from a client claim; unknown ages fail closed. */
function media_adult(int $uid): bool
{
    require_once __DIR__ . '/play.php';
    return age_band(profile_of($uid)) === 'adult';
}

/** A duo may exchange audio only if both accounts are registered adults. */
function media_duo_voice_policy(array $session, int $uid, int $partner): array
{
    require_once __DIR__ . '/play.php';
    $accounts = rows('SELECT u.id,u.guest,p.birth_date FROM users u LEFT JOIN profiles p ON p.uid=u.id WHERE u.id IN (?,?)', [$uid,$partner]);
    $registered = count($accounts) === 2;
    $adults = $registered;
    foreach ($accounts as $account) {
        $registered = $registered && (int)$account['guest'] === 0;
        $adults = $adults && age_band($account) === 'adult';
    }
    $eligible = $registered && $adults;
    $enabled = (int)($session['voice_enabled'] ?? 0) === 1;
    return ['registered'=>$registered,'eligible'=>$eligible,'enabled'=>$enabled,
        'manage'=>(int)$session['host_uid'] === $uid,
        'can_send'=>$eligible && $enabled,'can_read'=>$eligible && $enabled];
}

/** Scope is determined from authenticated membership, never from a client-supplied recipient. */
function media_voice_scope(string $scope, int $id, int $uid, bool $write): array
{
    if ($id <= 0) fail('not_found', 404);
    if ($scope === 'circle') {
        $c = circle_for_member($id, $uid);
        $member = member_of($id, $uid);
        if ($c['owner'] !== null && (int) $c['owner'] !== $uid && blocked_between($uid, (int) $c['owner'])) fail('blocked', 403);
        $perm = circle_perm($c, $member);
        $adult = media_adult($uid);
        $canRead = $adult && $perm['voice'] !== 'off';
        $canSend = $adult && $perm['voice'] === 'on';
        if ($write && !$canSend) fail('chat_closed', 403);
        return ['column'=>'circle_id', 'manage'=>in_array($member['role'], ['owner','mod'], true),
            'can_send'=>$canSend,'can_read'=>$canRead];
    }
    if ($scope !== 'duo' || !IMPACT_BETWEEN_US_ENABLED) fail('not_found', 404);
    $pdo = db();
    $s = duo_find($pdo, $id);
    $role = duo_role($pdo, $id, $uid);
    if ($role === null) fail('forbidden', 403);
    $partner = duo_partner_uid($pdo, $id, $role);
    if (!$partner || duo_blocked($pdo, $uid, $partner)) fail('forbidden', 403);
    if (!in_array($s['status'], ['in_progress','completed'], true) || $s['play_mode'] === 'single_phone') fail('chat_closed', 403);
    duo_require_proto($s);
    $policy = media_duo_voice_policy($s,$uid,$partner);
    if (!$policy['registered'] || ($write && !$policy['can_send'])) fail('chat_closed',403);
    return ['column'=>'duo_id'] + $policy;
}

/** Owner-only opt-in, revalidated under the writer lock to prevent a concurrent send after disabling. */
function media_duo_voice_set(PDO $pdo, int $uid, array $b): void
{
    $id = (int)($b['id'] ?? 0);
    if (!isset($b['enabled']) || !is_bool($b['enabled'])) fail('invalid',400);
    $enabled = $b['enabled'];
    if (!IMPACT_BETWEEN_US_ENABLED) fail('not_found',404);
    rate('duo_voice_set.' . $uid,30,60);
    $pdo->beginTransaction();
    try {
        run('UPDATE duo_sessions SET id=id WHERE id=?',[$id]);
        $session = duo_find($pdo,$id);
        if ((int)$session['host_uid'] !== $uid) fail('forbidden',403);
        [$role,$partner] = duo_chat_access($pdo,$session,$uid);
        duo_require_proto($session);
        $policy = media_duo_voice_policy($session,$uid,$partner);
        if ($enabled && !$policy['eligible']) fail('age',403);
        run('UPDATE duo_sessions SET voice_enabled=? WHERE id=?',[(int)$enabled,$id]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    ok(['enabled'=>$enabled]);
}

/** Erasure does not require the right to play/send; ownership is checked independently. */
function media_may_delete_note(array $note, int $uid): bool
{
    if ((int)$note['uid'] === $uid) return true;
    if ($note['duo_id'] !== null) {
        return (bool)val('SELECT 1 FROM duo_sessions s JOIN duo_participants p ON p.session_id=s.id AND p.uid=s.host_uid WHERE s.id=? AND s.host_uid=?',[(int)$note['duo_id'],$uid]);
    }
    return (bool)val("SELECT 1 FROM circle_members WHERE circle_id=? AND uid=? AND role IN ('owner','mod')",[(int)$note['circle_id'],$uid]);
}

function media_note_row(int $id): ?array
{
    return row1('SELECT id,circle_id,duo_id,uid,duration_ms,created FROM voice_notes WHERE id = ?', [$id]);
}
function media_note_access(array $note, int $uid): array
{
    if ((int) $note['uid'] !== $uid && blocked_between($uid, (int) $note['uid'])) fail('not_found', 404);
    $scope = $note['circle_id'] !== null ? 'circle' : 'duo';
    return media_voice_scope($scope, (int) ($note['circle_id'] ?? $note['duo_id']), $uid, false);
}
function media_note_view(array $note, int $uid, bool $manage, bool $canPlay = true, ?array $senderView = null): array
{
    $sender = (int) $note['uid'];
    return ['id'=>(int)$note['id'], 'from'=>$senderView ?? person($sender), 'duration_ms'=>(int)$note['duration_ms'],
        'at'=>(int)$note['created'], 'mine'=>$sender === $uid, 'can_delete'=>$sender === $uid || $manage, 'can_play'=>$canPlay];
}

function media_route(string $action, bool $isPost, array $b): void
{
    // Permit authenticated erasure even when the feature is globally disabled.
    if (!media_enabled() && $action !== 'media_voice_delete') fail('not_found', 404);
    // Admin may review only a reported voice note, not browse private conversations.
    if ($action === 'media_reported_voice') {
        if ($isPost) fail('generic', 405);
        require_admin();
        $report = row1("SELECT ref FROM social_reports WHERE id = ? AND kind = 'voice_note' AND status = 'open'", [(int) ($_GET['report'] ?? 0)]);
        if (!$report) fail('not_found',404);
        $wav = val('SELECT wav FROM voice_notes WHERE id = ?', [(int) $report['ref']]);
        if (!is_string($wav) || media_wav_duration($wav) === null) fail('not_found',404);
        header('Content-Type: audio/wav'); header('Cache-Control: no-store'); header('Content-Length: ' . strlen($wav));
        echo $wav; exit;
    }
    if ($action === 'media_reported_photo') {
        if ($isPost) fail('generic',405);
        require_admin();
        $r = row1("SELECT ref FROM social_reports WHERE id=? AND kind='user' AND status='open'",[(int)($_GET['report']??0)]);
        if (!$r) fail('not_found',404);
        $jpeg = val('SELECT jpeg FROM profile_photos WHERE uid=?',[(int)$r['ref']]);
        if (!is_string($jpeg) || $jpeg==='') fail('not_found',404);
        header('Content-Type: image/jpeg'); header('Cache-Control: no-store'); header('Content-Length: '.strlen($jpeg));
        echo $jpeg; exit;
    }
    if (!media_client()) fail('not_found',404);
    $writes = ['media_photo_put','media_photo_remove','media_voice_send','media_voice_delete','media_voice_report','media_duo_voice_set'];
    if (in_array($action,$writes,true) !== $isPost) fail('generic',405);
    $u = require_user(); $uid = (int)$u['id'];
    if (!empty($u['guest'])) fail('forbidden',403);
    $pdo = db();

    switch ($action) {
        case 'media_duo_voice_set':
            media_duo_voice_set($pdo,$uid,$b); break;
        case 'media_photo_remove':
            run('DELETE FROM profile_photos WHERE uid = ?', [$uid]);
            ok(); break;
        case 'media_photo_put':
            if (!media_photo_enabled()) fail('not_found',404);
            social_user();
            rate('photo.' . $uid, 8, 3600);
            $jpeg = media_jpeg(media_decode($b['data'] ?? null, MEDIA_PHOTO_INPUT));
            $key = 'p_' . bin2hex(random_bytes(16));
            $pdo->beginTransaction();
            try {
                // Reserve the write before checking consent and quota.
                run('UPDATE users SET id=id WHERE id=?',[$uid]);
                $p = profile_of($uid);
                if (!(int)$p['social_ok'] || !in_array(age_band($p), ['minor','adult'], true)) {
                    $pdo->rollBack(); fail('consent',403);
                }
                $photoTotal = (int) val('SELECT COALESCE(SUM(length(jpeg)),0) FROM profile_photos WHERE uid <> ?',[$uid]);
                if ($photoTotal+strlen($jpeg)>MEDIA_TOTAL_QUOTA) { $pdo->rollBack(); fail('media_quota',409); }
                run('DELETE FROM profile_photos WHERE uid = ?',[$uid]);
                $s=$pdo->prepare('INSERT INTO profile_photos(uid,photo_key,jpeg,updated) VALUES(?,?,?,?)');
                $s->bindValue(1,$uid,PDO::PARAM_INT); $s->bindValue(2,$key); $s->bindValue(3,$jpeg,PDO::PARAM_LOB); $s->bindValue(4,time(),PDO::PARAM_INT);
                $s->execute(); $pdo->commit();
            } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
            ok(['avatar'=>$key]); break;
        case 'media_photo_get':
            if (!media_photo_enabled()) fail('not_found',404);
            $key = (string) ($_GET['key'] ?? '');
            if (!preg_match('/^p_[a-f0-9]{32}$/',$key)) fail('not_found',404);
            $photo = row1('SELECT uid,jpeg FROM profile_photos WHERE photo_key = ?',[$key]);
            if (!$photo) fail('not_found',404);
            $target = (int)$photo['uid']; $p = profile_of($target);
            if (!(int)$p['social_ok'] || !in_array(age_band($p), ['minor','adult'],true)) fail('not_found',404);
            if ($target !== $uid) {
                social_user();
                if (blocked_between($uid,$target)) fail('not_found',404);
            }
            ok(['data'=>base64_encode((string)$photo['jpeg'])]); break;
        case 'media_voice_list':
            $scope=(string)($_GET['scope']??''); $id=(int)($_GET['id']??0);
            if ($scope === 'circle') social_user();
            $access=media_voice_scope($scope,$id,$uid,false);
            $items=[];
            $notes=array_reverse(rows('SELECT n.id,n.uid,n.circle_id,n.duo_id,n.duration_ms,n.created,p.birth_date FROM voice_notes n LEFT JOIN profiles p ON p.uid=n.uid WHERE n.'.$access['column'].' = ? ORDER BY n.id DESC LIMIT 50',[$id]));
            $blocked=[];
            foreach (rows('SELECT uid,target FROM blocks WHERE uid=? OR target=?',[$uid,$uid]) as $block) {
                $blocked[(int)$block['uid']===$uid ? (int)$block['target'] : (int)$block['uid']]=true;
            }
            $visible=[]; $senders=[];
            foreach ($notes as $note) {
                $sender=(int)$note['uid'];
                $canPlay=$access['can_read'] && age_band($note)==='adult' && !isset($blocked[$sender]);
                $canDelete=$sender===$uid || $access['manage'];
                if (!$canPlay && !$canDelete) continue;
                $visible[]=[$note,$canPlay];
                if (!isset($blocked[$sender])) $senders[]=$sender;
            }
            $persons=people($senders);
            foreach ($visible as [$note,$canPlay]) {
                $sender=(int)$note['uid'];
                $items[]=media_note_view($note,$uid,$access['manage'],$canPlay,
                    $persons[$sender] ?? ['id'=>0,'name'=>'','handle'=>null,'avatar'=>'']);
            }
            ok(['items'=>$items,'can_send'=>$access['can_send']]); break;
        case 'media_voice_send':
            $scope=(string)($b['scope']??''); $id=(int)($b['id']??0);
            if ($scope === 'circle') social_user();
            $access=media_voice_scope($scope,$id,$uid,true);
            $nonce=(string)($b['nonce']??'');
            if (!preg_match('/^[a-f0-9]{32}$/',$nonce)) fail('media_invalid');
            rate('voice.' . $uid,20,3600);
            $wav=media_decode($b['data']??null,MEDIA_VOICE_MAX); $ms=media_wav_duration($wav);
            if ($ms===null) fail('media_invalid',415);
            $pdo->beginTransaction();
            try {
                // Obtain the writer lock first, so concurrent retries cannot duplicate a note.
                run('UPDATE users SET id=id WHERE id=?',[$uid]);
                $access=media_voice_scope($scope,$id,$uid,true);
                if ($scope==='circle') social_user();
                $old=row1('SELECT id,circle_id,duo_id,uid,duration_ms,created FROM voice_notes WHERE uid=? AND nonce=?',[$uid,$nonce]);
                if ($old) {
                    if ((int)($old[$access['column']]??0)!==$id) { $pdo->rollBack(); fail('media_invalid'); }
                    $pdo->commit(); ok(['note'=>media_note_view($old,$uid,$access['manage'])]);
                }
                $quota=row1('SELECT COALESCE(SUM(CASE WHEN uid=? THEN length(wav) ELSE 0 END),0) AS mine, COALESCE(SUM(length(wav)),0) AS total FROM voice_notes',[$uid]);
                $mine=(int)$quota['mine']; $total=(int)$quota['total'];
                if ($mine+strlen($wav)>MEDIA_USER_QUOTA || $total+strlen($wav)>MEDIA_TOTAL_QUOTA) { $pdo->rollBack(); fail('media_quota',409); }
                $s=$pdo->prepare('INSERT INTO voice_notes(circle_id,duo_id,uid,nonce,wav,duration_ms,created) VALUES(?,?,?,?,?,?,?)');
                $s->bindValue(1,$scope==='circle'?$id:null,$scope==='circle'?PDO::PARAM_INT:PDO::PARAM_NULL);
                $s->bindValue(2,$scope==='duo'?$id:null,$scope==='duo'?PDO::PARAM_INT:PDO::PARAM_NULL);
                $s->bindValue(3,$uid,PDO::PARAM_INT);$s->bindValue(4,$nonce);$s->bindValue(5,$wav,PDO::PARAM_LOB);$s->bindValue(6,$ms,PDO::PARAM_INT);$s->bindValue(7,now_ms(),PDO::PARAM_INT);
                $s->execute();$mid=(int)$pdo->lastInsertId();$pdo->commit();
            } catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
            ok(['note'=>media_note_view(media_note_row($mid),$uid,$access['manage'])]);break;
        case 'media_voice_get':
        case 'media_voice_delete':
        case 'media_voice_report':
            $mid=(int)($isPost?($b['mid']??0):($_GET['mid']??0));
            $note=media_note_row($mid);
            if (!$note) fail('not_found',404);
            if ($action==='media_voice_delete') {
                if (!media_may_delete_note($note,$uid)) fail('forbidden',403);
                run('DELETE FROM voice_notes WHERE id=?',[$mid]);ok();
            }
            if ($note['circle_id']!==null) social_user();
            $access=media_note_access($note,$uid);
            if (!$access['can_read'] || !media_adult((int)$note['uid'])) fail('chat_closed',403);
            if ($action==='media_voice_report') {
                if ((int)$note['uid']===$uid) fail('forbidden',403);
                rate('voice_report.' . $uid,10,3600);
                if (!val("SELECT 1 FROM social_reports WHERE uid=? AND kind='voice_note' AND ref=? AND status='open'",[$uid,$mid])) {
                    run("INSERT INTO social_reports(uid,kind,ref,reason,created) VALUES(?,'voice_note',?,'',?)",[$uid,$mid,time()]);
                    notify_social_report();
                }
                ok();
            }
            rate('voice_read.' . $uid,120,3600);
            $wav=val('SELECT wav FROM voice_notes WHERE id=?',[$mid]);
            if(!is_string($wav) || media_wav_duration($wav)===null) fail('not_found',404);
            ok(['data'=>base64_encode($wav)]);break;
        default: fail('not_found',404);
    }
}
