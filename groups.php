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
    $groups = searchGroups($db, $search_term);
} else {
    // Fetch all groups
    $query = "SELECT * FROM group_tbl ORDER BY group_id";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $groups = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Handle CRUD operations (same as before)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add'])) {
        $query = "INSERT INTO group_tbl (group_name) VALUES (:group_name)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':group_name', $_POST['group_name']);
        if ($stmt->execute()) {
            $_SESSION['message'] = "Group added successfully";
            $_SESSION['msg_type'] = "success";
        }
    } elseif (isset($_POST['edit'])) {
        $query = "UPDATE group_tbl SET group_name = :group_name WHERE group_id = :group_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':group_name', $_POST['group_name']);
        $stmt->bindParam(':group_id', $_POST['group_id']);
        if ($stmt->execute()) {
            $_SESSION['message'] = "Group updated successfully";
            $_SESSION['msg_type'] = "success";
        }
    } elseif (isset($_POST['delete'])) {
        $query = "DELETE FROM group_tbl WHERE group_id = :group_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':group_id', $_POST['group_id']);
        if ($stmt->execute()) {
            $_SESSION['message'] = "Group deleted successfully";
            $_SESSION['msg_type'] = "success";
        }
    }
    header("Location: groups.php" . ($search_performed ? "?search=" . urlencode($search_term) : ""));
    exit();
}
?>

<h2><i class="fas fa-layer-group"></i> Manage Groups</h2>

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
        <h3>Search Groups</h3>
    </div>
    
    <form method="GET" class="search-bar">
        <div class="search-input">
            <i class="fas fa-search"></i>
            <input type="text" 
                   name="search" 
                   placeholder="Search by group name..." 
                   value="<?php echo htmlspecialchars($search_term); ?>"
                   autocomplete="off">
        </div>
        <button type="submit" class="search-btn">
            <i class="fas fa-search"></i> Search
        </button>
        <?php if ($search_performed): ?>
            <a href="groups.php" class="reset-btn">
                <i class="fas fa-times"></i> Clear
            </a>
        <?php endif; ?>
    </form>
    
    <!-- Quick filter badges -->
    <div class="quick-filters">
        <span class="filter-badge" onclick="filterGroups('all')">
            <i class="fas fa-list"></i> All Groups
        </span>
        <span class="filter-badge" onclick="filterGroups('recent')">
            <i class="fas fa-clock"></i> Recently Added
        </span>
    </div>
</div>

<?php if ($search_performed): ?>
    <?php displaySearchResultsCount(count($groups)); ?>
<?php endif; ?>

<div class="form-container">
    <h3><i class="fas fa-plus-circle"></i> Add New Group</h3>
    <form method="POST">
        <div class="form-group">
            <label><i class="fas fa-layer-group"></i> Group Name:</label>
            <input type="text" name="group_name" required placeholder="Enter group name">
        </div>
        <button type="submit" name="add" class="btn btn-primary">
            <i class="fas fa-plus"></i> Add Group
        </button>
    </form>
</div>

<div class="table-container">
    <h3>
        <i class="fas fa-list"></i>
        Groups List
        <?php if ($search_performed): ?>
            <small style="font-size: 0.9rem; color: var(--text-light); margin-left: 10px;">
                (Search results for "<?php echo htmlspecialchars($search_term); ?>")
            </small>
        <?php endif; ?>
    </h3>
    
    <?php if (empty($groups)): ?>
        <div class="empty-state">
            <i class="fas fa-layer-group"></i>
            <p>No groups found</p>
            <?php if ($search_performed): ?>
                <p>Try a different search term</p>
            <?php else: ?>
                <p>Click "Add Group" to create your first group</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Group Name</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($groups as $group): ?>
                    <tr>
                        <td>#<?php echo $group['group_id']; ?></td>
                        <td><?php echo htmlspecialchars($group['group_name']); ?></td>
                        <td>
                            <div class="action-group">
                                <button class="btn btn-sm btn-primary" onclick="editGroup(<?php echo $group['group_id']; ?>, '<?php echo htmlspecialchars($group['group_name']); ?>')">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="group_id" value="<?php echo $group['group_id']; ?>">
                                    <button type="submit" name="delete" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this group?')">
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

<!-- Edit Modal (same as before) -->
<div id="editGroupModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-edit"></i> Edit Group</h3>
            <button class="modal-close" onclick="closeGroupModal()">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="group_id" id="edit_group_id">
            <?php if ($search_performed): ?>
                <input type="hidden" name="search" value="<?php echo htmlspecialchars($search_term); ?>">
            <?php endif; ?>
            <div class="form-group">
                <label><i class="fas fa-layer-group"></i> Group Name:</label>
                <input type="text" name="group_name" id="edit_group_name" required placeholder="Enter group name">
            </div>
            <div class="form-row" style="display: flex; gap: 10px; margin-top: 20px;">
                <button type="submit" name="edit" class="btn btn-primary" style="flex: 1;">
                    <i class="fas fa-save"></i> Update Group
                </button>
                <button type="button" class="btn btn-outline" onclick="closeGroupModal()" style="flex: 1;">
                    <i class="fas fa-times"></i> Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function editGroup(id, name) {
    document.getElementById('edit_group_id').value = id;
    document.getElementById('edit_group_name').value = name;
    document.getElementById('editGroupModal').classList.add('active');
}

function closeGroupModal() {
    document.getElementById('editGroupModal').classList.remove('active');
}

function filterGroups(type) {
    if (type === 'all') {
        window.location.href = 'groups.php';
    } else if (type === 'recent') {
        // This would require a different query, but for demo we'll just show all
        window.location.href = 'groups.php';
    }
}

// Live search (optional - can be implemented with AJAX)
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.querySelector('input[name="search"]');
    if (searchInput) {
        searchInput.addEventListener('keyup', function(e) {
            if (e.key === 'Enter') {
                this.form.submit();
            }
        });
    }
});
</script>

<?php include 'includes/footer.php'; ?>