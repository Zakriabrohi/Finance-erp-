<?php
session_start();
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../includes/header.php';

// Default values
$currentYear = date('Y');
$currentMonth = date('n');

// Get filter values
$year1 = $_GET['year1'] ?? $currentYear;
$month1 = $_GET['month1'] ?? $currentMonth;
$year2 = $_GET['year2'] ?? $currentYear;
$month2 = $_GET['month2'] ?? ($currentMonth > 1 ? $currentMonth - 1 : 12);

// Determine if we're comparing same year different months
$isMonthComparison = ($year1 == $year2 && $month1 != $month2);

function getPL(mysqli $conn, int $year, int $month)
{
    // 1) Get revenue & expense from journal_lines
    $sql = "
        SELECT 
            jl.account_name,
            jl.debit,
            jl.credit
        FROM journal_lines jl
        JOIN journal_entries je ON je.journal_id = jl.journal_id
        WHERE YEAR(je.entry_date) = ?
        AND MONTH(je.entry_date) = ?
        ORDER BY jl.journal_id, jl.line_id
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $year, $month);
    $stmt->execute();
    $res = $stmt->get_result();

    $data = [
        'Revenue' => [],
        'Expenses' => [],
        'TotalRevenue' => 0,
        'TotalExpenses' => 0
    ];

    while ($r = $res->fetch_assoc()) {
        $acc    = $r['account_name'];
        $debit  = (float)$r['debit'];
        $credit = (float)$r['credit'];

        // Revenue
        if ($acc === 'Sales Revenue') {
            $data['Revenue'][$acc] = ($data['Revenue'][$acc] ?? 0) + $credit;
            $data['TotalRevenue'] += $credit;
            continue;
        }

        // 🔹 Treat Accounts Receivable credit as revenue (Bad Debt recovery case)
        if ($acc === 'Accounts Receivable' && $credit > 0) {
        $data['Revenue']['Recovered from Bad Debts'] =
        ($data['Revenue']['Recovered from Bad Debts'] ?? 0) + $credit;

        $data['TotalRevenue'] += $credit;
        continue;
        }


        if ($acc === 'Sales Return') {
            $data['Revenue'][$acc] = ($data['Revenue'][$acc] ?? 0) - $debit;
            $data['TotalRevenue'] -= $debit;
            continue;
        }

        // Expenses (exclude non-expense accounts)
        if ($debit > 0 && !in_array($acc, ['Fixed Assets', 'Accounts Receivable', 'Cash', 'Bank'])) {
            $data['Expenses'][$acc] = ($data['Expenses'][$acc] ?? 0) + $debit;
            $data['TotalExpenses'] += $debit;
        }
    }

    // 2) ADD DEPRECIATION EXPENSE FROM ASSETS TABLE
    $depSql = "
        SELECT SUM(depreciation_rate_amount) AS dep_total
        FROM assets
        WHERE status = 'Active'
    ";

    $depRes = $conn->query($depSql);
    $depRow = $depRes->fetch_assoc();

    $depTotal = (float)$depRow['dep_total'];

    if ($depTotal > 0) {
        $data['Expenses']['Depreciation Expense'] = ($data['Expenses']['Depreciation Expense'] ?? 0) + $depTotal;
        $data['TotalExpenses'] += $depTotal;
    }

    return $data;
}



// Get data for both periods
$data1 = getPL($conn, (int)$year1, (int)$month1);
$data2 = getPL($conn, (int)$year2, (int)$month2);

$net1 = $data1['TotalRevenue'] - $data1['TotalExpenses'];
$net2 = $data2['TotalRevenue'] - $data2['TotalExpenses'];

// Get month names
$monthName1 = date('F', mktime(0, 0, 0, $month1, 1));
$monthName2 = date('F', mktime(0, 0, 0, $month2, 1));

// Determine period title
if ($isMonthComparison) {
    $periodTitle = "For the Months of $monthName1 $year1 and $monthName2 $year2";
    $columnTitle1 = "$monthName1 $year1";
    $columnTitle2 = "$monthName2 $year2";
} else {
    $periodTitle = "For the Periods Ending $monthName1 $year1 and $monthName2 $year2";
    $columnTitle1 = "$monthName1 $year1";
    $columnTitle2 = "$monthName2 $year2";
}
?>
<?php require_once __DIR__ . '../../../includes/sidebar_ap.php'; ?>

