#!/bin/bash
# Save a copy of the game's database. Add this to Cron Jobs in cPanel, once a night:
#   /bin/bash $HOME/repositories/harrowcross/tools/backup.sh
# Copies go to ~/backups, where no browser can reach them, and the last 14 are kept. The staff panel's Health page watches
# that folder. It says nothing when all is well.
#   bash tools/backup.sh [folder of the game] [folder for the copies]
# To put one back, into an EMPTY database:  gunzip < the-copy.sql.gz | mysql -u USER -p DATABASE
set -euo pipefail
umask 077
export PATH="$PATH:/usr/local/bin:/usr/bin:/bin"
home="${HOME:-$(echo ~)}"
game="${1:-$home/public_html}"
to="${2:-$home/backups}"
keep="${BACKUP_KEEP:-14}"
name="${BACKUP_NAME:-game}"                              # tools/deploy.sh keeps copies of its own, from before an update
[ -s "$game/config.php" ] || { echo "There is no config.php in $game" >&2; exit 1; }
mkdir -p "$to"
login="$(mktemp)"
part="$to/.part.$$"
trap 'rm -f -- "$login" "$part"' EXIT
# the password goes in a file only this account can read, because anybody on the server can see what a command was given
base="$("${MCC_PHP:-php}" -r '
    error_reporting(0);
    require $argv[1];
    $q = fn ($v) => "\"" . addcslashes((string)$v, "\\\"") . "\"";
    file_put_contents($argv[2], "[client]\nhost={$q($_CONFIG["hostname"])}\nuser={$q($_CONFIG["username"])}\npassword={$q($_CONFIG["password"])}\n");
    echo $_CONFIG["database"];
' "$game/config.php" "$login")"
[ -n "$base" ] || { echo "config.php does not name a database" >&2; exit 1; }
dump="$(command -v mysqldump || command -v mariadb-dump)" || { echo "This server has no mysqldump" >&2; exit 1; }
# MySQL's own tool asks for figures that MariaDB does not keep, and complains each night that it did not get them
quiet=()
case "$("$dump" --no-defaults --help 2>/dev/null || true)" in *column-statistics*) quiet=(--column-statistics=0) ;; esac
"$dump" --defaults-extra-file="$login" ${quiet[@]+"${quiet[@]}"} --single-transaction --quick --no-tablespaces "$base" | gzip > "$part"
# a whole copy ends by saying so. A broken one never takes the place of a good one
gunzip < "$part" | tail -n 1 | grep -q 'Dump completed' || { echo "The copy was cut short, so it was not kept" >&2; exit 1; }
mv -- "$part" "$to/$name-$(date +%Y-%m-%d-%H%M%S).sql.gz"
find "$to" -maxdepth 1 -type f -name "$name-*.sql.gz" | sort -r | tail -n +$((keep + 1)) | while IFS= read -r old; do rm -f -- "$old"; done
