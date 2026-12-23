#!/bin/bash
# Put this copy of the game on the site. cPanel runs it when you press "Deploy HEAD Commit" (see .cpanel.yml).
# It never touches config.php, nor any file of yours that is not part of the game.
#   bash tools/deploy.sh [folder]        the folder is public_html unless you say another
set -euo pipefail
cd "$(dirname "$0")/.."
to="${1:-${HOME:-$(echo ~)}/public_html}"
[ -d "$to" ] || { echo "There is no folder $to" >&2; exit 1; }
now="$(git rev-parse HEAD)"
mark="$(git rev-parse --absolute-git-dir)/deployed"      # the commit that is on the site
skip=(--exclude=./.github --exclude=./.gitignore --exclude=./.cpanel.yml --exclude=./tests --exclude=./tools --exclude=./docs --exclude=./docker-compose.yml --exclude=./hook.py)
if [ -s "$to/config.php" ]; then                         # already installed: the installer stays away
    skip+=(--exclude=./installer.php --exclude=./installer_head.php --exclude=./installer_foot.php --exclude=./dbdata.sql)
fi
# 755 and 644, because many hosts refuse to run a file that others may write to; the folder itself keeps the rights it has
git -c tar.umask=022 archive --prefix=./ "$now" | tar -x -C "$to" --no-same-owner --no-overwrite-dir "${skip[@]}"
if [ -s "$mark" ] && old="$(cat "$mark")" && git cat-file -e "$old^{commit}" 2>/dev/null; then
    git diff --name-only --no-renames --diff-filter=D -z "$old" "$now" | while IFS= read -r -d '' f; do
        [ "$f" = config.php ] || rm -f -- "$to/$f"       # what the game no longer has
    done
fi
echo "$now" > "$mark"
echo "The site has $(git log -1 --format='%h, %s')"
