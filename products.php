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
    $products = searchProducts($db, $search_term);
} else {
    // Fetch all products
    $query = "SELECT * FROM product_tbl ORDER BY product_id";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Handle CRUD operations (same as before)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add'])) {
        $query = "INSERT INTO product_tbl (product) VALUES (:product)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':product', $_POST['product']);
        if ($stmt->execute()) {
            $_SESSION['message'] = "Product added successfully";
            $_SESSION['msg_type'] = "success";
        }
    } elseif (isset($_POST['edit'])) {
        $query = "UPDATE product_tbl SET product = :product WHERE product_id = :product_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':product', $_POST['product']);
        $stmt->bindParam(':product_id', $_POST['product_id']);
        if ($stmt->execute()) {
            $_SESSION['message'] = "Product updated successfully";
            $_SESSION['msg_type'] = "success";
        }
    } elseif (isset($_POST['delete'])) {
        // Check if product is used in pricelist
        $check = $db->prepare("SELECT COUNT(*) as count FROM pricelist_tbl WHERE product_id = :product_id");
        $check->bindParam(':product_id', $_POST['product_id']);
        $check->execute();
        $result = $check->fetch(PDO::FETCH_ASSOC);
        
        if ($result['count'] > 0) {
            $_SESSION['message'] = "Cannot delete product. It is used in price list.";
            $_SESSION['msg_type'] = "error";
        } else {
            $query = "DELETE FROM product_tbl WHERE product_id = :product_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':product_id', $_POST['product_id']);
            if ($stmt->execute()) {
                $_SESSION['message'] = "Product deleted successfully";
                $_SESSION['msg_type'] = "success";
            }
        }
    }
    header("Location: products.php" . ($search_performed ? "?search=" . urlencode($search_term) : ""));
    exit();
}
?>

<h2><i class="fas fa-cube"></i> Manage Products</h2>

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
        <h3>Search Products</h3>
    </div>
    
    <form method="GET" class="search-bar">
        <div class="search-input">
            <i class="fas fa-search"></i>
            <input type="text" 
                   name="search" 
                   placeholder="Search by product name..." 
                   value="<?php echo htmlspecialchars($search_term); ?>"
                   autocomplete="off">
        </div>
        <button type="submit" class="search-btn">
            <i class="fas fa-search"></i> Search
        </button>
        <?php if ($search_performed): ?>
            <a href="products.php" class="reset-btn">
                <i class="fas fa-times"></i> Clear
            </a>
        <?php endif; ?>
    </form>
</div>

<?php if ($search_performed): ?>
    <?php displaySearchResultsCount(count($products)); ?>
<?php endif; ?>

<div class="form-container">
    <h3><i class="fas fa-plus-circle"></i> Add New Product</h3>
    <form method="POST">
        <div class="form-group">
            <label><i class="fas fa-cube"></i> Product Name:</label>
            <input type="text" name="product" required placeholder="Enter product name">
        </div>
        <button type="submit" name="add" class="btn btn-primary">
            <i class="fas fa-plus"></i> Add Product
        </button>
    </form>
</div>

<div class="table-container">
    <h3>
        <i class="fas fa-list"></i>
        Products List
        <?php if ($search_performed): ?>
            <small style="font-size: 0.9rem; color: var(--text-light); margin-left: 10px;">
                (Search results for "<?php echo htmlspecialchars($search_term); ?>")
            </small>
        <?php endif; ?>
    </h3>
    
    <?php if (empty($products)): ?>
        <div class="empty-state">
            <i class="fas fa-cube"></i>
            <p>No products found</p>
            <?php if ($search_performed): ?>
                <p>Try a different search term</p>
            <?php else: ?>
                <p>Click "Add Product" to create your first product</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Product Name</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $product): ?>
                    <tr>
                        <td>#<?php echo $product['product_id']; ?></td>
                        <td><?php echo htmlspecialchars($product['product']); ?></td>
                        <td>
                            <div class="action-group">
                                <button class="btn btn-sm btn-primary" onclick="editProduct(<?php echo $product['product_id']; ?>, '<?php echo htmlspecialchars($product['product']); ?>')">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="product_id" value="<?php echo $product['product_id']; ?>">
                                    <?php if ($search_performed): ?>
                                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search_term); ?>">
                                    <?php endif; ?>
                                    <button type="submit" name="delete" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this product?')">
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

<!-- Edit Modal -->
<div id="editProductModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-edit"></i> Edit Product</h3>
            <button class="modal-close" onclick="closeProductModal()">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="product_id" id="edit_product_id">
            <?php if ($search_performed): ?>
                <input type="hidden" name="search" value="<?php echo htmlspecialchars($search_term); ?>">
            <?php endif; ?>
            
            <div class="form-group">
                <label><i class="fas fa-cube"></i> Product Name:</label>
                <input type="text" name="product" id="edit_product_name" required placeholder="Enter product name">
            </div>
            
            <div class="form-row" style="display: flex; gap: 10px; margin-top: 20px;">
                <button type="submit" name="edit" class="btn btn-primary" style="flex: 1;">
                    <i class="fas fa-save"></i> Update Product
                </button>
                <button type="button" class="btn btn-outline" onclick="closeProductModal()" style="flex: 1;">
                    <i class="fas fa-times"></i> Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function editProduct(id, name) {
    document.getElementById('edit_product_id').value = id;
    document.getElementById('edit_product_name').value = name;
    document.getElementById('editProductModal').classList.add('active');
}

function closeProductModal() {
    document.getElementById('editProductModal').classList.remove('active');
}
</script>

<?php include 'includes/footer.php'; ?>