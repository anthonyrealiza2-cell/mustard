<?php
/**
 * Search functions for inventory management system
 */

// Group search
function searchGroups($db, $search_term) {
    $query = "SELECT * FROM group_tbl 
              WHERE group_name LIKE :search 
              ORDER BY group_id";
    $stmt = $db->prepare($query);
    $search_term = "%$search_term%";
    $stmt->bindParam(':search', $search_term);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Brand search
function searchBrands($db, $search_term, $group_filter = '') {
    $query = "SELECT b.*, g.group_name 
              FROM brand_tbl b
              LEFT JOIN group_tbl g ON b.group_id = g.group_id
              WHERE (b.brand LIKE :search 
              OR g.group_name LIKE :search)";
    
    if (!empty($group_filter)) {
        $query .= " AND b.group_id = :group_id";
    }
    
    $query .= " ORDER BY b.brand_id";
    
    $stmt = $db->prepare($query);
    $search_term = "%$search_term%";
    $stmt->bindParam(':search', $search_term);
    
    if (!empty($group_filter)) {
        $stmt->bindParam(':group_id', $group_filter);
    }
    
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Product search
function searchProducts($db, $search_term) {
    $query = "SELECT * FROM product_tbl 
              WHERE product LIKE :search 
              ORDER BY product_id";
    $stmt = $db->prepare($query);
    $search_term = "%$search_term%";
    $stmt->bindParam(':search', $search_term);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Subproduct search
function searchSubproducts($db, $search_term) {
    $query = "SELECT * FROM subproduct_tbl 
              WHERE subproduct LIKE :search 
              ORDER BY subproduct_id";
    $stmt = $db->prepare($query);
    $search_term = "%$search_term%";
    $stmt->bindParam(':search', $search_term);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// System search
function searchSystems($db, $search_term) {
    $query = "SELECT * FROM system_tbl 
              WHERE system LIKE :search 
              ORDER BY system_id";
    $stmt = $db->prepare($query);
    $search_term = "%$search_term%";
    $stmt->bindParam(':search', $search_term);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Supplier search
function searchSuppliers($db, $search_term, $group_filter = '') {
    $query = "SELECT s.*, g.group_name 
              FROM supplier_tbl s
              LEFT JOIN group_tbl g ON s.group_id = g.group_id
              WHERE (s.supplier LIKE :search 
              OR s.address LIKE :search
              OR g.group_name LIKE :search)";
    
    if (!empty($group_filter)) {
        $query .= " AND s.group_id = :group_id";
    }
    
    $query .= " ORDER BY s.supplier_id";
    
    $stmt = $db->prepare($query);
    $search_term = "%$search_term%";
    $stmt->bindParam(':search', $search_term);
    
    if (!empty($group_filter)) {
        $stmt->bindParam(':group_id', $group_filter);
    }
    
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Price list search
function searchPriceList($db, $search_term, $filters = []) {
    $query = "SELECT p.*, 
              s.system, 
              pr.product, 
              sp.subproduct,
              b.brand, 
              sup.supplier
              FROM pricelist_tbl p
              LEFT JOIN system_tbl s ON p.system_id = s.system_id
              LEFT JOIN product_tbl pr ON p.product_id = pr.product_id
              LEFT JOIN subproduct_tbl sp ON p.subproduct_id = sp.subproduct_id
              LEFT JOIN brand_tbl b ON p.brand_id = b.brand_id
              LEFT JOIN supplier_tbl sup ON p.supplier_id = sup.supplier_id
              WHERE (p.model LIKE :search 
              OR p.description LIKE :search
              OR b.brand LIKE :search
              OR s.system LIKE :search
              OR pr.product LIKE :search
              OR sup.supplier LIKE :search)";
    
    // Apply additional filters
    if (!empty($filters['brand_id'])) {
        $query .= " AND p.brand_id = :brand_id";
    }
    if (!empty($filters['system_id'])) {
        $query .= " AND p.system_id = :system_id";
    }
    if (!empty($filters['product_id'])) {
        $query .= " AND p.product_id = :product_id";
    }
    if (!empty($filters['supplier_id'])) {
        $query .= " AND p.supplier_id = :supplier_id";
    }
    
    $query .= " ORDER BY p.item_id DESC";
    
    $stmt = $db->prepare($query);
    $search_term = "%$search_term%";
    $stmt->bindParam(':search', $search_term);
    
    // Bind filter parameters
    if (!empty($filters['brand_id'])) {
        $stmt->bindParam(':brand_id', $filters['brand_id']);
    }
    if (!empty($filters['system_id'])) {
        $stmt->bindParam(':system_id', $filters['system_id']);
    }
    if (!empty($filters['product_id'])) {
        $stmt->bindParam(':product_id', $filters['product_id']);
    }
    if (!empty($filters['supplier_id'])) {
        $stmt->bindParam(':supplier_id', $filters['supplier_id']);
    }
    
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Order search
function searchOrders($db, $search_term) {
    $query = "SELECT o.*, p.model, b.brand 
              FROM orderlist_tbl o
              LEFT JOIN pricelist_tbl p ON o.item_id = p.item_id
              LEFT JOIN brand_tbl b ON p.brand_id = b.brand_id
              WHERE (p.model LIKE :search 
              OR b.brand LIKE :search
              OR o.order_id LIKE :search)
              ORDER BY o.order_id DESC";
    
    $stmt = $db->prepare($query);
    $search_term = "%$search_term%";
    $stmt->bindParam(':search', $search_term);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Function to display search results count
function displaySearchResultsCount($count) {
    if ($count > 0) {
        echo '<div class="search-results-info">';
        echo '<i class="fas fa-info-circle"></i> ';
        echo "Found <strong>$count</strong> matching record" . ($count > 1 ? 's' : '');
        echo ' <a href="' . basename($_SERVER['PHP_SELF']) . '" class="clear-search"><i class="fas fa-times"></i> Clear search</a>';
        echo '</div>';
    } else {
        echo '<div class="search-results-info no-results">';
        echo '<i class="fas fa-exclamation-circle"></i> ';
        echo "No records found matching your search";
        echo ' <a href="' . basename($_SERVER['PHP_SELF']) . '" class="clear-search"><i class="fas fa-times"></i> Clear search</a>';
        echo '</div>';
    }
}
?>