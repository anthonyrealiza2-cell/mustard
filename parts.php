<?php
require_once 'config/database.php';
require_once 'includes/search_functions.php';
include 'includes/header.php';

$database = new Database();
$db = $database->getConnection();

// Handle search
$search_term = $_GET['search'] ?? '';
$category_filter = $_GET['category'] ?? '';
$status_filter = $_GET['status'] ?? '';
$supplier_filter = $_GET['supplier_id'] ?? '';

$filters = [
    'category' => $category_filter,
    'status' => $status_filter,
    'supplier_id' => $supplier_filter
];

$search_performed = !empty($search_term) || !empty($category_filter) || !empty($status_filter) || !empty($supplier_filter);

if ($search_performed) {
    $parts = searchParts($db, $search_term, $filters);
} else {
    // Fetch all parts
    $query = "SELECT p.*, s.supplier 
              FROM parts_tbl p
              LEFT JOIN supplier_tbl s ON p.supplier_id = s.supplier_id
              ORDER BY p.part_id DESC";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $parts = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Fetch suppliers for dropdown
$suppliers = $db->query("SELECT supplier_id, supplier FROM supplier_tbl ORDER BY supplier")->fetchAll(PDO::FETCH_ASSOC);

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $errors = [];
    $form_data = [];
    
    if (isset($_POST['add'])) {
        // Validate required fields
        $required = ['part_code', 'part_name', 'category', 'unit', 'unit_cost'];
        foreach ($required as $field) {
            if (empty($_POST[$field])) {
                $errors[] = ucfirst(str_replace('_', ' ', $field)) . ' is required';
            } else {
                $form_data[$field] = $_POST[$field];
            }
        }
        
        if (empty($errors)) {
            try {
                $query = "INSERT INTO parts_tbl 
                         (part_code, part_name, part_number, category, description, unit, unit_cost, 
                          stock_quantity, reorder_level, supplier_id, compatible_devices, location, status) 
                         VALUES 
                         (:part_code, :part_name, :part_number, :category, :description, :unit, :unit_cost,
                          :stock_quantity, :reorder_level, :supplier_id, :compatible_devices, :location, :status)";
                
                $stmt = $db->prepare($query);
                $stmt->bindParam(':part_code', $_POST['part_code']);
                $stmt->bindParam(':part_name', $_POST['part_name']);
                $stmt->bindParam(':part_number', $_POST['part_number']);
                $stmt->bindParam(':category', $_POST['category']);
                $stmt->bindParam(':description', $_POST['description']);
                $stmt->bindParam(':unit', $_POST['unit']);
                $stmt->bindParam(':unit_cost', $_POST['unit_cost']);
                $stmt->bindParam(':stock_quantity', $_POST['stock_quantity']);
                $stmt->bindParam(':reorder_level', $_POST['reorder_level']);
                $stmt->bindParam(':supplier_id', $_POST['supplier_id']);
                $stmt->bindParam(':compatible_devices', $_POST['compatible_devices']);
                $stmt->bindParam(':location', $_POST['location']);
                $stmt->bindParam(':status', $_POST['status']);
                
                if ($stmt->execute()) {
                    $_SESSION['message'] = "Part added successfully";
                    $_SESSION['msg_type'] = "success";
                }
            } catch (PDOException $e) {
                if ($e->errorInfo[1] == 1062) {
                    $errors[] = "Part code already exists";
                } else {
                    $errors[] = "Database error: " . $e->getMessage();
                }
            }
        }
        
        if (!empty($errors)) {
            $_SESSION['errors'] = $errors;
            $_SESSION['form_data'] = $form_data;
        }
        
        header("Location: parts.php" . ($search_performed ? "?" . http_build_query($_GET) : ""));
        exit();
    }
    
    elseif (isset($_POST['edit'])) {
        $query = "UPDATE parts_tbl SET 
                  part_code = :part_code,
                  part_name = :part_name,
                  part_number = :part_number,
                  category = :category,
                  description = :description,
                  unit = :unit,
                  unit_cost = :unit_cost,
                  stock_quantity = :stock_quantity,
                  reorder_level = :reorder_level,
                  supplier_id = :supplier_id,
                  compatible_devices = :compatible_devices,
                  location = :location,
                  status = :status
                  WHERE part_id = :part_id";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':part_code', $_POST['part_code']);
        $stmt->bindParam(':part_name', $_POST['part_name']);
        $stmt->bindParam(':part_number', $_POST['part_number']);
        $stmt->bindParam(':category', $_POST['category']);
        $stmt->bindParam(':description', $_POST['description']);
        $stmt->bindParam(':unit', $_POST['unit']);
        $stmt->bindParam(':unit_cost', $_POST['unit_cost']);
        $stmt->bindParam(':stock_quantity', $_POST['stock_quantity']);
        $stmt->bindParam(':reorder_level', $_POST['reorder_level']);
        $stmt->bindParam(':supplier_id', $_POST['supplier_id']);
        $stmt->bindParam(':compatible_devices', $_POST['compatible_devices']);
        $stmt->bindParam(':location', $_POST['location']);
        $stmt->bindParam(':status', $_POST['status']);
        $stmt->bindParam(':part_id', $_POST['part_id']);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = "Part updated successfully";
            $_SESSION['msg_type'] = "success";
        } else {
            $_SESSION['message'] = "Error updating part";
            $_SESSION['msg_type'] = "error";
        }
        
        header("Location: parts.php" . ($search_performed ? "?" . http_build_query($_GET) : ""));
        exit();
    }
    
    elseif (isset($_POST['delete'])) {
        $query = "DELETE FROM parts_tbl WHERE part_id = :part_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':part_id', $_POST['part_id']);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = "Part deleted successfully";
            $_SESSION['msg_type'] = "success";
        } else {
            $_SESSION['message'] = "Error deleting part";
            $_SESSION['msg_type'] = "error";
        }
        
        header("Location: parts.php" . ($search_performed ? "?" . http_build_query($_GET) : ""));
        exit();
    }
}

