<?php
require_once 'config/database.php';
require_once 'includes/search_functions.php';
include 'includes/header.php';

$database = new Database();
$db = $database->getConnection();

// Handle search
$search_term = $_GET['search'] ?? '';
$type_filter = $_GET['device_type'] ?? '';
$status_filter = $_GET['status'] ?? '';
$brand_filter = $_GET['brand_id'] ?? '';

$filters = [
    'device_type' => $type_filter,
    'status' => $status_filter,
    'brand_id' => $brand_filter
];

$search_performed = !empty($search_term) || !empty($type_filter) || !empty($status_filter) || !empty($brand_filter);

if ($search_performed) {
    $devices = searchDevices($db, $search_term, $filters);
} else {
    // Fetch all devices
    $query = "SELECT d.*, b.brand 
              FROM devices_tbl d
              LEFT JOIN brand_tbl b ON d.brand_id = b.brand_id
              ORDER BY d.device_id DESC";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $devices = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Fetch brands for dropdown
$brands = $db->query("SELECT brand_id, brand FROM brand_tbl ORDER BY brand")->fetchAll(PDO::FETCH_ASSOC);

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $errors = [];
    $form_data = [];
    
    if (isset($_POST['add'])) {
        // Validate required fields
        $required = ['device_code', 'device_name', 'device_type'];
        foreach ($required as $field) {
            if (empty($_POST[$field])) {
                $errors[] = ucfirst(str_replace('_', ' ', $field)) . ' is required';
            } else {
                $form_data[$field] = $_POST[$field];
            }
        }
        
        if (empty($errors)) {
            try {
                $query = "INSERT INTO devices_tbl 
                         (device_code, device_name, device_type, brand_id, model, serial_number,
                          purchase_date, warranty_until, location, status, last_maintenance,
                          next_maintenance, notes) 
                         VALUES 
                         (:device_code, :device_name, :device_type, :brand_id, :model, :serial_number,
                          :purchase_date, :warranty_until, :location, :status, :last_maintenance,
                          :next_maintenance, :notes)";
                
                $stmt = $db->prepare($query);
                $stmt->bindParam(':device_code', $_POST['device_code']);
                $stmt->bindParam(':device_name', $_POST['device_name']);
                $stmt->bindParam(':device_type', $_POST['device_type']);
                $stmt->bindParam(':brand_id', $_POST['brand_id']);
                $stmt->bindParam(':model', $_POST['model']);
                $stmt->bindParam(':serial_number', $_POST['serial_number']);
                $stmt->bindParam(':purchase_date', $_POST['purchase_date']);
                $stmt->bindParam(':warranty_until', $_POST['warranty_until']);
                $stmt->bindParam(':location', $_POST['location']);
                $stmt->bindParam(':status', $_POST['status']);
                $stmt->bindParam(':last_maintenance', $_POST['last_maintenance']);
                $stmt->bindParam(':next_maintenance', $_POST['next_maintenance']);
                $stmt->bindParam(':notes', $_POST['notes']);
                
                if ($stmt->execute()) {
                    $_SESSION['message'] = "Device added successfully";
                    $_SESSION['msg_type'] = "success";
                }
            } catch (PDOException $e) {
                if ($e->errorInfo[1] == 1062) {
                    $errors[] = "Device code already exists";
                } else {
                    $errors[] = "Database error: " . $e->getMessage();
                }
            }
        }
        
        if (!empty($errors)) {
            $_SESSION['errors'] = $errors;
            $_SESSION['form_data'] = $form_data;
        }
        
        header("Location: devices.php" . ($search_performed ? "?" . http_build_query($_GET) : ""));
        exit();
    }
    
    elseif (isset($_POST['edit'])) {
        $query = "UPDATE devices_tbl SET 
                  device_code = :device_code,
                  device_name = :device_name,
                  device_type = :device_type,
                  brand_id = :brand_id,
                  model = :model,
                  serial_number = :serial_number,
                  purchase_date = :purchase_date,
                  warranty_until = :warranty_until,
                  location = :location,
                  status = :status,
                  last_maintenance = :last_maintenance,
                  next_maintenance = :next_maintenance,
                  notes = :notes
                  WHERE device_id = :device_id";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':device_code', $_POST['device_code']);
        $stmt->bindParam(':device_name', $_POST['device_name']);
        $stmt->bindParam(':device_type', $_POST['device_type']);
        $stmt->bindParam(':brand_id', $_POST['brand_id']);
        $stmt->bindParam(':model', $_POST['model']);
        $stmt->bindParam(':serial_number', $_POST['serial_number']);
        $stmt->bindParam(':purchase_date', $_POST['purchase_date']);
        $stmt->bindParam(':warranty_until', $_POST['warranty_until']);
        $stmt->bindParam(':location', $_POST['location']);
        $stmt->bindParam(':status', $_POST['status']);
        $stmt->bindParam(':last_maintenance', $_POST['last_maintenance']);
        $stmt->bindParam(':next_maintenance', $_POST['next_maintenance']);
        $stmt->bindParam(':notes', $_POST['notes']);
        $stmt->bindParam(':device_id', $_POST['device_id']);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = "Device updated successfully";
            $_SESSION['msg_type'] = "success";
        } else {
            $_SESSION['message'] = "Error updating device";
            $_SESSION['msg_type'] = "error";
        }
        
        header("Location: devices.php" . ($search_performed ? "?" . http_build_query($_GET) : ""));
        exit();
    }
    
    elseif (isset($_POST['delete'])) {
        $query = "DELETE FROM devices_tbl WHERE device_id = :device_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':device_id', $_POST['device_id']);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = "Device deleted successfully";
            $_SESSION['msg_type'] = "success";
        } else {
            $_SESSION['message'] = "Error deleting device";
            $_SESSION['msg_type'] = "error";
        }
        
        header("Location: devices.php" . ($search_performed ? "?" . http_build_query($_GET) : ""));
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

