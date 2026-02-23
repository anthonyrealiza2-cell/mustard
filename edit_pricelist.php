<?php
require_once 'config/database.php';
include 'includes/header.php';

$database = new Database();
$db = $database->getConnection();

$item_id = $_GET['id'] ?? 0;

// Fetch item details
$query = "SELECT * FROM pricelist_tbl WHERE item_id = :item_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':item_id', $item_id);
$stmt->execute();
$item = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$item) {
    header("Location: pricelist.php");
    exit();
}

// Fetch dropdown data
$systems = $db->query("SELECT * FROM system_tbl ORDER BY system")->fetchAll(PDO::FETCH_ASSOC);
$products = $db->query("SELECT * FROM product_tbl ORDER BY product")->fetchAll(PDO::FETCH_ASSOC);
$subproducts = $db->query("SELECT * FROM subproduct_tbl ORDER BY subproduct")->fetchAll(PDO::FETCH_ASSOC);
$brands = $db->query("SELECT * FROM brand_tbl ORDER BY brand")->fetchAll(PDO::FETCH_ASSOC);
$suppliers = $db->query("SELECT * FROM supplier_tbl ORDER BY supplier")->fetchAll(PDO::FETCH_ASSOC);

// Handle update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update'])) {
    $query = "UPDATE pricelist_tbl SET 
              system_id = :system_id,
              product_id = :product_id,
              subproduct_id = :subproduct_id,
              brand_id = :brand_id,
              supplier_id = :supplier_id,
              model = :model,
              description = :description,
              moq = :moq,
              sdp = :sdp,
              srp = :srp,
              msrp = :msrp,
              year_validity = :year_validity
              WHERE item_id = :item_id";
    
    $stmt = $db->prepare($query);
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
    $stmt->bindParam(':item_id', $item_id);
    
    if ($stmt->execute()) {
        $_SESSION['message'] = "Price list item updated successfully";
        $_SESSION['msg_type'] = "success";
        header("Location: pricelist.php");
        exit();
    }
}
?>

<h2><i class="fas fa-edit"></i> Edit Price List Item</h2>

<div class="form-container" style="max-width: 800px;">
    <form method="POST">
        <div class="form-row">
            <div class="form-group">
                <label><i class="fas fa-microchip"></i> System:</label>
                <select name="system_id" required>
                    <?php foreach ($systems as $system): ?>
                        <option value="<?php echo $system['system_id']; ?>" <?php echo $system['system_id'] == $item['system_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($system['system']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-cube"></i> Product:</label>
                <select name="product_id" required>
                    <?php foreach ($products as $product): ?>
                        <option value="<?php echo $product['product_id']; ?>" <?php echo $product['product_id'] == $item['product_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($product['product']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label><i class="fas fa-cubes"></i> Sub Product:</label>
                <select name="subproduct_id" required>
                    <?php foreach ($subproducts as $subproduct): ?>
                        <option value="<?php echo $subproduct['subproduct_id']; ?>" <?php echo $subproduct['subproduct_id'] == $item['subproduct_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($subproduct['subproduct']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-tag"></i> Brand:</label>
                <select name="brand_id" required>
                    <?php foreach ($brands as $brand): ?>
                        <option value="<?php echo $brand['brand_id']; ?>" <?php echo $brand['brand_id'] == $item['brand_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($brand['brand']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label><i class="fas fa-truck"></i> Supplier:</label>
                <select name="supplier_id" required>
                    <?php foreach ($suppliers as $supplier): ?>
                        <option value="<?php echo $supplier['supplier_id']; ?>" <?php echo $supplier['supplier_id'] == $item['supplier_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($supplier['supplier']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-barcode"></i> Model:</label>
                <input type="text" name="model" value="<?php echo htmlspecialchars($item['model']); ?>" required>
            </div>
        </div>
        
        <div class="form-group">
            <label><i class="fas fa-align-left"></i> Description:</label>
            <textarea name="description" rows="3" required><?php echo htmlspecialchars($item['description']); ?></textarea>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label><i class="fas fa-sort-numeric-up"></i> MOQ:</label>
                <input type="number" name="moq" value="<?php echo $item['moq']; ?>" required>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-dollar-sign"></i> SDP:</label>
                <input type="number" name="sdp" value="<?php echo $item['sdp']; ?>" required>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label><i class="fas fa-dollar-sign"></i> SRP:</label>
                <input type="number" name="srp" value="<?php echo $item['srp']; ?>" required>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-dollar-sign"></i> MSRP:</label>
                <input type="number" name="msrp" value="<?php echo $item['msrp']; ?>" required>
            </div>
        </div>
        
        <div class="form-group">
            <label><i class="fas fa-calendar"></i> Year Validity:</label>
            <input type="datetime-local" name="year_validity" value="<?php echo date('Y-m-d\TH:i', strtotime($item['year_validity'])); ?>" required>
        </div>
        
        <div class="form-row" style="gap: 10px;">
            <button type="submit" name="update" class="btn btn-primary" style="flex: 1;">
                <i class="fas fa-save"></i> Update Item
            </button>
            <a href="pricelist.php" class="btn btn-outline" style="flex: 1; text-align: center;">
                <i class="fas fa-times"></i> Cancel
            </a>
        </div>
    </form>
</div>

<?php include 'includes/footer.php'; ?>