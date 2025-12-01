<?php
require_once 'config.php';
requireLogin();

if (!isCustomer()) {
    header('Location: manager_home.php');
    exit();
}
    ini_set('display_errors', 1);
    error_reporting(E_ALL);

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

// Get user's shopping lists
$lists_query = "SELECT sl.*, COUNT(li.list_item_id) as item_count 
                FROM ShoppingLists sl 
                LEFT JOIN ListItems li ON sl.list_id = li.list_id 
                WHERE sl.user_id = ? AND sl.is_active = TRUE
                GROUP BY sl.list_id 
                ORDER BY sl.created_at DESC";
$stmt = $conn->prepare($lists_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$lists = $stmt->get_result();

// Get recent favorites
$favorites_query = "SELECT i.*, l.aisle_number, l.section_name 
                    FROM Favorites f 
                    JOIN Items i ON f.item_id = i.item_id 
                    LEFT JOIN Locations l ON i.location_id = l.location_id 
                    WHERE f.user_id = ? 
                    ORDER BY f.added_at DESC LIMIT 5";
$stmt2 = $conn->prepare($favorites_query);
$stmt2->bind_param("i", $user_id);
$stmt2->execute();
$favorites = $stmt2->get_result();

// Get active promotions
$promotions_query = "SELECT * FROM ActivePromotions LIMIT 5";
$promotions = $conn->query($promotions_query);

$promos_all = $conn-> query("SELECT * FROM ActivePromotions 
inner join Items on ActivePromotions.item_id = Items.item_id LIMIT 5");


?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Home - Shmart Shopping</title>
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
        
        .navbar .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .welcome {
            background: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .welcome h2 {
            color: #333;
            margin-bottom: 10px;
        }
        
        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 20px;
            flex-wrap: wrap;
        }
        
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: transform 0.2s;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        .btn-primary {
            background: #667eea;
            color: white;
        }
        
        .btn-success {
            background: #28a745;
            color: white;
        }
        
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        
        .section {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .section h3 {
            color: #333;
            margin-bottom: 15px;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
        }
        
        .list-item {
            padding: 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
            margin-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .list-item:hover {
            background: #f9f9f9;
        }
        
        .item-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .item-card {
            border: 1px solid #ddd;
            border-radius: 5px;
            padding: 15px;
            text-align: center;
        }
        
        .item-card:hover {
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        
        .price {
            color: #28a745;
            font-weight: bold;
            font-size: 18px;
        }
        
        .location {
            color: #666;
            font-size: 14px;
            margin-top: 5px;
        }
        
        .promo-badge {
            background: #dc3545;
            color: white;
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 12px;
            display: inline-block;
            margin-top: 5px;
        }
        
        .empty-state {
            text-align: center;
            color: #666;
            padding: 40px;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <h1>🛒 Shmart Shopping</h1>
        <div class="user-info">
            <span>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</span>
            <a href="logout.php" class="btn btn-danger">Logout</a>
        </div>
    </nav>
    
    <div class="container">
        <div class="welcome">
            <h2>Customer Dashboard</h2>
            <p>Manage your shopping lists and browse items</p>
            <div class="action-buttons">
                <a href="view_items.php" class="btn btn-primary">Browse Items</a>
				<a href="create_list.php" class="btn btn-success">Create New List</a>
            </div>
        </div>
        
        <div class="section">
            <h3>📋 My Shopping Lists</h3>
            <?php if ($lists->num_rows > 0): ?>
                <?php while ($list = $lists->fetch_assoc()): ?>
                    <div class="list-item">
                        <div>
                            <strong><?php echo htmlspecialchars($list['list_name']); ?></strong>
                            <p style="color: #666; font-size: 14px;">
                                <?php echo $list['item_count']; ?> items • 
                                Created: <?php echo date('M d, Y', strtotime($list['created_at'])); ?>
                            </p>
                        </div>
                        <div>
                            <a href="shopping_list.php?id=<?php echo $list['list_id']; ?>" class="btn btn-primary">View</a>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <p>You don't have any shopping lists yet.</p>
                </div>
            <?php endif; ?>
        </div>
        
        <?php if ($favorites->num_rows > 0): ?>
        <div class="section">
            <h3>⭐ Favorite Items</h3>
            <div class="item-grid">
                <?php while ($item = $favorites->fetch_assoc()): ?>
                    <div class="item-card">
                        <h4><?php echo htmlspecialchars($item['item_name']); ?></h4>
                        <p class="price">$<?php echo number_format($item['price'], 2); ?></p>
                        <p class="location">📍 <?php echo htmlspecialchars($item['aisle_number'] . ' - ' . $item['section_name']); ?></p>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <?php if ($promotions->num_rows > 0): ?>
        <div class="section">
            <h3>🔥 Current Promotions</h3>
            <div class="item-grid">
                <?php while ($promo = $promos_all->fetch_assoc()): ?>
                    <div class="item-card">
                        <h4>
                            <?php echo htmlspecialchars($promo['item_name']); ?></h4>
                        
                        <p style="text-decoration: line-through; color: #666;">
                            $<?php echo number_format($promo['price'], 2); ?></p>
                        
                        <p class="price">
                            $<?php 
                            $discount = $promo['price'] - $promo['price']*$promo['discount_percentage']/100;
                            echo number_format($discount, 2); ?></p>
                        
                        <span class="promo-badge"><?php echo $promo['discount_percentage']; ?>% OFF</span>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>
<?php
$conn->close();
?>