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
$search_performed = !empty($search_term) || !empty($category_filter) || !empty($status_filter);

// Build query with filters
$query = "SELECT m.*, s.supplier 
          FROM materials_tbl m
          LEFT JOIN supplier_tbl s ON m.supplier_id = s.supplier_id
          WHERE 1=1";

$params = [];

if (!empty($search_term)) {
    $query .= " AND (m.material_code LIKE :search 
               OR m.material_name LIKE :search 
               OR m.description LIKE :search)";
    $params[':search'] = "%$search_term%";
}

if (!empty($category_filter)) {
    $query .= " AND m.category = :category";
    $params[':category'] = $category_filter;
}

if (!empty($status_filter)) {
    $query .= " AND m.status = :status";
    $params[':status'] = $status_filter;
}

$query .= " ORDER BY m.material_id DESC";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$materials = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch suppliers for dropdown
$suppliers = $db->query("SELECT supplier_id, supplier FROM supplier_tbl ORDER BY supplier")->fetchAll(PDO::FETCH_ASSOC);

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add'])) {
        $query = "INSERT INTO materials_tbl (material_code, material_name, category, description, unit, 
                  unit_cost, stock_quantity, reorder_level, supplier_id, status) 
                  VALUES (:material_code, :material_name, :category, :description, :unit, 
                  :unit_cost, :stock_quantity, :reorder_level, :supplier_id, :status)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':material_code', $_POST['material_code']);
        $stmt->bindParam(':material_name', $_POST['material_name']);
        $stmt->bindParam(':category', $_POST['category']);
        $stmt->bindParam(':description', $_POST['description']);
        $stmt->bindParam(':unit', $_POST['unit']);
        $stmt->bindParam(':unit_cost', $_POST['unit_cost']);
        $stmt->bindParam(':stock_quantity', $_POST['stock_quantity']);
        $stmt->bindParam(':reorder_level', $_POST['reorder_level']);
        $stmt->bindParam(':supplier_id', $_POST['supplier_id']);
        $stmt->bindParam(':status', $_POST['status']);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = "Material added successfully";
            $_SESSION['msg_type'] = "success";
        }
    } elseif (isset($_POST['edit'])) {
        $query = "UPDATE materials_tbl SET 
                  material_code = :material_code,
                  material_name = :material_name,
                  category = :category,
                  description = :description,
                  unit = :unit,
                  unit_cost = :unit_cost,
                  stock_quantity = :stock_quantity,
                  reorder_level = :reorder_level,
                  supplier_id = :supplier_id,
                  status = :status
                  WHERE material_id = :material_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':material_code', $_POST['material_code']);
        $stmt->bindParam(':material_name', $_POST['material_name']);
        $stmt->bindParam(':category', $_POST['category']);
        $stmt->bindParam(':description', $_POST['description']);
        $stmt->bindParam(':unit', $_POST['unit']);
        $stmt->bindParam(':unit_cost', $_POST['unit_cost']);
        $stmt->bindParam(':stock_quantity', $_POST['stock_quantity']);
        $stmt->bindParam(':reorder_level', $_POST['reorder_level']);
        $stmt->bindParam(':supplier_id', $_POST['supplier_id']);
        $stmt->bindParam(':status', $_POST['status']);
        $stmt->bindParam(':material_id', $_POST['material_id']);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = "Material updated successfully";
            $_SESSION['msg_type'] = "success";
        }
    } elseif (isset($_POST['delete'])) {
        $query = "DELETE FROM materials_tbl WHERE material_id = :material_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':material_id', $_POST['material_id']);
        if ($stmt->execute()) {
            $_SESSION['message'] = "Material deleted successfully";
            $_SESSION['msg_type'] = "success";
        }
    }
    header("Location: materials.php" . ($search_performed ? "?" . http_build_query($_GET) : ""));
    exit();
}