// Display messages
$display_message = $_SESSION['message'] ?? '';
$display_msg_type = $_SESSION['msg_type'] ?? '';
unset($_SESSION['message'], $_SESSION['msg_type']);

$validation_errors = $_SESSION['errors'] ?? [];
$old_form_data = $_SESSION['form_data'] ?? [];
unset($_SESSION['errors'], $_SESSION['form_data']);
?>

<h2><i class="fas fa-cogs"></i> Parts Management</h2>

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

<!-- Search Section -->
<div class="search-section">
    <div class="search-header">
        <i class="fas fa-search"></i>
        <h3>Search Parts</h3>
    </div>
    
    <form method="GET" class="search-bar" id="searchForm">
        <div class="search-input" style="flex: 2;">
            <i class="fas fa-search"></i>
            <input type="text" 
                   name="search" 
                   placeholder="Search by code, name, part number, description..." 
                   value="<?php echo htmlspecialchars($search_term); ?>">
        </div>
        
        <div class="filter-group">
            <select name="category" class="filter-select" onchange="this.form.submit()">
                <option value="">All Categories</option>
                <option value="ELECTRICAL" <?php echo $category_filter == 'ELECTRICAL' ? 'selected' : ''; ?>>Electrical</option>
                <option value="MECHANICAL" <?php echo $category_filter == 'MECHANICAL' ? 'selected' : ''; ?>>Mechanical</option>
                <option value="ELECTRONIC" <?php echo $category_filter == 'ELECTRONIC' ? 'selected' : ''; ?>>Electronic</option>
                <option value="HYDRAULIC" <?php echo $category_filter == 'HYDRAULIC' ? 'selected' : ''; ?>>Hydraulic</option>
                <option value="PNEUMATIC" <?php echo $category_filter == 'PNEUMATIC' ? 'selected' : ''; ?>>Pneumatic</option>
            </select>
        </div>
        
        <div class="filter-group">
            <select name="status" class="filter-select" onchange="this.form.submit()">
                <option value="">All Status</option>
                <option value="IN STOCK" <?php echo $status_filter == 'IN STOCK' ? 'selected' : ''; ?>>In Stock</option>
                <option value="LOW STOCK" <?php echo $status_filter == 'LOW STOCK' ? 'selected' : ''; ?>>Low Stock</option>
                <option value="OUT OF STOCK" <?php echo $status_filter == 'OUT OF STOCK' ? 'selected' : ''; ?>>Out of Stock</option>
                <option value="DISCONTINUED" <?php echo $status_filter == 'DISCONTINUED' ? 'selected' : ''; ?>>Discontinued</option>
            </select>
        </div>
        
        <button type="submit" class="search-btn">
            <i class="fas fa-search"></i> Search
        </button>
        
        <?php if ($search_performed): ?>
            <a href="parts.php" class="reset-btn">
                <i class="fas fa-times"></i> Clear
            </a>
        <?php endif; ?>
    </form>
    
    <!-- Advanced Filters Toggle -->
    <div class="advanced-toggle" onclick="toggleAdvancedFilters()">
        <i class="fas fa-filter"></i> More Filters
        <i class="fas fa-chevron-down" id="filterArrow"></i>
    </div>
    
    <!-- Advanced Filters -->
    <div class="advanced-filters" id="advancedFilters">
        <div class="filter-row">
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
            <?php if ($category_filter): ?>
                <span class="filter-badge active">
                    <i class="fas fa-layer-group"></i> Category: <?php echo $category_filter; ?>
                </span>
            <?php endif; ?>
            <?php if ($status_filter): ?>
                <span class="filter-badge active">
                    <i class="fas fa-info-circle"></i> Status: <?php echo $status_filter; ?>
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
    <?php displaySearchResultsCount(count($parts)); ?>
