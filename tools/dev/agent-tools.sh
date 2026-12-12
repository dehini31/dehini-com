#!/usr/bin/env bash
# Outils des agents (Claude Code et Codex) : RTK (sortie des commandes compressée), codebase-memory-mcp
# (graphe de code local, serveur MCP) et la CLI OpenSpec (spécifications par changement, paquet npm).
# Gratuits, locaux, versions épinglées, archives vérifiées par une somme fixée dans ce script (pas
# téléchargée depuis le même serveur que l'archive).
# Pour un poste de développement Linux/macOS ou un environnement cloud d'agent ; JAMAIS sur le serveur dzSecurity.
#   bash tools/dev/agent-tools.sh [dossier contenant les dépôts à indexer]   (défaut : le dossier courant)
# Idempotent ; une étape qui échoue est signalée sans bloquer la suite, mais le script sort en erreur
# (sortie 1) si une seule étape a échoué, pour que l'échec soit détectable par qui l'appelle.
# Script d'installation de l'environnement cloud : même texte précédé de « AGENT_TOOLS_SOFT=1 » (sortie 0
# malgré un échec, car un script d'installation en erreur empêche la session de démarrer).
set -u
RTK_V=v1.3.0
CBM_V=v0.13.0
OSP_V=2.4.0
# Intégrité npm (dist.integrity) de l'archive @fission-ai/openspec 2.4.0, relevée le 2026-12-12.
OSP_SHA512=sha512-FJTFweSS7fTSRQkK3wPkQk7j+QbBqHi4RX30uGQMJpJVtffaPyM/sIdTXOKwyiNAYFZVV6lOeqqWO8fQVT7eRQ==
BIN="$HOME/.local/bin"
ROOT=${1:-$PWD}
FAILED=0
mkdir -p "$BIN"
export PATH="$BIN:$PATH"
# RT/CT : identifiant de plateforme dans le nom de l'archive. RTK_SHA256/CBM_SHA256 : somme SHA-256 de cette
# archive précise, relevée sur la page de version au moment de l'écriture de ce script (indépendante du
# serveur de téléchargement : un fichier checksums.txt remplacé en même temps que l'archive ne suffit pas à
# passer la vérification).
case "$(uname -s)-$(uname -m)" in
  Linux-x86_64)
    RT=x86_64-unknown-linux-musl; CT=linux-amd64-portable
    RTK_SHA256=e24a74d05cc66fe7e4eaa31421198314bbb68ad434570141808c58ee2bf4035a
    CBM_SHA256=1d5faa15a19db9237fc5ccba5820f9c8c097b9e5001e28e99df7af98614c7681 ;;
  Linux-aarch64)
    RT=aarch64-unknown-linux-musl; CT=linux-arm64-portable
    RTK_SHA256=432098dc93120f5645c6e69c7b2b5bbd50f754fd0139fcac4faa35dcdd71b68e
    CBM_SHA256=499af48ba7988bb32c5a416bb7eadf1d199224fa9f0f05133d83bb6da300e558 ;;
  Darwin-arm64)
    RT=aarch64-apple-darwin; CT=darwin-arm64
    RTK_SHA256=a6c8188d84e0f412418748febb2fe9ae819bf79974d7822384b072a7f9de10fc
    CBM_SHA256=c4ec889c02b6d002173090ac12edd4e4070186b09375650bdf42336be63093ba ;;
  Darwin-x86_64)
    RT=x86_64-apple-darwin; CT=darwin-amd64
    RTK_SHA256=ba587b28643cdb883985b9546a8c919ca115f443c18d423549276f3211ae9fcb
    CBM_SHA256=b09ecd25a5c48c2488372cb499ede085375eb3fd5832b6eb4560051234eab2ca ;;
  *) echo "agent-tools: plateforme non prise en charge ($(uname -sm))"; exit 1 ;;
esac
T=$(mktemp -d)
trap 'rm -rf "$T"' EXIT
# get <url de base> <archive> <binaire> <SHA-256 attendu> : télécharge, vérifie le SHA-256 fixé ci-dessus
# (échoue si absent ou différent), installe dans ~/.local/bin.
get() {
  local url="$1" archive="$2" binary="$3" expected="$4" actual
  curl -fsSL "$url/$archive" -o "$T/$archive" || return 1
  actual=$( (sha256sum "$T/$archive" 2>/dev/null || shasum -a 256 "$T/$archive") | awk '{print $1}')
  [ -n "$actual" ] && [ "$actual" = "$expected" ] || {
    echo "agent-tools: somme SHA-256 invalide pour $archive (attendu $expected, obtenu ${actual:-aucune})"
    return 1
  }
  tar -xzf "$T/$archive" -C "$T" && install -m 0755 "$(find "$T" -type f -name "$binary" | head -1)" "$BIN/$binary"
}
[ "$(rtk --version 2>/dev/null)" = "rtk ${RTK_V#v}" ] \
  || get "https://github.com/rtk-ai/rtk/releases/download/$RTK_V" "rtk-oss-$RT.tar.gz" rtk "$RTK_SHA256" \
  || { echo "agent-tools: échec de l'installation de RTK"; FAILED=1; }
