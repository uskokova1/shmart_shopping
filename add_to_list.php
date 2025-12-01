<?php
require_once 'config.php';
requireLogin();

$conn = getDBConnection();
$list_id = isset($_GET['list_id']) ? intval($_GET['list_id']) : 0;
$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Verify list belongs to user
$list_query = "SELECT * FROM ShoppingLists WHERE list_id = ? AND user_id = ?";
$stmt = $conn->prepare($list_query);
$stmt->bind_param("ii", $list_id, $user_id);
$stmt->execute();
$list_result = $stmt->get_result();

if ($list_result->num_rows === 0) {
    header('Location: customer_home.php');
    exit();
}

$list = $list_result->fetch_assoc();

// Handle adding item to list
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['item_id'])) {
    $item_id = $_POST['item_id'];
    $quantity = $_POST['quantity'];
    
    // Check if item already in list
    $check_stmt = $conn->prepare("SELECT * FROM ListItems WHERE list_id = ? AND item_id = ?");
    $check_stmt->bind_param("ii", $list_id, $item_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        // Update quantity if already exists
        $update_stmt = $conn->prepare("UPDATE ListItems SET quantity = quantity + ? WHERE list_id = ? AND item_id = ?");
        $update_stmt->bind_param("iii", $quantity, $list_id, $item_id);
        $update_stmt->execute();
        $success = "Updated item quantity!";
    } else {
        // Add new item
        $insert_stmt = $conn->prepare("INSERT INTO ListItems (list_id, item_id, quantity) VALUES (?, ?, ?)");
        $insert_stmt->bind_param("iii", $list_id, $item_id, $quantity);
        $insert_stmt->execute();
        $success = "Item added to list!";
    }
}

// Get all available items
$items_query = "SELECT i.*, l.aisle_number, l.section_name 
                FROM Items i 
                LEFT JOIN Locations l ON i.location_id = l.location_id 
                WHERE i.in_stock = TRUE 
                ORDER BY l.aisle_number, i.item_name";
$items = $conn->query($items_query);

// Get current items in list
$list_items_query = "SELECT li.*, i.item_name, i.price 
                     FROM ListItems li 
                     JOIN Items i ON li.item_id = i.item_id 
                     WHERE li.list_id = ?";
$list_items_stmt = $conn->prepare($list_items_query);
$list_items_stmt->bind_param("i", $list_id);
$list_items_stmt->execute();
$list_items = $list_items_stmt->get_result();

// Calculate total
$total = 0;
$item_count = 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Items to <?php echo htmlspecialchars($list['list_name']); ?></title>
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
        
        .navbar .actions {
            display: flex;
            gap: 10px;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            font-size: 14px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-primary {
            background: white;
            color: #667eea;
        }
        
        .btn-success {
            background: #28a745;
            color: white;
        }
        
        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .section {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .section h2 {
            color: #333;
            margin-bottom: 15px;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
        }
        
        .success {
            background: #28a745;
            color: white;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .items-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
        }
        
        .item-card {
            border: 2px solid #ddd;
            border-radius: 10px;
            padding: 20px;
            transition: all 0.3s;
        }
        
        .item-card:hover {
            border-color: #667eea;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        
        .item-card h3 {
            color: #333;
            margin-bottom: 10px;
        }
        
        .item-card .price {
            color: #28a745;
            font-size: 24px;
            font-weight: bold;
            margin: 10px 0;
        }
        
        .item-card .location {
            color: #666;
            font-size: 14px;
            margin-bottom: 15px;
        }
        
        .item-card form {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        .item-card input[type="number"] {
            width: 60px;
            padding: 8px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }
        
        .item-card button {
            flex: 1;
            padding: 10px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
        }
        
        .item-card button:hover {
            background: #5568d3;
        }
        
        .current-list {
            background: #f9f9f9;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .current-list ul {
            list-style: none;
        }
        
        .current-list li {
            padding: 10px;
            border-bottom: 1px solid #ddd;
        }
        
        .current-list li:last-child {
            border-bottom: none;
        }
        
        .empty-state {
            text-align: center;
            color: #666;
            padding: 20px;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <h1>🛒 Add Items to "<?php echo htmlspecialchars($list['list_name']); ?>"</h1>
        <div class="actions">
            <a href="shopping_list.php?id=<?php echo $list_id; ?>" class="btn btn-success">View My List</a>
            <a href="customer_home.php" class="btn btn-primary">Done</a>
        </div>
    </nav>
    
    <div class="container">
        <?php if ($success): ?>
            <div class="success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <div class="section">
            <h2>📋 Current Items in Your List</h2>
            <?php if ($list_items->num_rows > 0): ?>
                <div class="current-list">
                    <ul>
                        <?php 
                        $list_items->data_seek(0);
                        while ($li = $list_items->fetch_assoc()): 
                            $subtotal = $li['price'] * $li['quantity'];
                            $total += $subtotal;
                            $item_count++;
                        ?>
                            <li>
                                <strong><?php echo htmlspecialchars($li['item_name']); ?></strong> 
                                - Quantity: <?php echo $li['quantity']; ?> 
                                - $<?php echo number_format($subtotal, 2); ?>
                            </li>
                        <?php endwhile; ?>
                    </ul>
                    <div style="margin-top: 15px; font-size: 18px; font-weight: bold; color: #28a745;">
                        Total: $<?php echo number_format($total, 2); ?> (<?php echo $item_count; ?> items)
                    </div>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <p>No items yet. Add items from below!</p>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="section">
            <h2>🏪 Available Items - Click to Add</h2>
            <div class="items-grid">
                <?php while ($item = $items->fetch_assoc()): ?>
                    <div class="item-card">
                        <h3><?php echo htmlspecialchars($item['item_name']); ?></h3>
                        <div class="price">$<?php echo number_format($item['price'], 2); ?></div>
                        <div class="location">📍 <?php echo htmlspecialchars($item['aisle_number'] . ' - ' . $item['section_name']); ?></div>
                        <form method="POST" action="">
                            <input type="hidden" name="item_id" value="<?php echo $item['item_id']; ?>">
                            <input type="number" name="quantity" value="1" min="1" max="99">
                            <button type="submit">Add to List</button>
                        </form>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>
</body>
</html>
<?php
$conn->close();
?>