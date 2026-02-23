<?php
require_once 'config/database.php';
include 'includes/header.php';

$database = new Database();
$db = $database->getConnection();

// Fix for the subproduct_tbl structure (changing from int to varchar)
// First check if the column type needs to be fixed
try {
    $check = $db->query("DESCRIBE subproduct_tbl");
    $columns = $check->fetchAll(PDO::FETCH_ASSOC);
    foreach ($columns as $column) {
        if ($column['Field'] == 'subproduct' && strpos($column['Type'], 'int') !== false) {
            // Alter table to change subproduct column to varchar
            $db->exec("ALTER TABLE subproduct_tbl MODIFY subproduct VARCHAR(100) NOT NULL");
            $_SESSION['message'] = "Database structure updated automatically";
            $_SESSION['msg_type'] = "success";
        }
    }
} catch (PDOException $e) {
    // Table might not exist yet
}

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add'])) {
        $query = "INSERT INTO subproduct_tbl (subproduct) VALUES (:subproduct)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':subproduct', $_POST['subproduct']);
        if ($stmt->execute()) {
            $_SESSION['message'] = "Sub product added successfully";
            $_SESSION['msg_type'] = "success";
        }
    } elseif (isset($_POST['edit'])) {
        $query = "UPDATE subproduct_tbl SET subproduct = :subproduct WHERE subproduct_id = :subproduct_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':subproduct', $_POST['subproduct']);
        $stmt->bindParam(':subproduct_id', $_POST['subproduct_id']);
        if ($stmt->execute()) {
            $_SESSION['message'] = "Sub product updated successfully";
            $_SESSION['msg_type'] = "success";
        }
    } elseif (isset($_POST['delete'])) {
        // Check if subproduct is used in pricelist
        $check = $db->prepare("SELECT COUNT(*) as count FROM pricelist_tbl WHERE subproduct_id = :subproduct_id");
        $check->bindParam(':subproduct_id', $_POST['subproduct_id']);
        $check->execute();
        $result = $check->fetch(PDO::FETCH_ASSOC);
        
        if ($result['count'] > 0) {
            $_SESSION['message'] = "Cannot delete sub product. It is used in price list.";
            $_SESSION['msg_type'] = "error";
        } else {
            $query = "DELETE FROM subproduct_tbl WHERE subproduct_id = :subproduct_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':subproduct_id', $_POST['subproduct_id']);
            if ($stmt->execute()) {
                $_SESSION['message'] = "Sub product deleted successfully";
                $_SESSION['msg_type'] = "success";
            }
        }
    }
    header("Location: subproducts.php");
    exit();
}

// Fetch all subproducts
$query = "SELECT * FROM subproduct_tbl ORDER BY subproduct_id";
$stmt = $db->prepare($query);
$stmt->execute();
$subproducts = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<h2>Manage Sub Products</h2>

<?php if (isset($_SESSION['message'])): ?>
    <div class="alert alert-<?php echo $_SESSION['msg_type']; ?>">
        <?php 
        echo $_SESSION['message'];
        unset($_SESSION['message']);
        unset($_SESSION['msg_type']);
        ?>
    </div>
<?php endif; ?>

<div class="form-container">
    <h3>Add New Sub Product</h3>
    <form method="POST">
        <div class="form-group">
            <label>Sub Product Name:</label>
            <input type="text" name="subproduct" required placeholder="Enter sub product name">
        </div>
        <button type="submit" name="add" class="btn btn-submit">Add Sub Product</button>
    </form>
</div>

<div class="table-container">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Sub Product Name</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($subproducts as $subproduct): ?>
            <tr>
                <td><?php echo $subproduct['subproduct_id']; ?></td>
                <td><?php echo htmlspecialchars($subproduct['subproduct']); ?></td>
                <td>
                    <button class="btn btn-edit" onclick="editSubproduct(<?php echo $subproduct['subproduct_id']; ?>, '<?php echo htmlspecialchars($subproduct['subproduct']); ?>')">Edit</button>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="subproduct_id" value="<?php echo $subproduct['subproduct_id']; ?>">
                        <button type="submit" name="delete" class="btn btn-delete" onclick="return confirm('Are you sure you want to delete this sub product?')">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Edit Subproduct Modal -->
<div id="editSubproductModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-edit"></i> Edit Sub Product</h3>
            <button class="modal-close" onclick="closeSubproductModal()">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="subproduct_id" id="edit_subproduct_id">
            
            <div class="form-group">
                <label><i class="fas fa-cubes"></i> Sub Product Name:</label>
                <input type="text" name="subproduct" id="edit_subproduct_name" required placeholder="Enter sub product name">
            </div>
            
            <div class="form-row" style="display: flex; gap: 10px; margin-top: 20px;">
                <button type="submit" name="edit" class="btn btn-primary" style="flex: 1;">
                    <i class="fas fa-save"></i> Update Sub Product
                </button>
                <button type="button" class="btn btn-outline" onclick="closeSubproductModal()" style="flex: 1;">
                    <i class="fas fa-times"></i> Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function editSubproduct(id, name) {
    document.getElementById('edit_subproduct_id').value = id;
    document.getElementById('edit_subproduct_name').value = name;
    document.getElementById('editSubproductModal').classList.add('active');
}

function closeSubproductModal() {
    document.getElementById('editSubproductModal').classList.remove('active');
}
</script>

<?php include 'includes/footer.php'; ?>