[ "$(codebase-memory-mcp --version 2>/dev/null)" = "codebase-memory-mcp ${CBM_V#v}" ] \
  || get "https://github.com/DeusData/codebase-memory-mcp/releases/download/$CBM_V" \
         "codebase-memory-mcp-$CT.tar.gz" codebase-memory-mcp "$CBM_SHA256" \
  || { echo "agent-tools: échec de l'installation de codebase-memory-mcp"; FAILED=1; }
# Hooks RTK (Bash réécrit en « rtk … ») pour Claude Code puis Codex, indépendamment (l'échec de l'un ne doit
# pas empêcher l'autre) ; ~/.codex doit exister avant cbm.
(cd "$T" && rtk init -g --auto-patch >/dev/null) \
  || { echo "agent-tools: échec de rtk init (Claude Code)"; FAILED=1; }
(cd "$T" && rtk init -g --codex >/dev/null) \
  || { echo "agent-tools: échec de rtk init (Codex)"; FAILED=1; }
# Serveur MCP, skill et hooks du graphe pour Claude Code et Codex ; pas d'interface web (port 9749).
codebase-memory-mcp config set ui_enabled false >/dev/null 2>&1 \
  || { echo "agent-tools: échec de codebase-memory-mcp config set"; FAILED=1; }
codebase-memory-mcp install -y --clients=claude,codex >/dev/null 2>&1 \
  || { echo "agent-tools: échec de codebase-memory-mcp install"; FAILED=1; }
# CLI OpenSpec : archive npm vérifiée (sha512 fixé ci-dessus) puis installée globalement ; télémétrie
# coupée. Jamais de « openspec init » ici : les dépôts qui utilisent OpenSpec (impact-challenge-android)
# versionnent déjà leur configuration, une réinitialisation l'écraserait.
osp() {
  local tgz actual
  command -v npm >/dev/null || { echo "agent-tools: npm absent"; return 1; }
  tgz=$(cd "$T" && npm pack -q "@fission-ai/openspec@$OSP_V" 2>/dev/null | tail -1) && [ -f "$T/$tgz" ] || return 1
  actual="sha512-$(openssl dgst -sha512 -binary "$T/$tgz" | base64 | tr -d '\n')"
  [ "$actual" = "$OSP_SHA512" ] || { echo "agent-tools: intégrité invalide pour $tgz"; return 1; }
  npm install -g --no-fund --no-audit "$T/$tgz" >/dev/null 2>&1
}
[ "$(openspec --version 2>/dev/null)" = "$OSP_V" ] || osp \
  || { echo "agent-tools: échec de l'installation d'OpenSpec"; FAILED=1; }
OPENSPEC_TELEMETRY=0 openspec config set telemetry.enabled false >/dev/null 2>&1 \
  || { echo "agent-tools: échec de openspec config set"; FAILED=1; }
# Graphe des dépôts présents (exclusions : .gitignore + .cbmignore de chaque dépôt). Un « .git » qui est un
# fichier (worktree, submodule) est aussi reconnu, pas seulement un dossier.
for g in "$ROOT"/.git "$ROOT"/*/.git; do
  [ -e "$g" ] || continue
  r=$(cd "${g%/.git}" && pwd)
  # Échappement JSON minimal (barre oblique inverse puis guillemet) : un chemin de dépôt peut contenir des
  # guillemets sur certains systèmes de fichiers.
  r_json=$(printf '%s' "$r" | sed 's/\\/\\\\/g; s/"/\\"/g')
  codebase-memory-mcp cli --quiet index_repository "{\"repo_path\":\"$r_json\"}" >/dev/null 2>&1 \
    && echo "agent-tools: graphe à jour pour $r" \
    || { echo "agent-tools: échec de l'indexation de $r"; FAILED=1; }
done
echo "agent-tools: $(rtk --version 2>/dev/null) ; $(codebase-memory-mcp --version 2>/dev/null) ; openspec $(openspec --version 2>/dev/null)"
[ "$FAILED" -eq 0 ] || { echo "agent-tools: au moins une étape a échoué (voir ci-dessus)"; [ "${AGENT_TOOLS_SOFT:-0}" = 1 ] || exit 1; }
exit 0
