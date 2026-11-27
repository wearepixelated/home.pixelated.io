#!/bin/bash
# @Author: Scott Alexander
# @Date:   2026-11-27 21:00:00
# Deploy home.pixelated.io to its live server: a dry run first, then the real run only if you type 'yes'.
# Copied from the v5.pixelated.io deploy tool ( dev/deploy/pixel ), one confirm step shared by both options.

# Config. REMOTE is an ssh host from ~/.ssh/config and the path to the site root ON that host. Set it before first use.
REMOTE="CHANGE_ME_HOST:/CHANGE/ME/home.pixelated.io/"
REMOTE_PRETTY='home.pixelated.io'
LOCAL_SOURCE="/srv/http/pixelated/home.pixelated.io/"
ENV_FILE="dev/deploy/env/env-live-home"
HOST=$(uname -n)
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

# Dialog options
HEIGHT=15
WIDTH=76
CHOICE_HEIGHT=4
BACKTITLE="LIVE $REMOTE_PRETTY Deploy tools"
TITLE="$REMOTE_PRETTY"
MENU="\nChoose one of the following options:\n"

RED='\033[0;31m'
NC='\033[0m'

function fetch_header(){
    echo -e "\033[48;2;255;204;203m\033[30m                         LIVE DEPLOYMENT - PRODUCTION                         \033[0m\n"
}

# Refuse to run with the placeholder remote, or without what the server needs
function preflight(){
    if [[ $REMOTE == CHANGE_ME* ]]; then
        echo "Set REMOTE at the top of $0 first."
        exit 1
    fi
    if [[ ! -f "$LOCAL_SOURCE/comp/vendor/autoload.php" ]]; then
        echo "comp/vendor is missing: run composer install --no-dev --optimize-autoloader first."
        exit 1
    fi
    if [[ ! -s "$LOCAL_SOURCE/public/assets/css/main.css" || ! -s "$LOCAL_SOURCE/public/assets/scripts/site.min.js" ]]; then
        echo "The built CSS or JS is missing: run yarn build first."
        exit 1
    fi
}

# push <label> <source> <destination> [extra rsync args...]: dry run, confirm, then the real thing
function push(){
    local label="$1" source="$2" destination="$3"
    shift 3
    fetch_header
    echo "Here comes the $label dry run:"
    echo "Syncing: $source to $destination"
    echo ""
    rsync -vzrc --dry-run --progress "$@" "$source" "$destination"
    echo ""
    echo -e "${RED} ** Check this $label dry run is OK **${NC}"
    echo ""
    echo "Type 'yes' to proceed with push to $destination"
    echo "[ ctrl-c to exit ]"
    echo ""
    read -r righttag
    if [[ $righttag != 'yes' ]]; then
        echo "Killing real run, exiting..."
        exit 0
    fi
    rsync -vzrc --progress "$@" "$source" "$destination"
}

function deploy_env(){
    push "ENV" "$LOCAL_SOURCE$ENV_FILE" "$REMOTE.env"
}

function deploy_full(){
    push "site" "$LOCAL_SOURCE" "$REMOTE" --delete --exclude-from "$SCRIPT_DIR/excludelist"
    deploy_env
}

preflight

OPTIONS=(1 "Deploy Full $HOST to $REMOTE_PRETTY Including ENV"
         2 "Deploy env file to $REMOTE_PRETTY")

CHOICE=$(dialog --clear \
                --backtitle "$BACKTITLE" \
                --title "$TITLE" \
                --menu "$MENU" \
                $HEIGHT $WIDTH $CHOICE_HEIGHT \
                "${OPTIONS[@]}" \
                2>&1 >/dev/tty)

clear
case $CHOICE in
    1) deploy_full;;
    2) deploy_env;;
esac
