#!/bin/bash
set -e

CSV_FILE="/var/www/html/data/games_10k.csv"
API_URL="http://nginx/api/v1"  # Use internal Docker network

load_data() {
    local count=$1
    echo "Loading $count games into database..."
    
    php -r "
    require 'vendor/autoload.php';
    \$pdo = new PDO('sqlite:/var/www/html/var/data.db');
    \$pdo->exec('DELETE FROM products');
    
    if ($count > 0) {
        \$handle = fopen('$CSV_FILE', 'r');
        fgetcsv(\$handle);
        \$stmt = \$pdo->prepare('INSERT OR IGNORE INTO products (id, title, price_cents, created_at, updated_at) VALUES (?, ?, ?, ?, ?)');
        \$loaded = 0;
        while ((\$row = fgetcsv(\$handle)) !== false && \$loaded < $count) {
            \$stmt->execute([
                (string)\Symfony\Component\Uid\Uuid::v4(),
                trim(\$row[0]),
                (int)\$row[1],
                (new DateTimeImmutable())->format('Y-m-d H:i:s'),
                null
            ]);
            \$loaded++;
        }
        fclose(\$handle);
        echo \"Loaded \$loaded games\n\";
    } else {
        echo \"Database cleared (0 records)\n\";
    }
    " 2>&1 | grep -v "level=warning"
}

test_endpoint() {
    local url=$1
    local name=$2
    
    php -r "
    \$url = '$url';
    \$ch = curl_init(\$url);
    curl_setopt(\$ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt(\$ch, CURLOPT_TIMEOUT, 30);
    curl_setopt(\$ch, CURLOPT_CONNECTTIMEOUT, 5);
    
    \$start = microtime(true);
    \$response = curl_exec(\$ch);
    \$end = microtime(true);
    
    \$http_code = curl_getinfo(\$ch, CURLINFO_HTTP_CODE);
    \$time_ms = round((\$end - \$start) * 1000, 2);
    curl_close(\$ch);
    
    if (\$http_code == 200) {
        echo \"  ✓ $name: {\$time_ms}ms (HTTP \$http_code)\n\";
    } else {
        echo \"  ✗ $name: FAILED (HTTP \$http_code)\n\";
    }
    " 2>&1
}

run_performance_tests() {
    local dataset_size=$1
    echo ""
    echo "=== Performance Test: $dataset_size records ==="
    echo ""
    
    # Test 1: List products
    test_endpoint "$API_URL/products?page=1&limit=20" "List products (page 1)"
    
    # Test 2: List with pagination
    test_endpoint "$API_URL/products?page=5&limit=20" "List products (page 5)"
    
    # Test 3: Filter by title
    test_endpoint "$API_URL/products?page=1&limit=20&title=Game" "Filter by title"
    
    # Test 4: Filter by price range
    test_endpoint "$API_URL/products?page=1&limit=20&minPrice=2000&maxPrice=5000" "Filter by price range"
    
    # Test 5: Combined filters
    test_endpoint "$API_URL/products?page=1&limit=20&title=Game&minPrice=1000&maxPrice=4000" "Combined filters"
    
    # Test 6: Large dataset (100 items)
    test_endpoint "$API_URL/products?page=1&limit=100" "Large dataset (100 items)"
    
    # Test 7: Get single product (if available)
    product_json=$(php -r "echo file_get_contents('$API_URL/products?page=1&limit=1');" 2>/dev/null)
    product_id=$(echo "$product_json" | grep -o '"id":"[^"]*"' | head -1 | cut -d'"' -f4 || echo "")
    if [ -n "$product_id" ]; then
        test_endpoint "$API_URL/products/$product_id" "Get single product"
    fi
    
    echo ""
}

echo "=========================================="
echo "Performance Tests with Different Dataset Sizes"
echo "=========================================="
echo ""

# Test with 0 records
load_data 0
run_performance_tests "0"

# Test with 10 records
load_data 10
run_performance_tests "10"

# Test with 1000 records
load_data 1000
run_performance_tests "1000"

# Test with 10000 records
load_data 10000
run_performance_tests "10000"

echo "=========================================="
echo "Performance Tests Complete"
echo "=========================================="
