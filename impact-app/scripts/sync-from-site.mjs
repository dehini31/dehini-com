// Reprend dans l'application les textes (fr/ar/en) et les questions du site (../impact).
// À relancer quand le site change :  npm run sync
// Les questions restent à jour toutes seules (l'application les télécharge) : la copie
// embarquée ne sert qu'au tout premier lancement sans connexion.
import { readFileSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const site = join(root, '..', 'impact');

// Le dictionnaire T de la page : { "clé": ["fr", "ar", "en"], … }
const html = readFileSync(join(site, 'index.html'), 'utf8');
const start = html.indexOf('{', html.indexOf('const T = {'));
let depth = 0, end = -1;
for (let i = start; i < html.length; i++) {
  const c = html[i];
  if (c === '"') { i++; while (html[i] !== '"') { if (html[i] === '\\') i++; i++; } continue; }
  if (c === '{') depth++;
  else if (c === '}' && --depth === 0) { end = i; break; }
}
const T = JSON.parse(html.slice(start, end + 1).replace(/,(\s*})$/, '$1'));

const KEEP = /^(brand|a|err|ans|cat|read|qz|qod|rs|stat|story|w|wt|au|me|st|ot|qd|hero|wall|nav|how|uni|join|ft|share)\b/;
const out = {};
for (const [k, v] of Object.entries(T)) if (KEEP.test(k)) out[k] = v;
writeFileSync(join(root, 'src/data/site-strings.json'), JSON.stringify(out, null, 1) + '\n');

const q = JSON.parse(readFileSync(join(site, 'questions.json'), 'utf8'))
  .map(({ id, cat, fr, ar, en }) => ({ id, cat, fr, ar, en }));
writeFileSync(join(root, 'src/data/questions.json'), JSON.stringify(q) + '\n');
console.log(`${Object.keys(out).length} textes, ${q.length} questions`);
