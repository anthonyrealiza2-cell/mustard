<?php
require_once 'config/database.php';
require_once 'includes/search_functions.php';
include 'includes/header.php';

$database = new Database();
$db = $database->getConnection();

// Handle search
$search_term = $_GET['search'] ?? '';
$type_filter = $_GET['report_type'] ?? '';
$format_filter = $_GET['format'] ?? '';
$status_filter = $_GET['status'] ?? '';

$filters = [
    'report_type' => $type_filter,
    'format' => $format_filter,
    'status' => $status_filter
];

$search_performed = !empty($search_term) || !empty($type_filter) || !empty($format_filter) || !empty($status_filter);

if ($search_performed) {
    $reports = searchReports($db, $search_term, $filters);
} else {
    // Fetch all reports
    $query = "SELECT * FROM reports_tbl ORDER BY generated_date DESC";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $reports = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $errors = [];
    $form_data = [];
    
    if (isset($_POST['generate'])) {
        // Validate required fields
        $required = ['report_name', 'report_type'];
        foreach ($required as $field) {
            if (empty($_POST[$field])) {
                $errors[] = ucfirst(str_replace('_', ' ', $field)) . ' is required';
            } else {
                $form_data[$field] = $_POST[$field];
            }
        }
        
        if (empty($errors)) {
            try {
                // Build parameters JSON
                $parameters = [];
                if (!empty($_POST['date_from'])) $parameters['date_from'] = $_POST['date_from'];
                if (!empty($_POST['date_to'])) $parameters['date_to'] = $_POST['date_to'];
                if (!empty($_POST['department'])) $parameters['department'] = $_POST['department'];
                if (!empty($_POST['category'])) $parameters['category'] = $_POST['category'];
                
                $parameters_json = !empty($parameters) ? json_encode($parameters) : null;
                
                $query = "INSERT INTO reports_tbl 
                         (report_name, report_type, description, parameters, generated_by, format, status) 
                         VALUES 
                         (:report_name, :report_type, :description, :parameters, :generated_by, :format, 'PENDING')";
                
                $stmt = $db->prepare($query);
                $stmt->bindParam(':report_name', $_POST['report_name']);
                $stmt->bindParam(':report_type', $_POST['report_type']);
                $stmt->bindParam(':description', $_POST['description']);
                $stmt->bindParam(':parameters', $parameters_json);
                $stmt->bindParam(':generated_by', $_POST['generated_by']);
                $stmt->bindParam(':format', $_POST['format']);
                
                if ($stmt->execute()) {
                    $report_id = $db->lastInsertId();
                    
                    // Simulate report generation (in real app, this would generate actual file)
                    $file_path = "reports/report_" . $report_id . "_" . date('YmdHis') . "." . strtolower($_POST['format']);
                    
                    $update = $db->prepare("UPDATE reports_tbl SET status = 'COMPLETED', file_path = :file_path WHERE report_id = :report_id");
                    $update->bindParam(':file_path', $file_path);
                    $update->bindParam(':report_id', $report_id);
                    $update->execute();
                    
                    $_SESSION['message'] = "Report generated successfully";
                    $_SESSION['msg_type'] = "success";
                }
            } catch (PDOException $e) {
                $errors[] = "Database error: " . $e->getMessage();
            }
        }
        
        if (!empty($errors)) {
            $_SESSION['errors'] = $errors;
            $_SESSION['form_data'] = $form_data;
        }
        
        header("Location: reports.php" . ($search_performed ? "?" . http_build_query($_GET) : ""));
        exit();
    }
    
    elseif (isset($_POST['delete'])) {
        // Delete report file if exists
        $stmt = $db->prepare("SELECT file_path FROM reports_tbl WHERE report_id = :report_id");
        $stmt->bindParam(':report_id', $_POST['report_id']);
        $stmt->execute();
        $report = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($report && $report['file_path'] && file_exists($report['file_path'])) {
            unlink($report['file_path']);
        }
        
        $query = "DELETE FROM reports_tbl WHERE report_id = :report_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':report_id', $_POST['report_id']);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = "Report deleted successfully";
            $_SESSION['msg_type'] = "success";
        } else {
            $_SESSION['message'] = "Error deleting report";
            $_SESSION['msg_type'] = "error";
        }
        
        header("Location: reports.php" . ($search_performed ? "?" . http_build_query($_GET) : ""));
        exit();
    }
    
    elseif (isset($_POST['regenerate'])) {
        $query = "UPDATE reports_tbl SET status = 'PENDING', generated_date = CURRENT_TIMESTAMP WHERE report_id = :report_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':report_id', $_POST['report_id']);
        
        if ($stmt->execute()) {
            // Simulate regeneration
            sleep(1);
            $update = $db->prepare("UPDATE reports_tbl SET status = 'COMPLETED' WHERE report_id = :report_id");
            $update->bindParam(':report_id', $_POST['report_id']);
            $update->execute();
            
            $_SESSION['message'] = "Report regenerated successfully";
            $_SESSION['msg_type'] = "success";
        }
        
        header("Location: reports.php" . ($search_performed ? "?" . http_build_query($_GET) : ""));
        exit();
    }
}

