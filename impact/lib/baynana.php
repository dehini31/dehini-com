<?php
declare(strict_types=1);

// Reserved virtual packs: size is validated here, never taken from the client.
const BAY_PACKS = [
    'impact_compare' => [810005 => 5, 810010 => 10, 810020 => 20],
    'impact_guess' => [820005 => 5, 820010 => 10, 820020 => 20],
    'impact_letters' => [830001 => 1, 830003 => 3, 830005 => 5],
];
const BAY_TITLES = [
    'impact_compare' => ['fr'=>'Deux vécus','ar'=>'بين تجربتين','en'=>'Two perspectives'],
    'impact_guess' => ['fr'=>'Devine mon ressenti','ar'=>'خمّن أثري','en'=>'Guess my impact'],
    'impact_letters' => ['fr'=>'Ton empreinte en moi','ar'=>'أثرك فيّ','en'=>'Your impact on me'],
];

function bay_packs(string $mode, string $lang): array
{
    $out = [];
    foreach (BAY_PACKS as $key => $sizes) {
        if ($key === 'impact_letters') continue; // Sessions existantes uniquement.
        if ($mode !== '' && $key !== $mode) continue;
        foreach ($sizes as $id => $n) {
            $out[] = ['id'=>$id,'slug'=>"$key-$n",'mode'=>$key,'size'=>$n,'name'=>BAY_TITLES[$key][$lang] ?? BAY_TITLES[$key]['fr']];
        }
    }
    return $out;
}

function bay_kind(string $mode, string $role, int $ord): string
{
    if ($mode === 'how_well_do_you_know_me') return $role === 'B' ? 'guess' : 'answer';
    if ($mode !== 'impact_guess') return 'answer';
    return $role === ($ord % 2 ? 'B' : 'A') ? 'guess' : 'answer';
}

// Use published experience text only. No player history, contacts or stories.
function bay_draw(string $mode, int $count): array
{
    $pool = $mode === 'impact_letters' ? [
        ['fr'=>'Qu’est-ce qui a changé dans votre vie grâce à cette personne ?', 'ar'=>'واش تبدّل في حياتك بسببه؟', 'en'=>'What changed in your life because of them?'],
        ['fr'=>'Quel effet ont eu ses mots sur vous ?', 'ar'=>'كلمة قالها لك وبقات في بالك، واش بدّلت فيك؟', 'en'=>'How did their words affect you?'],
        ['fr'=>'Quelle expérience cette personne vous a-t-elle encouragé à vivre ?', 'ar'=>'واش هي التجربة اللي شجّعك تعيشها؟', 'en'=>'What did they encourage you to try?'],
        ['fr'=>'Quel rôle a joué cette personne dans une décision ?', 'ar'=>'كيفاش أثّر في قرار خذيته؟', 'en'=>'How did they influence a decision?'],
        ['fr'=>'Que retenez-vous d’un moment partagé ?', 'ar'=>'واش تعلّمت من موقف عشتوه مع بعض؟', 'en'=>'What did you learn from a moment together?'],
    ] : questions();
    if (count($pool) < $count) fail('not_found', 404);
    shuffle($pool);
    return array_slice($pool, 0, $count);
}

// Called inside the session transaction. Immutable snapshots preserve prior wording.
function bay_snapshot(PDO $pdo, string $mode, array $pool): array
{
    $type = $mode === 'impact_letters' ? 'open' : 'single_choice';
    $choices = [
        'positive'=>['Impact positif','أثر إيجابي','Positive impact'],
        'negative'=>['Impact négatif','أثر سلبي','Negative impact'],
        'neutral'=>['Aucun impact','بلا أثر','No impact'],
    ];
    if ($mode === 'impact_compare') $choices['unlived'] = ['Pas vécu','لم أعشها','Not experienced'];
    $insert = $pdo->prepare("INSERT INTO lib_templates (stable_id,mode,type,origin,created,updated) VALUES (?,?,?,'bay',?,?) ON CONFLICT(stable_id) DO NOTHING");
    $find = $pdo->prepare("SELECT t.id, v.id AS vid FROM lib_templates t LEFT JOIN lib_versions v ON v.template_id=t.id AND v.version=1 WHERE t.stable_id=? AND t.origin='bay'");
    $version = $pdo->prepare("INSERT INTO lib_versions (template_id,version,text_fr,text_ar,text_en,origin,created) VALUES (?,1,?,?,?,'bay',?)");
    $opt = $pdo->prepare('INSERT INTO lib_options (version_id,option_key,ord,text_fr,text_ar,text_en) VALUES (?,?,?,?,?,?)');
    $out = [];
    foreach ($pool as $q) {
        $texts = [qtext($q,'fr'), qtext($q,'ar'), qtext($q,'en')];
        $key = 'bay1_'.substr(hash('sha256',json_encode([$mode,$q['id'] ?? null,$texts],JSON_THROW_ON_ERROR)),0,32);
        $insert->execute([$key,$mode,$type,time(),time()]);
        $find->execute([$key]);
        $row = $find->fetch();
        $find->closeCursor();
        if (!$row) throw new RuntimeException('Missing snapshot');
        $tid = (int)$row['id'];
        $vid = (int)$row['vid'];
        if (!$vid) {
            $version->execute([$tid,...$texts,time()]);
            $vid = (int)$pdo->lastInsertId();
            $i = 0;
            if ($type !== 'open') foreach ($choices as $id=>$labels) $opt->execute([$vid,$id,++$i,...$labels]);
        }
        $out[] = [$tid,$vid];
    }
    return $out;
}
