#!/bin/bash
# Keep a site up to date by itself. Add this to Cron Jobs in cPanel, every five minutes:
#   /bin/bash $HOME/repositories/harrowcross/tools/update.sh
# It asks GitHub for the branch this copy is on. When there is something new it is put on the site with tools/deploy.sh.
# It says nothing when there is nothing to do, so the host only writes to you when the site changed or something went wrong.
main() {
    set -euo pipefail
    export PATH="$PATH:/usr/local/bin:/usr/bin:/bin:/usr/local/cpanel/3rdparty/lib/path-bin"
    cd "$(dirname "$0")/.."
    local git_dir
    git_dir="$(git rev-parse --absolute-git-dir)"
    exec 9> "$git_dir/update.lock"
    flock -n 9 || exit 0                                 # the last one is still at it
    git fetch -q origin
    git merge -q --ff-only '@{upstream}'                 # only ever forwards: a copy somebody has changed is left alone, and it says so
    local now tries
    now="$(git rev-parse HEAD)"
    if [ "$now" != "$(cat "$git_dir/deployed" 2>/dev/null || true)" ]; then
        # one that fails is put back by itself. It is tried three times, in case the host was busy, and then left until there is something newer
        tries="$(grep -c "^$now$" "$git_dir/failed" 2>/dev/null || true)"
        if [ "${tries:-0}" -lt 3 ]; then
            if ! bash tools/deploy.sh "$@"; then
                echo "$now" >> "$git_dir/failed"
                exit 1
            fi
            : > "$git_dir/failed"
        fi
    fi
    exit 0
}
main "$@"