// Get available report types for quick generation
$report_types = [
    'INVENTORY' => 'Inventory Report',
    'LABOR' => 'Labor Report',
    'PRODUCTION' => 'Production Report',
    'FINANCIAL' => 'Financial Report',
    'MAINTENANCE' => 'Maintenance Report'
];

// Display messages
$display_message = $_SESSION['message'] ?? '';
$display_msg_type = $_SESSION['msg_type'] ?? '';
unset($_SESSION['message'], $_SESSION['msg_type']);

$validation_errors = $_SESSION['errors'] ?? [];
$old_form_data = $_SESSION['form_data'] ?? [];
unset($_SESSION['errors'], $_SESSION['form_data']);
?>

<h2><i class="fas fa-chart-bar"></i> Reports Generation</h2>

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

<!-- Quick Report Generation -->
<div class="search-section">
    <div class="search-header">
        <i class="fas fa-file"></i>
        <h3>Generate New Report</h3>
    </div>
    
    <form method="POST" class="form-container" style="max-width: 100%; margin: 0;">
        <div class="form-row">
            <div class="form-group">
                <label><i class="fas fa-tag"></i> Report Name *</label>
                <input type="text" name="report_name" required value="<?php echo isset($old_form_data['report_name']) ? htmlspecialchars($old_form_data['report_name']) : ''; ?>" placeholder="e.g., Monthly Inventory Summary">
            </div>
            <div class="form-group">
                <label><i class="fas fa-layer-group"></i> Report Type *</label>
                <select name="report_type" required>
                    <option value="">Select Type</option>
                    <?php foreach ($report_types as $value => $label): ?>
                        <option value="<?php echo $value; ?>" <?php echo (isset($old_form_data['report_type']) && $old_form_data['report_type'] == $value) ? 'selected' : ''; ?>>
                            <?php echo $label; ?>
                        </option>
                    <?php endforeach; ?>
                    <option value="CUSTOM" <?php echo (isset($old_form_data['report_type']) && $old_form_data['report_type'] == 'CUSTOM') ? 'selected' : ''; ?>>Custom Report</option>
                </select>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label><i class="fas fa-calendar"></i> Date From</label>
                <input type="date" name="date_from" value="<?php echo isset($old_form_data['date_from']) ? htmlspecialchars($old_form_data['date_from']) : date('Y-m-01'); ?>">
            </div>
            <div class="form-group">
                <label><i class="fas fa-calendar"></i> Date To</label>
                <input type="date" name="date_to" value="<?php echo isset($old_form_data['date_to']) ? htmlspecialchars($old_form_data['date_to']) : date('Y-m-d'); ?>">
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label><i class="fas fa-building"></i> Department</label>
                <select name="department">
                    <option value="">All Departments</option>
                    <option value="FABRICATION" <?php echo (isset($old_form_data['department']) && $old_form_data['department'] == 'FABRICATION') ? 'selected' : ''; ?>>Fabrication</option>
                    <option value="ASSEMBLY" <?php echo (isset($old_form_data['department']) && $old_form_data['department'] == 'ASSEMBLY') ? 'selected' : ''; ?>>Assembly</option>
                    <option value="QA" <?php echo (isset($old_form_data['department']) && $old_form_data['department'] == 'QA') ? 'selected' : ''; ?>>Quality Assurance</option>
                    <option value="WAREHOUSE" <?php echo (isset($old_form_data['department']) && $old_form_data['department'] == 'WAREHOUSE') ? 'selected' : ''; ?>>Warehouse</option>
                </select>
            </div>
            <div class="form-group">
                <label><i class="fas fa-filter"></i> Category</label>
                <select name="category">
                    <option value="">All Categories</option>
                    <option value="RAW" <?php echo (isset($old_form_data['category']) && $old_form_data['category'] == 'RAW') ? 'selected' : ''; ?>>Raw Materials</option>
                    <option value="FINISHED" <?php echo (isset($old_form_data['category']) && $old_form_data['category'] == 'FINISHED') ? 'selected' : ''; ?>>Finished Goods</option>
                    <option value="ELECTRICAL" <?php echo (isset($old_form_data['category']) && $old_form_data['category'] == 'ELECTRICAL') ? 'selected' : ''; ?>>Electrical Parts</option>
                </select>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label><i class="fas fa-file"></i> Format *</label>
                <select name="format" required>
                    <option value="PDF" <?php echo (!isset($old_form_data['format']) || $old_form_data['format'] == 'PDF') ? 'selected' : ''; ?>>PDF</option>
                    <option value="EXCEL" <?php echo (isset($old_form_data['format']) && $old_form_data['format'] == 'EXCEL') ? 'selected' : ''; ?>>Excel</option>
                    <option value="CSV" <?php echo (isset($old_form_data['format']) && $old_form_data['format'] == 'CSV') ? 'selected' : ''; ?>>CSV</option>
                    <option value="HTML" <?php echo (isset($old_form_data['format']) && $old_form_data['format'] == 'HTML') ? 'selected' : ''; ?>>HTML</option>
                </select>
            </div>
            <div class="form-group">
                <label><i class="fas fa-user"></i> Generated By</label>
                <input type="text" name="generated_by" value="<?php echo isset($old_form_data['generated_by']) ? htmlspecialchars($old_form_data['generated_by']) : 'Admin'; ?>">
            </div>
        </div>
        
        <div class="form-group">
            <label><i class="fas fa-align-left"></i> Description</label>
            <textarea name="description" rows="2"><?php echo isset($old_form_data['description']) ? htmlspecialchars($old_form_data['description']) : ''; ?></textarea>
        </div>
        
        <button type="submit" name="generate" class="btn btn-primary">
            <i class="fas fa-play"></i> Generate Report
        </button>
    </form>
