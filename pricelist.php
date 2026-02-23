<?php
require_once 'config/database.php';
require_once 'includes/search_functions.php';
include 'includes/header.php';

$database = new Database();
$db = $database->getConnection();

// Handle search
$search_term = $_GET['search'] ?? '';
$brand_filter = $_GET['brand_id'] ?? '';
$system_filter = $_GET['system_id'] ?? '';
$product_filter = $_GET['product_id'] ?? '';
$supplier_filter = $_GET['supplier_id'] ?? '';

$filters = [
    'brand_id' => $brand_filter,
    'system_id' => $system_filter,
    'product_id' => $product_filter,
    'supplier_id' => $supplier_filter
];

$search_performed = !empty($search_term) || !empty($brand_filter) || !empty($system_filter) || 
                    !empty($product_filter) || !empty($supplier_filter);

if ($search_performed) {
    $items = searchPriceList($db, $search_term, $filters);
} else {
    // Fetch all price list items
    $query = "SELECT p.*, 
              s.system, 
              pr.product, 
              sp.subproduct,
              b.brand, 
              sup.supplier
              FROM pricelist_tbl p
              LEFT JOIN system_tbl s ON p.system_id = s.system_id
              LEFT JOIN product_tbl pr ON p.product_id = pr.product_id
              LEFT JOIN subproduct_tbl sp ON p.subproduct_id = sp.subproduct_id
              LEFT JOIN brand_tbl b ON p.brand_id = b.brand_id
              LEFT JOIN supplier_tbl sup ON p.supplier_id = sup.supplier_id
              ORDER BY p.item_id DESC";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Fetch data for dropdowns
$systems = $db->query("SELECT * FROM system_tbl ORDER BY system")->fetchAll(PDO::FETCH_ASSOC);
$products = $db->query("SELECT * FROM product_tbl ORDER BY product")->fetchAll(PDO::FETCH_ASSOC);
$subproducts = $db->query("SELECT * FROM subproduct_tbl ORDER BY subproduct")->fetchAll(PDO::FETCH_ASSOC);
$brands = $db->query("SELECT * FROM brand_tbl ORDER BY brand")->fetchAll(PDO::FETCH_ASSOC);
$suppliers = $db->query("SELECT * FROM supplier_tbl ORDER BY supplier")->fetchAll(PDO::FETCH_ASSOC);

// Initialize error messages
$errors = [];
$form_data = [];

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add'])) {
        // Validate all required fields
        $required_fields = ['system_id', 'product_id', 'subproduct_id', 'brand_id', 'supplier_id', 'model', 'description', 'moq', 'sdp', 'srp', 'msrp', 'year_validity'];
        $all_fields_present = true;
        
        foreach ($required_fields as $field) {
            if (!isset($_POST[$field]) || trim($_POST[$field]) === '') {
                $errors[] = "Field " . ucfirst(str_replace('_', ' ', $field)) . " is required.";
                $all_fields_present = false;
            } else {
                $form_data[$field] = trim($_POST[$field]);
            }
        }
        
        // If all fields are present, proceed with insertion
        if ($all_fields_present) {
            try {
                $query = "INSERT INTO pricelist_tbl (system_id, product_id, subproduct_id, brand_id, supplier_id, 
                          model, description, moq, sdp, srp, msrp, year_validity) 
                          VALUES (:system_id, :product_id, :subproduct_id, :brand_id, :supplier_id, 
                          :model, :description, :moq, :sdp, :srp, :msrp, :year_validity)";
                $stmt = $db->prepare($query);
                
                // Bind parameters
                $stmt->bindParam(':system_id', $_POST['system_id']);
                $stmt->bindParam(':product_id', $_POST['product_id']);
                $stmt->bindParam(':subproduct_id', $_POST['subproduct_id']);
                $stmt->bindParam(':brand_id', $_POST['brand_id']);
                $stmt->bindParam(':supplier_id', $_POST['supplier_id']);
                $stmt->bindParam(':model', $_POST['model']);
                $stmt->bindParam(':description', $_POST['description']);
                $stmt->bindParam(':moq', $_POST['moq']);
                $stmt->bindParam(':sdp', $_POST['sdp']);
                $stmt->bindParam(':srp', $_POST['srp']);
                $stmt->bindParam(':msrp', $_POST['msrp']);
                $stmt->bindParam(':year_validity', $_POST['year_validity']);
                
                if ($stmt->execute()) {
                    $_SESSION['message'] = "Price list item added successfully";
                    $_SESSION['msg_type'] = "success";
                    // Clear form data on success
                    $form_data = [];
                } else {
                    $errors[] = "Failed to add item. Please try again.";
                }
            } catch (PDOException $e) {
                $errors[] = "Database error: " . $e->getMessage();
            }
        }
        
        // If there are errors, store them in session
        if (!empty($errors)) {
            $_SESSION['errors'] = $errors;
            $_SESSION['form_data'] = $form_data;
        }
        
        // Redirect to refresh the page and show errors
        header("Location: pricelist.php" . ($search_performed ? "?" . http_build_query($_GET) : ""));
        exit();
    } elseif (isset($_POST['delete'])) {
        if (isset($_POST['item_id']) && !empty($_POST['item_id'])) {
            $query = "DELETE FROM pricelist_tbl WHERE item_id = :item_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':item_id', $_POST['item_id']);
            if ($stmt->execute()) {
                $_SESSION['message'] = "Item deleted successfully";
                $_SESSION['msg_type'] = "success";
            } else {
                $_SESSION['message'] = "Failed to delete item";
                $_SESSION['msg_type'] = "error";
            }
        }
        header("Location: pricelist.php" . ($search_performed ? "?" . http_build_query($_GET) : ""));
        exit();
    }
}

