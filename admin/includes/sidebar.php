<?php
// Include seller functions if available (for pending product count)
if (file_exists(__DIR__ . '/../../includes/seller_functions.php')) {
    require_once __DIR__ . '/../../includes/seller_functions.php';
}
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/footer_pages.php';
require_once __DIR__ . '/../../includes/seller_application.php';
if (isset($pdo) && $pdo instanceof PDO) {
    ensureFooterPagesSchema($pdo);
}
?>
<div class="everythingb2c-sidebar">
    <div class="everythingb2c-sidebar-header">
        <h3 class="everythingb2c-sidebar-brand"><i class="fas fa-tachometer-alt"></i> EverythingB2C</h3>
    </div>
    
    <nav class="everythingb2c-sidebar-nav">
        <ul class="everythingb2c-nav-list">
            <!-- Dashboard -->
            <li class="everythingb2c-nav-item">
                <a class="everythingb2c-nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>" href="index.php">
                    <i class="fas fa-home everythingb2c-nav-icon"></i> Dashboard
                </a>
            </li>
            
            <!-- Banners -->
            <?php if (canAccess('manage_settings') || true): // Assuming true if no specific permission ?>
            <li class="everythingb2c-nav-item">
                <a class="everythingb2c-nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage_banners.php' ? 'active' : ''; ?>" href="manage_banners.php">
                    <i class="fas fa-images everythingb2c-nav-icon"></i> Banners
                </a>
            </li>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['admin_id']) && hasPermission('manage_reviews', $_SESSION['admin_id'])): ?>
            <li class="everythingb2c-nav-item">
                <a class="everythingb2c-nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'reviews.php' ? 'active' : ''; ?>" href="reviews.php">
                    <i class="fas fa-star everythingb2c-nav-icon"></i> Reviews
                </a>
            </li>
            <?php endif; ?>

            <?php
            $showReviewSetup = false;
            if (isset($_SESSION['admin_id']) && hasPermission('manage_roles', $_SESSION['admin_id'])) {
                $reviewTableReady = false;
                try {
                    require_once __DIR__ . '/../../config/database.php';
                    $pdo->query('SELECT 1 FROM product_reviews LIMIT 0');
                    $reviewTableReady = true;
                } catch (Throwable $e) {
                    $reviewTableReady = false;
                }
                $showReviewSetup = !$reviewTableReady || !hasPermission('manage_reviews', $_SESSION['admin_id']);
            }
            ?>
            <?php if ($showReviewSetup): ?>
            <li class="everythingb2c-nav-item">
                <a class="everythingb2c-nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'setup_product_reviews.php' ? 'active' : ''; ?>" href="setup_product_reviews.php">
                    <i class="fas fa-database everythingb2c-nav-icon"></i> Initialize Reviews
                </a>
            </li>
            <?php endif; ?>

            <!-- Products -->
            <?php if (canAccess('view_products')): ?>
            <li class="everythingb2c-nav-item">
                <a class="everythingb2c-nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'products.php' ? 'active' : ''; ?>" href="products.php">
                    <i class="fas fa-box everythingb2c-nav-icon"></i> Products
                </a>
            </li>
            <?php endif; ?>

            <?php if (canAccess('view_products')): ?>
            <li class="everythingb2c-nav-item">
                <a class="everythingb2c-nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'top_deals.php' ? 'active' : ''; ?>" href="top_deals.php">
                    <i class="fas fa-tags everythingb2c-nav-icon"></i> Top Deals Order
                </a>
            </li>
            <?php endif; ?>

            <?php if (canAccess('view_products')): ?>
            <li class="everythingb2c-nav-item">
                <a class="everythingb2c-nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'brands.php' ? 'active' : ''; ?>" href="brands.php">
                    <i class="fas fa-copyright everythingb2c-nav-icon"></i> Brands
                </a>
            </li>
            <?php endif; ?>
            <!-- Product Attributes -->
            <?php if (canAccess('view_products')): ?>
            <li class="everythingb2c-nav-item">
                <a class="everythingb2c-nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'product_attributes.php' ? 'active' : ''; ?>" href="product_attributes.php">
                    <i class="fas fa-sliders-h everythingb2c-nav-icon"></i> Attributes
                </a>
            </li>
            <?php endif; ?>

            <!-- Categories -->
            <?php if (canAccess('view_categories')): ?>
            <li class="everythingb2c-nav-item">
                <a class="everythingb2c-nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'categories.php' ? 'active' : ''; ?>" href="categories.php">
                    <i class="fas fa-tags everythingb2c-nav-icon"></i> Categories
                </a>
            </li>
            <?php endif; ?>
            
            <!-- Shipping -->
            <?php if (canAccess('view_shipping')): ?>
            <li class="everythingb2c-nav-item">
                <a class="everythingb2c-nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'shipping.php' ? 'active' : ''; ?>" href="shipping.php">
                    <i class="fas fa-shipping-fast everythingb2c-nav-icon"></i> Shipping
                </a>
            </li>
            <?php endif; ?>
            
            <!-- Manage Pincodes -->
            <?php if (canAccess('manage_pincodes')): ?>
            <li class="everythingb2c-nav-item">
                <a class="everythingb2c-nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage_pincodes.php' ? 'active' : ''; ?>" href="manage_pincodes.php">
                    <i class="fas fa-map-marker-alt everythingb2c-nav-icon"></i> Manage Pincodes
                </a>
            </li>
            <?php endif; ?>
            
            <!-- Orders -->
            <?php if (canAccess('view_orders')): ?>
            <li class="everythingb2c-nav-item">
                <a class="everythingb2c-nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'orders.php' ? 'active' : ''; ?>" href="orders.php">
                    <i class="fas fa-shopping-cart everythingb2c-nav-icon"></i> Orders
                </a>
            </li>
            <?php endif; ?>

            <!-- Invoice Generate -->
            <?php if (canAccess('manage_manual_invoices') || canAccess('view_orders')): ?>
            <li class="everythingb2c-nav-item">
                <a class="everythingb2c-nav-link <?php echo in_array(basename($_SERVER['PHP_SELF']), ['invoice_generate.php', 'download_manual_invoice.php']) ? 'active' : ''; ?>" href="invoice_generate.php">
                    <i class="fas fa-file-invoice everythingb2c-nav-icon"></i> Invoice Generate
                </a>
            </li>
            <?php endif; ?>

            <!-- Quotation Generate -->
            <?php if (canAccess('manage_quotations') || canAccess('view_orders')): ?>
            <li class="everythingb2c-nav-item">
                <a class="everythingb2c-nav-link <?php echo in_array(basename($_SERVER['PHP_SELF']), ['quotation_generate.php', 'download_quotation.php']) ? 'active' : ''; ?>" href="quotation_generate.php">
                    <i class="fas fa-file-contract everythingb2c-nav-icon"></i> Quotation Generate
                </a>
            </li>
            <?php endif; ?>
            
            <!-- Users -->
            <?php if (canAccess('view_users')): ?>
            <li class="everythingb2c-nav-item">
                <a class="everythingb2c-nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : ''; ?>" href="users.php">
                    <i class="fas fa-users everythingb2c-nav-icon"></i> Users
                </a>
            </li>
            <?php endif; ?>
            
            <!-- Seller Management Section -->
            <?php if (canAccess('view_sellers')): ?>
            <li class="everythingb2c-nav-item">
                <a class="everythingb2c-nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'seller_applications.php' ? 'active' : ''; ?>" href="seller_applications.php">
                    <i class="fas fa-file-signature everythingb2c-nav-icon"></i> Seller Applications
                    <?php
                    try {
                        if (isset($pdo) && ensureSellerApplicationsSchema($pdo)) {
                            $pendingApplications = (int)$pdo->query("SELECT COUNT(*) FROM seller_registration_applications WHERE status = 'pending'")->fetchColumn();
                            if ($pendingApplications > 0) {
                                echo "<span class='badge badge-danger' style='margin-left: 10px; background: #dc3545; color: white; padding: 2px 6px; border-radius: 10px; font-size: 11px;'>{$pendingApplications}</span>";
                            }
                        }
                    } catch (Throwable $e) {
                        // The registration table may not be available yet.
                    }
                    ?>
                </a>
            </li>
            <?php endif; ?>

            <?php if (canAccess('view_sellers')): ?>
            <li class="everythingb2c-nav-item">
                <a class="everythingb2c-nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage_sellers.php' ? 'active' : ''; ?>" href="manage_sellers.php">
                    <i class="fas fa-store everythingb2c-nav-icon"></i> Manage Sellers
                </a>
            </li>
            <?php endif; ?>
            
            <!-- Approve Products -->
            <?php if (canAccess('manage_product_approval')): ?>
            <li class="everythingb2c-nav-item">
                <a class="everythingb2c-nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'approve_products.php' ? 'active' : ''; ?>" href="approve_products.php">
                    <i class="fas fa-check-circle everythingb2c-nav-icon"></i> Approve Products
                    <?php
                    // Show count of pending products
                    try {
                        if (isset($pdo)) {
                            $stmt = $pdo->query("SELECT COUNT(*) FROM products WHERE is_approved = 0 AND seller_id IS NOT NULL");
                            $pendingCount = $stmt->fetchColumn();
                            if ($pendingCount > 0) {
                                echo "<span class='badge badge-danger' style='margin-left: 10px; background: #dc3545; color: white; padding: 2px 6px; border-radius: 10px; font-size: 11px;'>{$pendingCount}</span>";
                            }
                        }
                    } catch (Exception $e) {
                        // Silently fail if tables don't exist yet
                    }
                    ?>
                </a>
            </li>
            <?php endif; ?>
            
            <!-- All Seller Products -->
            <?php if (canAccess('manage_seller_products')): ?>
            <li class="everythingb2c-nav-item">
                <a class="everythingb2c-nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'seller_products.php' ? 'active' : ''; ?>" href="seller_products.php">
                    <i class="fas fa-boxes everythingb2c-nav-icon"></i> All Seller Products
                </a>
            </li>
            <?php endif; ?>
            
            <!-- Seller Orders -->
            <?php if (canAccess('view_sellers')): ?>
            <li class="everythingb2c-nav-item">
                <a class="everythingb2c-nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'seller_orders.php' ? 'active' : ''; ?>" href="seller_orders.php">
                    <i class="fas fa-truck everythingb2c-nav-icon"></i> Seller Orders
                </a>
            </li>
            <?php endif; ?>
            
            <!-- End Seller Management Section -->
            
            <!-- Reports -->
            <?php if (canAccess('view_reports')): ?>
            <li class="everythingb2c-nav-item">
                <a class="everythingb2c-nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : ''; ?>" href="reports.php">
                    <i class="fas fa-chart-bar everythingb2c-nav-icon"></i> Reports
                </a>
            </li>
            <?php endif; ?>
            
            <!-- Settings -->
            <?php if (canAccess('view_settings')): ?>
            <li class="everythingb2c-nav-item">
                <a class="everythingb2c-nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'active' : ''; ?>" href="settings.php">
                    <i class="fas fa-cog everythingb2c-nav-icon"></i> Settings
                </a>
            </li>
            <li class="everythingb2c-nav-item">
                <a class="everythingb2c-nav-link" href="settings.php#seo-settings">
                    <i class="fas fa-search everythingb2c-nav-icon"></i> SEO Settings
                </a>
            </li>
            <?php endif; ?>

            <?php if (hasPermission('manage_footer_pages')): ?>
            <li class="everythingb2c-nav-item">
                <a class="everythingb2c-nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'footer_pages.php' ? 'active' : ''; ?>" href="footer_pages.php">
                    <i class="fas fa-file-alt everythingb2c-nav-icon"></i> Footer Pages
                </a>
            </li>
            <?php endif; ?>

            <!-- Admin Management Section -->
            <?php if (canAccess('manage_admins') || canAccess('manage_roles')): ?>
            <li class="everythingb2c-nav-divider"></li>
            
            <?php if (canAccess('manage_roles')): ?>
            <li class="everythingb2c-nav-item">
                <a class="everythingb2c-nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage_roles.php' ? 'active' : ''; ?>" href="manage_roles.php">
                    <i class="fas fa-shield-alt everythingb2c-nav-icon"></i> Manage Roles
                </a>
            </li>
            <?php endif; ?>
            
            <?php if (canAccess('manage_admins')): ?>
            <li class="everythingb2c-nav-item">
                <a class="everythingb2c-nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage_admins.php' ? 'active' : ''; ?>" href="manage_admins.php">
                    <i class="fas fa-users-cog everythingb2c-nav-icon"></i> Admin Users
                </a>
            </li>
            <?php endif; ?>
            <!-- End Admin Management Section -->
            <?php endif; ?>
        </ul>
    </nav>
    
    <div class="everythingb2c-sidebar-footer">
        <button class="everythingb2c-logout-btn" onclick="window.location.href='logout.php'">
            <i class="fas fa-sign-out-alt"></i> Logout
        </button>
    </div>
</div>
<script>
(function () {
    const sidebarNav = document.querySelector('.everythingb2c-sidebar-nav');
    if (!sidebarNav) {
        return;
    }

    const scrollKey = 'everythingb2cAdminSidebarScrollTop';

    function saveSidebarScroll() {
        sessionStorage.setItem(scrollKey, String(sidebarNav.scrollTop || 0));
    }

    function restoreSidebarScroll() {
        const savedScrollTop = parseInt(sessionStorage.getItem(scrollKey) || '0', 10);
        if (Number.isFinite(savedScrollTop) && savedScrollTop > 0) {
            sidebarNav.scrollTop = savedScrollTop;
            return;
        }

        const activeLink = sidebarNav.querySelector('.everythingb2c-nav-link.active');
        if (activeLink) {
            activeLink.scrollIntoView({ block: 'center' });
        }
    }

    sidebarNav.addEventListener('scroll', saveSidebarScroll, { passive: true });
    sidebarNav.querySelectorAll('a[href]').forEach(link => {
        link.addEventListener('click', saveSidebarScroll);
    });
    window.addEventListener('beforeunload', saveSidebarScroll);
    requestAnimationFrame(restoreSidebarScroll);
})();
</script>
