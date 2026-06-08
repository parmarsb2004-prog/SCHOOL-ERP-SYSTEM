<?php
include 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php"); exit;
}

// Validate month parameter
$month = $_GET['month'] ?? date('Y-m');
if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
    $month = date('Y-m');
}

$month_start = $month . '-01';
$month_end   = date('Y-m-t', strtotime($month_start));
$month_label = date('F Y', strtotime($month_start));

// Fetch entries
$stmt = $conn->prepare("SELECT * FROM daily_accounts WHERE entry_date BETWEEN ? AND ? ORDER BY entry_date ASC, entry_time ASC");
$stmt->bind_param("ss", $month_start, $month_end);
$stmt->execute();
$entries = $stmt->get_result();
$stmt->close();

$rows = [];
$total_income = $total_expense = 0;
while ($row = $entries->fetch_assoc()) {
    $rows[] = $row;
    if ($row['type'] === 'Income') $total_income += $row['amount'];
    else $total_expense += $row['amount'];
}
$net = $total_income - $total_expense;

// Check if PDF download requested
if (isset($_GET['pdf'])) {
    // Simple HTML-to-print approach since fpdf may not be installed
    // For proper PDF, include fpdf library
    header('Content-Type: text/html');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Monthly Report — <?php echo $month_label; ?></title>
<link rel="stylesheet" href="style.css">
<style>
  @media print {
    .no-print { display: none !important; }
    body { background: white; }
    .erp-header, .erp-sidebar, .erp-footer { display: none !important; }
    .erp-main { padding: 0 !important; }
    .erp-layout { display: block !important; }
    .card { box-shadow: none !important; border: 1px solid #ddd !important; }
  }
</style>
</head>
<body>
<?php include 'header.php'; ?>

<div class="page-title">📊 Monthly Report</div>
<div class="page-subtitle"><?php echo $month_label; ?> — Income &amp; Expense Summary</div>

<!-- Month Selector -->
<div class="card no-print" style="margin-bottom:24px;max-width:400px;">
  <div class="card-title">📅 Select Month</div>
  <form method="GET" style="display:flex;gap:12px;align-items:flex-end;">
    <div class="form-group" style="margin:0;flex:1;">
      <label class="form-label">Month</label>
      <input type="month" name="month" class="form-control" value="<?php echo htmlspecialchars($month); ?>" required>
    </div>
    <button class="btn btn-primary">🔍 View</button>
  </form>
</div>

<!-- Summary Stats -->
<div class="grid-3" style="margin-bottom:24px;">
  <div class="stat-card" style="border-top-color:var(--success);">
    <div class="stat-icon">📈</div>
    <div class="stat-value" style="color:var(--success);">₹<?php echo number_format($total_income, 2); ?></div>
    <div class="stat-label">Total Income</div>
  </div>
  <div class="stat-card" style="border-top-color:var(--danger);">
    <div class="stat-icon">📉</div>
    <div class="stat-value" style="color:var(--danger);">₹<?php echo number_format($total_expense, 2); ?></div>
    <div class="stat-label">Total Expense</div>
  </div>
  <div class="stat-card" style="border-top-color:<?php echo $net >= 0 ? 'var(--success)' : 'var(--danger)'; ?>;">
    <div class="stat-icon">💰</div>
    <div class="stat-value" style="color:<?php echo $net >= 0 ? 'var(--primary)' : 'var(--danger)'; ?>;">
      ₹<?php echo number_format(abs($net), 2); ?>
    </div>
    <div class="stat-label">Net Balance <?php echo $net < 0 ? '(Deficit)' : '(Surplus)'; ?></div>
  </div>
</div>

<!-- Print Header (visible only in print) -->
<div style="display:none;" class="print-header">
  <div style="text-align:center;margin-bottom:20px;">
    <h2 style="font-family:'Playfair Display',serif;color:#1a3a5c;">Shree Matrukrupa Chhagankunvarba School</h2>
    <p>Monthly Financial Report — <?php echo $month_label; ?></p>
  </div>
</div>

<!-- Entries Table -->
<div class="card">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;flex-wrap:wrap;gap:12px;">
    <div class="card-title" style="margin:0;">📋 All Entries — <?php echo $month_label; ?></div>
    <button onclick="window.print()" class="btn btn-accent no-print">🖨️ Print / Save PDF</button>
  </div>

  <?php if (empty($rows)): ?>
  <div class="alert alert-warning">No entries found for <?php echo $month_label; ?>.</div>
  <?php else: ?>
  <div style="overflow-x:auto;">
  <table class="erp-table">
    <thead>
      <tr><th>Date</th><th>Time</th><th>Type</th><th>Amount</th><th>Description</th></tr>
    </thead>
    <tbody>
    <?php foreach ($rows as $row): ?>
    <tr>
      <td><?php echo date('d M Y', strtotime($row['entry_date'])); ?></td>
      <td><?php echo date('h:i A', strtotime($row['entry_time'])); ?></td>
      <td><span class="badge badge-<?php echo strtolower($row['type']); ?>"><?php echo htmlspecialchars($row['type']); ?></span></td>
      <td><strong>₹<?php echo number_format($row['amount'], 2); ?></strong></td>
      <td><?php echo htmlspecialchars($row['description']); ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot>
      <tr style="background:#f0f7ff;">
        <td colspan="3"><strong>📈 Total Income</strong></td>
        <td colspan="2" style="color:var(--success);font-weight:700;">₹<?php echo number_format($total_income, 2); ?></td>
      </tr>
      <tr style="background:#fff5f5;">
        <td colspan="3"><strong>📉 Total Expense</strong></td>
        <td colspan="2" style="color:var(--danger);font-weight:700;">₹<?php echo number_format($total_expense, 2); ?></td>
      </tr>
      <tr class="gold-row">
        <td colspan="3"><strong>💰 Net Balance</strong></td>
        <td colspan="2" style="color:var(--primary);font-weight:800;font-size:16px;">₹<?php echo number_format($net, 2); ?></td>
      </tr>
    </tfoot>
  </table>
  </div>
  <p style="font-size:12px;color:var(--text-muted);margin-top:16px;text-align:right;">
    Total Entries: <?php echo count($rows); ?> &bull; Generated: <?php echo date('d M Y, h:i A'); ?>
  </p>
  <?php endif; ?>
</div>

<style>.print-header { display: none; } @media print { .print-header { display: block !important; } }</style>

<?php include 'footer.php'; ?>