<?php endif; ?>

<!-- Add Button -->
<button class="btn btn-primary" onclick="document.getElementById('addModal').classList.add('active')">
    <i class="fas fa-plus"></i> Add New Part
</button>

<!-- Parts Table -->
<div class="table-container">
    <h3>
        <i class="fas fa-list"></i>
        Parts List
        <?php if ($search_performed): ?>
            <small style="font-size: 0.9rem; color: var(--text-light); margin-left: 10px;">
                (Filtered results)
            </small>
        <?php endif; ?>
    </h3>
    
    <?php if (empty($parts)): ?>
        <div class="empty-state">
            <i class="fas fa-cogs"></i>
            <p>No parts found</p>
            <?php if ($search_performed): ?>
                <p>Try different search criteria</p>
                <a href="parts.php" class="btn btn-primary">Clear Filters</a>
            <?php else: ?>
                <p>Click "Add New Part" to create your first part</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Name</th>
                        <th>Part Number</th>
                        <th>Category</th>
                        <th>Unit</th>
                        <th>Unit Cost</th>
                        <th>Stock</th>
                        <th>Location</th>
                        <th>Supplier</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($parts as $part): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($part['part_code']); ?></strong></td>
                        <td><?php echo htmlspecialchars($part['part_name']); ?></td>
                        <td><?php echo htmlspecialchars($part['part_number'] ?? 'N/A'); ?></td>
                        <td>
                            <span class="status-badge <?php 
                                echo $part['category'] == 'ELECTRICAL' ? 'status-warning' : 
                                    ($part['category'] == 'MECHANICAL' ? 'status-info' : 
                                    ($part['category'] == 'ELECTRONIC' ? 'status-primary' : 
                                    ($part['category'] == 'HYDRAULIC' ? 'status-active' : 'status-success'))); ?>">
                                <?php echo $part['category']; ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($part['unit']); ?></td>
                        <td>₱<?php echo number_format($part['unit_cost'], 2); ?></td>
                        <td>
                            <?php 
                            $stock_class = '';
                            if ($part['stock_quantity'] <= 0) {
                                $stock_class = 'status-danger';
                            } elseif ($part['stock_quantity'] <= $part['reorder_level']) {
                                $stock_class = 'status-warning';
                            } else {
                                $stock_class = 'status-success';
                            }
                            ?>
                            <span class="status-badge <?php echo $stock_class; ?>">
                                <?php echo $part['stock_quantity']; ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($part['location'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($part['supplier'] ?? 'N/A'); ?></td>
                        <td>
                            <span class="status-badge <?php 
                                echo $part['status'] == 'IN STOCK' ? 'status-success' : 
                                    ($part['status'] == 'LOW STOCK' ? 'status-warning' : 
                                    ($part['status'] == 'OUT OF STOCK' ? 'status-danger' : 'status-inactive')); ?>">
                                <?php echo $part['status']; ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-group">
                                <button class="btn btn-sm btn-primary" onclick="editPart(<?php echo htmlspecialchars(json_encode($part)); ?>)">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn btn-sm btn-info" onclick="viewPart(<?php echo htmlspecialchars(json_encode($part)); ?>)">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this part?')">
                                    <input type="hidden" name="part_id" value="<?php echo $part['part_id']; ?>">
                                    <?php if ($search_performed): ?>
                                        <?php foreach ($_GET as $key => $value): ?>
                                            <input type="hidden" name="<?php echo htmlspecialchars($key); ?>" value="<?php echo htmlspecialchars($value); ?>">
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                    <button type="submit" name="delete" class="btn btn-sm btn-danger">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Results Summary -->
        <div style="margin-top: 1rem; padding: 1rem; background: #f8fafc; border-radius: var(--radius); text-align: center; color: var(--text-light);">
            <i class="fas fa-list"></i> Showing <strong><?php echo count($parts); ?></strong> parts
            <?php if ($search_performed): ?>
                | <a href="parts.php" style="color: var(--primary);">View all parts</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Add Modal -->
<div id="addModal" class="modal">
    <div class="modal-content" style="max-width: 700px;">
        <div class="modal-header">
            <h3><i class="fas fa-plus-circle"></i> Add New Part</h3>
            <button class="modal-close" onclick="document.getElementById('addModal').classList.remove('active')">&times;</button>
        </div>
        <form method="POST">
            <?php if ($search_performed): ?>
                <?php foreach ($_GET as $key => $value): ?>
                    <input type="hidden" name="<?php echo htmlspecialchars($key); ?>" value="<?php echo htmlspecialchars($value); ?>">
                <?php endforeach; ?>
            <?php endif; ?>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-barcode"></i> Part Code *</label>
                    <input type="text" name="part_code" required value="<?php echo isset($old_form_data['part_code']) ? htmlspecialchars($old_form_data['part_code']) : ''; ?>" placeholder="e.g., PART-001">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Part Name *</label>
                    <input type="text" name="part_name" required value="<?php echo isset($old_form_data['part_name']) ? htmlspecialchars($old_form_data['part_name']) : ''; ?>" placeholder="e.g., Motor Bearing">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-hashtag"></i> Part Number</label>
                    <input type="text" name="part_number" value="<?php echo isset($old_form_data['part_number']) ? htmlspecialchars($old_form_data['part_number']) : ''; ?>" placeholder="e.g., MB-1234">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-layer-group"></i> Category *</label>
                    <select name="category" required>
                        <option value="">Select Category</option>
                        <option value="ELECTRICAL" <?php echo (isset($old_form_data['category']) && $old_form_data['category'] == 'ELECTRICAL') ? 'selected' : ''; ?>>Electrical</option>
                        <option value="MECHANICAL" <?php echo (isset($old_form_data['category']) && $old_form_data['category'] == 'MECHANICAL') ? 'selected' : ''; ?>>Mechanical</option>
                        <option value="ELECTRONIC" <?php echo (isset($old_form_data['category']) && $old_form_data['category'] == 'ELECTRONIC') ? 'selected' : ''; ?>>Electronic</option>
                        <option value="HYDRAULIC" <?php echo (isset($old_form_data['category']) && $old_form_data['category'] == 'HYDRAULIC') ? 'selected' : ''; ?>>Hydraulic</option>
                        <option value="PNEUMATIC" <?php echo (isset($old_form_data['category']) && $old_form_data['category'] == 'PNEUMATIC') ? 'selected' : ''; ?>>Pneumatic</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-balance-scale"></i> Unit *</label>
                    <input type="text" name="unit" required placeholder="pcs, set, box, meter..." value="<?php echo isset($old_form_data['unit']) ? htmlspecialchars($old_form_data['unit']) : ''; ?>">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-dollar-sign"></i> Unit Cost *</label>
                    <input type="number" step="0.01" name="unit_cost" required value="<?php echo isset($old_form_data['unit_cost']) ? htmlspecialchars($old_form_data['unit_cost']) : ''; ?>" placeholder="0.00">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-cubes"></i> Stock Quantity</label>
                    <input type="number" name="stock_quantity" value="<?php echo isset($old_form_data['stock_quantity']) ? htmlspecialchars($old_form_data['stock_quantity']) : '0'; ?>" placeholder="0">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-exclamation-triangle"></i> Reorder Level</label>
                    <input type="number" name="reorder_level" value="<?php echo isset($old_form_data['reorder_level']) ? htmlspecialchars($old_form_data['reorder_level']) : '5'; ?>" placeholder="5">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-truck"></i> Supplier</label>
                    <select name="supplier_id">
                        <option value="">Select Supplier</option>
                        <?php foreach ($suppliers as $supplier): ?>
                            <option value="<?php echo $supplier['supplier_id']; ?>" <?php echo (isset($old_form_data['supplier_id']) && $old_form_data['supplier_id'] == $supplier['supplier_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($supplier['supplier']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-map-marker-alt"></i> Location</label>
                    <input type="text" name="location" value="<?php echo isset($old_form_data['location']) ? htmlspecialchars($old_form_data['location']) : ''; ?>" placeholder="e.g., Shelf A-12">
                </div>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-info-circle"></i> Compatible Devices</label>
                <textarea name="compatible_devices" rows="2" placeholder="List compatible devices (separate with commas)"><?php echo isset($old_form_data['compatible_devices']) ? htmlspecialchars($old_form_data['compatible_devices']) : ''; ?></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-info-circle"></i> Status</label>
                    <select name="status">
                        <option value="IN STOCK" <?php echo (!isset($old_form_data['status']) || $old_form_data['status'] == 'IN STOCK') ? 'selected' : ''; ?>>In Stock</option>
                        <option value="LOW STOCK" <?php echo (isset($old_form_data['status']) && $old_form_data['status'] == 'LOW STOCK') ? 'selected' : ''; ?>>Low Stock</option>
                        <option value="OUT OF STOCK" <?php echo (isset($old_form_data['status']) && $old_form_data['status'] == 'OUT OF STOCK') ? 'selected' : ''; ?>>Out of Stock</option>
                        <option value="DISCONTINUED" <?php echo (isset($old_form_data['status']) && $old_form_data['status'] == 'DISCONTINUED') ? 'selected' : ''; ?>>Discontinued</option>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-align-left"></i> Description</label>
                <textarea name="description" rows="3" placeholder="Part description..."><?php echo isset($old_form_data['description']) ? htmlspecialchars($old_form_data['description']) : ''; ?></textarea>
            </div>
            
            <div class="form-row" style="gap: 10px;">
                <button type="submit" name="add" class="btn btn-primary" style="flex: 1;">
                    <i class="fas fa-save"></i> Add Part
                </button>
                <button type="button" class="btn btn-outline" onclick="document.getElementById('addModal').classList.remove('active')" style="flex: 1;">
                    <i class="fas fa-times"></i> Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Modal -->
<div id="editModal" class="modal">
    <div class="modal-content" style="max-width: 700px;">
        <div class="modal-header">
            <h3><i class="fas fa-edit"></i> Edit Part</h3>
            <button class="modal-close" onclick="document.getElementById('editModal').classList.remove('active')">&times;</button>
        </div>
        <form method="POST" id="editForm">
            <input type="hidden" name="part_id" id="edit_part_id">
            <?php if ($search_performed): ?>
                <?php foreach ($_GET as $key => $value): ?>
                    <input type="hidden" name="<?php echo htmlspecialchars($key); ?>" value="<?php echo htmlspecialchars($value); ?>">
                <?php endforeach; ?>
            <?php endif; ?>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-barcode"></i> Part Code *</label>
                    <input type="text" name="part_code" id="edit_part_code" required>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Part Name *</label>
                    <input type="text" name="part_name" id="edit_part_name" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-hashtag"></i> Part Number</label>
                    <input type="text" name="part_number" id="edit_part_number">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-layer-group"></i> Category *</label>
                    <select name="category" id="edit_category" required>
                        <option value="ELECTRICAL">Electrical</option>
                        <option value="MECHANICAL">Mechanical</option>
                        <option value="ELECTRONIC">Electronic</option>
                        <option value="HYDRAULIC">Hydraulic</option>
                        <option value="PNEUMATIC">Pneumatic</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-balance-scale"></i> Unit *</label>
                    <input type="text" name="unit" id="edit_unit" required>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-dollar-sign"></i> Unit Cost *</label>
                    <input type="number" step="0.01" name="unit_cost" id="edit_unit_cost" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-cubes"></i> Stock Quantity</label>
                    <input type="number" name="stock_quantity" id="edit_stock_quantity">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-exclamation-triangle"></i> Reorder Level</label>
                    <input type="number" name="reorder_level" id="edit_reorder_level">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-truck"></i> Supplier</label>
                    <select name="supplier_id" id="edit_supplier_id">
                        <option value="">Select Supplier</option>
                        <?php foreach ($suppliers as $supplier): ?>
                            <option value="<?php echo $supplier['supplier_id']; ?>"><?php echo htmlspecialchars($supplier['supplier']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-map-marker-alt"></i> Location</label>
                    <input type="text" name="location" id="edit_location">
                </div>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-info-circle"></i> Compatible Devices</label>
                <textarea name="compatible_devices" id="edit_compatible_devices" rows="2"></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-info-circle"></i> Status</label>
                    <select name="status" id="edit_status">
                        <option value="IN STOCK">In Stock</option>
                        <option value="LOW STOCK">Low Stock</option>
                        <option value="OUT OF STOCK">Out of Stock</option>
                        <option value="DISCONTINUED">Discontinued</option>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-align-left"></i> Description</label>
                <textarea name="description" id="edit_description" rows="3"></textarea>
            </div>
            
            <div class="form-row" style="gap: 10px;">
                <button type="submit" name="edit" class="btn btn-primary" style="flex: 1;">
                    <i class="fas fa-save"></i> Update Part
                </button>
                <button type="button" class="btn btn-outline" onclick="document.getElementById('editModal').classList.remove('active')" style="flex: 1;">
                    <i class="fas fa-times"></i> Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<!-- View Modal -->
<div id="viewModal" class="modal">
    <div class="modal-content" style="max-width: 700px;">
        <div class="modal-header">
            <h3><i class="fas fa-eye"></i> Part Details</h3>
            <button class="modal-close" onclick="document.getElementById('viewModal').classList.remove('active')">&times;</button>
        </div>
        <div class="part-details" style="padding: 20px;">
            <table style="width: 100%; border-collapse: collapse;">
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600; width: 150px;">Part Code:</td>
                    <td style="padding: 10px;" id="view_part_code"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Part Name:</td>
                    <td style="padding: 10px;" id="view_part_name"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Part Number:</td>
                    <td style="padding: 10px;" id="view_part_number"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Category:</td>
                    <td style="padding: 10px;" id="view_category"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Unit:</td>
                    <td style="padding: 10px;" id="view_unit"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Unit Cost:</td>
                    <td style="padding: 10px;" id="view_unit_cost"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Stock Quantity:</td>
                    <td style="padding: 10px;" id="view_stock"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Reorder Level:</td>
                    <td style="padding: 10px;" id="view_reorder"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Supplier:</td>
                    <td style="padding: 10px;" id="view_supplier"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Location:</td>
                    <td style="padding: 10px;" id="view_location"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Compatible Devices:</td>
                    <td style="padding: 10px;" id="view_compatible"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Status:</td>
                    <td style="padding: 10px;" id="view_status"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Description:</td>
                    <td style="padding: 10px;" id="view_description"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Created:</td>
                    <td style="padding: 10px;" id="view_created"></td>
                </tr>
            </table>
        </div>
        <div class="form-row" style="gap: 10px; padding: 20px;">
            <button type="button" class="btn btn-primary" onclick="document.getElementById('viewModal').classList.remove('active')" style="flex: 1;">
                <i class="fas fa-check"></i> Close
            </button>
        </div>
    </div>
</div>

<script>
function editPart(part) {
    document.getElementById('edit_part_id').value = part.part_id;
    document.getElementById('edit_part_code').value = part.part_code;
    document.getElementById('edit_part_name').value = part.part_name;
    document.getElementById('edit_part_number').value = part.part_number || '';
    document.getElementById('edit_category').value = part.category;
    document.getElementById('edit_unit').value = part.unit;
    document.getElementById('edit_unit_cost').value = part.unit_cost;
    document.getElementById('edit_stock_quantity').value = part.stock_quantity;
    document.getElementById('edit_reorder_level').value = part.reorder_level;
    document.getElementById('edit_supplier_id').value = part.supplier_id || '';
    document.getElementById('edit_location').value = part.location || '';
    document.getElementById('edit_compatible_devices').value = part.compatible_devices || '';
    document.getElementById('edit_status').value = part.status;
    document.getElementById('edit_description').value = part.description || '';
    
    document.getElementById('editModal').classList.add('active');
}

function viewPart(part) {
    document.getElementById('view_part_code').textContent = part.part_code;
    document.getElementById('view_part_name').textContent = part.part_name;
    document.getElementById('view_part_number').textContent = part.part_number || 'N/A';
    document.getElementById('view_category').innerHTML = `<span class="status-badge ${
        part.category == 'ELECTRICAL' ? 'status-warning' : 
        (part.category == 'MECHANICAL' ? 'status-info' : 
        (part.category == 'ELECTRONIC' ? 'status-primary' : 
        (part.category == 'HYDRAULIC' ? 'status-active' : 'status-success')))
    }">${part.category}</span>`;
    document.getElementById('view_unit').textContent = part.unit;
    document.getElementById('view_unit_cost').textContent = '₱' + parseFloat(part.unit_cost).toFixed(2);
    
    let stockClass = '';
    if (part.stock_quantity <= 0) {
        stockClass = 'status-danger';
    } else if (part.stock_quantity <= part.reorder_level) {
        stockClass = 'status-warning';
    } else {
        stockClass = 'status-success';
    }
    document.getElementById('view_stock').innerHTML = `<span class="status-badge ${stockClass}">${part.stock_quantity}</span>`;
    
    document.getElementById('view_reorder').textContent = part.reorder_level;
    document.getElementById('view_supplier').textContent = part.supplier || 'N/A';
    document.getElementById('view_location').textContent = part.location || 'N/A';
    document.getElementById('view_compatible').textContent = part.compatible_devices || 'None specified';
    
    let statusClass = part.status == 'IN STOCK' ? 'status-success' : 
                     (part.status == 'LOW STOCK' ? 'status-warning' : 
                     (part.status == 'OUT OF STOCK' ? 'status-danger' : 'status-inactive'));
    document.getElementById('view_status').innerHTML = `<span class="status-badge ${statusClass}">${part.status}</span>`;
    
    document.getElementById('view_description').textContent = part.description || 'No description';
    document.getElementById('view_created').textContent = new Date(part.created_at).toLocaleString();
    
    document.getElementById('viewModal').classList.add('active');
}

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

// Show advanced filters if any filter is active
<?php if (!empty($supplier_filter)): ?>
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('advancedFilters').classList.add('show');
    document.getElementById('filterArrow').classList.remove('fa-chevron-down');
    document.getElementById('filterArrow').classList.add('fa-chevron-up');
});
<?php endif; ?>

// Show add modal if there are errors
<?php if (!empty($validation_errors)): ?>
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('addModal').classList.add('active');
});
<?php endif; ?>
</script>

<?php include 'includes/footer.php'; ?>