// Display session messages
$display_message = $_SESSION['message'] ?? '';
$display_msg_type = $_SESSION['msg_type'] ?? '';
unset($_SESSION['message'], $_SESSION['msg_type']);

// Display validation errors
$validation_errors = $_SESSION['errors'] ?? [];
$old_form_data = $_SESSION['form_data'] ?? [];
unset($_SESSION['errors'], $_SESSION['form_data']);
?>

<h2><i class="fas fa-dollar-sign"></i> Price List Management</h2>

<?php if ($display_message): ?>
    <div class="alert alert-<?php echo $display_msg_type; ?>">
        <i class="fas fa-<?php echo $display_msg_type == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
        <?php echo htmlspecialchars($display_message); ?>
    </div>
<?php endif; ?>

<?php if (!empty($validation_errors)): ?>
    <div class="alert alert-error">
        <i class="fas fa-exclamation-triangle"></i>
        <strong>Please fix the following errors:</strong>
        <ul style="margin-top: 10px; margin-left: 20px;">
            <?php foreach ($validation_errors as $error): ?>
                <li><?php echo htmlspecialchars($error); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<!-- Advanced Search Section -->
<div class="search-section">
    <div class="search-header">
        <i class="fas fa-search"></i>
        <h3>Advanced Search</h3>
    </div>
    
    <form method="GET" class="search-bar" id="searchForm">
        <div class="search-input" style="flex: 3;">
            <i class="fas fa-search"></i>
            <input type="text" 
                   name="search" 
                   placeholder="Search by model, description, brand, system..." 
                   value="<?php echo htmlspecialchars($search_term); ?>"
                   autocomplete="off">
        </div>
        
        <button type="submit" class="search-btn">
            <i class="fas fa-search"></i> Search
        </button>
        
        <?php if ($search_performed): ?>
            <a href="pricelist.php" class="reset-btn">
                <i class="fas fa-times"></i> Clear All
            </a>
        <?php endif; ?>
    </form>
    
    <!-- Advanced Filters Toggle -->
    <div class="advanced-toggle" onclick="toggleAdvancedFilters()">
        <i class="fas fa-filter"></i> Advanced Filters
        <i class="fas fa-chevron-down" id="filterArrow"></i>
    </div>
    
    <!-- Advanced Filters -->
    <div class="advanced-filters" id="advancedFilters">
        <div class="filter-row">
            <div class="filter-group">
                <select name="brand_id" class="filter-select" form="searchForm" onchange="this.form.submit()">
                    <option value="">All Brands</option>
                    <?php foreach ($brands as $brand): ?>
                        <option value="<?php echo $brand['brand_id']; ?>" <?php echo $brand_filter == $brand['brand_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($brand['brand']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="filter-group">
                <select name="system_id" class="filter-select" form="searchForm" onchange="this.form.submit()">
                    <option value="">All Systems</option>
                    <?php foreach ($systems as $system): ?>
                        <option value="<?php echo $system['system_id']; ?>" <?php echo $system_filter == $system['system_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($system['system']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="filter-group">
                <select name="product_id" class="filter-select" form="searchForm" onchange="this.form.submit()">
                    <option value="">All Products</option>
                    <?php foreach ($products as $product): ?>
                        <option value="<?php echo $product['product_id']; ?>" <?php echo $product_filter == $product['product_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($product['product']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="filter-group">
                <select name="supplier_id" class="filter-select" form="searchForm" onchange="this.form.submit()">
                    <option value="">All Suppliers</option>
                    <?php foreach ($suppliers as $supplier): ?>
                        <option value="<?php echo $supplier['supplier_id']; ?>" <?php echo $supplier_filter == $supplier['supplier_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($supplier['supplier']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>
    
    <!-- Active Filters Display -->
    <?php if ($search_performed): ?>
        <div class="quick-filters" style="margin-top: 1rem;">
            <?php if (!empty($search_term)): ?>
                <span class="filter-badge active">
                    <i class="fas fa-search"></i> Search: "<?php echo htmlspecialchars($search_term); ?>"
                </span>
            <?php endif; ?>
            <?php if ($brand_filter): ?>
                <?php 
                $brand_name = '';
                foreach ($brands as $b) { if ($b['brand_id'] == $brand_filter) { $brand_name = $b['brand']; break; } }
                ?>
                <span class="filter-badge active">
                    <i class="fas fa-tag"></i> Brand: <?php echo htmlspecialchars($brand_name); ?>
                </span>
            <?php endif; ?>
            <?php if ($system_filter): ?>
                <?php 
                $system_name = '';
                foreach ($systems as $s) { if ($s['system_id'] == $system_filter) { $system_name = $s['system']; break; } }
                ?>
                <span class="filter-badge active">
                    <i class="fas fa-microchip"></i> System: <?php echo htmlspecialchars($system_name); ?>
                </span>
            <?php endif; ?>
            <?php if ($product_filter): ?>
                <?php 
                $product_name = '';
                foreach ($products as $p) { if ($p['product_id'] == $product_filter) { $product_name = $p['product']; break; } }
                ?>
                <span class="filter-badge active">
                    <i class="fas fa-cube"></i> Product: <?php echo htmlspecialchars($product_name); ?>
                </span>
            <?php endif; ?>
            <?php if ($supplier_filter): ?>
                <?php 
                $supplier_name = '';
                foreach ($suppliers as $s) { if ($s['supplier_id'] == $supplier_filter) { $supplier_name = $s['supplier']; break; } }
                ?>
                <span class="filter-badge active">
                    <i class="fas fa-truck"></i> Supplier: <?php echo htmlspecialchars($supplier_name); ?>
                </span>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php if ($search_performed): ?>
    <?php displaySearchResultsCount(count($items)); ?>
<?php endif; ?>

<button class="btn btn-primary" onclick="document.getElementById('addForm').style.display='block'">
    <i class="fas fa-plus"></i> Add New Item
</button>

<!-- Add Form -->
<div id="addForm" style="display:none;" class="form-container">
    <h3><i class="fas fa-plus-circle"></i> Add New Price List Item</h3>
    <form method="POST" onsubmit="return validateForm()">
        <?php if ($search_performed): ?>
            <?php foreach ($_GET as $key => $value): ?>
                <input type="hidden" name="<?php echo htmlspecialchars($key); ?>" value="<?php echo htmlspecialchars($value); ?>">
            <?php endforeach; ?>
        <?php endif; ?>
        
        <div class="form-row">
            <div class="form-group">
                <label><i class="fas fa-microchip"></i> System: <span style="color: red;">*</span></label>
                <select name="system_id" id="system_id" required>
                    <option value="">-- Select System --</option>
                    <?php foreach ($systems as $system): ?>
                        <option value="<?php echo $system['system_id']; ?>" <?php echo (isset($old_form_data['system_id']) && $old_form_data['system_id'] == $system['system_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($system['system']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-cube"></i> Product: <span style="color: red;">*</span></label>
                <select name="product_id" id="product_id" required>
                    <option value="">-- Select Product --</option>
                    <?php foreach ($products as $product): ?>
                        <option value="<?php echo $product['product_id']; ?>" <?php echo (isset($old_form_data['product_id']) && $old_form_data['product_id'] == $product['product_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($product['product']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label><i class="fas fa-cubes"></i> Sub Product: <span style="color: red;">*</span></label>
                <select name="subproduct_id" id="subproduct_id" required>
                    <option value="">-- Select Sub Product --</option>
                    <?php foreach ($subproducts as $subproduct): ?>
                        <option value="<?php echo $subproduct['subproduct_id']; ?>" <?php echo (isset($old_form_data['subproduct_id']) && $old_form_data['subproduct_id'] == $subproduct['subproduct_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($subproduct['subproduct']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-tag"></i> Brand: <span style="color: red;">*</span></label>
                <select name="brand_id" id="brand_id" required>
                    <option value="">-- Select Brand --</option>
                    <?php foreach ($brands as $brand): ?>
                        <option value="<?php echo $brand['brand_id']; ?>" <?php echo (isset($old_form_data['brand_id']) && $old_form_data['brand_id'] == $brand['brand_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($brand['brand']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label><i class="fas fa-truck"></i> Supplier: <span style="color: red;">*</span></label>
                <select name="supplier_id" id="supplier_id" required>
                    <option value="">-- Select Supplier --</option>
                    <?php foreach ($suppliers as $supplier): ?>
                        <option value="<?php echo $supplier['supplier_id']; ?>" <?php echo (isset($old_form_data['supplier_id']) && $old_form_data['supplier_id'] == $supplier['supplier_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($supplier['supplier']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-barcode"></i> Model: <span style="color: red;">*</span></label>
                <input type="text" name="model" id="model" required placeholder="Enter model number" value="<?php echo isset($old_form_data['model']) ? htmlspecialchars($old_form_data['model']) : ''; ?>">
            </div>
        </div>
        
        <div class="form-group">
            <label><i class="fas fa-align-left"></i> Description: <span style="color: red;">*</span></label>
            <textarea name="description" id="description" rows="3" required placeholder="Enter item description"><?php echo isset($old_form_data['description']) ? htmlspecialchars($old_form_data['description']) : ''; ?></textarea>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label><i class="fas fa-sort-numeric-up"></i> MOQ: <span style="color: red;">*</span></label>
                <input type="number" name="moq" id="moq" required placeholder="Minimum Order Quantity" value="<?php echo isset($old_form_data['moq']) ? htmlspecialchars($old_form_data['moq']) : ''; ?>">
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-dollar-sign"></i> SDP: <span style="color: red;">*</span></label>
                <input type="number" name="sdp" id="sdp" required placeholder="Supplier Delivery Price" value="<?php echo isset($old_form_data['sdp']) ? htmlspecialchars($old_form_data['sdp']) : ''; ?>">
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label><i class="fas fa-dollar-sign"></i> SRP: <span style="color: red;">*</span></label>
                <input type="number" name="srp" id="srp" required placeholder="Suggested Retail Price" value="<?php echo isset($old_form_data['srp']) ? htmlspecialchars($old_form_data['srp']) : ''; ?>">
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-dollar-sign"></i> MSRP: <span style="color: red;">*</span></label>
                <input type="number" name="msrp" id="msrp" required placeholder="Manufacturer SRP" value="<?php echo isset($old_form_data['msrp']) ? htmlspecialchars($old_form_data['msrp']) : ''; ?>">
            </div>
        </div>
        
        <div class="form-group">
            <label><i class="fas fa-calendar"></i> Year Validity: <span style="color: red;">*</span></label>
            <input type="datetime-local" name="year_validity" id="year_validity" required value="<?php echo isset($old_form_data['year_validity']) ? htmlspecialchars($old_form_data['year_validity']) : ''; ?>">
        </div>
        
        <div class="form-row" style="gap: 10px;">
            <button type="submit" name="add" class="btn btn-primary" style="flex: 1;">
                <i class="fas fa-save"></i> Add Item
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
        Price List Items
        <?php if ($search_performed): ?>
            <small style="font-size: 0.9rem; color: var(--text-light); margin-left: 10px;">
                (Filtered results)
            </small>
        <?php endif; ?>
    </h3>
    
    <?php if (empty($items)): ?>
        <div class="empty-state">
            <i class="fas fa-dollar-sign"></i>
            <p>No price list items found</p>
            <?php if ($search_performed): ?>
                <p>Try different search criteria</p>
                <a href="pricelist.php" class="btn btn-primary" style="margin-top: 1rem;">
                    <i class="fas fa-times"></i> Clear Filters
                </a>
            <?php else: ?>
                <p>Click "Add New Item" to create your first price list item</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Brand</th>
                        <th>Product</th>
                        <th>System</th>
                        <th>Model</th>
                        <th>MOQ</th>
                        <th>SRP</th>
                        <th>Validity</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                    <tr>
                        <td>#<?php echo $item['item_id']; ?></td>
                        <td><?php echo htmlspecialchars($item['brand']); ?></td>
                        <td><?php echo htmlspecialchars($item['product']); ?></td>
                        <td><?php echo htmlspecialchars($item['system']); ?></td>
                        <td><?php echo htmlspecialchars($item['model']); ?></td>
                        <td><?php echo $item['moq']; ?></td>
                        <td>$<?php echo number_format($item['srp'], 2); ?></td>
                        <td><?php echo date('Y-m-d', strtotime($item['year_validity'])); ?></td>
                        <td>
                            <div class="action-group">
                                <a href="edit_pricelist.php?id=<?php echo $item['item_id']; ?><?php echo $search_performed ? '&' . http_build_query($_GET) : ''; ?>" class="btn btn-sm btn-primary">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this item?')">
                                    <input type="hidden" name="item_id" value="<?php echo $item['item_id']; ?>">
                                    <?php if ($search_performed): ?>
                                        <?php foreach ($_GET as $key => $value): ?>
                                            <input type="hidden" name="<?php echo htmlspecialchars($key); ?>" value="<?php echo htmlspecialchars($value); ?>">
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                    <button type="submit" name="delete" class="btn btn-sm btn-danger">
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
        
        <!-- Results summary -->
        <div style="margin-top: 1rem; padding: 1rem; background: #f8fafc; border-radius: var(--radius); text-align: center; color: var(--text-light);">
            <i class="fas fa-list"></i> Showing <strong><?php echo count($items); ?></strong> items
            <?php if ($search_performed): ?>
                | <a href="pricelist.php" style="color: var(--primary);">View all items</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<script>
function toggleAdvancedFilters() {
    const filters = document.getElementById('advancedFilters');
    const arrow = document.getElementById('filterArrow');
    filters.classList.toggle('show');
    if (filters.classList.contains('show')) {
        arrow.classList.remove('fa-chevron-down');
        arrow.classList.add('fa-chevron-up');
    } else {
        arrow.classList.remove('fa-chevron-up');
        arrow.classList.add('fa-chevron-down');
    }
}

// Client-side form validation
function validateForm() {
    const requiredFields = [
        'system_id', 'product_id', 'subproduct_id', 'brand_id', 
        'supplier_id', 'model', 'description', 'moq', 'sdp', 'srp', 'msrp', 'year_validity'
    ];
    
    for (let field of requiredFields) {
        const element = document.getElementById(field);
        if (!element || !element.value) {
            alert('Please fill in all required fields');
            if (element) element.focus();
            return false;
        }
    }
    
    return true;
}

// Show advanced filters if any filter is active
<?php if (!empty($brand_filter) || !empty($system_filter) || !empty($product_filter) || !empty($supplier_filter)): ?>
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('advancedFilters').classList.add('show');
    document.getElementById('filterArrow').classList.remove('fa-chevron-down');
    document.getElementById('filterArrow').classList.add('fa-chevron-up');
});
<?php endif; ?>

// Auto-hide add form if there are errors
<?php if (!empty($validation_errors)): ?>
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('addForm').style.display = 'block';
});
<?php endif; ?>
</script>

<?php include 'includes/footer.php'; ?>