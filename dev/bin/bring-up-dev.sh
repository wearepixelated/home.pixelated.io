#!/bin/bash
# @Author: Scott Alexander
# @Date:   2026-11-27 23:59:00
#
# Bring the dev database up: run dev/SQL/setup_db.sql, create the app's own DB user with a random password,
# and write that user and password into .env. Run it yourself, it asks for your DB admin login ( not stored ):
#
#   dev/bin/bring-up-dev.sh [admin-user]          ( default admin user: root )
#
# Safe to re-run: the schema is idempotent, and the app user's password is simply rotated and .env rewritten.
# Test knobs: MARIADB_OPTS="--no-defaults -S /tmp/x.sock" NO_PROMPT=1 ENV_FILE=/path/.env

set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
ADMIN="${1:-root}"
# Run it as an account that can GRANT ( root ). As anyone else the schema runs, then CREATE/ALTER USER rotates the app password and GRANT fails before .env is rewritten: the app is locked out until the DB password is set back to the one in .env.
ENV_FILE="${ENV_FILE:-$ROOT/.env}"
APP_DB="home_pixelated_io"
APP_USER="home_pixelated_io"
PROMPT=(-p)
[[ "${NO_PROMPT:-0}" == "1" ]] && PROMPT=()

[[ -f "$ENV_FILE" ]] || { echo "No $ENV_FILE: copy .env.example to .env first."; exit 1; }

# The app password: letters and digits only, so it is safe in SQL and in .env without quoting
APP_PASSWORD="$(openssl rand -base64 33 | tr -dc 'A-Za-z0-9' | cut -c1-28)"

echo "Running the schema and creating $APP_USER as $ADMIN ( you may be asked for the $ADMIN password ) ..."

# One session: the schema file, then the user. The password goes in on stdin, never on a command line.
{
    cat "$ROOT/dev/SQL/setup_db.sql"
    cat "$ROOT/dev/SQL/refresh_flags.sql"
    cat <<SQL
CREATE USER IF NOT EXISTS '$APP_USER'@'localhost' IDENTIFIED BY '$APP_PASSWORD';
ALTER USER '$APP_USER'@'localhost' IDENTIFIED BY '$APP_PASSWORD';
GRANT SELECT, INSERT, UPDATE, DELETE ON $APP_DB.* TO '$APP_USER'@'localhost';
FLUSH PRIVILEGES;
SQL
} | mariadb ${MARIADB_OPTS:-} -u "$ADMIN" "${PROMPT[@]}"

# Only now, the database side worked: put the credentials in .env
sed -i -E "s/^DB_USER=.*/DB_USER=$APP_USER/; s/^DB_PASSWORD=.*/DB_PASSWORD=$APP_PASSWORD/" "$ENV_FILE"

echo "Done. $ENV_FILE has the app's DB user and password ( not shown )."
echo "Next: set Scott's password:  php dev/set_password.php scott@pixelated.io   then run the UPDATE it prints."
