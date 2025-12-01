<?php
require_once 'config.php';
requireManager();

$conn = getDBConnection();

    ini_set('display_errors', 1);
    error_reporting(E_ALL);

// Get statistics
$result1 = $conn->query("SELECT COUNT(*) as count FROM Items");
$row1 = $result1->fetch_assoc();
$total_items = $row1['count'];

$result2 = $conn->query("SELECT COUNT(*) as count FROM Items WHERE quantity < 20");
$row2 = $result2->fetch_assoc();
$low_stock = $row2['count'];

$result3 = $conn->query("SELECT COUNT(*) as count FROM ActivePromotions WHERE is_active = TRUE AND CURDATE() BETWEEN start_date AND end_date");
$row3 = $result3->fetch_assoc();
$active_promos = $row3['count'];

$result4 = $conn->query("SELECT COUNT(*) as count FROM Users WHERE user_type = 'customer'");
$row4 = $result4->fetch_assoc();
$total_customers = $row4['count'];

// Get recent low stock items
$low_stock_items = $conn->query("SELECT i.*, l.aisle_number, l.section_name 
                          FROM Items i 
                          LEFT JOIN Locations l ON i.location_id = l.location_id 
                          WHERE i.quantity < 20 
                          ORDER BY i.quantity ASC 
                          LIMIT 5");

// Get recent promotions
$recent_promos = $conn->query("SELECT p.*, i.item_name 
                        FROM ActivePromotions p 
                        JOIN Items i ON p.item_id = i.item_id 
                        ORDER BY p.promotion_id DESC 
                        LIMIT 5");

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manager Dashboard - Shmart Shopping</title>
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
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .stat-card .number {
            font-size: 48px;
            font-weight: bold;
            color: #667eea;
            margin: 10px 0;
        }
        
        .stat-card .label {
            color: #666;
            font-size: 16px;
        }
        
        .stat-card.warning .number {
            color: #ff9800;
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
    </style>
</head>
<body>
    <nav class="navbar">
        <h1>👨‍💼 Manager Dashboard</h1>
        <div class="user-info">
            <span>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</span>
            <a href="logout.php" class="btn btn-danger">Logout</a>
        </div>
    </nav>
    
    <div class="container">
        <div class="welcome">
            <h2>Store Management</h2>
            <p>Manage inventory, promotions, and monitor store operations</p>
            <div class="action-buttons">
                <a href="add_item.php" class="btn btn-success">Add New Item</a>
				<a href="manage_items.php" class="btn btn-warning">Manage Items</a>
                <a href="view_items.php" class="btn btn-primary">View All Items</a>
            </div>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="label">Total Items</div>
                <div class="number"><?php echo $total_items; ?></div>
            </div>
            
            <div class="stat-card warning">
                <div class="label">Low Stock Items</div>
                <div class="number"><?php echo $low_stock; ?></div>
            </div>
            
            <div class="stat-card">
                <div class="label">Active Promotions</div>
                <div class="number"><?php echo $active_promos; ?></div>
            </div>
            
            <div class="stat-card">
                <div class="label">Total Customers</div>
                <div class="number"><?php echo $total_customers; ?></div>
            </div>
        </div>
        
        <?php if ($low_stock_items && $low_stock_items->num_rows > 0): ?>
        <div class="section">
            <h3>⚠️ Low Stock Alert</h3>
            <table>
                <thead>
                    <tr>
                        <th>Item Name</th>
                        <th>Location</th>
                        <th>Current Stock</th>
                        <th>Price</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($item = $low_stock_items->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                        <td><?php echo htmlspecialchars($item['aisle_number'] . ' - ' . $item['section_name']); ?></td>
                        <td><strong><?php echo $item['quantity']; ?></strong> units</td>
                        <td>$<?php echo number_format($item['price'], 2); ?></td>
                        <td>
                            <?php if ($item['quantity'] < 10): ?>
                                <span class="badge badge-danger">Critical</span>
                            <?php else: ?>
                                <span class="badge badge-warning">Low</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
        
        <?php if ($recent_promos && $recent_promos->num_rows > 0): ?>
        <div class="section">
            <h3>🎯 Recent Promotions</h3>
            <table>
                <thead>
                    <tr>
                        <th>Item Name</th>
                        <th>Discount</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($promo = $recent_promos->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($promo['item_name']); ?></td>
                        <td><strong><?php echo $promo['discount_percentage']; ?>%</strong></td>
                        <td><?php echo date('M d, Y', strtotime($promo['start_date'])); ?></td>
                        <td><?php echo date('M d, Y', strtotime($promo['end_date'])); ?></td>
                        <td>
                            <?php if ($promo['is_active']): ?>
                                <span class="badge badge-success">Active</span>
                            <?php else: ?>
                                <span class="badge badge-warning">Inactive</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>
<?php
$conn->close();
?>