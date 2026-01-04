# Read/Write Database Separation

## Current Status

**No read/write separation is currently configured.** All database operations (reads and writes) go to the same SQLite database.

## Why Read/Write Separation?

Read/write separation (also called master-slave replication) provides:

1. **Performance**: Distribute read queries across multiple database servers
2. **Scalability**: Handle more read traffic by adding read replicas
3. **High Availability**: If master fails, reads can continue from replicas
4. **Load Distribution**: Reduce load on the primary database

## Implementation Options

### Option 1: PostgreSQL with Replication (Recommended for Production)

PostgreSQL supports streaming replication natively. Configuration:

```yaml
# config/packages/doctrine.yaml
doctrine:
    dbal:
        # Master/Write connection
        url: '%env(resolve:DATABASE_URL)%'
        driver: 'pdo_pgsql'
        charset: utf8mb4
        
        # Read replicas
        replicas:
            read1:
                url: '%env(resolve:DATABASE_READ_URL)%'
                driver: 'pdo_pgsql'
                charset: utf8mb4
            read2:
                url: '%env(resolve:DATABASE_READ_URL_2)%'
                driver: 'pdo_pgsql'
                charset: utf8mb4
```

**Environment Variables:**
```bash
DATABASE_URL=postgresql://user:password@master-db:5432/app
DATABASE_READ_URL=postgresql://user:password@read-replica-1:5432/app
DATABASE_READ_URL_2=postgresql://user:password@read-replica-2:5432/app
```

### Option 2: MySQL with Replication

Similar configuration for MySQL:

```yaml
doctrine:
    dbal:
        url: '%env(resolve:DATABASE_URL)%'
        driver: 'pdo_mysql'
        charset: utf8mb4
        
        replicas:
            read1:
                url: '%env(resolve:DATABASE_READ_URL)%'
                driver: 'pdo_mysql'
                charset: utf8mb4
```

### Option 3: SQLite Limitation

**SQLite does NOT support native replication.** For read/write separation with SQLite, you would need:
- Multiple SQLite files (not true replication)
- Custom application-level routing logic
- Manual synchronization (not recommended)

## How Doctrine Handles Read/Write Separation

When configured, Doctrine automatically:
- **Writes** (INSERT, UPDATE, DELETE) → Go to master connection
- **Reads** (SELECT) → Automatically routed to read replicas (round-robin)
- **Transactions** → Always use master connection

## Current Architecture

With the current setup:
- ✅ **Redis caching** for cart reads (already implemented)
- ❌ **No database read replicas** (single SQLite database)
- ✅ **CQRS pattern** (separate read/write models in application layer)

## Recommendation

For development/testing: Current setup (SQLite + Redis cache) is sufficient.

For production: 
1. Switch to PostgreSQL
2. Configure read replicas
3. Keep Redis cache for frequently accessed data
4. Use Doctrine's built-in read/write separation

## Next Steps

To implement read/write separation:

1. **Switch to PostgreSQL** (already in docker-compose.yml)
2. **Configure replication** in PostgreSQL
3. **Update doctrine.yaml** with replica configuration
4. **Test** read/write routing

Would you like me to implement PostgreSQL read/write separation?

