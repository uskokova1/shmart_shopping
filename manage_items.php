<?php
require_once 'config.php';
requireManager();

$conn = getDBConnection();
$success = '';
$error = '';


// Handle delete
if (isset($_GET['delete'])) {
    $item_id = intval($_GET['delete']);
    
    // Check if item is in any shopping lists
    $check_stmt = $conn->prepare("SELECT COUNT(*) as count FROM ListItems WHERE item_id = ?");
    $check_stmt->bind_param("i", $item_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    $count = $check_result->fetch_assoc()['count'];
    
    if ($count > 0) {
        $error = "Cannot delete item - it's in " . $count . " shopping list(s). Remove it from lists first.";
    } else {
        $delete_stmt = $conn->prepare("DELETE FROM Items WHERE item_id = ?");
        $delete_stmt->bind_param("i", $item_id);
        if ($delete_stmt->execute()) {
            $success = "Item deleted successfully!";
        } else {
            $error = "Error deleting item: " . $conn->error;
        }
    }
}

// Handle stock update
if (isset($_POST['update_stock'])) {
    $item_id = $_POST['item_id'];
    $new_quantity = $_POST['quantity'];
    
    $update_stmt = $conn->prepare("UPDATE Items SET quantity = ? WHERE item_id = ?");
    $update_stmt->bind_param("ii", $new_quantity, $item_id);
    if ($update_stmt->execute()) {
        $success = "Stock updated successfully!";
    } else {
        $error = "Error updating stock: " . $conn->error;
    }
}

// Get all items with search
$search = isset($_GET['search']) ? $_GET['search'] : '';
$category = isset($_GET['category']) ? $_GET['category'] : '';

$query = "SELECT i.*, l.aisle_number, l.section_name 
          FROM Items i 
          LEFT JOIN Locations l ON i.location_id = l.location_id 
          WHERE 1=1";

if ($search) {
    $query .= " AND i.item_name LIKE ?";
}

if ($category) {
    $query .= " AND l.section_name = ?";
}

$query .= " ORDER BY i.item_name ASC";

$stmt = $conn->prepare($query);

if ($search && $category) {
    $search_param = "%$search%";
    $stmt->bind_param("ss", $search_param, $category);
} elseif ($search) {
    $search_param = "%$search%";
    $stmt->bind_param("s", $search_param);
} elseif ($category) {
    $stmt->bind_param("s", $category);
}

$stmt->execute();
$items = $stmt->get_result();

// Get categories for filter
$categories = $conn->query("SELECT DISTINCT section_name FROM Locations ORDER BY section_name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Items - Shmart Shopping</title>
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
            background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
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
        
        .btn-success {
            background: #28a745;
            color: white;
        }
        
        .btn-warning {
            background: #ff9800;
            color: white;
        }
        
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        
        .btn-small {
            padding: 6px 12px;
            font-size: 12px;
        }
        
        .container {
            max-width: 1400px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .search-section {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 20px;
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
            cursor: pointer;
        }
        
        .success {
            background: #28a745;
            color: white;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .error {
            background: #dc3545;
            color: white;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .items-section {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        
        th {
            background: #f5f5f5;
            font-weight: bold;
            color: #333;
        }
        
        tr:hover {
            background: #f9f9f9;
        }
        
        .stock-form {
            display: flex;
            gap: 5px;
            align-items: center;
        }
        
        .stock-form input {
            width: 60px;
            padding: 5px;
            border: 1px solid #ddd;
            border-radius: 3px;
        }
        
        .stock-form button {
            padding: 5px 10px;
            background: #28a745;
            color: white;
            border: none;
            border-radius: 3px;
            cursor: pointer;
            font-size: 12px;
        }
        
        .badge {
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .badge-success {
            background: #28a745;
            color: white;
        }
        
        .badge-warning {
            background: #ff9800;
            color: white;
        }
        
        .badge-danger {
            background: #dc3545;
            color: white;
        }
        
        .actions {
            display: flex;
            gap: 5px;
        }
    </style>
    <script>
        function confirmDelete(itemName) {
            return confirm('Are you sure you want to delete "' + itemName + '"?');
        }
    </script>
</head>
<body>
    <nav class="navbar">
        <h1>📦 Manage Inventory</h1>
        <a href="manager_home.php" class="btn btn-primary">Back to Dashboard</a>
    </nav>
    
    <div class="container">
        <?php if ($success): ?>
            <div class="success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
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
        
        <div class="items-section">
            <h2 style="margin-bottom: 20px;">All Items (<?php echo $items->num_rows; ?>)</h2>
            
            <?php if ($items->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Item Name</th>
                            <th>Price</th>
                            <th>Location</th>
                            <th>Stock</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($item = $items->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $item['item_id']; ?></td>
                            <td><strong><?php echo htmlspecialchars($item['item_name']); ?></strong></td>
                            <td>$<?php echo number_format($item['price'], 2); ?></td>
                            <td><?php echo htmlspecialchars($item['aisle_number'] . ' - ' . $item['section_name']); ?></td>
                            <td>
                                <form method="POST" class="stock-form">
                                    <input type="hidden" name="item_id" value="<?php echo $item['item_id']; ?>">
                                    <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" min="0">
                                    <button type="submit" name="update_stock">Update</button>
                                </form>
                            </td>
                            <td>
                                <?php if ($item['quantity'] == 0): ?>
                                    <span class="badge badge-danger">Out of Stock</span>
                                <?php elseif ($item['quantity'] < 20): ?>
                                    <span class="badge badge-warning">Low Stock</span>
                                <?php else: ?>
                                    <span class="badge badge-success">In Stock</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="actions">
                                    <a href="edit_item.php?id=<?php echo $item['item_id']; ?>" class="btn btn-warning btn-small">Edit</a>
                                    <a href="?delete=<?php echo $item['item_id']; ?>" 
                                       class="btn btn-danger btn-small" 
                                       onclick="return confirmDelete('<?php echo htmlspecialchars($item['item_name']); ?>')">Delete</a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="text-align: center; color: #666; padding: 40px;">No items found.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
<?php
$conn->close();
?>