<h2><i class="fas fa-laptop"></i> Devices Management</h2>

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
        <h3>Search Devices</h3>
    </div>
    
    <form method="GET" class="search-bar" id="searchForm">
        <div class="search-input" style="flex: 2;">
            <i class="fas fa-search"></i>
            <input type="text" 
                   name="search" 
                   placeholder="Search by code, name, model, serial..." 
                   value="<?php echo htmlspecialchars($search_term); ?>">
        </div>
        
        <div class="filter-group">
            <select name="device_type" class="filter-select" onchange="this.form.submit()">
                <option value="">All Types</option>
                <option value="EQUIPMENT" <?php echo $type_filter == 'EQUIPMENT' ? 'selected' : ''; ?>>Equipment</option>
                <option value="MACHINE" <?php echo $type_filter == 'MACHINE' ? 'selected' : ''; ?>>Machine</option>
                <option value="TOOL" <?php echo $type_filter == 'TOOL' ? 'selected' : ''; ?>>Tool</option>
                <option value="INSTRUMENT" <?php echo $type_filter == 'INSTRUMENT' ? 'selected' : ''; ?>>Instrument</option>
            </select>
        </div>
        
        <div class="filter-group">
            <select name="status" class="filter-select" onchange="this.form.submit()">
                <option value="">All Status</option>
                <option value="OPERATIONAL" <?php echo $status_filter == 'OPERATIONAL' ? 'selected' : ''; ?>>Operational</option>
                <option value="MAINTENANCE" <?php echo $status_filter == 'MAINTENANCE' ? 'selected' : ''; ?>>Maintenance</option>
                <option value="REPAIR" <?php echo $status_filter == 'REPAIR' ? 'selected' : ''; ?>>Repair</option>
                <option value="RETIRED" <?php echo $status_filter == 'RETIRED' ? 'selected' : ''; ?>>Retired</option>
            </select>
        </div>
        
        <button type="submit" class="search-btn">
            <i class="fas fa-search"></i> Search
        </button>
        
        <?php if ($search_performed): ?>
            <a href="devices.php" class="reset-btn">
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
                <select name="brand_id" class="filter-select" form="searchForm" onchange="this.form.submit()">
                    <option value="">All Brands</option>
                    <?php foreach ($brands as $brand): ?>
                        <option value="<?php echo $brand['brand_id']; ?>" <?php echo $brand_filter == $brand['brand_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($brand['brand']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>
</div>

<?php if ($search_performed): ?>
    <?php displaySearchResultsCount(count($devices)); ?>
<?php endif; ?>

<!-- Add Button -->
<button class="btn btn-primary" onclick="document.getElementById('addModal').classList.add('active')">
    <i class="fas fa-plus"></i> Add New Device
</button>

<!-- Devices Table -->
<div class="table-container">
    <h3>
        <i class="fas fa-list"></i>
        Devices List
        <?php if ($search_performed): ?>
            <small style="font-size: 0.9rem; color: var(--text-light); margin-left: 10px;">
                (Filtered results)
            </small>
        <?php endif; ?>
    </h3>
    
    <?php if (empty($devices)): ?>
        <div class="empty-state">
            <i class="fas fa-laptop"></i>
            <p>No devices found</p>
            <?php if ($search_performed): ?>
                <p>Try different search criteria</p>
                <a href="devices.php" class="btn btn-primary">Clear Filters</a>
            <?php else: ?>
                <p>Click "Add New Device" to create your first device</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Name</th>
                        <th>Type</th>
                        <th>Brand</th>
                        <th>Model</th>
                        <th>Location</th>
                        <th>Status</th>
                        <th>Next Maint.</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($devices as $device): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($device['device_code']); ?></strong></td>
                        <td><?php echo htmlspecialchars($device['device_name']); ?></td>
                        <td>
                            <span class="status-badge <?php 
                                echo $device['device_type'] == 'MACHINE' ? 'status-primary' : 
                                    ($device['device_type'] == 'EQUIPMENT' ? 'status-info' : 
                                    ($device['device_type'] == 'TOOL' ? 'status-warning' : 'status-success')); ?>">
                                <?php echo $device['device_type']; ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($device['brand'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($device['model'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($device['location'] ?? 'N/A'); ?></td>
                        <td>
                            <span class="status-badge <?php 
                                echo $device['status'] == 'OPERATIONAL' ? 'status-success' : 
                                    ($device['status'] == 'MAINTENANCE' ? 'status-warning' : 
                                    ($device['status'] == 'REPAIR' ? 'status-danger' : 'status-inactive')); ?>">
                                <?php echo $device['status']; ?>
                            </span>
                        </td>
                        <td>
                            <?php 
                            if ($device['next_maintenance']) {
                                $next = strtotime($device['next_maintenance']);
                                $now = time();
                                $days = round(($next - $now) / (60 * 60 * 24));
                                
                                if ($days < 0) {
                                    echo '<span class="status-badge status-danger">Overdue</span>';
                                } elseif ($days <= 7) {
                                    echo '<span class="status-badge status-warning">' . $days . ' days</span>';
                                } else {
                                    echo '<span class="status-badge status-success">' . $days . ' days</span>';
                                }
                            } else {
                                echo 'N/A';
                            }
                            ?>
                        </td>
                        <td>
                            <div class="action-group">
                                <button class="btn btn-sm btn-primary" onclick="editDevice(<?php echo htmlspecialchars(json_encode($device)); ?>)">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn btn-sm btn-info" onclick="viewDevice(<?php echo htmlspecialchars(json_encode($device)); ?>)">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this device?')">
                                    <input type="hidden" name="device_id" value="<?php echo $device['device_id']; ?>">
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
    <?php endif; ?>
</div>

<!-- Add Modal -->
<div id="addModal" class="modal">
    <div class="modal-content" style="max-width: 700px;">
        <div class="modal-header">
            <h3><i class="fas fa-plus-circle"></i> Add New Device</h3>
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
                    <label><i class="fas fa-barcode"></i> Device Code *</label>
                    <input type="text" name="device_code" required value="<?php echo isset($old_form_data['device_code']) ? htmlspecialchars($old_form_data['device_code']) : ''; ?>" placeholder="e.g., DEV-001">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Device Name *</label>
                    <input type="text" name="device_name" required value="<?php echo isset($old_form_data['device_name']) ? htmlspecialchars($old_form_data['device_name']) : ''; ?>" placeholder="e.g., CNC Machine">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-layer-group"></i> Device Type *</label>
                    <select name="device_type" required>
                        <option value="">Select Type</option>
                        <option value="EQUIPMENT" <?php echo (isset($old_form_data['device_type']) && $old_form_data['device_type'] == 'EQUIPMENT') ? 'selected' : ''; ?>>Equipment</option>
                        <option value="MACHINE" <?php echo (isset($old_form_data['device_type']) && $old_form_data['device_type'] == 'MACHINE') ? 'selected' : ''; ?>>Machine</option>
                        <option value="TOOL" <?php echo (isset($old_form_data['device_type']) && $old_form_data['device_type'] == 'TOOL') ? 'selected' : ''; ?>>Tool</option>
                        <option value="INSTRUMENT" <?php echo (isset($old_form_data['device_type']) && $old_form_data['device_type'] == 'INSTRUMENT') ? 'selected' : ''; ?>>Instrument</option>
                    </select>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Brand</label>
                    <select name="brand_id">
                        <option value="">Select Brand</option>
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
                    <label><i class="fas fa-cube"></i> Model</label>
                    <input type="text" name="model" value="<?php echo isset($old_form_data['model']) ? htmlspecialchars($old_form_data['model']) : ''; ?>" placeholder="e.g., CNC-2000">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-hashtag"></i> Serial Number</label>
                    <input type="text" name="serial_number" value="<?php echo isset($old_form_data['serial_number']) ? htmlspecialchars($old_form_data['serial_number']) : ''; ?>" placeholder="e.g., SN123456">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-calendar"></i> Purchase Date</label>
                    <input type="date" name="purchase_date" value="<?php echo isset($old_form_data['purchase_date']) ? htmlspecialchars($old_form_data['purchase_date']) : ''; ?>">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-calendar-check"></i> Warranty Until</label>
                    <input type="date" name="warranty_until" value="<?php echo isset($old_form_data['warranty_until']) ? htmlspecialchars($old_form_data['warranty_until']) : ''; ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-map-marker-alt"></i> Location</label>
                    <input type="text" name="location" value="<?php echo isset($old_form_data['location']) ? htmlspecialchars($old_form_data['location']) : ''; ?>" placeholder="e.g., Building A, Floor 2">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-info-circle"></i> Status</label>
                    <select name="status">
                        <option value="OPERATIONAL" <?php echo (!isset($old_form_data['status']) || $old_form_data['status'] == 'OPERATIONAL') ? 'selected' : ''; ?>>Operational</option>
                        <option value="MAINTENANCE" <?php echo (isset($old_form_data['status']) && $old_form_data['status'] == 'MAINTENANCE') ? 'selected' : ''; ?>>Under Maintenance</option>
                        <option value="REPAIR" <?php echo (isset($old_form_data['status']) && $old_form_data['status'] == 'REPAIR') ? 'selected' : ''; ?>>Needs Repair</option>
                        <option value="RETIRED" <?php echo (isset($old_form_data['status']) && $old_form_data['status'] == 'RETIRED') ? 'selected' : ''; ?>>Retired</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-tools"></i> Last Maintenance</label>
                    <input type="date" name="last_maintenance" value="<?php echo isset($old_form_data['last_maintenance']) ? htmlspecialchars($old_form_data['last_maintenance']) : ''; ?>">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-calendar-alt"></i> Next Maintenance</label>
                    <input type="date" name="next_maintenance" value="<?php echo isset($old_form_data['next_maintenance']) ? htmlspecialchars($old_form_data['next_maintenance']) : ''; ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-sticky-note"></i> Notes</label>
                <textarea name="notes" rows="3" placeholder="Additional notes..."><?php echo isset($old_form_data['notes']) ? htmlspecialchars($old_form_data['notes']) : ''; ?></textarea>
            </div>
            
            <div class="form-row" style="gap: 10px;">
                <button type="submit" name="add" class="btn btn-primary" style="flex: 1;">
                    <i class="fas fa-save"></i> Add Device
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
            <h3><i class="fas fa-edit"></i> Edit Device</h3>
            <button class="modal-close" onclick="document.getElementById('editModal').classList.remove('active')">&times;</button>
        </div>
        <form method="POST" id="editForm">
            <input type="hidden" name="device_id" id="edit_device_id">
            <?php if ($search_performed): ?>
                <?php foreach ($_GET as $key => $value): ?>
                    <input type="hidden" name="<?php echo htmlspecialchars($key); ?>" value="<?php echo htmlspecialchars($value); ?>">
                <?php endforeach; ?>
            <?php endif; ?>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-barcode"></i> Device Code *</label>
                    <input type="text" name="device_code" id="edit_device_code" required>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Device Name *</label>
                    <input type="text" name="device_name" id="edit_device_name" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-layer-group"></i> Device Type *</label>
                    <select name="device_type" id="edit_device_type" required>
                        <option value="EQUIPMENT">Equipment</option>
                        <option value="MACHINE">Machine</option>
                        <option value="TOOL">Tool</option>
                        <option value="INSTRUMENT">Instrument</option>
                    </select>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Brand</label>
                    <select name="brand_id" id="edit_brand_id">
                        <option value="">Select Brand</option>
                        <?php foreach ($brands as $brand): ?>
                            <option value="<?php echo $brand['brand_id']; ?>"><?php echo htmlspecialchars($brand['brand']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-cube"></i> Model</label>
                    <input type="text" name="model" id="edit_model">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-hashtag"></i> Serial Number</label>
                    <input type="text" name="serial_number" id="edit_serial_number">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-calendar"></i> Purchase Date</label>
                    <input type="date" name="purchase_date" id="edit_purchase_date">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-calendar-check"></i> Warranty Until</label>
                    <input type="date" name="warranty_until" id="edit_warranty_until">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-map-marker-alt"></i> Location</label>
                    <input type="text" name="location" id="edit_location">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-info-circle"></i> Status</label>
                    <select name="status" id="edit_status">
                        <option value="OPERATIONAL">Operational</option>
                        <option value="MAINTENANCE">Under Maintenance</option>
                        <option value="REPAIR">Needs Repair</option>
                        <option value="RETIRED">Retired</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-tools"></i> Last Maintenance</label>
                    <input type="date" name="last_maintenance" id="edit_last_maintenance">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-calendar-alt"></i> Next Maintenance</label>
                    <input type="date" name="next_maintenance" id="edit_next_maintenance">
                </div>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-sticky-note"></i> Notes</label>
                <textarea name="notes" id="edit_notes" rows="3"></textarea>
            </div>
            
            <div class="form-row" style="gap: 10px;">
                <button type="submit" name="edit" class="btn btn-primary" style="flex: 1;">
                    <i class="fas fa-save"></i> Update Device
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
            <h3><i class="fas fa-eye"></i> Device Details</h3>
            <button class="modal-close" onclick="document.getElementById('viewModal').classList.remove('active')">&times;</button>
        </div>
        <div class="device-details" style="padding: 20px;">
            <table style="width: 100%; border-collapse: collapse;">
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600; width: 150px;">Device Code:</td>
                    <td style="padding: 10px;" id="view_device_code"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Device Name:</td>
                    <td style="padding: 10px;" id="view_device_name"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Device Type:</td>
                    <td style="padding: 10px;" id="view_device_type"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Brand:</td>
                    <td style="padding: 10px;" id="view_brand"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Model:</td>
                    <td style="padding: 10px;" id="view_model"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Serial Number:</td>
                    <td style="padding: 10px;" id="view_serial"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Purchase Date:</td>
                    <td style="padding: 10px;" id="view_purchase"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Warranty Until:</td>
                    <td style="padding: 10px;" id="view_warranty"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Location:</td>
                    <td style="padding: 10px;" id="view_location"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Status:</td>
                    <td style="padding: 10px;" id="view_status"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Last Maintenance:</td>
                    <td style="padding: 10px;" id="view_last_maint"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Next Maintenance:</td>
                    <td style="padding: 10px;" id="view_next_maint"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Notes:</td>
                    <td style="padding: 10px;" id="view_notes"></td>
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
function editDevice(device) {
    document.getElementById('edit_device_id').value = device.device_id;
    document.getElementById('edit_device_code').value = device.device_code;
    document.getElementById('edit_device_name').value = device.device_name;
    document.getElementById('edit_device_type').value = device.device_type;
    document.getElementById('edit_brand_id').value = device.brand_id || '';
    document.getElementById('edit_model').value = device.model || '';
    document.getElementById('edit_serial_number').value = device.serial_number || '';
    document.getElementById('edit_purchase_date').value = device.purchase_date || '';
    document.getElementById('edit_warranty_until').value = device.warranty_until || '';
    document.getElementById('edit_location').value = device.location || '';
    document.getElementById('edit_status').value = device.status;
    document.getElementById('edit_last_maintenance').value = device.last_maintenance || '';
    document.getElementById('edit_next_maintenance').value = device.next_maintenance || '';
    document.getElementById('edit_notes').value = device.notes || '';
    
    document.getElementById('editModal').classList.add('active');
}

function viewDevice(device) {
    document.getElementById('view_device_code').textContent = device.device_code;
    document.getElementById('view_device_name').textContent = device.device_name;
    document.getElementById('view_device_type').textContent = device.device_type;
    document.getElementById('view_brand').textContent = device.brand || 'N/A';
    document.getElementById('view_model').textContent = device.model || 'N/A';
    document.getElementById('view_serial').textContent = device.serial_number || 'N/A';
    document.getElementById('view_purchase').textContent = device.purchase_date || 'N/A';
    document.getElementById('view_warranty').textContent = device.warranty_until || 'N/A';
    document.getElementById('view_location').textContent = device.location || 'N/A';
    
    let statusClass = device.status == 'OPERATIONAL' ? 'status-success' : 
                     (device.status == 'MAINTENANCE' ? 'status-warning' : 
                     (device.status == 'REPAIR' ? 'status-danger' : 'status-inactive'));
    document.getElementById('view_status').innerHTML = `<span class="status-badge ${statusClass}">${device.status}</span>`;
    
    document.getElementById('view_last_maint').textContent = device.last_maintenance || 'N/A';
    document.getElementById('view_next_maint').textContent = device.next_maintenance || 'N/A';
    document.getElementById('view_notes').textContent = device.notes || 'No notes';
    document.getElementById('view_created').textContent = new Date(device.created_at).toLocaleString();
    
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
<?php if (!empty($brand_filter)): ?>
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