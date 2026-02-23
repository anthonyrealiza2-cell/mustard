<?php
require_once 'config/database.php';
require_once 'includes/search_functions.php';
include 'includes/header.php';

$database = new Database();
$db = $database->getConnection();

// Handle search
$search_term = $_GET['search'] ?? '';
$search_performed = !empty($search_term);

if ($search_performed) {
    $orders = searchOrders($db, $search_term);
} else {
    // Fetch all orders
    $query = "SELECT o.*, p.model, b.brand 
              FROM orderlist_tbl o
              LEFT JOIN pricelist_tbl p ON o.item_id = p.item_id
              LEFT JOIN brand_tbl b ON p.brand_id = b.brand_id
              ORDER BY o.order_id DESC";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Fetch price list items for dropdown
$items = $db->query("SELECT p.item_id, p.model, b.brand 
                     FROM pricelist_tbl p
                     LEFT JOIN brand_tbl b ON p.brand_id = b.brand_id
                     ORDER BY p.item_id DESC")->fetchAll(PDO::FETCH_ASSOC);

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add'])) {
        $query = "INSERT INTO orderlist_tbl (item_id, qty, unitcost_vatex, totalcost_vatex, margin, unit_sell, total_sell) 
                  VALUES (:item_id, :qty, :unitcost_vatex, :totalcost_vatex, :margin, :unit_sell, :total_sell)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':item_id', $_POST['item_id']);
        $stmt->bindParam(':qty', $_POST['qty']);
        $stmt->bindParam(':unitcost_vatex', $_POST['unitcost_vatex']);
        $stmt->bindParam(':totalcost_vatex', $_POST['totalcost_vatex']);
        $stmt->bindParam(':margin', $_POST['margin']);
        $stmt->bindParam(':unit_sell', $_POST['unit_sell']);
        $stmt->bindParam(':total_sell', $_POST['total_sell']);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = "Order added successfully";
            $_SESSION['msg_type'] = "success";
        }
    } elseif (isset($_POST['delete'])) {
        $query = "DELETE FROM orderlist_tbl WHERE order_id = :order_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':order_id', $_POST['order_id']);
        if ($stmt->execute()) {
            $_SESSION['message'] = "Order deleted successfully";
            $_SESSION['msg_type'] = "success";
        }
    }
    header("Location: orders.php" . ($search_performed ? "?search=" . urlencode($search_term) : ""));
    exit();
}
?>

<h2><i class="fas fa-shopping-cart"></i> Order Management</h2>

<?php if (isset($_SESSION['message'])): ?>
    <div class="alert alert-<?php echo $_SESSION['msg_type']; ?>">
        <i class="fas fa-<?php echo $_SESSION['msg_type'] == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
        <?php 
        echo $_SESSION['message'];
        unset($_SESSION['message']);
        unset($_SESSION['msg_type']);
        ?>
    </div>
<?php endif; ?>

<!-- Search Section -->
<div class="search-section">
    <div class="search-header">
        <i class="fas fa-search"></i>
        <h3>Search Orders</h3>
    </div>
    
    <form method="GET" class="search-bar">
        <div class="search-input">
            <i class="fas fa-search"></i>
            <input type="text" 
                   name="search" 
                   placeholder="Search by order ID, brand, or model..." 
                   value="<?php echo htmlspecialchars($search_term); ?>"
                   autocomplete="off">
        </div>
        <button type="submit" class="search-btn">
            <i class="fas fa-search"></i> Search
        </button>
        <?php if ($search_performed): ?>
            <a href="orders.php" class="reset-btn">
                <i class="fas fa-times"></i> Clear
            </a>
        <?php endif; ?>
    </form>
</div>

<?php if ($search_performed): ?>
    <?php displaySearchResultsCount(count($orders)); ?>
<?php endif; ?>

<button class="btn btn-primary" onclick="document.getElementById('addForm').style.display='block'">
    <i class="fas fa-plus"></i> Add New Order
