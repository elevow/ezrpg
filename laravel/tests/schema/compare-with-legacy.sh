#!/usr/bin/env bash
# Checks the Laravel migrations against the legacy installer, on MariaDB.
#
#  1. Creates the tables with the legacy installer's own CREATE TABLE
#     statements (prefix cmp_legacy_) and with the migrations (prefix
#     cmp_fresh_), and compares their columns and indexes.
#  2. Adoption: runs the migrations over the legacy tables, and over a copy as
#     an older installer made it (narrow password/poster/starter columns, prefix
#     cmp_old_) with a row in each table. No table may be recreated, existing
#     rows must survive, and the narrow columns must be widened.
#
# Usage, from the repo root, with the db and app services running
# (`docker compose up -d --wait app`):
#   bash laravel/tests/schema/compare-with-legacy.sh
# Only tables prefixed cmp_ are created, and they are dropped at the end.
set -u
cd "$(dirname "$0")/../../.."
export MSYS_NO_PATHCONV=1   # Git Bash on Windows: don't rewrite arguments

SQL(){ docker compose exec -T db sh -c 'exec mariadb -N -B -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"'; }
q(){ echo "$1" | SQL; }
migrate(){ docker compose exec -T -e DB_PREFIX="$1" app php artisan migrate --force --no-interaction; }
FAIL=0
fail(){ echo "FAIL: $*"; FAIL=1; }

drop_all(){
    tables=$(q "SELECT GROUP_CONCAT(CONCAT('\`',table_name,'\`')) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name LIKE 'cmp\_%'")
    [ -n "$tables" ] && [ "$tables" != NULL ] && q "DROP TABLE $tables"
}
trap drop_all EXIT
drop_all

# The installer's CREATE TABLE statements, from its PHP heredocs.
legacy_sql(){
    for f in install/modules/Populate/index.php install/modules/ZeggyJesterC/index.php install/modules/ForumLang/index.php; do
        awk '/<<<QUERY/{on=1; next} /^QUERY;/{on=0; print ""; next} on' "$f"
    done | awk 'BEGIN{RS=""} /CREATE TABLE/{print $0 "\n"}' | sed "s/<ezrpg>/$1/g"
}

# One line per column / index key part, with the table prefix removed.
# Integer display widths (int(11) vs int(10)) are only cosmetic, so dropped.
columns(){
    q "SELECT SUBSTRING(table_name, LENGTH('$1')+1), column_name,
              REGEXP_REPLACE(column_type, '^(tinyint|smallint|int)\\\\([0-9]+\\\\)', '\\\\1'),
              is_nullable, IFNULL(column_default, '<none>'), extra
       FROM information_schema.columns
       WHERE table_schema=DATABASE() AND table_name LIKE '${1//_/\\_}%' AND table_name <> '${1}migrations'
       ORDER BY 1, ordinal_position"
}
indexes(){
    q "SELECT SUBSTRING(table_name, LENGTH('$1')+1), index_name, non_unique, seq_in_index, column_name
       FROM information_schema.statistics
       WHERE table_schema=DATABASE() AND table_name LIKE '${1//_/\\_}%' AND table_name <> '${1}migrations'
       ORDER BY 1, 2, 4"
}

echo "== 1. Fresh migrations vs the legacy installer"
legacy_sql cmp_legacy_ | SQL || fail "legacy CREATE TABLE statements failed"
migrate cmp_fresh_ >/dev/null || fail "migrations failed on an empty database"

if diff <(columns cmp_legacy_) <(columns cmp_fresh_); then
    echo "columns: identical ($(columns cmp_fresh_ | wc -l) columns)"
else
    fail "columns differ (< legacy installer, > migrations)"
fi

# Known difference: the legacy settings table has `id` as a UNIQUE key named
# id; the migration makes it the PRIMARY KEY.
norm_idx(){ sed -E 's/^settings\t(id|PRIMARY)\t0\t1\tid$/settings\t<id key>\t0\t1\tid/'; }
if diff <(indexes cmp_legacy_ | norm_idx) <(indexes cmp_fresh_ | norm_idx); then
    echo "indexes: identical apart from settings.id (UNIQUE in legacy, PRIMARY KEY in migrations)"
else
    fail "indexes differ (< legacy installer, > migrations)"
fi

n=$(q "SELECT COUNT(*) FROM cmp_fresh_settings")
[ "$n" = 5 ] && echo "settings rows: 5" || fail "expected 5 settings rows, got $n"

echo "== 2. Adopting existing databases"
# Current installer: nothing to change.
q "INSERT INTO cmp_legacy_players (username, password, email) VALUES ('keep', 'x', 'keep@example.com')"
before=$(columns cmp_legacy_; indexes cmp_legacy_)
migrate cmp_legacy_ >/dev/null || fail "migrations failed over a current legacy install"
[ "$before" = "$(columns cmp_legacy_; indexes cmp_legacy_)" ] && echo "current install: schema unchanged" || fail "migrations changed a current legacy install's schema"
[ "$(q "SELECT username FROM cmp_legacy_players")" = keep ] && echo "current install: data kept" || fail "players row lost"

# Older installer: narrow columns, one row per table.
legacy_sql cmp_old_ | sed -e 's/`password` varchar(255)/`password` varchar(40)/' \
    -e 's/`poster` varchar(30)/`poster` varchar(15)/' -e 's/`starter` varchar(30)/`starter` varchar(15)/' | SQL \
    || fail "old-style CREATE TABLE statements failed"
q "INSERT INTO cmp_old_players (username, password, email) VALUES ('oldtimer', SHA1('pw'), 'old@example.com');
   INSERT INTO cmp_old_player_log (player, time, message) VALUES (1, 1, 'hello');
   INSERT INTO cmp_old_mail (\`to\`, \`from\`, subject, isread, message) VALUES ('a', 'b', 's', 0, 'm');
   INSERT INTO cmp_old_forum_cat (title, description) VALUES ('General', 'd');
   INSERT INTO cmp_old_forum_top (id_cat, starter, title, message, date) VALUES (1, 'oldtimer', 't', 'm', 1);
   INSERT INTO cmp_old_forum_mes (id_top, id_cat, poster, message, date) VALUES (1, 1, 'oldtimer', 'm', 1);
   INSERT INTO cmp_old_settings (name, title, value) VALUES ('game_name', 'My game', '1.0')"
migrate cmp_old_ >/dev/null || fail "migrations failed over an old legacy install"

for t in players player_log mail forum_cat forum_top forum_mes settings; do
    n=$(q "SELECT COUNT(*) FROM cmp_old_$t")
    [ "$n" = 1 ] || fail "cmp_old_$t has $n rows after migrating, expected its 1 existing row"
done
[ "$(q "SELECT title FROM cmp_old_settings")" = "My game" ] || fail "settings row changed"
echo "old install: existing rows kept"

if diff <(columns cmp_legacy_) <(columns cmp_old_); then
    echo "old install: password, poster and starter widened to match the current installer"
else
    fail "old install's columns differ from the current installer after migrating (< current, > old)"
fi

[ $FAIL = 0 ] && echo "PASS" || echo "Schema check failed"
exit $FAIL
