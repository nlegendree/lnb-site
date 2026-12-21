#!/usr/bin/env bash
# Fabrique les deux fichiers ZIP à téléverser dans WordPress (docs/mise-en-production.md) :
#   lnb.zip       thème       (Apparence > Thèmes > Ajouter un thème > Téléverser)
#   lnb-core.zip  extension   (Extensions > Ajouter une extension > Téléverser)
# Le contenu vient du dernier commit de la branche en cours (ou de celle donnée en argument),
# jamais des fichiers modifiés et pas encore enregistrés.
#
# Usage : tools/paquets.sh [branche] [dossier de sortie]
set -euo pipefail

racine="$(git rev-parse --show-toplevel)"
reference="${1:-HEAD}"
sortie="${2:-$racine/paquets}"
mkdir -p "$sortie"

version="$(git -C "$racine" show "$reference:plugins/lnb-core/lnb-core.php" | sed -n 's/^ \* Version: *//p' | head -n 1)"

git -C "$racine" archive --format=zip --prefix=lnb/ -o "$sortie/lnb.zip" "$reference:themes/lnb"
git -C "$racine" archive --format=zip --prefix=lnb-core/ -o "$sortie/lnb-core.zip" "$reference:plugins/lnb-core"

echo "Thème     : $sortie/lnb.zip"
echo "Extension : $sortie/lnb-core.zip (version $version)"
echo "Commit    : $(git -C "$racine" rev-parse --short "$reference")"
