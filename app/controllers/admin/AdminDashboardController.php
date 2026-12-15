<?php
require_once __DIR__ . '/BaseAdminController.php';

class AdminDashboardController extends BaseAdminController {
    // Verifies administrator access and renders the admin dashboard.
    public function admin() {
        $this->requireAdmin();

        require_once __DIR__ . '/../../views/admin/adminDashboard.php';
    }
}
