#!/usr/bin/env bash
# Page crawl smoke test for the Docker setup.
#
# Installs a throwaway game (tables prefixed crawl_), loads every page as a
# logged-out visitor, as the admin and as a regular player, sends the common
# forms, and reports any page that shows a PHP error, any 5xx response, and
# any PHP warning/notice in the web container's log. Exits 1 if anything
# failed.
#
# Usage, from the repo root:
#   tests/crawl.sh          # crawl, then remove the throwaway game
#   tests/crawl.sh --keep   # leave it installed to look around (admin / bob, password pw12345)
#
# Needs a working copy without config.php, since the installer writes one there.
# Other tables in the database are not touched. Containers are left running.
set -u
cd "$(dirname "$0")/.."
export MSYS_NO_PATHCONV=1   # Git Bash on Windows: don't rewrite arguments

KEEP=0; [ "${1:-}" = "--keep" ] && KEEP=1
PORT=$(grep -sE '^HTTP_PORT=' .env | cut -d= -f2); B=${BASE_URL:-http://localhost:${PORT:-8080}}
PREFIX=crawl_; PW=pw12345

if [ -f config.php ]; then
    echo "config.php exists: a game is installed in this working copy. Move it away (or run 'docker compose down -v' and delete config.php and install/lock) and try again." >&2
    exit 2
fi

TMP=$(mktemp -d); command -v cygpath >/dev/null && TMP=$(cygpath -m "$TMP")
SQL(){ docker compose exec -T db sh -c 'exec mariadb -N -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"'; }
q(){ echo "$1" | SQL; }

cleanup(){
    rm -rf "$TMP"
    [ $KEEP = 1 ] && { echo "Kept the crawl game at $B (admin / bob, password $PW)."; return; }
    tables=$(q "SELECT GROUP_CONCAT(CONCAT('\`',table_name,'\`')) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name LIKE '${PREFIX//_/\\_}%'")
    [ -n "$tables" ] && [ "$tables" != NULL ] && q "DROP TABLE $tables"
    rm -f config.php install/lock
}
trap cleanup EXIT

echo "== Starting the stack"
OUT=$(docker compose up -d --build --wait 2>&1) || { echo "$OUT" >&2; echo "docker compose up failed" >&2; exit 2; }
START=$(date -u +%Y-%m-%dT%H:%M:%SZ)

echo "== Installing a throwaway game"
DBPASS=$(docker compose exec -T db printenv MARIADB_PASSWORD | tr -d '\r')
DBNAME=$(docker compose exec -T db printenv MARIADB_DATABASE | tr -d '\r')
DBUSER=$(docker compose exec -T db printenv MARIADB_USER | tr -d '\r')
curl -s -o /dev/null "$B/install/index.php?step=Config" --data-urlencode "dbpass=$DBPASS" \
    --data "dbhost=db&dbname=$DBNAME&dbuser=$DBUSER&dbprefix=$PREFIX&submit=1"
for s in Populate ZeggyJesterC ForumLang; do curl -s -o /dev/null "$B/install/index.php?step=$s"; done
curl -s -o /dev/null "$B/install/index.php?step=CreateAdmin" --data "username=admin&email=admin@example.com&password=$PW&password2=$PW&submit=1"
[ -f config.php ] && [ -f install/lock ] || { echo "The installer did not finish." >&2; exit 1; }
# Show PHP errors on the pages so the crawl can see them
sed -i "s/'SHOW_ERRORS', 0/'SHOW_ERRORS', 1/" config.php

HASH=$(docker compose exec -T web php -r "echo password_hash('$PW', PASSWORD_DEFAULT);")
SQL <<EOF
INSERT INTO ${PREFIX}players (username,email,password,registered,rank) VALUES ('bob','bob@example.com','$HASH',UNIX_TIMESTAMP(),1);
INSERT INTO ${PREFIX}forum_cat (title,description) VALUES ('General','Talk'),('Empty','No topics yet');
INSERT INTO ${PREFIX}forum_top (id_cat,title,starter,message,date) VALUES ((SELECT MIN(id) FROM ${PREFIX}forum_cat),'Welcome','admin','Hello',UNIX_TIMESTAMP());
INSERT INTO ${PREFIX}mail (\`to\`,\`from\`,subject,message,isread) VALUES ('bob','admin','Hi','Welcome',0);
EOF
BOB=$(q "SELECT id FROM ${PREFIX}players WHERE username='bob'")
CAT=$(q "SELECT MIN(id) FROM ${PREFIX}forum_cat")
TOP=$(q "SELECT MAX(id) FROM ${PREFIX}forum_top")
MAIL=$(q "SELECT MAX(id) FROM ${PREFIX}mail")

FAIL=0; PAGES=0
# p JAR CURL_ARGS... : fetch one page, report PHP errors on it or a 5xx status
p(){
    jar=$1; shift; PAGES=$((PAGES+1))
    code=$(curl -s -b "$jar" -c "$jar" -o "$TMP/page.html" -w "%{http_code}" "$@")
    errs=$(grep -ciE "warning|notice|deprecated|fatal error|exception|ezRPG Error" "$TMP/page.html")
    if [ "$errs" != 0 ] || [ "$code" -ge 500 ]; then
        FAIL=1; echo "  FAIL $code, $errs error line(s): ${*: -1}"
        grep -iE "warning|notice|deprecated|fatal error|exception|ezRPG Error" "$TMP/page.html" | sed 's/<[^>]*>//g' | head -3 | cut -c1-200 | sed 's/^/       /'
    fi
}
# Current CSRF token of a session
tk(){ curl -s -b "$1" -c "$1" "$B/index.php" | grep -oE '(csrf_token" value="|token=)[0-9a-f]{64}' | head -1 | grep -oE '[0-9a-f]{64}'; }
check(){ if eval "$2"; then echo "  ok   $1"; else FAIL=1; echo "  FAIL $1"; fi; }

GUEST="$TMP/guest.txt"; ADMIN="$TMP/admin.txt"; BOBJ="$TMP/bob.txt"
for u in admin bob; do
    j="$TMP/$u.txt"
    curl -s -b "$j" -c "$j" -o /dev/null "$B/index.php?mod=Login" --data "username=$u&password=$PW&login=Login&csrf_token=$(tk "$j")"
done

echo "== Checks"
check "admin is logged in" '[ "$(curl -s -b "$ADMIN" "$B/index.php" | grep -c "mod=Logout")" -gt 0 ]'
check "bob is logged in"   '[ "$(curl -s -b "$BOBJ" "$B/index.php" | grep -c "mod=Logout")" -gt 0 ]'

echo "== Crawling"
for m in Index Register Login; do p "$GUEST" "$B/index.php?mod=$m"; done
p "$GUEST" -H "Accept-Language:" "$B/index.php"
for jar in "$ADMIN" "$BOBJ"; do
    for m in Index City EventLog Forum "Forum&act=cat&id=$CAT" "Forum&act=read&id=$TOP" "Forum&act=createTopic&id=$CAT" \
             GameStatistics Members "Members&page=2" StatPoints TopPlayers "TopPlayers&order=money" \
             MailBox "MailBox&act=read&id=$MAIL" "MailBox&act=compose" "MailBox&act=outbox" \
             AccountSettings "AccountSettings&act=change_language" Bogus; do
        p "$jar" "$B/index.php?mod=$m"
    done
done
for m in Index Members "Members&act=edit&id=$BOB" ModuleList Forum "Forum&act=edit&id=$CAT"; do p "$ADMIN" "$B/admin/index.php?mod=$m"; done
p "$BOBJ" "$B/admin/index.php"
for m in Index Members ModuleList Forum; do p "$GUEST" "$B/admin/index.php?mod=$m"; done
for s in Index Config Populate CreateAdmin; do p "$GUEST" "$B/install/index.php?step=$s"; done

echo "== Sending forms as bob"
T=$(tk "$BOBJ")
STR0=$(q "SELECT strength FROM ${PREFIX}players WHERE id=$BOB")
p "$BOBJ" "$B/index.php?mod=MailBox&act=send" --data "to=admin&subject=Re&message=Thanks&csrf_token=$T"
p "$BOBJ" "$B/index.php?mod=Forum&act=addReply&id=$TOP" --data "addReply=Add&reply=Hello&csrf_token=$T"
p "$BOBJ" "$B/index.php?mod=StatPoints" --data "stat=Strength&csrf_token=$T"
p "$BOBJ" "$B/index.php?mod=AccountSettings" --data "change_language=1&selection=english&csrf_token=$T"
check "mail was sent"         '[ "$(q "SELECT COUNT(*) FROM ${PREFIX}mail WHERE \`from\`='"'"'bob'"'"'")" = 1 ]'
check "forum reply was added" '[ "$(q "SELECT COUNT(*) FROM ${PREFIX}forum_mes WHERE poster='"'"'bob'"'"'")" = 1 ]'
check "stat point was spent"  '[ "$(q "SELECT strength FROM ${PREFIX}players WHERE id=$BOB")" -gt "$STR0" ]'
p "$BOBJ" "$B/index.php?mod=Logout&token=$T"
check "bob is logged out"     '[ "$(curl -s -b "$BOBJ" "$B/index.php" | grep -c "mod=Logout")" = 0 ]'

echo "== PHP log"
LOG=$(docker compose logs --since "$START" web 2>&1 | grep -E "PHP (Fatal|Warning|Notice|Deprecated|Parse)" \
      | sed 's/.*\] PHP /PHP /; s/, referer:.*//' | cut -c1-230 | sort | uniq -c | sort -rn)
if [ -n "$LOG" ]; then FAIL=1; echo "$LOG"; else echo "  no PHP warnings or errors"; fi

echo "== $PAGES pages: $([ $FAIL = 0 ] && echo PASS || echo FAIL)"
exit $FAIL
