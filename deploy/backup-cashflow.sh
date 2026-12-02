#!/bin/sh
# CashFlow Circle — nightly MySQL backup with 7-day retention
#
# Setup (one-time):
#   1. Upload this file to /home/<CPANEL_USERNAME>/backups/backup-cashflow.sh
#   2. Fill in DB_NAME / DB_USER / DB_PASS below (same values as the app's .env)
#   3. chmod +x not required via cPanel cron (invoked with /bin/sh)
#
# cPanel -> Cron Jobs -> add (daily at 02:00):
#   0 2 * * * /bin/sh /home/<CPANEL_USERNAME>/backups/backup-cashflow.sh >> /home/<CPANEL_USERNAME>/backups/backup.log 2>&1

DB_NAME="oyinoost_cashflow"
DB_USER="oyinoost_cashflow"
DB_PASS="CHANGE_ME"
BACKUP_DIR="$HOME/backups"
KEEP_DAYS=7

mkdir -p "$BACKUP_DIR"

STAMP=$(date +%Y-%m-%d_%H%M)
FILE="$BACKUP_DIR/cashflow-$STAMP.sql.gz"

if mysqldump --no-tablespaces --single-transaction --quick \
     -u"$DB_USER" -p"$DB_PASS" "$DB_NAME" | gzip > "$FILE"; then
    SIZE=$(du -h "$FILE" | cut -f1)
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] OK: $FILE ($SIZE)"
else
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] FAILED: mysqldump error, removing partial file"
    rm -f "$FILE"
fi

find "$BACKUP_DIR" -name "cashflow-*.sql.gz" -mtime +"$KEEP_DAYS" -delete
