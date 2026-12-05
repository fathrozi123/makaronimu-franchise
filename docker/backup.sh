#!/bin/sh
# Backup database + foto. Jalankan dari folder proyek:  sh docker/backup.sh
# Jadwal harian (crontab -e):  0 2 * * * cd /opt/makaronimu && sh docker/backup.sh
set -e
cd "$(dirname "$0")/.."
TGL=$(date +%Y%m%d-%H%M)
DIR=./backup
mkdir -p "$DIR"

docker compose exec -T db sh -c 'mariadb-dump -uroot -p"$MARIADB_ROOT_PASSWORD" --single-transaction "$MARIADB_DATABASE"' | gzip > "$DIR/db-$TGL.sql.gz"

docker run --rm -v makaronimu_uploads:/u:ro -v makaronimu_unit_img:/i:ro -v "$(pwd)/$DIR":/b alpine \
  tar czf "/b/file-$TGL.tar.gz" -C / u i

# simpan 14 backup terakhir
ls -1t "$DIR"/db-*.sql.gz   2>/dev/null | tail -n +15 | xargs -r rm --
ls -1t "$DIR"/file-*.tar.gz 2>/dev/null | tail -n +15 | xargs -r rm --
echo "Backup selesai: $DIR (salin juga ke luar VPS)"
