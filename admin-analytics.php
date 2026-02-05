<?php
include 'mongo.php';

// CRITICAL FIX: Convert all aggregation results to arrays once (cursors are consumed after one iteration)
$statusData = iterator_to_array($db->loanApplications->aggregate([
    ['$group' => ['_id' => '$status', 'count' => ['$sum' => 1]]]
]));

$typeData = iterator_to_array($db->loanApplications->aggregate([
    ['$group' => ['_id' => '$loanType', 'count' => ['$sum' => 1]]]
]));

$approvedLoansByType = iterator_to_array($db->loanApplications->aggregate([
    ['$match' => ['status' => 'Approved']],
    ['$group' => ['_id' => '$loanType', 'count' => ['$sum' => 1], 'totalAmount' => ['$sum' => '$loanAmount'], 'averageAmount' => ['$avg' => '$loanAmount']]]
]));

$highValueLoans = iterator_to_array($db->loanApplications->aggregate([
    ['$match' => ['loanAmount' => ['$gte' => 500000]]],
    ['$group' => ['_id' => '$employmentType', 'count' => ['$sum' => 1], 'totalLoanAmount' => ['$sum' => '$loanAmount'], 'maxLoanAmount' => ['$max' => '$loanAmount'], 'minLoanAmount' => ['$min' => '$loanAmount']]]
]));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Analytics | LoanBank</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="styles.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <style>
        .chart-wrap { height: 250px; min-height: 250px; }
    </style>