</button>

<!-- Add Form -->
<div id="addForm" style="display:none;" class="form-container">
    <h3><i class="fas fa-plus-circle"></i> Add New Order</h3>
    <form method="POST">
        <?php if ($search_performed): ?>
            <input type="hidden" name="search" value="<?php echo htmlspecialchars($search_term); ?>">
        <?php endif; ?>
        
        <div class="form-group">
            <label><i class="fas fa-box"></i> Select Item:</label>
            <select name="item_id" required>
                <option value="">Select Item</option>
                <?php foreach ($items as $item): ?>
                    <option value="<?php echo $item['item_id']; ?>"><?php echo htmlspecialchars($item['brand'] . ' - ' . $item['model']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label><i class="fas fa-sort-numeric-up"></i> Quantity:</label>
                <input type="number" name="qty" required>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-dollar-sign"></i> Unit Cost (VAT Ex):</label>
                <input type="number" name="unitcost_vatex" required>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label><i class="fas fa-dollar-sign"></i> Total Cost (VAT Ex):</label>
                <input type="number" name="totalcost_vatex" required>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-percent"></i> Margin:</label>
                <input type="number" name="margin" required>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label><i class="fas fa-dollar-sign"></i> Unit Sell:</label>
                <input type="number" name="unit_sell" required>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-dollar-sign"></i> Total Sell:</label>
                <input type="number" name="total_sell" required>
            </div>
        </div>
        
        <div class="form-row" style="gap: 10px;">
            <button type="submit" name="add" class="btn btn-primary" style="flex: 1;">
                <i class="fas fa-save"></i> Add Order
            </button>
            <button type="button" class="btn btn-outline" onclick="document.getElementById('addForm').style.display='none'" style="flex: 1;">
                <i class="fas fa-times"></i> Cancel
            </button>
        </div>
    </form>
</div>

<div class="table-container">
    <h3>
        <i class="fas fa-list"></i>
        Orders List
        <?php if ($search_performed): ?>
            <small style="font-size: 0.9rem; color: var(--text-light); margin-left: 10px;">
                (Search results for "<?php echo htmlspecialchars($search_term); ?>")
            </small>
        <?php endif; ?>
    </h3>
    
    <?php if (empty($orders)): ?>
        <div class="empty-state">
            <i class="fas fa-shopping-cart"></i>
            <p>No orders found</p>
            <?php if ($search_performed): ?>
                <p>Try a different search term</p>
            <?php else: ?>
                <p>Click "Add New Order" to create your first order</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Brand</th>
                        <th>Model</th>
                        <th>Quantity</th>
                        <th>Unit Cost</th>
                        <th>Total Cost</th>
                        <th>Margin</th>
                        <th>Unit Sell</th>
                        <th>Total Sell</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                    <tr>
                        <td>#<?php echo $order['order_id']; ?></td>
                        <td><?php echo htmlspecialchars($order['brand']); ?></td>
                        <td><?php echo htmlspecialchars($order['model']); ?></td>
                        <td><span class="status-badge status-active"><?php echo $order['qty']; ?></span></td>
                        <td>$<?php echo number_format($order['unitcost_vatex'], 2); ?></td>
                        <td>$<?php echo number_format($order['totalcost_vatex'], 2); ?></td>
                        <td><?php echo $order['margin']; ?>%</td>
                        <td>$<?php echo number_format($order['unit_sell'], 2); ?></td>
                        <td>$<?php echo number_format($order['total_sell'], 2); ?></td>
                        <td>
                            <div class="action-group">
                                <a href="edit_order.php?id=<?php echo $order['order_id']; ?><?php echo $search_performed ? '&search=' . urlencode($search_term) : ''; ?>" class="btn btn-sm btn-primary">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                                    <?php if ($search_performed): ?>
                                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search_term); ?>">
                                    <?php endif; ?>
                                    <button type="submit" name="delete" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this order?')">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>