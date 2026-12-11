#!/usr/bin/env bash
# Outils des agents (Claude Code et Codex) : RTK (sortie des commandes compressée) et codebase-memory-mcp
# (graphe de code local, serveur MCP). Gratuits, locaux, versions épinglées, binaires vérifiés par SHA-256.
# Pour un poste de développement Linux/macOS ou un environnement cloud d'agent ; JAMAIS sur le serveur dzSecurity.
#   bash tools/dev/agent-tools.sh [dossier contenant les dépôts à indexer]   (défaut : le dossier courant)
# Idempotent ; une étape qui échoue est signalée sans bloquer la suite, mais le script sort en erreur
# (sortie 1) si une seule étape a échoué, pour que l'échec soit détectable par qui l'appelle.
set -u
RTK_V=v1.3.0
CBM_V=v0.13.0
BIN="$HOME/.local/bin"
ROOT=${1:-$PWD}
FAILED=0
mkdir -p "$BIN"
export PATH="$BIN:$PATH"
case "$(uname -s)-$(uname -m)" in
  Linux-x86_64) RT=x86_64-unknown-linux-musl; CT=linux-amd64-portable ;;
  Linux-aarch64) RT=aarch64-unknown-linux-musl; CT=linux-arm64-portable ;;
  Darwin-arm64) RT=aarch64-apple-darwin; CT=darwin-arm64 ;;
  Darwin-x86_64) RT=x86_64-apple-darwin; CT=darwin-amd64 ;;
  *) echo "agent-tools: plateforme non prise en charge ($(uname -sm))"; exit 1 ;;
esac
T=$(mktemp -d)
trap 'rm -rf "$T"' EXIT
# get <url de base> <archive> <binaire> : télécharge, vérifie le SHA-256 publié, installe dans ~/.local/bin.
get() {
  curl -fsSL "$1/checksums.txt" -o "$T/sums" && curl -fsSL "$1/$2" -o "$T/$2" \
    && (cd "$T" && grep " $2\$" sums | head -1 | { sha256sum -c - 2>/dev/null || shasum -a 256 -c -; }) \
    && tar -xzf "$T/$2" -C "$T" && install -m 0755 "$(find "$T" -type f -name "$3" | head -1)" "$BIN/$3"
}
[ "$(rtk --version 2>/dev/null)" = "rtk ${RTK_V#v}" ] \
  || get "https://github.com/rtk-ai/rtk/releases/download/$RTK_V" "rtk-oss-$RT.tar.gz" rtk \
  || { echo "agent-tools: échec de l'installation de RTK"; FAILED=1; }
[ "$(codebase-memory-mcp --version 2>/dev/null)" = "codebase-memory-mcp ${CBM_V#v}" ] \
  || get "https://github.com/DeusData/codebase-memory-mcp/releases/download/$CBM_V" \
         "codebase-memory-mcp-$CT.tar.gz" codebase-memory-mcp \
  || { echo "agent-tools: échec de l'installation de codebase-memory-mcp"; FAILED=1; }
# Hooks RTK (Bash réécrit en « rtk … ») pour Claude Code puis Codex ; ~/.codex doit exister avant cbm.
(cd "$T" && rtk init -g --auto-patch >/dev/null && rtk init -g --codex >/dev/null) \
  || { echo "agent-tools: échec de rtk init"; FAILED=1; }
# Serveur MCP, skill et hooks du graphe pour Claude Code et Codex ; pas d'interface web (port 9749).
codebase-memory-mcp config set ui_enabled false >/dev/null 2>&1 \
  || { echo "agent-tools: échec de codebase-memory-mcp config set"; FAILED=1; }
codebase-memory-mcp install -y --clients=claude,codex >/dev/null 2>&1 \
  || { echo "agent-tools: échec de codebase-memory-mcp install"; FAILED=1; }
# Graphe des dépôts présents (exclusions : .gitignore + .cbmignore de chaque dépôt).
for g in "$ROOT"/.git "$ROOT"/*/.git; do
  [ -d "$g" ] || continue
  r=$(cd "${g%/.git}" && pwd)
  codebase-memory-mcp cli --quiet index_repository "{\"repo_path\":\"$r\"}" >/dev/null 2>&1 \
    && echo "agent-tools: graphe à jour pour $r" \
    || { echo "agent-tools: échec de l'indexation de $r"; FAILED=1; }
done
echo "agent-tools: $(rtk --version 2>/dev/null) ; $(codebase-memory-mcp --version 2>/dev/null)"
[ "$FAILED" -eq 0 ] || { echo "agent-tools: au moins une étape a échoué (voir ci-dessus)"; exit 1; }
exit 0
