<?php
// display_journal_entries.php
session_start();
require_once '../../config/config.php'; // Your DB connection

// Fetch all journal entries with their lines
$sql = "
    SELECT je.journal_id, je.entry_date, je.created_by, je.payment_method, je.bank_name, je.chack_no, je.remark, je.extra_description,
           jl.account_name, jl.debit, jl.credit, jl.remark AS line_remark
    FROM journal_entries je
    LEFT JOIN journal_lines jl ON je.journal_id = jl.journal_id
    ORDER BY je.entry_date, je.journal_id, jl.line_id
";
$result = $conn->query($sql);

if (!$result) {
    die("Query failed: " . $conn->error);
}

// Function to format amount
function formatAmount($amount) {
    return $amount != 0 ? '$ ' . number_format($amount, 2) : '';
}

// Prepare data grouped by journal_id
$journal_entries = [];
while ($row = $result->fetch_assoc()) {
    $jid = $row['journal_id'];
    if (!isset($journal_entries[$jid])) {
        $journal_entries[$jid] = [
            'entry_date' => $row['entry_date'],
            'extra_description' => $row['extra_description'],
            'lines' => []
        ];
    }
    $journal_entries[$jid]['lines'][] = [
        'account_name' => $row['account_name'],
        'debit' => $row['debit'],
        'credit' => $row['credit'],
        'remark' => $row['line_remark']
    ];
}

echo '<!DOCTYPE html>
<html>
<head>
    <title>Journal Entries</title>
    <style>
        body { font-family: Arial, sans-serif; }
        table { border-collapse: collapse; width: 100%; margin-top: 20px; }
        th, td { border: 1px solid #000; padding: 8px; text-align: left; vertical-align: top; }
        th { background-color: #1F4E79; color: white; }
        td.accounts { min-width: 200px; }
        td.debit, td.credit { width: 120px; text-align: right; }
        .description { font-style: italic; color: #555; }
    </style>
</head>
<body>
    <h2>Journal Entries</h2>
    <table>
        <tr>
            <th>Date</th>
            <th>Accounts</th>
            <th>Debit</th>
            <th>Credit</th>
        </tr>';

// Display each journal entry
foreach ($journal_entries as $jid => $entry) {
    $first_line = true;
    $line_count = count($entry['lines']);
    foreach ($entry['lines'] as $line) {
        echo "<tr>";
        // Only show date on first line
        if ($first_line) {
            echo "<td rowspan='{$line_count}'>{$entry['entry_date']}</td>";
            $first_line = false;
        }

        // Account name and optional line remark
        echo "<td class='accounts'>{$line['account_name']}";
        if (!empty($line['remark']) && $line['remark'] !== $line['account_name']) {
        echo "<div class='description'>{$line['remark']}</div>";
        }
        echo "</td>";

        echo "<td class='debit'>" . formatAmount($line['debit']) . "</td>";
        echo "<td class='credit'>" . formatAmount($line['credit']) . "</td>";
        echo "</tr>";
    }

    // Show journal extra description below all lines
    if (!empty($entry['extra_description'])) {
        echo "<tr>
                <td colspan='4' class='description'>{$entry['extra_description']}</td>
              </tr>";
    }
}

echo '</table>
</body>
</html>';
?>
