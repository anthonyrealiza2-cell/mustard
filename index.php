<?php
require_once 'config/database.php';
include 'includes/header.php';

$database = new Database();
$db = $database->getConnection();

// Get counts for dashboard
$tables = ['group_tbl', 'brand_tbl', 'system_tbl', 'product_tbl', 'subproduct_tbl', 'supplier_tbl', 'pricelist_tbl', 'orderlist_tbl'];
$counts = [];

foreach ($tables as $table) {
    $query = "SELECT COUNT(*) as count FROM " . $table;
    $stmt = $db->prepare($query);
    $stmt->execute();
    $counts[$table] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
}

// Get recent orders
$recent_orders = $db->query("
    SELECT o.*, p.model, b.brand 
    FROM orderlist_tbl o
    LEFT JOIN pricelist_tbl p ON o.item_id = p.item_id
    LEFT JOIN brand_tbl b ON p.brand_id = b.brand_id
    ORDER BY o.order_id DESC LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-layer-group"></i>
        </div>
        <div class="stat-content">
            <h3>Groups</h3>
            <div class="number"><?php echo $counts['group_tbl']; ?></div>
            <div class="trend"><i class="fas fa-arrow-up"></i> +2 this month</div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-tag"></i>
        </div>
        <div class="stat-content">
            <h3>Brands</h3>
            <div class="number"><?php echo $counts['brand_tbl']; ?></div>
            <div class="trend"><i class="fas fa-arrow-up"></i> +5 this month</div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-microchip"></i>
        </div>
        <div class="stat-content">
            <h3>Systems</h3>
            <div class="number"><?php echo $counts['system_tbl']; ?></div>
            <div class="trend"><i class="fas fa-arrow-up"></i> +3 this month</div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-cube"></i>
        </div>
        <div class="stat-content">
            <h3>Products</h3>
            <div class="number"><?php echo $counts['product_tbl']; ?></div>
            <div class="trend"><i class="fas fa-arrow-up"></i> +12 this month</div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-cubes"></i>
        </div>
        <div class="stat-content">
            <h3>Sub Products</h3>
            <div class="number"><?php echo $counts['subproduct_tbl']; ?></div>
            <div class="trend"><i class="fas fa-arrow-up"></i> +8 this month</div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-truck"></i>
        </div>
        <div class="stat-content">
            <h3>Suppliers</h3>
            <div class="number"><?php echo $counts['supplier_tbl']; ?></div>
            <div class="trend"><i class="fas fa-arrow-up"></i> +4 this month</div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-dollar-sign"></i>
        </div>
        <div class="stat-content">
            <h3>Price List Items</h3>
            <div class="number"><?php echo $counts['pricelist_tbl']; ?></div>
            <div class="trend"><i class="fas fa-arrow-up"></i> +25 this month</div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-shopping-cart"></i>
        </div>
        <div class="stat-content">
            <h3>Orders</h3>
            <div class="number"><?php echo $counts['orderlist_tbl']; ?></div>
            <div class="trend"><i class="fas fa-arrow-up"></i> +15 this month</div>
        </div>
    </div>
</div>

<div class="table-container">
    <h3>
        <i class="fas fa-clock"></i>
        Recent Orders
    </h3>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Brand</th>
                    <th>Model</th>
                    <th>Quantity</th>
                    <th>Total Cost</th>
                    <th>Total Sell</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recent_orders)): ?>
                <tr>
                    <td colspan="7" style="text-align: center; padding: 2rem;">
                        <div class="empty-state">
                            <i class="fas fa-shopping-cart"></i>
                            <p>No orders yet</p>
                            <a href="orders.php" class="btn btn-primary">Add your first order</a>
                        </div>
                    </td>
                </tr>
                <?php else: ?>
                    <?php foreach ($recent_orders as $order): ?>
                    <tr>
                        <td>#<?php echo $order['order_id']; ?></td>
                        <td><?php echo htmlspecialchars($order['brand']); ?></td>
                        <td><?php echo htmlspecialchars($order['model']); ?></td>
                        <td><?php echo $order['qty']; ?></td>
                        <td>$<?php echo number_format($order['totalcost_vatex'], 2); ?></td>
                        <td>$<?php echo number_format($order['total_sell'], 2); ?></td>
                        <td><span class="status-badge status-active">Completed</span></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>