</div>

<!-- Search Section for Reports List -->
<div class="search-section">
    <div class="search-header">
        <i class="fas fa-search"></i>
        <h3>Search Generated Reports</h3>
    </div>
    
    <form method="GET" class="search-bar" id="searchForm">
        <div class="search-input" style="flex: 2;">
            <i class="fas fa-search"></i>
            <input type="text" 
                   name="search" 
                   placeholder="Search by name, description..." 
                   value="<?php echo htmlspecialchars($search_term); ?>">
        </div>
        
        <div class="filter-group">
            <select name="report_type" class="filter-select" onchange="this.form.submit()">
                <option value="">All Types</option>
                <?php foreach ($report_types as $value => $label): ?>
                    <option value="<?php echo $value; ?>" <?php echo $type_filter == $value ? 'selected' : ''; ?>>
                        <?php echo $label; ?>
                    </option>
                <?php endforeach; ?>
                <option value="CUSTOM" <?php echo $type_filter == 'CUSTOM' ? 'selected' : ''; ?>>Custom</option>
            </select>
        </div>
        
        <div class="filter-group">
            <select name="format" class="filter-select" onchange="this.form.submit()">
                <option value="">All Formats</option>
                <option value="PDF" <?php echo $format_filter == 'PDF' ? 'selected' : ''; ?>>PDF</option>
                <option value="EXCEL" <?php echo $format_filter == 'EXCEL' ? 'selected' : ''; ?>>Excel</option>
                <option value="CSV" <?php echo $format_filter == 'CSV' ? 'selected' : ''; ?>>CSV</option>
                <option value="HTML" <?php echo $format_filter == 'HTML' ? 'selected' : ''; ?>>HTML</option>
            </select>
        </div>
        
        <button type="submit" class="search-btn">
            <i class="fas fa-search"></i> Search
        </button>
        
        <?php if ($search_performed): ?>
            <a href="reports.php" class="reset-btn">
                <i class="fas fa-times"></i> Clear
            </a>
        <?php endif; ?>
    </form>
