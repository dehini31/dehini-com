<?php
/**
 * Premiers articles du blog (français + arabe, même adresse dans les deux langues), créés une seule
 * fois à l'installation de la base. Ils se modifient ou se suppriment ensuite dans l'admin.
 */
declare(strict_types=1);

function seed_posts(PDO $pdo): void
{
    if ((int) $pdo->query('SELECT COUNT(*) FROM posts')->fetchColumn() > 0) return;
    $now = time();
    $ins = $pdo->prepare('INSERT INTO posts (slug, lang, title, excerpt, body, category, status, published, author, created, updated)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    foreach (seed_post_data() as $p) {
        $pub = $now - $p['age'] * 86400;
        $ins->execute([$p['slug'], $p['lang'], $p['title'], $p['excerpt'], $p['body'], $p['category'], 'published', $pub, 'ELBAHI FERTI', $now, $now]);
    }
}

function seed_post_data(): array
{
    return [
        [
            'slug' => 'spermogramme-preparation', 'lang' => 'fr', 'category' => 'homme', 'age' => 9,
            'title' => 'Spermogramme : comment bien s\'y préparer ?',
            'excerpt' => 'Abstinence, prélèvement, facteurs qui influencent le résultat : les règles simples pour un spermogramme fiable.',
            'body' => <<<MD
Le spermogramme est souvent le **premier examen** du bilan de fertilité masculine. Il évalue la concentration, la mobilité et la morphologie des spermatozoïdes. Quelques règles simples permettent d'obtenir un résultat fiable.

## Respecter l'abstinence

Une abstinence sexuelle de **2 à 7 jours** est recommandée avant le recueil. Une durée plus courte ou plus longue peut modifier les résultats.

## Signaler ce qui peut influencer l'examen

- une **fièvre** ou une infection dans les trois derniers mois ;
- la prise de **médicaments** ou un traitement récent ;
- une intervention chirurgicale récente.

La fabrication des spermatozoïdes dure environ trois mois : un épisode de fièvre peut donc influencer le résultat plusieurs semaines après.

## Le jour du prélèvement

- Prenez rendez-vous : nous vous rappelons les consignes adaptées.
- Le recueil se fait au laboratoire, dans une pièce dédiée, calme et discrète, après un lavage soigneux des mains et des parties génitales.
- Apportez votre **ordonnance** et vos éventuels résultats antérieurs.

## Et si le résultat est anormal ?

Un seul spermogramme ne suffit pas toujours pour conclure : les paramètres varient naturellement d'un recueil à l'autre. Votre médecin peut demander un second examen, souvent quelques semaines plus tard, ou des analyses complémentaires comme le **spermocytogramme**, la **spermoculture** ou le **TMS**.

> Une question sur la préparation ? Appelez-nous ou écrivez-nous sur WhatsApp : nous vous répondons avec plaisir.
MD,
        ],
        [
            'slug' => 'bilan-hormonal-moment-du-cycle', 'lang' => 'fr', 'category' => 'femme', 'age' => 5,
            'title' => 'Bilan hormonal féminin : à quel moment du cycle ?',
            'excerpt' => 'FSH, LH, œstradiol, progestérone, AMH, TSH, prolactine : le bon jour pour chaque dosage.',
            'body' => <<<MD
Le bilan hormonal aide à comprendre le fonctionnement des ovaires et l'équilibre du cycle. Pour être interprétables, certains dosages doivent être faits **à un moment précis du cycle**. Le premier jour des règles compte comme le jour 1 (J1).

## En début de cycle : FSH, LH et œstradiol

Ces trois hormones se dosent **entre le 2e et le 5e jour** du cycle. Ensemble, elles renseignent sur le fonctionnement des ovaires au début du cycle.

## En deuxième partie de cycle : la progestérone

La progestérone se dose en phase lutéale, **vers le 21e jour** d'un cycle de 28 jours (environ 7 jours avant les règles suivantes). Elle permet de vérifier que l'ovulation a bien eu lieu. Si vos cycles sont plus longs ou irréguliers, votre médecin adapte la date.

## À n'importe quel moment : AMH et TSH

- **AMH** (hormone anti-müllérienne) : elle reflète la réserve ovarienne et peut être dosée quel que soit le jour du cycle.
- **TSH** : elle évalue la thyroïde, qui influence aussi la fertilité.

## La prolactine

Elle peut être dosée n'importe quel jour, de préférence **le matin**, au calme, après quelques minutes de repos : le stress et l'effort peuvent l'augmenter.

## Nos conseils

- Notez la date de vos dernières règles et apportez votre ordonnance.
- Signalez tout traitement hormonal en cours (pilule, stimulation…).
- En cas de doute sur la date, appelez-nous avant de venir.

Ces repères sont indicatifs : suivez toujours le calendrier indiqué par votre médecin.
MD,
        ],
        [
            'slug' => 'quand-consulter-en-couple', 'lang' => 'fr', 'category' => 'couple', 'age' => 2,
            'title' => 'Désir d\'enfant : quand consulter en couple ?',
            'excerpt' => 'Les délais habituels, les situations où il vaut mieux consulter plus tôt, et pourquoi le bilan concerne les deux partenaires.',
            'body' => <<<MD
Concevoir un enfant peut prendre du temps, même lorsque tout va bien. Mais quand faut-il demander un bilan ?

## Les repères habituels

On conseille généralement de consulter après **12 mois** de rapports réguliers sans contraception et sans grossesse. Ce délai est ramené à **6 mois** lorsque la femme a **35 ans ou plus**.

## Consulter plus tôt si…

- les cycles sont très irréguliers ou absents ;
- il existe des antécédents connus (chirurgie, infection génitale, endométriose, problème testiculaire…) ;
- l'un des partenaires suit ou a suivi un traitement pouvant affecter la fertilité.

## Un bilan pour les deux

La fertilité est l'affaire du couple : une cause masculine est en jeu dans une part importante des situations. C'est pourquoi le bilan explore **les deux partenaires** dès le départ :

- pour l'homme : **spermogramme**, souvent complété par le spermocytogramme, la spermoculture ou le TMS ;
- pour la femme : **bilan hormonal** et, selon le cas, test post-coïtal ;
- pour le couple : une **consultation spécialisée** pour faire le point ensemble.

## Prendre soin de soi pendant le parcours

Arrêter le tabac, garder un poids équilibré, limiter le stress et bien dormir sont bénéfiques pour la fertilité des deux partenaires. Et surtout, parlez-en : le parcours se vit mieux à deux, bien accompagnés.

> Chez ELBAHI FERTI, nous vous accompagnons à chaque étape, avec rigueur et humanité.
MD,
        ],
        [
            'slug' => 'spermogramme-preparation', 'lang' => 'ar', 'category' => 'homme', 'age' => 9,
            'title' => 'تحليل السائل المنوي: كيف تستعدّ له؟',
            'excerpt' => 'مدة الامتناع، أخذ العينة، والعوامل التي تؤثر على النتيجة: قواعد بسيطة لتحليل موثوق.',
            'body' => <<<MD
تحليل السائل المنوي هو غالبًا **أول فحص** في تقييم خصوبة الرجل. يقيس عدد الحيوانات المنوية وحركتها وشكلها. وتساعد بعض القواعد البسيطة على الحصول على نتيجة موثوقة.

## احترام مدة الامتناع

يُنصح بالامتناع الجنسي من **2 إلى 7 أيام** قبل أخذ العينة، لأن المدة الأقصر أو الأطول قد تؤثر على النتائج.

## أخبروا المختبر بما قد يؤثر على الفحص

- **حمّى** أو التهاب خلال الأشهر الثلاثة الأخيرة؛
- تناول **أدوية** أو علاج حديث؛
- عملية جراحية حديثة.

يستغرق تكوين الحيوانات المنوية حوالي ثلاثة أشهر، لذلك قد تؤثر الحمّى على النتيجة حتى بعد عدة أسابيع.

## يوم أخذ العينة

- احجزوا موعدًا: نذكّركم بالتعليمات المناسبة.
- تؤخذ العينة في المختبر، في غرفة مخصّصة هادئة تحترم خصوصيتكم، بعد غسل اليدين والأعضاء التناسلية جيدًا.
- أحضروا **الوصفة الطبية** ونتائج تحاليلكم السابقة إن وُجدت.

## وإذا كانت النتيجة غير طبيعية؟

لا يكفي تحليل واحد دائمًا للحكم، لأن المؤشرات تتغيّر طبيعيًا من عينة إلى أخرى. قد يطلب طبيبكم تحليلًا ثانيًا بعد بضعة أسابيع، أو فحوصات مكمّلة مثل **تحليل خلايا السائل المنوي** أو **زرع السائل المنوي** أو **اختبار TMS**.

> لديكم سؤال حول التحضير؟ اتصلوا بنا أو راسلونا عبر واتساب، يسعدنا الرد عليكم.
MD,
        ],
        [
            'slug' => 'bilan-hormonal-moment-du-cycle', 'lang' => 'ar', 'category' => 'femme', 'age' => 5,
            'title' => 'التحاليل الهرمونية للمرأة: في أي يوم من الدورة؟',
            'excerpt' => 'FSH وLH والإستراديول والبروجسترون وAMH وTSH والبرولاكتين: اليوم المناسب لكل تحليل.',
            'body' => <<<MD
تساعد التحاليل الهرمونية على فهم وظيفة المبيضين وتوازن الدورة. ولكي تكون النتائج قابلة للتفسير، يجب إجراء بعض التحاليل **في وقت محدد من الدورة**. ويُعتبر أول يوم من الحيض اليوم الأول.

## في بداية الدورة: FSH وLH والإستراديول

تُقاس هذه الهرمونات الثلاثة **بين اليوم 2 واليوم 5** من الدورة، وتعطي معًا فكرة عن نشاط المبيضين في بداية الدورة.

## في النصف الثاني من الدورة: البروجسترون

يُقاس البروجسترون في المرحلة الأصفرية، **حوالي اليوم 21** من دورة مدتها 28 يومًا (أي نحو 7 أيام قبل الحيض التالي)، ويسمح بالتأكد من حدوث الإباضة. إذا كانت دوراتكِ أطول أو غير منتظمة، يحدّد طبيبكِ التاريخ المناسب.

## في أي وقت: AMH وTSH

- **AMH** (الهرمون المضاد لمولر): يعكس المخزون المبيضي ويمكن قياسه في أي يوم من الدورة.
- **TSH**: يقيّم وظيفة الغدة الدرقية التي تؤثر أيضًا على الخصوبة.

## البرولاكتين

يمكن قياسه في أي يوم، ويُفضَّل **صباحًا** في هدوء بعد بضع دقائق من الراحة، لأن التوتر والمجهود قد يرفعان نسبته.

## نصائحنا

- سجّلي تاريخ آخر حيض وأحضري الوصفة الطبية.
- أخبرينا بأي علاج هرموني جارٍ (حبوب منع الحمل، تحفيز…).
- إذا كان لديكِ شك في التاريخ، اتصلي بنا قبل الحضور.

هذه المعلومات إرشادية: اتبعي دائمًا الجدول الذي يحدده طبيبكِ.
MD,
        ],
        [
            'slug' => 'quand-consulter-en-couple', 'lang' => 'ar', 'category' => 'couple', 'age' => 2,
            'title' => 'الرغبة في الإنجاب: متى يستشير الزوجان؟',
            'excerpt' => 'المدة المعتادة، والحالات التي يُستحسن فيها الاستشارة مبكرًا، ولماذا يشمل الفحص الزوجين معًا.',
            'body' => <<<MD
قد يستغرق الحمل بعض الوقت حتى عندما يكون كل شيء على ما يرام. فمتى يجب طلب الفحص؟

## المدة المعتادة

يُنصح عادةً بالاستشارة بعد **12 شهرًا** من العلاقات الزوجية المنتظمة دون وسيلة لمنع الحمل ودون حدوث حمل. وتنخفض هذه المدة إلى **6 أشهر** إذا كان عمر الزوجة **35 سنة أو أكثر**.

## استشيروا مبكرًا إذا…

- كانت الدورة غير منتظمة جدًا أو غائبة؛
- وُجدت سوابق معروفة (جراحة، التهاب تناسلي، بطانة الرحم المهاجرة، مشكلة في الخصيتين…)؛
- كان أحد الزوجين يتلقى أو تلقّى علاجًا قد يؤثر على الخصوبة.

## فحص للزوجين معًا

الخصوبة شأن الزوجين معًا، والعامل الذكوري حاضر في نسبة مهمة من الحالات. لذلك يشمل الفحص **الزوجين** منذ البداية:

- للرجل: **تحليل السائل المنوي**، وغالبًا ما يُكمَّل بتحليل الخلايا أو الزرع أو اختبار TMS؛
- للمرأة: **التحاليل الهرمونية**، وحسب الحالة اختبار ما بعد الجماع؛
- للزوجين: **استشارة متخصصة** لتقييم الوضع معًا.

## الاعتناء بالنفس خلال المسار

التوقف عن التدخين، والحفاظ على وزن متوازن، وتخفيف التوتر، والنوم الجيد، كلها عوامل مفيدة لخصوبة الزوجين. والأهم: تحدّثوا عن الأمر، فالمسار يكون أسهل معًا وبمرافقة جيدة.

> في ELBAHI FERTI نرافقكم في كل مرحلة، بدقة وإنسانية.
MD,
        ],
    ];
}
