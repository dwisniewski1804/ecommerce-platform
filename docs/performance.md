# Performance Metrics

## Performance Metrics (with 10,015 products in database)

| Endpoint | Response Time | Threshold | Status |
|----------|---------------|-----------|--------|
| List products (page 1) | ~35ms | 200ms | ✅ 5.7x faster |
| List products (page 5) | ~53ms | 200ms | ✅ 3.8x faster |
| Filter by title | ~40ms | 300ms | ✅ 7.5x faster |
| Filter by price range | ~47ms | 300ms | ✅ 6.4x faster |
| Combined filters | ~38ms | 300ms | ✅ 7.9x faster |
| Large dataset (100 items) | ~41ms | 200ms | ✅ 4.9x faster |
| Get single product | ~24ms | 50ms | ✅ 2.1x faster |

## Performance across dataset sizes

| Dataset Size | Avg Response Time | Status |
|--------------|-------------------|--------|
| 0 records | ~30ms | ✅ Excellent |
| 10 records | ~33ms | ✅ Excellent |
| 1,000 records | ~31ms | ✅ Excellent |
| 10,000 records | ~38ms | ✅ Excellent |

## Performance Thresholds

The application defines the following performance thresholds:

- **List products**: 200ms
- **List with filters**: 300ms
- **Get single product**: 50ms

All endpoints consistently perform well below these thresholds, even with large datasets.

## Architecture Benefits

The following architecture decisions contribute to excellent performance:

- **PostgreSQL**: Efficient handling of large datasets with proper indexing
- **Read/Write Separation**: Read replicas distribute query load
- **Redis Caching**: Cart reads are cached, reducing database load
- **Optimized Queries**: Efficient Doctrine queries with proper pagination

## Running Performance Tests

To run performance tests:

```bash
# PHPUnit performance tests
make test-performance

# Or manually
docker compose exec php vendor/bin/phpunit tests/Performance

# Shell script performance tests (with different dataset sizes)
docker compose exec php bash run_performance_tests.sh
```

