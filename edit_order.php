<?php
require_once 'config/database.php';
include 'includes/header.php';

$database = new Database();
$db = $database->getConnection();

$order_id = $_GET['id'] ?? 0;

// Fetch order details
$query = "SELECT * FROM orderlist_tbl WHERE order_id = :order_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':order_id', $order_id);
$stmt->execute();
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    header("Location: orders.php");
    exit();
}

// Fetch price list items for dropdown
$items = $db->query("SELECT p.item_id, p.model, b.brand 
                     FROM pricelist_tbl p
                     LEFT JOIN brand_tbl b ON p.brand_id = b.brand_id
                     ORDER BY p.item_id DESC")->fetchAll(PDO::FETCH_ASSOC);

// Handle update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update'])) {
    $query = "UPDATE orderlist_tbl SET 
              item_id = :item_id,
              qty = :qty,
              unitcost_vatex = :unitcost_vatex,
              totalcost_vatex = :totalcost_vatex,
              margin = :margin,
              unit_sell = :unit_sell,
              total_sell = :total_sell
              WHERE order_id = :order_id";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':item_id', $_POST['item_id']);
    $stmt->bindParam(':qty', $_POST['qty']);
    $stmt->bindParam(':unitcost_vatex', $_POST['unitcost_vatex']);
    $stmt->bindParam(':totalcost_vatex', $_POST['totalcost_vatex']);
    $stmt->bindParam(':margin', $_POST['margin']);
    $stmt->bindParam(':unit_sell', $_POST['unit_sell']);
    $stmt->bindParam(':total_sell', $_POST['total_sell']);
    $stmt->bindParam(':order_id', $order_id);
    
    if ($stmt->execute()) {
        $_SESSION['message'] = "Order updated successfully";
        $_SESSION['msg_type'] = "success";
        header("Location: orders.php");
        exit();
    }
}
?>

<h2><i class="fas fa-edit"></i> Edit Order #<?php echo $order_id; ?></h2>

<div class="form-container">
    <form method="POST">
        <div class="form-group">
            <label><i class="fas fa-box"></i> Select Item:</label>
            <select name="item_id" required>
                <?php foreach ($items as $item): ?>
                    <option value="<?php echo $item['item_id']; ?>" <?php echo $item['item_id'] == $order['item_id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($item['brand'] . ' - ' . $item['model']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label><i class="fas fa-sort-numeric-up"></i> Quantity:</label>
                <input type="number" name="qty" value="<?php echo $order['qty']; ?>" required>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-dollar-sign"></i> Unit Cost (VAT Ex):</label>
                <input type="number" name="unitcost_vatex" value="<?php echo $order['unitcost_vatex']; ?>" required>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label><i class="fas fa-dollar-sign"></i> Total Cost (VAT Ex):</label>
                <input type="number" name="totalcost_vatex" value="<?php echo $order['totalcost_vatex']; ?>" required>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-percent"></i> Margin:</label>
                <input type="number" name="margin" value="<?php echo $order['margin']; ?>" required>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label><i class="fas fa-dollar-sign"></i> Unit Sell:</label>
                <input type="number" name="unit_sell" value="<?php echo $order['unit_sell']; ?>" required>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-dollar-sign"></i> Total Sell:</label>
                <input type="number" name="total_sell" value="<?php echo $order['total_sell']; ?>" required>
            </div>
        </div>
        
        <div class="form-row" style="gap: 10px;">
            <button type="submit" name="update" class="btn btn-primary" style="flex: 1;">
                <i class="fas fa-save"></i> Update Order
            </button>
            <a href="orders.php" class="btn btn-outline" style="flex: 1; text-align: center;">
                <i class="fas fa-times"></i> Cancel
            </a>
        </div>
    </form>
</div>

<?php include 'includes/footer.php'; ?>