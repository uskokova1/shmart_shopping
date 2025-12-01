<?php
require_once 'config.php';
requireLogin();

$conn = getDBConnection();
$list_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$user_id = $_SESSION['user_id'];

// Get shopping list details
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

// Get list items with details, ordered by aisle for route
$items_query = "SELECT li.*, i.item_name, i.price, i.description, i.in_stock,
                l.aisle_number, l.section_name,
                (i.price * li.quantity) as subtotal
                FROM ListItems li
                JOIN Items i ON li.item_id = i.item_id
                LEFT JOIN Locations l ON i.location_id = l.location_id
                WHERE li.list_id = ?
                ORDER BY l.aisle_number ASC, i.item_name ASC";
$stmt2 = $conn->prepare($items_query);
$stmt2->bind_param("i", $list_id);
$stmt2->execute();
$items = $stmt2->get_result();

// Calculate total
$total = 0;
$item_count = 0;
$items_array = [];
while ($item = $items->fetch_assoc()) {
    $total += $item['subtotal'];
    $item_count++;
    $items_array[] = $item;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($list['list_name']); ?> - Shmart Shopping</title>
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
            margin: 0 5px;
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
            max-width: 1000px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .header-section {
            background: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .header-section h2 {
            color: #333;
            margin-bottom: 10px;
        }
        
        .total-section {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .total-section .total {
            font-size: 48px;
            font-weight: bold;
            margin: 10px 0;
        }
        
        .items-section {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .items-section h3 {
            color: #333;
            margin-bottom: 20px;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
        }
        
        .item {
            padding: 20px;
            border: 2px solid #ddd;
            border-radius: 8px;
            margin-bottom: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s;
        }
        
        .item:hover {
            border-color: #667eea;
            background: #f9f9f9;
        }
        
        .item.picked {
            opacity: 0.6;
            background: #e8f5e9;
            border-color: #28a745;
        }
        
        .item-details {
            flex: 1;
        }
        
        .item-name {
            font-size: 18px;
            font-weight: bold;
            color: #333;
            margin-bottom: 5px;
        }
        
        .item-location {
            color: #666;
            font-size: 14px;
            margin: 5px 0;
        }
        
        .item-price {
            color: #28a745;
            font-weight: bold;
            font-size: 16px;
        }
        
        .item-quantity {
            font-size: 24px;
            font-weight: bold;
            color: #667eea;
            margin: 0 20px;
        }
        
        .route-indicator {
            background: #667eea;
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: bold;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px;
            color: #666;
        }
        
        .route-info {
            background: #fff3cd;
            border: 2px solid #ffc107;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .route-info strong {
            color: #856404;
        }
        
        .aisle-header {
            background: #667eea;
            color: white;
            padding: 10px 15px;
            border-radius: 5px;
            margin-bottom: 10px;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <h1>📋 <?php echo htmlspecialchars($list['list_name']); ?></h1>
        <div>
            <a href="customer_home.php" class="btn btn-primary">Back to Home</a>
        </div>
    </nav>
    
    <div class="container">
        <div class="header-section">
            <h2><?php echo htmlspecialchars($list['list_name']); ?></h2>
            <p style="color: #666;">Created: <?php echo date('F d, Y', strtotime($list['created_at'])); ?></p>
        </div>
        
        <?php if ($item_count > 0): ?>
            <div class="total-section">
                <div>Total Items: <strong><?php echo $item_count; ?></strong></div>
                <div class="total">$<?php echo number_format($total, 2); ?></div>
                <div>Estimated Total Cost</div>
            </div>
            
            <div class="route-info">
                <strong>🗺️ Shopping Route Optimized!</strong> Items are arranged in aisle order for efficient shopping.
            </div>
            
            <div class="items-section">
                <h3>Your Shopping Route</h3>
                
                <?php 
                $current_aisle = '';
                foreach ($items_array as $index => $item): 
                    if ($current_aisle !== $item['aisle_number']) {
                        if ($current_aisle !== '') {
                            echo '<div style="height: 20px;"></div>';
                        }
                        $current_aisle = $item['aisle_number'];
                        echo '<div class="aisle-header">
                                📍 Aisle ' . htmlspecialchars($current_aisle) . ' - ' . htmlspecialchars($item['section_name']) . '
                              </div>';
                    }
                ?>
                
                <div class="item <?php echo $item['is_picked'] ? 'picked' : ''; ?>">
                    <div class="route-indicator">Step <?php echo $index + 1; ?></div>
                    <div class="item-details">
                        <div class="item-name"><?php echo htmlspecialchars($item['item_name']); ?></div>
                        <div class="item-location">
                            📍 <?php echo htmlspecialchars($item['aisle_number'] . ' - ' . $item['section_name']); ?>
                        </div>
                        <?php if ($item['description']): ?>
                            <div style="color: #888; font-size: 13px; margin-top: 5px;">
                                <?php echo htmlspecialchars($item['description']); ?>
                            </div>
                        <?php endif; ?>
                        <div class="item-price">
                            $<?php echo number_format($item['price'], 2); ?> each × 
                            <?php echo $item['quantity']; ?> = 
                            $<?php echo number_format($item['subtotal'], 2); ?>
                        </div>
                    </div>
                    <div class="item-quantity">×<?php echo $item['quantity']; ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="items-section">
                <div class="empty-state">
                    <h3>Your list is empty</h3>
                    <p>Add items to your shopping list to get started!</p>
                    <a href="view_items.php" class="btn btn-success" style="margin-top: 20px;">Browse Items</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
<?php
$conn->close();
?>
```
