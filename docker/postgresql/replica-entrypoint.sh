#!/bin/bash
set -e

# Wait for master to be ready
until PGPASSWORD="${POSTGRES_REPLICATION_PASSWORD}" pg_isready -h database -U "${POSTGRES_REPLICATION_USER}" -d "${POSTGRES_DB}"; do
  echo 'Waiting for master database...'
  sleep 2
done

# Initialize replica if data directory is empty
if [ ! -f /var/lib/postgresql/data/PG_VERSION ]; then
  echo 'Initializing replica from master...'
  PGPASSWORD="${POSTGRES_REPLICATION_PASSWORD}" pg_basebackup \
    -h database \
    -D /var/lib/postgresql/data \
    -U "${POSTGRES_REPLICATION_USER}" \
    -v \
    -P \
    -W \
    -R \
    -X stream
  echo 'Replica initialized'
fi

# Start PostgreSQL in recovery mode
exec docker-entrypoint.sh postgres \
  -c hot_standby=on \
  -c hot_standby_feedback=on \
  -c max_standby_streaming_delay=30s

