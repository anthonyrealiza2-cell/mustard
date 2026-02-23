<?php
require_once 'config/database.php';
require_once 'includes/search_functions.php';
include 'includes/header.php';

$database = new Database();
$db = $database->getConnection();

// Handle search
$search_term = $_GET['search'] ?? '';
$group_filter = $_GET['group_id'] ?? '';
$search_performed = !empty($search_term) || !empty($group_filter);

if ($search_performed) {
    $brands = searchBrands($db, $search_term, $group_filter);
} else {
    // Fetch all brands
    $query = "SELECT b.*, g.group_name 
              FROM brand_tbl b
              LEFT JOIN group_tbl g ON b.group_id = g.group_id
              ORDER BY b.brand_id";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $brands = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Fetch groups for filter dropdown
$groups = $db->query("SELECT * FROM group_tbl ORDER BY group_name")->fetchAll(PDO::FETCH_ASSOC);

// Handle CRUD operations (same as before but with search redirect)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add'])) {
        $query = "INSERT INTO brand_tbl (brand, group_id) VALUES (:brand, :group_id)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':brand', $_POST['brand']);
        $stmt->bindParam(':group_id', $_POST['group_id']);
        if ($stmt->execute()) {
            $_SESSION['message'] = "Brand added successfully";
            $_SESSION['msg_type'] = "success";
        }
    } elseif (isset($_POST['edit'])) {
        $query = "UPDATE brand_tbl SET brand = :brand, group_id = :group_id WHERE brand_id = :brand_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':brand', $_POST['brand']);
        $stmt->bindParam(':group_id', $_POST['group_id']);
        $stmt->bindParam(':brand_id', $_POST['brand_id']);
        if ($stmt->execute()) {
            $_SESSION['message'] = "Brand updated successfully";
            $_SESSION['msg_type'] = "success";
        }
    } elseif (isset($_POST['delete'])) {
        $query = "DELETE FROM brand_tbl WHERE brand_id = :brand_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':brand_id', $_POST['brand_id']);
        if ($stmt->execute()) {
            $_SESSION['message'] = "Brand deleted successfully";
            $_SESSION['msg_type'] = "success";
        }
    }
    
    // Redirect back with search parameters if any
    $redirect = "brands.php";
    if (!empty($_POST['search'])) {
        $redirect .= "?search=" . urlencode($_POST['search']);
    }
    header("Location: " . $redirect);
    exit();
}
?>

<h2><i class="fas fa-tag"></i> Manage Brands</h2>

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

