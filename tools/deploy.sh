#!/bin/bash
# Put this copy of the game on the site, also while people are playing. cPanel runs it when you press "Deploy HEAD Commit"
# (see .cpanel.yml), and tools/update.sh when there is something new.
# It never touches config.php, nor any file of yours that is not part of the game.
#   bash tools/deploy.sh [folder]        the folder is public_html unless you say another
#
# On a running site: the new files are laid ready beside it, and the database is copied if it is going to change (the last
# three such copies are kept in ~/backups-before-updates). Without a command-line PHP that can run the game there is no copy, and
# you are told so. A version with two database steps of one number goes no further, nor
# one with a file that PHP cannot read, where there is a command-line PHP of 8.1 or later to ask. Then the gate is shut (engine/Gate.php), the files that differ are
# moved in, each in one piece, the database is brought up to date, and the gate opens: a second or two, unless a big table has
# to change. If any of it fails everything is put back as it was, the game goes on, and you are told.
#
# Whatever is taken away is named from inside its own folder ("./name"), so that an empty variable can never mean another place.
main() {
    set -euo pipefail
    cd "$(dirname "$0")/.."
    here="$PWD"
    home="${HOME:-$(echo ~)}"
    to="${1:-$home/public_html}"
    [ -d "$to" ] || { echo "There is no folder $to" >&2; exit 1; }
    to="$(cd "$to" && pwd)"
    now="$(git rev-parse HEAD)"
    git_dir="$(git rev-parse --absolute-git-dir)"
    mark="$git_dir/deployed"                                 # the commit that is on the site
    exec 7> "$git_dir/deploy.lock"
    flock -w 60 7 || { echo "Another update is still at it" >&2; exit 1; }
    local skip=(--exclude=./.github --exclude=./.gitignore --exclude=./.cpanel.yml --exclude=./tests --exclude=./tools --exclude=./docs --exclude=./docker-compose.yml --exclude=./hook.py)
    live=0
    if [ -s "$to/config.php" ]; then                         # already installed: the installer stays away
        live=1
        skip+=(--exclude=./installer.php --exclude=./installer_head.php --exclude=./installer_foot.php --exclude=./dbdata.sql)
    fi

    # the new files, ready to be moved: on the same disk, where a move is one step and no page can find half a file, and out of the web's reach if possible
    beside="$(dirname "$to")"
    if [ ! -w "$beside" ] || [ "$(stat -c %d "$beside")" != "$(stat -c %d "$to")" ]; then
        beside="$to"
    fi
    shut=0
    changing=0
    moved=0
    number=0
    work="$(mktemp -d "$beside/.lmcodes-new.XXXXXX")"
    prev=                                                    # the folder of an update that was killed among the files, if there was one
    if [ "$live" = 1 ] && [ -s "$git_dir/unfinished" ]; then
        prev="$(cat "$git_dir/unfinished")"
        case "$prev" in "$beside"/.lmcodes-new.??????) [ -d "$prev/old" ] || prev= ;; *) prev= ;; esac
        [ -n "$prev" ] || : > "$git_dir/unfinished"
    fi
    trap leave EXIT
    trap 'exit 1' HUP INT TERM
    mkdir "$work/new" "$work/old"
    # 755 and 644, because many hosts refuse to run a file that others may write to; the folder itself keeps the rights it has
    git -c tar.umask=022 archive --prefix=./ "$now" | tar -x -C "$work/new" --no-same-owner --no-overwrite-dir "${skip[@]}"

    # what differs, and what the game no longer has
    (cd "$work/new" && find . -type f -print0 | sort -z) > "$work/all"
    (cd "$work/new" && xargs -0 sha1sum < "$work/all") > "$work/sums"
    (cd "$to" && xargs -0 sha1sum < "$work/all" 2> /dev/null || true) > "$work/sums-now"
    { grep -vxFf "$work/sums-now" "$work/sums" || true; } | cut -c43- | sed 's|^\./||' > "$work/changed"
    : > "$work/gone"
    local old f
    if [ -s "$mark" ] && old="$(cat "$mark")" && git cat-file -e "$old^{commit}" 2> /dev/null; then
        git diff --name-only --no-renames --diff-filter=D -z "$old" "$now" | while IFS= read -r -d '' f; do
            if [ "$f" != config.php ] && [ -f "$to/$f" ]; then printf '%s\n' "$f"; fi
        done > "$work/gone"
    fi

    # two steps for the database with one number stop every page. Steps 1 to 22 are a list in engine/Schema.php
    local twice bad=
    twice="$(cd "$work/new/engine/schema" 2> /dev/null && ls | sed -n 's/^0*\([0-9][0-9]*\).*\.php$/\1/p' | sort -n | awk '$1 <= 22 || $1 == was { print $1 } { was = $1 }' | uniq | paste -sd ' ' -)" || true
    if [ -n "$twice" ]; then bad="there are two database steps numbered $twice"; fi

    php=0
    if [ "$live" = 1 ]; then
        # what is replaced is kept until the end
        cat "$work/changed" "$work/gone" | while IFS= read -r f; do if [ -f "$to/$f" ]; then printf '%s\0' "$f"; fi; done > "$work/replaced"
        (cd "$to" && xargs -0 -r cp -p --parents -t "$work/old" < "$work/replaced")
        : > "$work/added"
        if [ -n "$prev" ]; then
            # what is there now is half of that one: what it had put by is the game to go back to
            cp -a -- "$prev/old/." "$work/old/"
            while IFS= read -r f; do if [ ! -e "$prev/old/$f" ]; then printf '%s\n' "$f"; fi; done < "$prev/changed" > "$work/added"
            (cd "$work/old" && while IFS= read -r f; do rm -f -- "./$f"; done < "$work/added")
        fi
        local steps=
        find_php
        # a file this server's PHP cannot read is found out now, and not by a player. Only what PHP says of a file counts: a check the host cut short proves nothing
        if [ -n "$MCC_PHP" ] && "$MCC_PHP" -r 'exit(PHP_VERSION_ID >= 80100 ? 0 : 1);' 2> /dev/null; then
            (cd "$work/new" && sed -n '/\.php$/s|^|./|p' "$work/changed" | tr '\n' '\0' | xargs -0 -r -n 1 -P 2 nice -n 10 "$MCC_PHP" -d display_errors=stdout -d log_errors=0 -l > "$work/read" 2>&1) || true
            # the game's files are not UTF-8, and PHP quotes them
            if LC_ALL=C grep -a '\(Parse\|Fatal\) error: .* in \./' "$work/read" > "$work/unread"; then
                head -n 5 "$work/unread" >&2
                bad="PHP cannot read the files above"
            fi
        fi
        if [ -n "$MCC_PHP" ] && steps="$("$MCC_PHP" "$here/tools/upgrade.php" look "$to" "$work/new" 2> /dev/null)" && [[ "$steps" =~ ^[0-9]+$ ]]; then
            php=1
            if [ "$steps" -gt 0 ] && [ -z "$bad" ]; then
                BACKUP_NAME=before BACKUP_KEEP=3 nice -n 10 bash "$here/tools/backup.sh" "$to" "$home/backups-before-updates" \
                    || echo "The database could not be copied first (see above). The update goes on without." >&2
            fi
        elif [ -n "$MCC_PHP" ] && [ -z "$bad" ]; then
            # too old, without mysqli or mbstring, or the database does not answer it
            echo "The command-line PHP here ($MCC_PHP) cannot run the game or reach its database, so the database is not copied first, and the first page opened brings it up to date" >&2
        fi
        if [ ! -s "$work/changed" ] && [ ! -s "$work/gone" ] && [ "$php$steps" = 10 ] && [ -z "$prev" ]; then
            finished
            exit 0
        fi
        if [ -n "$bad" ] && [ -z "$prev" ]; then echo "Nothing was changed: $bad" >&2; exit 1; fi
        plant_gate
        exec 9<> "$to/engine/clock.lock"
        flock -w 90 9 || true                                # no new clock.php begins, and the one that runs has time to finish
        exec 8<> "$to/engine/gate.lock"
        shut=1
        number="$(date +%s)$$"
        (cd "$to/engine" && rm -f -- ./gate-mark.*.php)
        printf '<?php exit;\n' > "$to/engine/gate-mark.$number.php"
        chmod 644 "$to/engine/gate-mark.$number.php"
        touch -d '1 day ago' "$to/engine/gate-mark.$number.php"      # PHP does not remember a file that is only just written
        say closing
        flock -w 12 8 || { echo "A page has been running for a long time, so the update waits for the next time" >&2; exit 1; }
        cat "$work/changed" "$work/gone" > "$work/list"
        say shut "$work/list"
    fi

    if [ "$live" = 1 ]; then printf '%s\n' "$work" > "$git_dir/unfinished"; fi
    changing=1
    # after one that was killed the site has half of its files: it cannot be left at that, so what was put by comes back (leave)
    if [ -n "$bad" ]; then echo "This version cannot be used: $bad" >&2; exit 1; fi
    move_in "$work/new" "$work/changed" "$work/gone"
    if [ "$php" = 1 ]; then
        # it holds the gate as well, should this script be killed in the middle of it
        timeout 1500 "$MCC_PHP" "$here/tools/upgrade.php" run "$to" > "$work/said" 2>&1 || { tail -c 1500 "$work/said" >&2; exit 1; }
    fi
    changing=0
    if [ "$shut" = 1 ]; then open_gate; fi
    finished
}