// Get stock summary
$stock_summary = $db->query("
    SELECT 
        COUNT(*) as total_materials,
        SUM(stock_quantity) as total_stock,
        SUM(CASE WHEN stock_quantity <= reorder_level THEN 1 ELSE 0 END) as low_stock,
        AVG(unit_cost) as avg_cost
    FROM materials_tbl
")->fetch(PDO::FETCH_ASSOC);
?>

<h2><i class="fas fa-boxes"></i> Materials Management</h2>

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

<!-- Stock Summary Cards -->
<div class="stats-grid" style="grid-template-columns: repeat(4, 1fr); margin-bottom: 20px;">
    <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #3b82f6, #2563eb);">
            <i class="fas fa-boxes"></i>
        </div>
        <div class="stat-content">
            <h3>Total Materials</h3>
            <div class="number"><?php echo $stock_summary['total_materials'] ?? 0; ?></div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #10b981, #059669);">
            <i class="fas fa-cubes"></i>
        </div>
        <div class="stat-content">
            <h3>Total Stock</h3>
            <div class="number"><?php echo number_format($stock_summary['total_stock'] ?? 0); ?></div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #f59e0b, #d97706);">
            <i class="fas fa-exclamation-triangle"></i>
        </div>
        <div class="stat-content">
            <h3>Low Stock Items</h3>
            <div class="number"><?php echo $stock_summary['low_stock'] ?? 0; ?></div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #8b5cf6, #7c3aed);">
            <i class="fas fa-dollar-sign"></i>
        </div>
        <div class="stat-content">
            <h3>Avg Unit Cost</h3>
            <div class="number">$<?php echo number_format($stock_summary['avg_cost'] ?? 0, 2); ?></div>
        </div>
    </div>
</div>

<!-- Search Section -->
<div class="search-section">
    <div class="search-header">
        <i class="fas fa-search"></i>
        <h3>Search Materials</h3>
    </div>
    
    <form method="GET" class="search-bar">
        <div class="search-input">
            <i class="fas fa-search"></i>
            <input type="text" name="search" placeholder="Search by code, name, description..." 
                   value="<?php echo htmlspecialchars($search_term); ?>">
        </div>
        
        <div class="filter-group">
            <select name="category" class="filter-select">
                <option value="">All Categories</option>
                <option value="RAW" <?php echo $category_filter == 'RAW' ? 'selected' : ''; ?>>Raw Materials</option>
                <option value="FINISHED" <?php echo $category_filter == 'FINISHED' ? 'selected' : ''; ?>>Finished Goods</option>
                <option value="PACKAGING" <?php echo $category_filter == 'PACKAGING' ? 'selected' : ''; ?>>Packaging</option>
                <option value="MAINTENANCE" <?php echo $category_filter == 'MAINTENANCE' ? 'selected' : ''; ?>>Maintenance</option>
            </select>
        </div>
        
        <div class="filter-group">
            <select name="status" class="filter-select">
                <option value="">All Status</option>
                <option value="ACTIVE" <?php echo $status_filter == 'ACTIVE' ? 'selected' : ''; ?>>Active</option>
                <option value="INACTIVE" <?php echo $status_filter == 'INACTIVE' ? 'selected' : ''; ?>>Inactive</option>
                <option value="DISCONTINUED" <?php echo $status_filter == 'DISCONTINUED' ? 'selected' : ''; ?>>Discontinued</option>
            </select>
        </div>
        
        <button type="submit" class="search-btn">
            <i class="fas fa-search"></i> Search
        </button>
        
        <?php if ($search_performed): ?>
            <a href="materials.php" class="reset-btn">
                <i class="fas fa-times"></i> Clear
            </a>
        <?php endif; ?>
    </form>
</div>

<?php if ($search_performed): ?>
    <div class="search-results-info">
        <i class="fas fa-info-circle"></i>
        Found <strong><?php echo count($materials); ?></strong> matching material(s)
    </div>
<?php endif; ?>

<button class="btn btn-primary" onclick="document.getElementById('addForm').style.display='block'">
    <i class="fas fa-plus"></i> Add New Material
</button>

<!-- Add Form -->
<div id="addForm" style="display:none;" class="form-container">
    <h3><i class="fas fa-plus-circle"></i> Add New Material</h3>
    <form method="POST">
        <div class="form-row">
            <div class="form-group">
                <label><i class="fas fa-barcode"></i> Material Code:*</label>
                <input type="text" name="material_code" required placeholder="e.g., MAT-001">
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-tag"></i> Material Name:*</label>
                <input type="text" name="material_name" required placeholder="Enter material name">
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label><i class="fas fa-layer-group"></i> Category:*</label>
                <select name="category" required>
                    <option value="">Select Category</option>
                    <option value="RAW">Raw Materials</option>
                    <option value="FINISHED">Finished Goods</option>
                    <option value="PACKAGING">Packaging</option>
                    <option value="MAINTENANCE">Maintenance</option>
                </select>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-balance-scale"></i> Unit:*</label>
                <input type="text" name="unit" required placeholder="e.g., pcs, kg, meter">
            </div>
        </div>
        
        <div class="form-group">
            <label><i class="fas fa-align-left"></i> Description:</label>
            <textarea name="description" rows="2" placeholder="Enter description"></textarea>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label><i class="fas fa-dollar-sign"></i> Unit Cost:*</label>
                <input type="number" step="0.01" name="unit_cost" required placeholder="0.00">
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-sort-numeric-up"></i> Stock Quantity:*</label>
                <input type="number" name="stock_quantity" required placeholder="0">
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label><i class="fas fa-exclamation-triangle"></i> Reorder Level:*</label>
                <input type="number" name="reorder_level" required placeholder="10">
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-truck"></i> Supplier:</label>
                <select name="supplier_id">
                    <option value="">Select Supplier</option>
                    <?php foreach ($suppliers as $supplier): ?>
                        <option value="<?php echo $supplier['supplier_id']; ?>">
                            <?php echo htmlspecialchars($supplier['supplier']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        
        <div class="form-group">
            <label><i class="fas fa-circle"></i> Status:*</label>
            <select name="status" required>
                <option value="ACTIVE">Active</option>
                <option value="INACTIVE">Inactive</option>
                <option value="DISCONTINUED">Discontinued</option>
            </select>
        </div>
        
        <div class="form-row" style="gap: 10px;">
            <button type="submit" name="add" class="btn btn-primary" style="flex: 1;">
                <i class="fas fa-save"></i> Add Material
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
        Materials List
        <?php if ($search_performed): ?>
            <small>(Filtered Results)</small>
        <?php endif; ?>
    </h3>
    
    <?php if (empty($materials)): ?>
        <div class="empty-state">
            <i class="fas fa-boxes"></i>
            <p>No materials found</p>
            <?php if ($search_performed): ?>
                <p>Try different search criteria</p>
            <?php else: ?>
                <p>Click "Add New Material" to create your first material</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Unit</th>
                        <th>Unit Cost</th>
                        <th>Stock</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($materials as $material): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($material['material_code']); ?></strong></td>
                        <td><?php echo htmlspecialchars($material['material_name']); ?></td>
                        <td>
                            <span class="status-badge <?php 
                                echo $material['category'] == 'RAW' ? 'status-active' : 
                                    ($material['category'] == 'FINISHED' ? 'status-success' : 'status-pending'); 
                            ?>">
                                <?php echo $material['category']; ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($material['unit']); ?></td>
                        <td>$<?php echo number_format($material['unit_cost'], 2); ?></td>
                        <td>
                            <?php if ($material['stock_quantity'] <= $material['reorder_level']): ?>
                                <span style="color: var(--danger); font-weight: 600;">
                                    <?php echo $material['stock_quantity']; ?> 
                                    <small>(Low)</small>
                                </span>
                            <?php else: ?>
                                <?php echo $material['stock_quantity']; ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="status-badge <?php echo $material['status'] == 'ACTIVE' ? 'status-active' : 'status-inactive'; ?>">
                                <?php echo $material['status']; ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-group">
                                <button class="btn btn-sm btn-primary" onclick="editMaterial(<?php echo htmlspecialchars(json_encode($material)); ?>)">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this material?')">
                                    <input type="hidden" name="material_id" value="<?php echo $material['material_id']; ?>">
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
    <?php endif; ?>
</div>

<!-- Edit Modal -->
<div id="editModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-edit"></i> Edit Material</h3>
            <button class="modal-close" onclick="closeModal()">&times;</button>
        </div>
        <form method="POST" id="editForm">
            <input type="hidden" name="material_id" id="edit_material_id">
            
            <div class="form-row">
                <div class="form-group">
                    <label>Material Code:*</label>
                    <input type="text" name="material_code" id="edit_material_code" required>
                </div>
                <div class="form-group">
                    <label>Material Name:*</label>
                    <input type="text" name="material_name" id="edit_material_name" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Category:*</label>
                    <select name="category" id="edit_category" required>
                        <option value="RAW">Raw Materials</option>
                        <option value="FINISHED">Finished Goods</option>
                        <option value="PACKAGING">Packaging</option>
                        <option value="MAINTENANCE">Maintenance</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Unit:*</label>
                    <input type="text" name="unit" id="edit_unit" required>
                </div>
            </div>
            
            <div class="form-group">
                <label>Description:</label>
                <textarea name="description" id="edit_description" rows="2"></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Unit Cost:*</label>
                    <input type="number" step="0.01" name="unit_cost" id="edit_unit_cost" required>
                </div>
                <div class="form-group">
                    <label>Stock Quantity:*</label>
                    <input type="number" name="stock_quantity" id="edit_stock_quantity" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Reorder Level:*</label>
                    <input type="number" name="reorder_level" id="edit_reorder_level" required>
                </div>
                <div class="form-group">
                    <label>Supplier:</label>
                    <select name="supplier_id" id="edit_supplier_id">
                        <option value="">Select Supplier</option>
                        <?php foreach ($suppliers as $supplier): ?>
                            <option value="<?php echo $supplier['supplier_id']; ?>">
                                <?php echo htmlspecialchars($supplier['supplier']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label>Status:*</label>
                <select name="status" id="edit_status" required>
                    <option value="ACTIVE">Active</option>
                    <option value="INACTIVE">Inactive</option>
                    <option value="DISCONTINUED">Discontinued</option>
                </select>
            </div>
            
            <div class="form-row" style="gap: 10px;">
                <button type="submit" name="edit" class="btn btn-primary" style="flex: 1;">
                    <i class="fas fa-save"></i> Update
                </button>
                <button type="button" class="btn btn-outline" onclick="closeModal()" style="flex: 1;">
                    <i class="fas fa-times"></i> Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function editMaterial(material) {
    document.getElementById('edit_material_id').value = material.material_id;
    document.getElementById('edit_material_code').value = material.material_code;
    document.getElementById('edit_material_name').value = material.material_name;
    document.getElementById('edit_category').value = material.category;
    document.getElementById('edit_unit').value = material.unit;
    document.getElementById('edit_description').value = material.description || '';
    document.getElementById('edit_unit_cost').value = material.unit_cost;
    document.getElementById('edit_stock_quantity').value = material.stock_quantity;
    document.getElementById('edit_reorder_level').value = material.reorder_level;
    document.getElementById('edit_supplier_id').value = material.supplier_id || '';
    document.getElementById('edit_status').value = material.status;
    
    document.getElementById('editModal').classList.add('active');
}

function closeModal() {
    document.getElementById('editModal').classList.remove('active');
}
</script>

<?php include 'includes/footer.php'; ?>