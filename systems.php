<?php
require_once 'config/database.php';
include 'includes/header.php';

$database = new Database();
$db = $database->getConnection();

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add'])) {
        $query = "INSERT INTO system_tbl (system) VALUES (:system)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':system', $_POST['system']);
        if ($stmt->execute()) {
            $_SESSION['message'] = "System added successfully";
            $_SESSION['msg_type'] = "success";
        }
    } elseif (isset($_POST['edit'])) {
        $query = "UPDATE system_tbl SET system = :system WHERE system_id = :system_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':system', $_POST['system']);
        $stmt->bindParam(':system_id', $_POST['system_id']);
        if ($stmt->execute()) {
            $_SESSION['message'] = "System updated successfully";
            $_SESSION['msg_type'] = "success";
        }
    } elseif (isset($_POST['delete'])) {
        // Check if system is used in pricelist
        $check = $db->prepare("SELECT COUNT(*) as count FROM pricelist_tbl WHERE system_id = :system_id");
        $check->bindParam(':system_id', $_POST['system_id']);
        $check->execute();
        $result = $check->fetch(PDO::FETCH_ASSOC);
        
        if ($result['count'] > 0) {
            $_SESSION['message'] = "Cannot delete system. It is used in price list.";
            $_SESSION['msg_type'] = "error";
        } else {
            $query = "DELETE FROM system_tbl WHERE system_id = :system_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':system_id', $_POST['system_id']);
            if ($stmt->execute()) {
                $_SESSION['message'] = "System deleted successfully";
                $_SESSION['msg_type'] = "success";
            }
        }
    }
    header("Location: systems.php");
    exit();
}

// Fetch all systems
$query = "SELECT * FROM system_tbl ORDER BY system_id";
$stmt = $db->prepare($query);
$stmt->execute();
$systems = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<h2>Manage Systems</h2>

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
    <h3>Add New System</h3>
    <form method="POST">
        <div class="form-group">
            <label>System Name:</label>
            <input type="text" name="system" required placeholder="Enter system name">
        </div>
        <button type="submit" name="add" class="btn btn-submit">Add System</button>
    </form>
</div>

<div class="table-container">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>System Name</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($systems as $system): ?>
            <tr>
                <td><?php echo $system['system_id']; ?></td>
                <td><?php echo htmlspecialchars($system['system']); ?></td>
                <td>
                    <button class="btn btn-edit" onclick="editSystem(<?php echo $system['system_id']; ?>, '<?php echo htmlspecialchars($system['system']); ?>')">Edit</button>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="system_id" value="<?php echo $system['system_id']; ?>">
                        <button type="submit" name="delete" class="btn btn-delete" onclick="return confirm('Are you sure you want to delete this system?')">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Edit System Modal -->
<div id="editSystemModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-edit"></i> Edit System</h3>
            <button class="modal-close" onclick="closeSystemModal()">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="system_id" id="edit_system_id">
            
            <div class="form-group">
                <label><i class="fas fa-microchip"></i> System Name:</label>
                <input type="text" name="system" id="edit_system_name" required placeholder="Enter system name">
            </div>
            
            <div class="form-row" style="display: flex; gap: 10px; margin-top: 20px;">
                <button type="submit" name="edit" class="btn btn-primary" style="flex: 1;">
                    <i class="fas fa-save"></i> Update System
                </button>
                <button type="button" class="btn btn-outline" onclick="closeSystemModal()" style="flex: 1;">
                    <i class="fas fa-times"></i> Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function editSystem(id, name) {
    document.getElementById('edit_system_id').value = id;
    document.getElementById('edit_system_name').value = name;
    document.getElementById('editSystemModal').classList.add('active');
}

function closeSystemModal() {
    document.getElementById('editSystemModal').classList.remove('active');
}
</script>

<?php include 'includes/footer.php'; ?>