finished() {
    if [ "$live" = 1 ]; then : > "$git_dir/unfinished"; fi
    echo "$now" > "$mark"
    echo "The site has $(git log -1 --format='%h, %s')"
}

# say [word] [list of files]: the word in engine/gate-state.php, changed in one piece
say() {
    { printf '<?php exit; ?>\n%s %s\n' "$1" "$(date +%s.%N | cut -c1-15) $number"; if [ $# -gt 1 ]; then cat "$2"; fi; } > "$work/state"
    chmod 644 "$work/state"
    mv -f -- "$work/state" "$to/engine/gate-state.php"
}

open_gate() {
    if [ "$moved" = 1 ]; then say fresh "$work/changed"; else say open; fi
    shut=0
    exec 8>&- 9>&-
}

# move_in [from] [list of files] [list of files to take away]
move_in() {
    local f
    moved=1
    cd "$to"
    while IFS= read -r f; do rm -f -- "./$f"; done < "$3"
    sed -n 's|/[^/]*$||p' "$2" | sort -u | while IFS= read -r f; do if [ ! -d "./$f" ]; then (umask 022; mkdir -p -- "./$f"); fi; done
    while IFS= read -r f; do mv -fT -- "$1/$f" "./$f"; done < "$2"
    cd "$here"
}

# An older game's pages do not know the gate. Theirs is taught it first, and PHP given time to see that, before anything else moves
plant_gate() {
    local boot="$to/engine/boot.php" f
    [ -d "$to/engine" ] || mkdir "$to/engine"
    for f in gate.lock clock.lock; do
        if [ ! -f "$to/engine/$f" ]; then
            : > "$to/engine/$f"
            chmod 644 "$to/engine/$f"
        fi
    done
    if [ -f "$boot" ] && [ ! -f "$to/engine/Gate.php" ]; then
        { head -n 2 "$boot"; echo "if (is_file(__DIR__ . '/gate.lock')) { require_once __DIR__ . '/Gate.php'; gate_pass(); }"; tail -n +3 "$boot"; } > "$work/boot"
        if sed -n 2p "$boot" | grep -q '^declare(strict_types=1);' && { [ "$php" = 0 ] || "$MCC_PHP" -l "$work/boot" > /dev/null 2>&1; }; then
            cp -- "$work/new/engine/Gate.php" "$work/gate"
            chmod 644 "$work/gate" "$work/boot"
            mv -f -- "$work/gate" "$to/engine/Gate.php"
            mv -f -- "$work/boot" "$boot"
            # and it is what this update goes back to, should it fail
            (cd "$to" && cp -p --parents -t "$work/old" engine/boot.php engine/Gate.php)
            local often=2
            if [ "$php" = 1 ]; then
                often="$("$MCC_PHP" -r 'echo ini_get("opcache.enable") && !ini_get("opcache.validate_timestamps") ? -1 : min(120, (int)ini_get("opcache.revalidate_freq"));' 2> /dev/null || true)"
                if [ "$often" = -1 ]; then echo "PHP on this server never looks at a file again (opcache.validate_timestamps is off). Restart it once after this update; the ones after it need no help." >&2; fi
                [[ "$often" =~ ^[0-9]+$ ]] || often=2
            fi
            sleep "$((often + 2))"
        fi
    fi
}

# The command line's PHP. Under the same name some hosts have the web's kind, which cannot do this work
find_php() {
    local p
    MCC_PHP=
    for p in php /usr/local/bin/php /usr/bin/php; do
        if [ "$("$p" -r 'echo PHP_SAPI;' 2> /dev/null < /dev/null || true)" = cli ]; then MCC_PHP="$p"; break; fi
    done
    [ -n "$MCC_PHP" ] || echo "There is no command-line PHP here, so the database is not copied first, and the first page opened brings it up to date" >&2
    export MCC_PHP
}

# However it ends: what was half done is put back, the gate is opened, and nothing is left lying about
leave() {
    local code=$? f
    trap - EXIT
    trap '' HUP INT TERM
    set +e
    if [ "$changing" = 1 ] && [ "$live" = 1 ]; then
        (cd "$work/old" && find . -type f | sed 's|^\./||') > "$work/back"
        while IFS= read -r f; do if [ ! -e "$work/old/$f" ]; then printf '%s\n' "$f"; fi; done < "$work/changed" >> "$work/added"
        move_in "$work/old" "$work/back" "$work/added"
        cat "$work/back" >> "$work/changed"
        cd "$here"
        : > "$git_dir/unfinished"
        echo "The update to $(git log -1 --format='%h, %s') failed, and the site has its old files back" >&2
    fi
    if [ "$shut" = 1 ]; then open_gate; fi
    # this one's folder, and any left more than an hour ago by one that was cut off, unless its files are still wanted
    cd "$beside" && rm -rf -- "./.lmcodes-new.${work##*.}" && find . -mindepth 1 -maxdepth 1 -type d -name '.lmcodes-new.??????' -mmin +60 ! -samefile "${prev:-$git_dir}" -print0 \
        | while IFS= read -r -d '' f; do rm -rf -- "./.lmcodes-new.${f##*.}"; done
    exit "$code"
}
main "$@"
