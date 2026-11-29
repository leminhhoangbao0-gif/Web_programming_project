<?php
declare(strict_types=1);

namespace Atlas\Controllers\Admin;

use Atlas\Core\Request;
use Atlas\Core\View;
use Atlas\Repositories\StatsRepository;

final class DashboardController
{
    public function index(Request $req): void
    {
        $stats        = new StatsRepository();
        $dataWarning  = null;
        $overview     = [];
        $recentOrders = [];
        $lowStock     = [];

        try {
            $overview     = $stats->overview();
            $recentOrders = $stats->recentOrders(5);
            $lowStock     = $stats->lowStockProducts(8);
        } catch (\PDOException $e) {
            // Thiếu bảng orders (chưa import schema mới nhất)... vẫn mở được dashboard
            error_log('Dashboard stats failed: ' . $e->getMessage());
            $dataWarning = 'Không đọc được số liệu thống kê. Hãy kiểm tra đã import database/schema.sql chưa.';
        }

        View::render('admin/dashboard', [
            'title'        => 'Tổng quan',
            'overview'     => $overview,
            'recentOrders' => $recentOrders,
            'lowStock'     => $lowStock,
            'dataWarning'  => $dataWarning,
        ]);
    }
}
