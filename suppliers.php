<?php
require_once 'config/database.php';
include 'includes/header.php';

$database = new Database();
$db = $database->getConnection();

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add'])) {
        $query = "INSERT INTO supplier_tbl (supplier, group_id, address) VALUES (:supplier, :group_id, :address)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':supplier', $_POST['supplier']);
        $stmt->bindParam(':group_id', $_POST['group_id']);
        $stmt->bindParam(':address', $_POST['address']);
        if ($stmt->execute()) {
            $_SESSION['message'] = "Supplier added successfully";
            $_SESSION['msg_type'] = "success";
        }
    } elseif (isset($_POST['edit'])) {
        $query = "UPDATE supplier_tbl SET supplier = :supplier, group_id = :group_id, address = :address WHERE supplier_id = :supplier_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':supplier', $_POST['supplier']);
        $stmt->bindParam(':group_id', $_POST['group_id']);
        $stmt->bindParam(':address', $_POST['address']);
        $stmt->bindParam(':supplier_id', $_POST['supplier_id']);
        if ($stmt->execute()) {
            $_SESSION['message'] = "Supplier updated successfully";
            $_SESSION['msg_type'] = "success";
        }
    } elseif (isset($_POST['delete'])) {
        // Check if supplier is used in pricelist
        $check = $db->prepare("SELECT COUNT(*) as count FROM pricelist_tbl WHERE supplier_id = :supplier_id");
        $check->bindParam(':supplier_id', $_POST['supplier_id']);
        $check->execute();
        $result = $check->fetch(PDO::FETCH_ASSOC);
        
        if ($result['count'] > 0) {
            $_SESSION['message'] = "Cannot delete supplier. It is used in price list.";
            $_SESSION['msg_type'] = "error";
        } else {
            $query = "DELETE FROM supplier_tbl WHERE supplier_id = :supplier_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':supplier_id', $_POST['supplier_id']);
            if ($stmt->execute()) {
                $_SESSION['message'] = "Supplier deleted successfully";
                $_SESSION['msg_type'] = "success";
            }
        }
    }
    header("Location: suppliers.php");
    exit();
}

// Fetch all suppliers with group names
$query = "SELECT s.*, g.group_name 
          FROM supplier_tbl s
          LEFT JOIN group_tbl g ON s.group_id = g.group_id
          ORDER BY s.supplier_id";
$stmt = $db->prepare($query);
$stmt->execute();
$suppliers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch groups for dropdown
$query = "SELECT * FROM group_tbl ORDER BY group_name";
$stmt = $db->prepare($query);
$stmt->execute();
$groups = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<h2>Manage Suppliers</h2>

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
    <h3>Add New Supplier</h3>
    <form method="POST">
        <div class="form-group">
            <label>Supplier Name:</label>
            <input type="text" name="supplier" required placeholder="Enter supplier name">
        </div>
        <div class="form-group">
            <label>Group:</label>
            <select name="group_id" required>
                <option value="">Select Group</option>
                <?php foreach ($groups as $group): ?>
                    <option value="<?php echo $group['group_id']; ?>"><?php echo htmlspecialchars($group['group_name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Address:</label>
            <textarea name="address" rows="3" placeholder="Enter supplier address"></textarea>
        </div>
        <button type="submit" name="add" class="btn btn-submit">Add Supplier</button>
    </form>
</div>

<div class="table-container">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Supplier Name</th>
                <th>Group</th>
                <th>Address</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($suppliers as $supplier): ?>
            <tr>
                <td><?php echo $supplier['supplier_id']; ?></td>
                <td><?php echo htmlspecialchars($supplier['supplier']); ?></td>
                <td><?php echo htmlspecialchars($supplier['group_name']); ?></td>
                <td><?php echo htmlspecialchars($supplier['address']); ?></td>
                <td>
                    <button class="btn btn-edit" onclick="editSupplier(<?php echo $supplier['supplier_id']; ?>, '<?php echo htmlspecialchars($supplier['supplier']); ?>', <?php echo $supplier['group_id']; ?>, '<?php echo htmlspecialchars($supplier['address']); ?>')">Edit</button>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="supplier_id" value="<?php echo $supplier['supplier_id']; ?>">
                        <button type="submit" name="delete" class="btn btn-delete" onclick="return confirm('Are you sure you want to delete this supplier?')">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Edit Supplier Modal -->
<div id="editSupplierModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-edit"></i> Edit Supplier</h3>
            <button class="modal-close" onclick="closeSupplierModal()">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="supplier_id" id="edit_supplier_id">
            
            <div class="form-group">
                <label><i class="fas fa-truck"></i> Supplier Name:</label>
                <input type="text" name="supplier" id="edit_supplier_name" required placeholder="Enter supplier name">
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-layer-group"></i> Group:</label>
                <select name="group_id" id="edit_supplier_group" required>
                    <?php 
                    // Fetch groups for dropdown
                    $groups = $db->query("SELECT * FROM group_tbl ORDER BY group_name")->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($groups as $group): 
                    ?>
                        <option value="<?php echo $group['group_id']; ?>"><?php echo htmlspecialchars($group['group_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-map-marker-alt"></i> Address:</label>
                <textarea name="address" id="edit_supplier_address" rows="3" placeholder="Enter supplier address"></textarea>
            </div>
            
            <div class="form-row" style="display: flex; gap: 10px; margin-top: 20px;">
                <button type="submit" name="edit" class="btn btn-primary" style="flex: 1;">
                    <i class="fas fa-save"></i> Update Supplier
                </button>
                <button type="button" class="btn btn-outline" onclick="closeSupplierModal()" style="flex: 1;">
                    <i class="fas fa-times"></i> Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function editSupplier(id, name, groupId, address) {
    document.getElementById('edit_supplier_id').value = id;
    document.getElementById('edit_supplier_name').value = name;
    document.getElementById('edit_supplier_group').value = groupId;
    document.getElementById('edit_supplier_address').value = address;
    document.getElementById('editSupplierModal').classList.add('active');
}

function closeSupplierModal() {
    document.getElementById('editSupplierModal').classList.remove('active');
}
</script>

<?php include 'includes/footer.php'; ?>