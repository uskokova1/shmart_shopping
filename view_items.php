<?php
require_once 'config.php';
requireLogin();

$conn = getDBConnection();

// Handle search
$search = isset($_GET['search']) ? $_GET['search'] : '';
$category = isset($_GET['category']) ? $_GET['category'] : '';

// Build query
$query = "SELECT i.*, l.aisle_number, l.section_name 
          FROM Items i 
          LEFT JOIN Locations l ON i.location_id = l.location_id 
          WHERE i.in_stock = TRUE";

if ($search) {
    $query .= " AND (i.item_name LIKE ? OR i.description LIKE ?)";
}

if ($category) {
    $query .= " AND l.section_name = ?";
}

$query .= " ORDER BY i.item_name ASC";

$stmt = $conn->prepare($query);

if ($search && $category) {
    $search_param = "%$search%";
    $stmt->bind_param("sss", $search_param, $search_param, $category);
} elseif ($search) {
    $search_param = "%$search%";
    $stmt->bind_param("ss", $search_param, $search_param);
} elseif ($category) {
    $stmt->bind_param("s", $category);
}

$stmt->execute();
$items = $stmt->get_result();

// Get all categories for filter
$categories_query = "SELECT DISTINCT section_name FROM Locations ORDER BY section_name";
$categories = $conn->query($categories_query);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Items - Shmart Shopping</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
        }
        
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .navbar h1 {
            font-size: 24px;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            font-size: 14px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: transform 0.2s;
        }
        
        .btn-primary {
            background: white;
            color: #667eea;
        }
        
        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .search-section {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .search-form {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        .search-form input,
        .search-form select {
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
            flex: 1;
            min-width: 200px;
        }
        
        .search-form button {
            padding: 12px 30px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
        }
        
        .items-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
        }
        
        .item-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        .item-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
        
        .item-card h3 {
            color: #333;
            margin-bottom: 10px;
            font-size: 18px;
        }
        
        .item-card .description {
            color: #666;
            font-size: 14px;
            margin-bottom: 15px;
            min-height: 40px;
        }
        
        .item-card .price {
            color: #28a745;
            font-weight: bold;
            font-size: 24px;
            margin: 10px 0;
        }
        
        .item-card .location {
            color: #666;
            font-size: 14px;
            margin: 10px 0;
        }
        
        .item-card .stock {
            font-size: 14px;
            margin: 5px 0;
        }
        
        .stock.in-stock {
            color: #28a745;
        }
        
        .stock.low-stock {
            color: #ff9800;
        }
        
        .results-header {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .results-header h2 {
            color: #333;
        }
        
        .empty-state {
            background: white;
            padding: 60px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .empty-state p {
            color: #666;
            font-size: 18px;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <h1>🛒 Browse Items</h1>
        <a href="<?php echo isManager() ? 'manager_home.php' : 'customer_home.php'; ?>" class="btn btn-primary">Back to Home</a>
    </nav>
    
    <div class="container">
        <div class="search-section">
            <h2 style="margin-bottom: 15px;">Search Items</h2>
            <form method="GET" class="search-form">
                <input type="text" name="search" placeholder="Search items..." value="<?php echo htmlspecialchars($search); ?>">
                <select name="category">
                    <option value="">All Categories</option>
                    <?php while ($cat = $categories->fetch_assoc()): ?>
                        <option value="<?php echo htmlspecialchars($cat['section_name']); ?>" 
                                <?php echo ($category === $cat['section_name']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['section_name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                <button type="submit">Search</button>
            </form>
        </div>
        
        <div class="results-header">
            <h2>
                <?php 
                if ($search || $category) {
                    echo "Search Results: " . $items->num_rows . " items found";
                } else {
                    echo "All Items (" . $items->num_rows . " items)";
                }
                ?>
            </h2>
        </div>
        
        <?php if ($items->num_rows > 0): ?>
            <div class="items-grid">
                <?php while ($item = $items->fetch_assoc()): ?>
                    <div class="item-card">
                        <h3><?php echo htmlspecialchars($item['item_name']); ?></h3>
                        <div class="description"><?php echo htmlspecialchars($item['description']); ?></div>
                        <div class="price">$<?php echo number_format($item['price'], 2); ?></div>
                        <div class="location">
                            📍 <?php echo htmlspecialchars($item['aisle_number'] . ' - ' . $item['section_name']); ?>
                        </div>
                        <div class="stock <?php echo ($item['quantity'] < 20) ? 'low-stock' : 'in-stock'; ?>">
                            <?php 
                            if ($item['quantity'] > 50) {
                                echo "✓ In Stock";
                            } elseif ($item['quantity'] > 0) {
                                echo "⚠ Limited Stock: " . $item['quantity'] . " left";
                            } else {
                                echo "✗ Out of Stock";
                            }
                            ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <p>No items found matching your search.</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
<?php
$conn->close();
?>