<!-- Search Section with Filters -->
<div class="search-section">
    <div class="search-header">
        <i class="fas fa-search"></i>
        <h3>Search Brands</h3>
    </div>
    
    <form method="GET" class="search-bar">
        <div class="search-input">
            <i class="fas fa-search"></i>
            <input type="text" 
                   name="search" 
                   placeholder="Search by brand name or group..." 
                   value="<?php echo htmlspecialchars($search_term); ?>"
                   autocomplete="off">
        </div>
        
        <div class="filter-group">
            <select name="group_id" class="filter-select">
                <option value="">All Groups</option>
                <?php foreach ($groups as $group): ?>
                    <option value="<?php echo $group['group_id']; ?>" <?php echo $group_filter == $group['group_id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($group['group_name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <button type="submit" class="search-btn">
            <i class="fas fa-search"></i> Search
        </button>
        
        <?php if ($search_performed): ?>
            <a href="brands.php" class="reset-btn">
                <i class="fas fa-times"></i> Clear
            </a>
        <?php endif; ?>
    </form>
    
    <!-- Quick filter badges -->
    <div class="quick-filters">
        <span class="filter-badge <?php echo empty($group_filter) ? 'active' : ''; ?>" onclick="filterByGroup('')">
            <i class="fas fa-list"></i> All Groups
        </span>
        <?php foreach (array_slice($groups, 0, 5) as $group): ?>
            <span class="filter-badge <?php echo $group_filter == $group['group_id'] ? 'active' : ''; ?>" 
                  onclick="filterByGroup(<?php echo $group['group_id']; ?>)">
                <i class="fas fa-layer-group"></i> <?php echo htmlspecialchars($group['group_name']); ?>
            </span>
        <?php endforeach; ?>
    </div>
</div>

<?php if ($search_performed): ?>
    <?php displaySearchResultsCount(count($brands)); ?>
<?php endif; ?>

<div class="form-container">
    <h3><i class="fas fa-plus-circle"></i> Add New Brand</h3>
    <form method="POST">
        <div class="form-group">
            <label><i class="fas fa-tag"></i> Brand Name:</label>
            <input type="text" name="brand" required placeholder="Enter brand name">
        </div>
        <div class="form-group">
            <label><i class="fas fa-layer-group"></i> Group:</label>
            <select name="group_id" required>
                <option value="">Select Group</option>
                <?php foreach ($groups as $group): ?>
                    <option value="<?php echo $group['group_id']; ?>"><?php echo htmlspecialchars($group['group_name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" name="add" class="btn btn-primary">
            <i class="fas fa-plus"></i> Add Brand
        </button>
    </form>
</div>

<div class="table-container">
    <h3>
        <i class="fas fa-list"></i>
        Brands List
        <?php if ($search_performed): ?>
            <small style="font-size: 0.9rem; color: var(--text-light); margin-left: 10px;">
                (Search results)
            </small>
        <?php endif; ?>
    </h3>
    
    <?php if (empty($brands)): ?>
        <div class="empty-state">
            <i class="fas fa-tag"></i>
            <p>No brands found</p>
            <?php if ($search_performed): ?>
                <p>Try different search criteria</p>
            <?php else: ?>
                <p>Click "Add Brand" to create your first brand</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Brand Name</th>
                        <th>Group</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($brands as $brand): ?>
                    <tr>
                        <td>#<?php echo $brand['brand_id']; ?></td>
                        <td><?php echo htmlspecialchars($brand['brand']); ?></td>
                        <td>
                            <span class="status-badge status-active">
                                <?php echo htmlspecialchars($brand['group_name']); ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-group">
                                <button class="btn btn-sm btn-primary" onclick="editBrand(<?php echo $brand['brand_id']; ?>, '<?php echo htmlspecialchars($brand['brand']); ?>', <?php echo $brand['group_id']; ?>)">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="brand_id" value="<?php echo $brand['brand_id']; ?>">
                                    <?php if ($search_performed): ?>
                                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search_term); ?>">
                                    <?php endif; ?>
                                    <button type="submit" name="delete" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this brand?')">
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
<div id="editBrandModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-edit"></i> Edit Brand</h3>
            <button class="modal-close" onclick="closeBrandModal()">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="brand_id" id="edit_brand_id">
            <?php if ($search_performed): ?>
                <input type="hidden" name="search" value="<?php echo htmlspecialchars($search_term); ?>">
            <?php endif; ?>
            
            <div class="form-group">
                <label><i class="fas fa-tag"></i> Brand Name:</label>
                <input type="text" name="brand" id="edit_brand_name" required placeholder="Enter brand name">
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-layer-group"></i> Group:</label>
                <select name="group_id" id="edit_brand_group" required>
                    <?php foreach ($groups as $group): ?>
                        <option value="<?php echo $group['group_id']; ?>"><?php echo htmlspecialchars($group['group_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-row" style="display: flex; gap: 10px; margin-top: 20px;">
                <button type="submit" name="edit" class="btn btn-primary" style="flex: 1;">
                    <i class="fas fa-save"></i> Update Brand
                </button>
                <button type="button" class="btn btn-outline" onclick="closeBrandModal()" style="flex: 1;">
                    <i class="fas fa-times"></i> Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function editBrand(id, name, groupId) {
    document.getElementById('edit_brand_id').value = id;
    document.getElementById('edit_brand_name').value = name;
    document.getElementById('edit_brand_group').value = groupId;
    document.getElementById('editBrandModal').classList.add('active');
}

function closeBrandModal() {
    document.getElementById('editBrandModal').classList.remove('active');
}

function filterByGroup(groupId) {
    const url = new URL(window.location.href);
    if (groupId) {
        url.searchParams.set('group_id', groupId);
    } else {
        url.searchParams.delete('group_id');
    }
    window.location.href = url.toString();
}

// Close modal with Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeBrandModal();
    }
});
</script>

<?php include 'includes/footer.php'; ?>