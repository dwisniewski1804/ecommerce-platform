# PostgreSQL Read/Write Separation Setup

## Overview

The application now uses PostgreSQL with master-slave replication for read/write separation.

## Architecture

- **Master Database (Write)**: `database` service on port 5432
- **Replica Database (Read)**: `database_replica` service on port 5433
- **Doctrine Configuration**: Automatically routes writes to master, reads to replica

## How It Works

### Doctrine Read/Write Routing

Doctrine automatically handles read/write separation:

1. **Write Operations** (INSERT, UPDATE, DELETE):
   - Always go to the master database
   - Transactions always use master

2. **Read Operations** (SELECT):
   - Automatically routed to read replicas
   - Round-robin load balancing across replicas
   - Falls back to master if replica unavailable

### Configuration

**docker-compose.yml:**
- `database`: Master PostgreSQL instance
- `database_replica`: Read-only replica

**config/packages/doctrine.yaml:**
```yaml
doctrine:
    dbal:
        url: '%env(resolve:DATABASE_URL)%'  # Master
        replicas:
            read1:
                url: '%env(resolve:DATABASE_READ_URL)%'  # Replica
```

**Environment Variables:**
- `DATABASE_URL`: Master connection (write)
- `DATABASE_READ_URL`: Replica connection (read)

## Replication Setup

The replica is initialized using PostgreSQL streaming replication:

1. Master creates replication user
2. Replica performs `pg_basebackup` from master
3. Replica starts in recovery mode
4. Continuous WAL streaming keeps replica in sync

## Testing Read/Write Separation

### Test Write (Master)
```bash
docker compose exec database psql -U app -d app -c "INSERT INTO products (id, title, price_cents, created_at) VALUES ('test-1', 'Test Product', 1000, NOW());"
```

### Test Read (Replica)
```bash
docker compose exec database_replica psql -U app -d app -c "SELECT * FROM products WHERE id = 'test-1';"
```

### Verify Replication Status
```bash
# Check if replica is in recovery mode (should return 't')
docker compose exec database_replica psql -U app -d app -c "SELECT pg_is_in_recovery();"

# Check replication lag on master
docker compose exec database psql -U app -d app -c "SELECT * FROM pg_stat_replication;"
```

## Benefits

1. **Performance**: Read queries distributed across replicas
2. **Scalability**: Add more read replicas as needed
3. **High Availability**: Reads continue if master fails
4. **Load Distribution**: Reduces load on master database

## Monitoring

### Check Replication Status
```bash
# On master
docker compose exec database psql -U app -d app -c "SELECT * FROM pg_stat_replication;"

# On replica
docker compose exec database_replica psql -U app -d app -c "SELECT pg_is_in_recovery();"
```

### Check Replication Lag
```bash
docker compose exec database psql -U app -d app -c "
SELECT 
    client_addr,
    state,
    sync_state,
    pg_wal_lsn_diff(pg_current_wal_lsn(), sent_lsn) AS sent_lag,
    pg_wal_lsn_diff(sent_lsn, write_lsn) AS write_lag,
    pg_wal_lsn_diff(write_lsn, flush_lsn) AS flush_lag,
    pg_wal_lsn_diff(flush_lsn, replay_lsn) AS replay_lag
FROM pg_stat_replication;
"
```

## Troubleshooting

### Replica Not Syncing

1. Check replica logs:
```bash
docker compose logs database_replica
```

2. Verify replication user exists:
```bash
docker compose exec database psql -U app -d app -c "\du"
```

3. Restart replica:
```bash
docker compose restart database_replica
```

### Replica Connection Issues

1. Check network connectivity:
```bash
docker compose exec database_replica ping database
```

2. Verify pg_hba.conf allows replication:
```bash
docker compose exec database cat /var/lib/postgresql/data/pg_hba.conf | grep replication
```

## Production Considerations

1. **Security**: Change default passwords
2. **Backup**: Regular backups of master
3. **Monitoring**: Set up alerts for replication lag
4. **Failover**: Plan for automatic failover if master fails
5. **Multiple Replicas**: Add more replicas for better read scaling