</div>

<?php if ($search_performed): ?>
    <?php displaySearchResultsCount(count($reports)); ?>
<?php endif; ?>

<!-- Reports List Table -->
<div class="table-container">
    <h3>
        <i class="fas fa-list"></i>
        Generated Reports
        <?php if ($search_performed): ?>
            <small style="font-size: 0.9rem; color: var(--text-light); margin-left: 10px;">
                (Filtered results)
            </small>
        <?php endif; ?>
    </h3>
    
    <?php if (empty($reports)): ?>
        <div class="empty-state">
            <i class="fas fa-file"></i>
            <p>No reports found</p>
            <?php if ($search_performed): ?>
                <p>Try different search criteria</p>
                <a href="reports.php" class="btn btn-primary">Clear Filters</a>
            <?php else: ?>
                <p>Click "Generate Report" to create your first report</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Report Name</th>
                        <th>Type</th>
                        <th>Format</th>
                        <th>Generated</th>
                        <th>Generated By</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reports as $report): ?>
                    <tr>
                        <td>#<?php echo $report['report_id']; ?></td>
                        <td>
                            <strong><?php echo htmlspecialchars($report['report_name']); ?></strong>
                            <?php if ($report['description']): ?>
                                <br><small><?php echo htmlspecialchars(substr($report['description'], 0, 50)) . '...'; ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="status-badge <?php 
                                echo $report['report_type'] == 'INVENTORY' ? 'status-info' : 
                                    ($report['report_type'] == 'LABOR' ? 'status-primary' : 
                                    ($report['report_type'] == 'PRODUCTION' ? 'status-success' : 
                                    ($report['report_type'] == 'FINANCIAL' ? 'status-warning' : 'status-secondary'))); ?>">
                                <?php echo $report['report_type']; ?>
                            </span>
                        </td>
                        <td>
                            <span class="status-badge <?php 
                                echo $report['format'] == 'PDF' ? 'status-danger' : 
                                    ($report['format'] == 'EXCEL' ? 'status-success' : 
                                    ($report['format'] == 'CSV' ? 'status-info' : 'status-primary')); ?>">
                                <?php echo $report['format']; ?>
                            </span>
                        </td>
                        <td><?php echo date('Y-m-d H:i', strtotime($report['generated_date'])); ?></td>
                        <td><?php echo htmlspecialchars($report['generated_by'] ?? 'System'); ?></td>
                        <td>
                            <span class="status-badge <?php 
                                echo $report['status'] == 'COMPLETED' ? 'status-success' : 
                                    ($report['status'] == 'PENDING' ? 'status-warning' : 'status-danger'); ?>">
                                <?php echo $report['status']; ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-group">
                                <?php if ($report['status'] == 'COMPLETED' && $report['file_path']): ?>
                                    <a href="#" class="btn btn-sm btn-success" onclick="alert('Download simulated - File: <?php echo $report['file_path']; ?>')">
                                        <i class="fas fa-download"></i>
                                    </a>
                                <?php endif; ?>
                                
                                <button class="btn btn-sm btn-info" onclick="viewReport(<?php echo htmlspecialchars(json_encode($report)); ?>)">
                                    <i class="fas fa-eye"></i>
                                </button>
                                
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="report_id" value="<?php echo $report['report_id']; ?>">
                                    <?php if ($search_performed): ?>
                                        <?php foreach ($_GET as $key => $value): ?>
                                            <input type="hidden" name="<?php echo htmlspecialchars($key); ?>" value="<?php echo htmlspecialchars($value); ?>">
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                    <button type="submit" name="regenerate" class="btn btn-sm btn-primary">
                                        <i class="fas fa-sync"></i>
                                    </button>
                                    <button type="submit" name="delete" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this report?')">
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