<div class="content-wrapper" style="margin-left:240px;padding:25px;">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f4f6f9;
            margin: 0;
            padding: 0;
            color: #333;
        }
        
        .container {
            background: #fff;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #2c3e50;
            padding-bottom: 15px;
        }
        
        .company-name {
            font-size: 28px;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 5px;
        }
        
        .statement-title {
            font-size: 20px;
            font-weight: bold;
            color: #34495e;
            margin-bottom: 5px;
        }
        
        .period {
            font-size: 16px;
            color: #7f8c8d;
            font-style: italic;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
        }
        
        th, td {
            padding: 12px 15px;
            text-align: left;
            border: none;
        }
        
        .section-header {
            background: #2c3e50;
            color: white;
            font-weight: bold;
            font-size: 16px;
            padding: 12px 15px;
            border-radius: 4px;
        }
        
        .section-header td {
            padding: 12px 15px;
        }
        
        .revenue-section tr:not(.section-header) td:first-child {
            padding-left: 30px;
            
        }
        
        .total-row {
            font-weight: bold;
            border-top: 3px solid #2c3e50;
            background-color: #f8f9fa;
        }
        
        .amount-column {
            text-align: right;
            width: 140px;
            font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-weight: normal;
        }
        
        .separator {
            border-top: 2px solid #ecf0f1;
            margin: 25px 0;
        }
        
        .subtotal {
            font-weight: bold;
            background-color: #f8f9fa;
        }
        
        .footer {
            text-align: center;
            font-size: 12px;
            color: #95a5a6;
            margin-top: 40px;
            padding-top: 15px;
            border-top: 1px solid #ecf0f1;
        }
        
        .right-align {
            text-align: right;
        }
        
        .italic {
            font-style: italic;
            color: #7f8c8d;
        }
        
        .continue-operations {
            margin: 25px 0;
        }
        
        .filter-container {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .filter-row {
            display: flex;
            gap: 20px;
            margin-bottom: 15px;
            flex-wrap: wrap;
        }
        
        .filter-group {
            flex: 1;
            min-width: 250px;
        }
        
        .filter-group h4 {
            margin: 0 0 10px 0;
            color: #2c3e50;
            font-size: 16px;
        }
        
        .filter-controls {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        .filter-controls label {
            font-weight: bold;
            color: #2c3e50;
            min-width: 60px;
        }
        
        .filter-controls select {
            padding: 8px 15px;
            border: 1px solid #ddd;
            border-radius: 4px;
            background: white;
            font-size: 14px;
            flex: 1;
        }
        
        .filter-buttons {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        
        .filter-buttons button {
            padding: 10px 25px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
        }
        
        .btn-apply {
            background: #2c3e50;
            color: white;
        }
        
        .btn-apply:hover {
            background: #34495e;
        }
        
        .btn-reset {
            background: #95a5a6;
            color: white;
        }
        
        .btn-reset:hover {
            background: #7f8c8d;
        }
        
        .no-data {
            text-align: center;
            padding: 30px;
            color: #95a5a6;
            font-style: italic;
            background: #f8f9fa;
            border-radius: 4px;
        }
        
        .expense-item {
            border-left: 4px solid #e74c3c;
            background: #fff5f5;
        }
        
        .revenue-item {
            border-left: 4px solid #2ecc71;
            background: #f5fff8;
        }
        
        .filter-status {
            margin-bottom: 20px;
            padding: 15px;
            background: #e8f4fc;
            border-radius: 6px;
            border-left: 4px solid #3498db;
        }
        
        .filter-status h4 {
            margin: 0 0 10px 0;
            color: #2c3e50;
        }
        
        .comparison-type {
            font-weight: bold;
            color: #e74c3c;
            margin-top: 5px;
        }
    </style>
    
    <div class="filter-container">
        <h3 style="margin-top: 0; margin-bottom: 20px; color: #2c3e50;">Select Comparison Periods</h3>
        
        <form method="GET" action="" id="filterForm">
            <div class="filter-row">
                <div class="filter-group">
                    <h4>First Period</h4>
                    <div class="filter-controls">
                        <label>Year:</label>
                        <select name="year1" id="year1">
                            <?php
                            for ($y = $currentYear; $y >= $currentYear - 5; $y--) {
                                $selected = ($y == $year1) ? 'selected' : '';
                                echo "<option value='$y' $selected>$y</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="filter-controls" style="margin-top: 10px;">
                        <label>Month:</label>
                        <select name="month1" id="month1">
                            <?php
                            $months = [
                                1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
                                5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
                                9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
                            ];
                            foreach ($months as $num => $name) {
                                $selected = ($month1 == $num) ? 'selected' : '';
                                echo "<option value='$num' $selected>$name</option>";
                            }
                            ?>
                        </select>
                    </div>
                </div>
                
                <div style="display: flex; align-items: center; font-size: 24px; color: #2c3e50; font-weight: bold;">
                    vs
                </div>
                
                <div class="filter-group">
                    <h4>Second Period</h4>
                    <div class="filter-controls">
                        <label>Year:</label>
                        <select name="year2" id="year2">
                            <?php
                            for ($y = $currentYear; $y >= $currentYear - 5; $y--) {
                                $selected = ($y == $year2) ? 'selected' : '';
                                echo "<option value='$y' $selected>$y</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="filter-controls" style="margin-top: 10px;">
                        <label>Month:</label>
                        <select name="month2" id="month2">
                            <?php
                            foreach ($months as $num => $name) {
                                $selected = ($month2 == $num) ? 'selected' : '';
                                echo "<option value='$num' $selected>$name</option>";
                            }
                            ?>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="filter-buttons">
                <button type="submit" class="btn-apply">Apply Comparison</button>
                <button type="button" class="btn-reset" onclick="resetFilter()">Reset to Default</button>
                <button type="button" class="btn-reset" onclick="setSameYearDiffMonths()">Same Year, Different Months</button>
                <button type="button" class="btn-reset" onclick="setYearToYear()">Year-to-Year Comparison</button>
            </div>
        </form>
    </div>
    
    <div class="filter-status">
        <h4>Comparison Details:</h4>
        <div><strong>Comparing:</strong> <?= $monthName1 ?> <?= $year1 ?> vs <?= $monthName2 ?> <?= $year2 ?></div>
        <?php if ($isMonthComparison): ?>
            <div class="comparison-type">Comparison Type: Same Year, Different Months</div>
        <?php elseif ($year1 != $year2 && $month1 == $month2): ?>
            <div class="comparison-type">Comparison Type: Year-to-Year (Same Month)</div>
        <?php else: ?>
            <div class="comparison-type">Comparison Type: Custom Period Comparison</div>
        <?php endif; ?>
    </div>
    
    <div class="container">
        <div class="header">
            <div class="company-name">Income Statement</div>
            <div class="period"><?= $periodTitle ?></div>
        </div>

        <table class="revenue-section">
            <tr class="section-header">
                <td>Revenue</td>
                <td class="amount-column"><?= $columnTitle1 ?></td>
                <td class="amount-column"><?= $columnTitle2 ?></td>
            </tr>
            
            <?php 
            // Display Sales Revenue
            $sales1 = $data1['Revenue']['Sales Revenue'] ?? 0;
            $sales2 = $data2['Revenue']['Sales Revenue'] ?? 0;
            
            if ($sales1 != 0 || $sales2 != 0): ?>
            <tr class="revenue-item">
                <td>Sales revenue</td>
                <td class="amount-column"><?= number_format($sales1, 2) ?></td>
                <td class="amount-column"><?= number_format($sales2, 2) ?></td>
            </tr>
            <?php endif; ?>
            
            <?php 
            // Display Sales Returns and Allowances
            $returns1 = $data1['Revenue']['Sales Return'] ?? 0;
            $returns2 = $data2['Revenue']['Sales Return'] ?? 0;
            if ($returns1 != 0 || $returns2 != 0): ?>
            <tr class="revenue-item">
                <td class="italic">(Less sales returns and allowances)</td>
                <td class="amount-column italic"><?= $returns1 != 0 ? '('.number_format(abs($returns1), 2).')' : '' ?></td>
                <td class="amount-column italic"><?= $returns2 != 0 ? '('.number_format(abs($returns2), 2).')' : '' ?></td>
            </tr>
            <?php endif; ?>
            
            <?php 
            // Display other revenue items
            $hasOtherRevenue = false;
            
            // Combine all revenue accounts from both periods
            $allRevenueAccounts = array_unique(
                array_merge(
                    array_keys($data1['Revenue']),
                    array_keys($data2['Revenue'])
                )
            );
            
            foreach ($allRevenueAccounts as $acc):
                if ($acc !== 'Sales Revenue' && $acc !== 'Sales Return'):
                    $hasOtherRevenue = true;
                    $amt1 = $data1['Revenue'][$acc] ?? 0;
                    $amt2 = $data2['Revenue'][$acc] ?? 0;
            ?>
            <tr class="revenue-item">
                <td><?= htmlspecialchars($acc) ?></td>
                <td class="amount-column"><?= number_format($amt1, 2) ?></td>
                <td class="amount-column"><?= number_format($amt2, 2) ?></td>
            </tr>
            <?php 
                endif;
            endforeach; 
            
            if (!$hasOtherRevenue && $sales1 == 0 && $sales2 == 0): ?>
            <tr>
                <td colspan="3" class="no-data">No revenue recorded for selected periods</td>
            </tr>
            <?php endif; ?>
            
            <tr class="total-row">
                <td><strong>Total Revenues</strong></td>
                <td class="amount-column"><strong><?= number_format($data1['TotalRevenue'], 2) ?></strong></td>
                <td class="amount-column"><strong><?= number_format($data2['TotalRevenue'], 2) ?></strong></td>
            </tr>
        </table>

        <div class="separator"></div>

        <div class="section-header">Expenses</div>
        
        <table>
            <?php 
            // Display Expenses
            $expenseDisplayed = false;
            
            // Combine all expense accounts from both periods
            $allExpenseAccounts = array_unique(
                array_merge(
                    array_keys($data1['Expenses']),
                    array_keys($data2['Expenses'])
                )
            );
            
            foreach ($allExpenseAccounts as $acc):
                if ($acc !== 'Tax Expense'): // Tax will be handled separately
                    $expenseDisplayed = true;
                    $amt1 = $data1['Expenses'][$acc] ?? 0;
                    $amt2 = $data2['Expenses'][$acc] ?? 0;
            ?>
            <tr class="expense-item">
                <td><?= htmlspecialchars($acc) ?></td>
                <td class="amount-column"><?= number_format($amt1, 2) ?></td>
                <td class="amount-column"><?= number_format($amt2, 2) ?></td>
            </tr>
            <?php 
                endif;
            endforeach; 
            
            // If no expenses found, show a placeholder
            if (!$expenseDisplayed): ?>
            <tr>
                <td colspan="3" class="no-data">No expenses recorded for selected periods</td>
            </tr>
            <?php endif; ?>
            
            <tr class="total-row">
                <td><strong>Total Expenses</strong></td>
                <td class="amount-column"><strong><?= number_format($data1['TotalExpenses'] - ($data1['Expenses']['Tax Expense'] ?? 0), 2) ?></strong></td>
                <td class="amount-column"><strong><?= number_format($data2['TotalExpenses'] - ($data2['Expenses']['Tax Expense'] ?? 0), 2) ?></strong></td>
            </tr>
        </table>

        <div class="separator"></div>

        <table>
            <tr class="subtotal">
                <td>Net Income Before Taxes</td>
                <td class="amount-column"><?= number_format($net1 + ($data1['Expenses']['Tax Expense'] ?? 0), 2) ?></td>
                <td class="amount-column"><?= number_format($net2 + ($data2['Expenses']['Tax Expense'] ?? 0), 2) ?></td>
            </tr>
            
            <?php 
            // Display Tax Expense if exists
            $tax1 = $data1['Expenses']['Tax Expense'] ?? 0;
            $tax2 = $data2['Expenses']['Tax Expense'] ?? 0;
            if ($tax1 != 0 || $tax2 != 0): ?>
            <tr>
                <td>Income tax expense</td>
                <td class="amount-column"><?= number_format($tax1, 2) ?></td>
                <td class="amount-column"><?= number_format($tax2, 2) ?></td>
            </tr>
            <?php endif; ?>
        </table>

        <div class="separator"></div>

        <div class="continue-operations">
            <div class="section-header">Income from Continuing Operations</div>
            <table>
                <tr class="total-row">
                    <td></td>
                    <td class="amount-column"><?= number_format($net1, 2) ?></td>
                    <td class="amount-column"><?= number_format($net2, 2) ?></td>
                </tr>
            </table>
        </div>

        <div class="separator"></div>

        <table>
            <tr class="total-row">
                <td><strong>Net Income</strong></td>
                <td class="amount-column"><strong><?= number_format($net1, 2) ?></strong></td>
                <td class="amount-column"><strong><?= number_format($net2, 2) ?></strong></td>
            </tr>
        </table>

        <div class="footer">
            Generated on <?= date('F d, Y H:i:s') ?> | <?= $_SESSION['username'] ?? 'System' ?>
        </div>
    </div>
</div>

<script>
function resetFilter() {
    // Reset to current month vs previous month
    const currentYear = new Date().getFullYear();
    const currentMonth = new Date().getMonth() + 1;
    const prevMonth = currentMonth > 1 ? currentMonth - 1 : 12;
    
    document.getElementById('year1').value = currentYear;
    document.getElementById('month1').value = currentMonth;
    document.getElementById('year2').value = currentYear;
    document.getElementById('month2').value = prevMonth;
    document.getElementById('filterForm').submit();
}

function setSameYearDiffMonths() {
    // Set same year, different months (current vs previous month)
    const currentYear = new Date().getFullYear();
    const currentMonth = new Date().getMonth() + 1;
    const prevMonth = currentMonth > 1 ? currentMonth - 1 : 12;
    
    document.getElementById('year1').value = currentYear;
    document.getElementById('month1').value = currentMonth;
    document.getElementById('year2').value = currentYear;
    document.getElementById('month2').value = prevMonth;
    document.getElementById('filterForm').submit();
}

function setYearToYear() {
    // Set year-to-year comparison (same month, previous year)
    const currentYear = new Date().getFullYear();
    const currentMonth = new Date().getMonth() + 1;
    const prevYear = currentYear - 1;
    
    document.getElementById('year1').value = currentYear;
    document.getElementById('month1').value = currentMonth;
    document.getElementById('year2').value = prevYear;
    document.getElementById('month2').value = currentMonth;
    document.getElementById('filterForm').submit();
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>