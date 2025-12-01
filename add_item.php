<?php
require_once 'config.php';
requireManager();

$conn = getDBConnection();
$success = '';
$error = '';

// Get all locations for dropdown
$locations_query = "SELECT * FROM Locations ORDER BY aisle_number";
$locations = $conn->query($locations_query);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $item_name = $_POST['item_name'];
    $description = $_POST['description'];
    $price = $_POST['price'];
    $location_id = $_POST['location_id'];
    $quantity = $_POST['quantity'];
    $image_url = $_POST['image_url'];
    
    // Insert item
    $stmt = $conn->prepare("INSERT INTO Items (item_name, description, price, location_id, quantity, image_url, in_stock) VALUES (?, ?, ?, ?, ?, ?, TRUE)");
    $stmt->bind_param("ssdiss", $item_name, $description, $price, $location_id, $quantity, $image_url);
    
    if ($stmt->execute()) {
        $success = "Item added successfully! Item ID: " . $conn->insert_id;
    } else {
        $error = "Error adding item: " . $conn->error;
    }
    
    $stmt->close();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Item - Shmart Shopping</title>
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
        }
        
        .btn-primary {
            background: white;
            color: #667eea;
        }
        
        .container {
            max-width: 800px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .form-container {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .form-container h2 {
            color: #333;
            margin-bottom: 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            color: #333;
            font-weight: bold;
        }
        
        input[type="text"],
        input[type="number"],
        textarea,
        select {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
            font-family: Arial, sans-serif;
        }
        
        textarea {
            min-height: 100px;
            resize: vertical;
        }
        
        input:focus,
        textarea:focus,
        select:focus {
            outline: none;
            border-color: #667eea;
        }
        
        button[type="submit"] {
            width: 100%;
            padding: 15px;
            background: #28a745;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 18px;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.3s;
        }
        
        button[type="submit"]:hover {
            background: #218838;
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
        
        .required {
            color: #dc3545;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <h1>➕ Add New Item</h1>
        <a href="manager_home.php" class="btn btn-primary">Back to Dashboard</a>
    </nav>
    
    <div class="container">
        <div class="form-container">
            <h2>Add New Store Item</h2>
            
            <?php if ($success): ?>
                <div class="success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="item_name">Item Name <span class="required">*</span></label>
                    <input type="text" id="item_name" name="item_name" required>
                </div>
                
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description"></textarea>
                </div>
                
                <div class="form-group">
                    <label for="price">Price ($) <span class="required">*</span></label>
                    <input type="number" id="price" name="price" step="0.01" min="0" required>
                </div>
                
                <div class="form-group">
                    <label for="location_id">Location <span class="required">*</span></label>
                    <select id="location_id" name="location_id" required>
                        <option value="">Select Location</option>
                        <?php 
                        $locations->data_seek(0); // Reset pointer
                        while ($location = $locations->fetch_assoc()): 
                        ?>
                            <option value="<?php echo $location['location_id']; ?>">
                                <?php echo htmlspecialchars($location['aisle_number'] . ' - ' . $location['section_name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="quantity">Initial Quantity <span class="required">*</span></label>
                    <input type="number" id="quantity" name="quantity" min="0" value="0" required>
                </div>
                
                <div class="form-group">
                    <label for="image_url">Image URL (optional)</label>
                    <input type="text" id="image_url" name="image_url" placeholder="e.g., product.jpg">
                </div>
                
                <button type="submit">Add Item</button>
            </form>
        </div>
    </div>
</body>
</html>
<?php
$conn->close();
?>