#!/usr/bin/env bash
# Prépare un faux hébergement cPanel pour le site dehini.com, en passant par le vrai script de déploiement :
#   <dossier>/public_html   ce que deploy.sh copie (avec un .htaccess cPanel existant et l'ancienne index.html)
#   <dossier>/dehini-data   base SQLite du site (créée au premier appel)
#   <dossier>/mail.jsonl, meta.jsonl   emails et événements Meta écrits au lieu d'être envoyés
#   tests/site/setup.sh <dossier> [port]
set -euo pipefail
HERE=$(cd "$(dirname "$0")" && pwd)
REPO=$(cd "$HERE/../.." && pwd)
DIR=${1:?dossier}
PORT=${2:-8095}
rm -rf "$DIR/public_html" "$DIR/dehini-data" "$DIR/mail.jsonl" "$DIR/meta.jsonl" "$DIR/deploy.log"
mkdir -p "$DIR/public_html/uploads"
# État d'un hébergement existant : règles cPanel et ancienne page unique.
printf '# php -- BEGIN cPanel-generated handler, do not edit\n# (gestionnaire PHP de cPanel)\n# php -- END cPanel-generated handler, do not edit\n' > "$DIR/public_html/.htaccess"
echo '<!DOCTYPE html><title>ancienne page</title>' > "$DIR/public_html/index.html"
DEPLOY_DEST="$DIR/public_html" DEPLOY_NO_PULL=1 bash "$REPO/deploy.sh" 2> "$DIR/deploy.log"
cp "$REPO/data.json" "$DIR/public_html/data.json"
cat > "$DIR/public_html/site/config.php" <<PHP
<?php
define('DH_DATA_DIR', '$DIR/dehini-data');
define('DH_SITE_URL', 'http://127.0.0.1:$PORT');
define('DH_MAIL_LOG', '$DIR/mail.jsonl');
define('DH_META_LOG', '$DIR/meta.jsonl');
define('DH_FORCE_HTTPS', false);
PHP
php -r 'echo "<?php\ndefine(\"ADMIN_PASSWORD_HASH\", " . var_export(password_hash("mot-de-passe-test", PASSWORD_DEFAULT), true) . ");\n";' > "$DIR/public_html/admin/config.php"
# PDF de deux pages pour le lecteur de la page Réalisations.
php -r '
$objs = ["<< /Type /Catalog /Pages 2 0 R >>", "<< /Type /Pages /Kids [3 0 R 5 0 R] /Count 2 >>"];
foreach ([1, 2] as $i) {
  $s = "BT /F1 48 Tf 72 400 Td (Page $i) Tj ET";
  $objs[] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents " . (count($objs) + 2) . " 0 R /Resources << /Font << /F1 7 0 R >> >> >>";
  $objs[] = "<< /Length " . strlen($s) . " >>\nstream\n$s\nendstream";
}
$objs[] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>";
$pdf = "%PDF-1.4\n"; $off = [];
foreach ($objs as $i => $o) { $off[] = strlen($pdf); $pdf .= ($i + 1) . " 0 obj\n$o\nendobj\n"; }
$x = strlen($pdf); $pdf .= "xref\n0 " . (count($objs) + 1) . "\n0000000000 65535 f \n";
foreach ($off as $o) $pdf .= sprintf("%010d 00000 n \n", $o);
$pdf .= "trailer\n<< /Size " . (count($objs) + 1) . " /Root 1 0 R >>\nstartxref\n$x\n%%EOF\n";
file_put_contents($argv[1], $pdf);' "$DIR/test.pdf"
echo "$DIR"