<!-- View Modal -->
<div id="viewModal" class="modal">
    <div class="modal-content" style="max-width: 600px;">
        <div class="modal-header">
            <h3><i class="fas fa-eye"></i> Report Details</h3>
            <button class="modal-close" onclick="document.getElementById('viewModal').classList.remove('active')">&times;</button>
        </div>
        <div class="report-details" style="padding: 20px;">
            <table style="width: 100%; border-collapse: collapse;">
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600; width: 120px;">Report ID:</td>
                    <td style="padding: 10px;" id="view_id"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Report Name:</td>
                    <td style="padding: 10px;" id="view_name"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Type:</td>
                    <td style="padding: 10px;" id="view_type"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Format:</td>
                    <td style="padding: 10px;" id="view_format"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Description:</td>
                    <td style="padding: 10px;" id="view_description"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Parameters:</td>
                    <td style="padding: 10px;" id="view_parameters"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Generated By:</td>
                    <td style="padding: 10px;" id="view_generated_by"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Generated Date:</td>
                    <td style="padding: 10px;" id="view_date"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Status:</td>
                    <td style="padding: 10px;" id="view_status"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">File Path:</td>
                    <td style="padding: 10px;" id="view_file"></td>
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
function viewReport(report) {
    document.getElementById('view_id').textContent = '#' + report.report_id;
    document.getElementById('view_name').textContent = report.report_name;
    
    let typeClass = report.report_type == 'INVENTORY' ? 'status-info' : 
                   (report.report_type == 'LABOR' ? 'status-primary' : 
                   (report.report_type == 'PRODUCTION' ? 'status-success' : 
                   (report.report_type == 'FINANCIAL' ? 'status-warning' : 'status-secondary')));
    document.getElementById('view_type').innerHTML = `<span class="status-badge ${typeClass}">${report.report_type}</span>`;
    
    let formatClass = report.format == 'PDF' ? 'status-danger' : 
                     (report.format == 'EXCEL' ? 'status-success' : 
                     (report.format == 'CSV' ? 'status-info' : 'status-primary'));
    document.getElementById('view_format').innerHTML = `<span class="status-badge ${formatClass}">${report.format}</span>`;
    
    document.getElementById('view_description').textContent = report.description || 'No description';
    
    if (report.parameters) {
        try {
            let params = JSON.parse(report.parameters);
            let paramsHtml = '<ul style="margin: 0; padding-left: 20px;">';
            for (let [key, value] of Object.entries(params)) {
                paramsHtml += `<li><strong>${key}:</strong> ${value}</li>`;
            }
            paramsHtml += '</ul>';
            document.getElementById('view_parameters').innerHTML = paramsHtml;
        } catch (e) {
            document.getElementById('view_parameters').textContent = report.parameters;
        }
    } else {
        document.getElementById('view_parameters').textContent = 'No parameters';
    }
    
    document.getElementById('view_generated_by').textContent = report.generated_by || 'System';
    document.getElementById('view_date').textContent = new Date(report.generated_date).toLocaleString();
    
    let statusClass = report.status == 'COMPLETED' ? 'status-success' : 
                     (report.status == 'PENDING' ? 'status-warning' : 'status-danger');
    document.getElementById('view_status').innerHTML = `<span class="status-badge ${statusClass}">${report.status}</span>`;
    
    document.getElementById('view_file').textContent = report.file_path || 'Not available';
    
    document.getElementById('viewModal').classList.add('active');
}

// Show generate form if there are errors
<?php if (!empty($validation_errors)): ?>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelector('.form-container').scrollIntoView({ behavior: 'smooth' });
});
<?php endif; ?>
</script>

<?php include 'includes/footer.php'; ?>