</head>
<body class="d-flex flex-column min-vh-100">
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand"><i class="fas fa-chart-bar"></i> Analytics Dashboard</a>
            <div>
                <a href="admin-dashboard.html" class="btn btn-light btn-sm">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
                <a href="login.html" class="btn btn-light btn-sm">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </nav>
    
    <div class="container mt-4 mb-4 flex-grow-1">
        <h3 class="mb-4">Loan Application Analytics</h3>
        
        <!-- Summary Cards -->
        <div class="row mb-4">
            <?php
            $totalLoans = 0;
            $totalAmount = 0;
            $statusCounts = [];
            $typeCounts = [];
            
            foreach($statusData as $row) {
                $statusCounts[$row['_id']] = $row['count'];
                $totalLoans += $row['count'];
            }
            
            foreach($typeData as $row) {
                $typeCounts[$row['_id']] = $row['count'];
            }
            
            // Calculate total amount
            $amountData = $db->loanApplications->aggregate([
                ['$group' => ['_id' => null, 'total' => ['$sum' => '$loanAmount']]]
            ]);
            
            foreach($amountData as $row) {
                $totalAmount = $row['total'] ?? 0;
            }
            ?>
            
            <div class="col-md-3 mb-3">
                <div class="stats-card">
                    <div class="number"><?= $totalLoans ?></div>
                    <div class="label">Total Applications</div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stats-card" style="background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);">
                    <div class="number">₹<?= number_format($totalAmount / 100000, 2) ?>L</div>
                    <div class="label">Total Loan Amount</div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stats-card" style="background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%);">
                    <div class="number"><?= $statusCounts['Pending'] ?? 0 ?></div>
                    <div class="label">Pending Reviews</div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stats-card" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%);">
                    <div class="number"><?= $statusCounts['Approved'] ?? 0 ?></div>
                    <div class="label">Approved Loans</div>
                </div>
            </div>
        </div>
        
        <div class="row">
            <!-- STATUS CHART -->
            <div class="col-md-6 mb-4">
                <div class="card shadow">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-chart-pie"></i> Loans by Status</h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-wrap"><canvas id="statusChart"></canvas></div>
                        <table class="table table-sm mt-3">
                            <tr><th>Status</th><th>Total</th><th>Percentage</th></tr>
                            <?php
                            foreach ($statusData as $row):
                                $percentage = $totalLoans > 0 ? round(($row['count'] / $totalLoans) * 100, 1) : 0;
                            ?>
                            <tr>
                                <td><?= htmlspecialchars($row['_id']) ?></td>
                                <td><?= $row['count'] ?></td>
                                <td><?= $percentage ?>%</td>
                            </tr>
                            <?php endforeach; ?>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- TYPE CHART -->
            <div class="col-md-6 mb-4">
                <div class="card shadow">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-chart-bar"></i> Loans by Type</h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-wrap"><canvas id="typeChart"></canvas></div>
                        <table class="table table-sm mt-3">
                            <tr><th>Loan Type</th><th>Total</th><th>Percentage</th></tr>
                            <?php
                            $totalTypes = array_sum($typeCounts);
                            foreach($typeData as $row):
                                $percentage = $totalTypes > 0 ? round(($row['count'] / $totalTypes) * 100, 1) : 0;
                            ?>
                            <tr>
                                <td><?= htmlspecialchars($row['_id']) ?></td>
                                <td><?= $row['count'] ?></td>
                                <td><?= $percentage ?>%</td>
                            </tr>
                            <?php endforeach; ?>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Aggregation Pipeline Results: $match + $group -->
        <div class="row mt-4">
            <!-- Approved Loans by Type -->
            <div class="col-md-6 mb-4">
                <div class="card shadow">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fas fa-check-circle"></i> Approved Loans by Type</h5>
                        <small>Using $match + $group aggregation</small>
                    </div>
                    <div class="card-body">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Loan Type</th>
                                    <th>Count</th>
                                    <th>Total Amount</th>
                                    <th>Average Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                if (empty($approvedLoansByType)): ?>
                                    <tr><td colspan="4" class="text-center text-muted">No approved loans found</td></tr>
                                <?php else:
                                    foreach ($approvedLoansByType as $row): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($row['_id'] ?? 'N/A') ?></td>
                                        <td><?= $row['count'] ?? 0 ?></td>
                                        <td>₹<?= number_format($row['totalAmount'] ?? 0) ?></td>
                                        <td>₹<?= number_format($row['averageAmount'] ?? 0) ?></td>
                                    </tr>
                                    <?php endforeach;
                                endif; ?>
                            </tbody>
                        </table>
                        <div class="alert alert-info mt-2">
                            <small><strong>Pipeline:</strong> $match (status='Approved') → $group (by loanType)</small>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- High Value Loans by Employment Type -->
            <div class="col-md-6 mb-4">
                <div class="card shadow">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0"><i class="fas fa-rupee-sign"></i> High Value Loans (≥5L) by Employment</h5>
                        <small>Using $match + $group aggregation</small>
                    </div>
                    <div class="card-body">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Employment Type</th>
                                    <th>Count</th>
                                    <th>Total Amount</th>
                                    <th>Max Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                if (empty($highValueLoans)): ?>
                                    <tr><td colspan="4" class="text-center text-muted">No high value loans found</td></tr>
                                <?php else:
                                    foreach ($highValueLoans as $row): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($row['_id'] ?? 'N/A') ?></td>
                                        <td><?= $row['count'] ?? 0 ?></td>
                                        <td>₹<?= number_format($row['totalLoanAmount'] ?? 0) ?></td>
                                        <td>₹<?= number_format($row['maxLoanAmount'] ?? 0) ?></td>
                                    </tr>
                                    <?php endforeach;
                                endif; ?>
                            </tbody>
                        </table>
                        <div class="alert alert-info mt-2">
                            <small><strong>Pipeline:</strong> $match (loanAmount≥500000) → $group (by employmentType)</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- MongoDB Index Information -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card shadow">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-database"></i> MongoDB Performance</h5>
                    </div>
                    <div class="card-body">
                        <p>View index creation and query performance analysis:</p>
                        <a href="mongo-indexes.php" class="btn btn-primary" target="_blank">
                            <i class="fas fa-external-link-alt"></i> View Index Analysis
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    (function() {
        var statusData = <?= json_encode(array_map(function($row) { return ['label' => (string)$row['_id'], 'value' => (int)$row['count']]; }, $statusData)) ?>;
        var typeData = <?= json_encode(array_map(function($row) { return ['label' => (string)$row['_id'], 'value' => (int)$row['count']]; }, $typeData)) ?>;
        
        if (statusData.length) {
            new Chart(document.getElementById('statusChart').getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: statusData.map(function(d) { return d.label; }),
                    datasets: [{ data: statusData.map(function(d) { return d.value; }), backgroundColor: ['#ffc107','#17a2b8','#28a745','#dc3545','#6c757d'] }]
                },
                options: { responsive: true, maintainAspectRatio: false }
            });
        } else {
            document.querySelector('#statusChart').parentElement.innerHTML = '<p class="text-muted text-center py-4 mb-0">No data yet</p>';
        }
        
        if (typeData.length) {
            new Chart(document.getElementById('typeChart').getContext('2d'), {
                type: 'bar',
                data: {
                    labels: typeData.map(function(d) { return d.label; }),
                    datasets: [{ label: 'Applications', data: typeData.map(function(d) { return d.value; }), backgroundColor: '#0a3d62' }]
                },
                options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true } } }
            });
        } else {
            document.querySelector('#typeChart').parentElement.innerHTML = '<p class="text-muted text-center py-4 mb-0">No data yet</p>';
        }
    })();
    </script>
</body>
</html>