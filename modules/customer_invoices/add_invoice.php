<?php
// add_invoice.php
session_start();
require_once '../../config/config.php';
require_once '../../includes/auth_check.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/finance-erp/modules/accounting_core/journal_helper.php';


// Role check
$user_role = $_SESSION['user_role'] ?? '';
$user_id   = $_SESSION['user_id'] ?? '';
if (!in_array($user_role, ['Admin', 'Accountant'])) {
    echo "<div class='content'><h2>Access Denied</h2></div>";
    exit;
}

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}
$csrf_token = $_SESSION['csrf_token'];

// -----------------
// AJAX endpoint for fetching client/institute details
// -----------------
if (isset($_GET['action']) && $_GET['action'] === 'entity_info') {
    $id   = intval($_GET['id'] ?? 0);
    $type = $_GET['type'] ?? '';
    if ($id <= 0 || !in_array($type, ['client', 'institute'])) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'msg' => 'Invalid id or type']);
        exit;
    }
    if ($type === 'client') {
        $stmt = $conn->prepare("SELECT CNI, client_name, contact_number, email, address FROM clients WHERE client_id = ? LIMIT 1");
    } else {
        $stmt = $conn->prepare("SELECT INS as CNI, institute_name as client_name, contact_number, email, address FROM institutes WHERE institute_id = ? LIMIT 1");
    }
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    header('Content-Type: application/json');
    if ($res) echo json_encode(['success' => true, 'data' => $res]);
    else echo json_encode(['success' => false, 'msg' => 'Entity not found']);
    exit;
}

// Helper
function safe_post($k, $d = null)
{
    return $_POST[$k] ?? $d;
}

// Pre-fill entity if coming from list (GET client_id or institute_id)
$prefill_type = '';
$prefill_id   = 0;
$prefill_entity = null;

if (isset($_GET['client_id'])) {
    $prefill_type = 'client';
    $prefill_id   = intval($_GET['client_id']);
    $stmt = $conn->prepare("SELECT CNI, client_name, contact_number, email, address FROM clients WHERE client_id = ? LIMIT 1");
    $stmt->bind_param("i", $prefill_id);
    $stmt->execute();
    $prefill_entity = $stmt->get_result()->fetch_assoc();
    $stmt->close();
} elseif (isset($_GET['institute_id'])) {
    $prefill_type = 'institute';
    $prefill_id   = intval($_GET['institute_id']);
    $stmt = $conn->prepare("SELECT INS as CNI, institute_name as client_name, contact_number, email, address FROM institutes WHERE institute_id = ? LIMIT 1");
    $stmt->bind_param("i", $prefill_id);
    $stmt->execute();
    $prefill_entity = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// Generate invoice number
$prefix = "INV-";
$last_invoice = $conn->query("SELECT invoice_number FROM customer_invoices ORDER BY invoice_id DESC LIMIT 1");
$last_number = 0;
if ($last_invoice && $last_invoice->num_rows > 0) {
    $row = $last_invoice->fetch_assoc();
    $last_number = intval(str_replace($prefix, "", $row['invoice_number']));
}
$invoice_number_default = $prefix . str_pad($last_number + 1, 5, "0", STR_PAD_LEFT);

// Save invoice
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_invoice'])) {
    if (!hash_equals($_SESSION['csrf_token'] ?? '', safe_post('csrf_token', ''))) {
        die("Invalid CSRF token.");
    }

    $client_id      = intval(safe_post('client_id', 0));
    $institute_id   = intval(safe_post('institute_id', 0));
    $invoice_number = trim(safe_post('invoice_number', $invoice_number_default));
    $invoice_date   = trim(safe_post('invoice_date', ''));
    $due_date       = trim(safe_post('due_date', ''));
    $items_raw      = safe_post('items', []);

    // Validate
    if ($client_id <= 0 && $institute_id <= 0) $errors[] = "Select a client or an institute.";
    if ($client_id > 0 && $institute_id > 0) $errors[] = "Select only one: client or institute.";
    if (empty($invoice_date)) $errors[] = "Invoice date is required.";
    if (empty($due_date)) $errors[] = "Due date is required.";
    if (!is_array($items_raw) || count($items_raw) == 0) $errors[] = "Add at least one item.";

    $items = [];
    foreach ($items_raw as $idx => $it) {
        $desc = trim($it['description'] ?? '');
        $qty  = isset($it['qty']) ? intval($it['qty']) : 0;
        $rate = isset($it['rate']) ? floatval($it['rate']) : 0.0;
        $tax  = isset($it['tax']) ? floatval($it['tax']) : 0.0;

        if ($desc === '') $errors[] = "Item #" . ($idx + 1) . " description is required.";
        if ($qty <= 0) $errors[] = "Item #" . ($idx + 1) . " quantity must be > 0.";
        if ($rate < 0) $errors[] = "Item #" . ($idx + 1) . " rate invalid.";
        if ($tax < 0) $errors[] = "Item #" . ($idx + 1) . " tax invalid.";

        $amount = round($qty * $rate, 2);

        $items[] = [
            'description' => $desc,
            'qty' => $qty,
            'rate' => $rate,
            'tax' => $tax,
            'amount' => $amount
        ];
    }

    if (empty($errors)) {
        $subtotal = 0.0;
        $tax_amount = 0.0;
        foreach ($items as $it) {
            $subtotal += $it['amount'];
            $tax_amount += $it['amount'] * ($it['tax'] / 100);
        }
        $subtotal = round($subtotal, 2);
        $tax_amount = round($tax_amount, 2);
        $total_amount = round($subtotal + $tax_amount, 2);
        $status = "Pending";

        $entity_id = $client_id > 0 ? $client_id : $institute_id;

        $conn->begin_transaction();
        try {
            // Insert invoice with NULL for unselected entity
            $client_id_db = ($client_id > 0) ? $client_id : null;
            $institute_id_db = ($institute_id > 0) ? $institute_id : null;

            $stmt = $conn->prepare("INSERT INTO customer_invoices 
(invoice_number, client_id, institute_id, invoice_date, due_date, subtotal, tax_amount, total_amount, status, created_by) 
VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

            // Note: use "sii..." types, bind NULL if not selected
            $stmt->bind_param(
                "siissdddsi",
                $invoice_number,
                $client_id_db,
                $institute_id_db,
                $invoice_date,
                $due_date,
                $subtotal,
                $tax_amount,
                $total_amount,
                $status,
                $user_id
            );


            if (!$stmt->execute()) throw new Exception("Invoice execute failed: " . $stmt->error);
            $invoice_id = $stmt->insert_id;
            $stmt->close();

            // Insert items
            $stmt_item = $conn->prepare("INSERT INTO customer_invoice_items 
                (invoice_id, description, quantity, rate, amount) 
                VALUES (?, ?, ?, ?, ?)");
            if (!$stmt_item) throw new Exception("Items prepare failed: " . $conn->error);

            foreach ($items as $it) {
                $stmt_item->bind_param(
                    "isidd",
                    $invoice_id,
                    $it['description'],
                    $it['qty'],
                    $it['rate'],
                    $it['amount']
                );
                if (!$stmt_item->execute()) throw new Exception("Item execute failed: " . $stmt_item->error);
            }
            /* ================= ACCOUNTING ENTRY ================= */
            // ----------------- CREATE JOURNAL ENTRY -----------------
            $ar_name    = 'Accounts Receivable';
            $sales_name = 'Sales Revenue';
            $tax_name   = 'Tax Output';

            /* ================= ACCOUNTING ENTRY ================= */

            /* GET CLIENT NAME */
            $client_name = '';
            if ($client_id > 0) {
                $stmt = $conn->prepare("SELECT client_name FROM clients WHERE client_id=?");
                $stmt->bind_param("i", $client_id);
                $stmt->execute();
                $client_name = $stmt->get_result()->fetch_assoc()['client_name'] ?? '';
                $stmt->close();
            }

            /* GET INSTITUTE NAME */
            $inst_name = '';
            if ($institute_id > 0) {
                $stmt = $conn->prepare("SELECT institute_name FROM institutes WHERE institute_id=?");
                $stmt->bind_param("i", $institute_id);
                $stmt->execute();
                $inst_name = $stmt->get_result()->fetch_assoc()['institute_name'] ?? '';
                $stmt->close();
            }

            /* ENTITY IDENTIFICATION */
            $entity_tag  = '';
            $entity_name = '';

            if ($client_id > 0) {
                $entity_tag  = 'CNI';
                $entity_name = $client_name;
            }

            if ($institute_id > 0) {
                $entity_tag  = 'INS';
                $entity_name = $inst_name;
            }

            $ledger_entity = $entity_tag . ': ' . $entity_name;

            /* ===== JOURNAL LINES ===== */
            $lines = [];

            /* Accounts Receivable */
            $lines[] = [
                'account_name'  => 'Accounts Receivable',
                'debit'         => $total_amount,
                'credit'        => 0,
                'remark'        => "Invoice $invoice_number",
                'cli_sup_names' => $ledger_entity
            ];

            /* Sales Revenue */
            $lines[] = [
                'account_name'  => 'Sales Revenue',
                'debit'         => 0,
                'credit'        => $subtotal,
                'remark'        => 'Sales Revenue',
                'cli_sup_names' => $ledger_entity
            ];

            /* Tax Output */
            if ($tax_amount > 0) {
                $lines[] = [
                    'account_name'  => 'Tax Output',
                    'debit'         => 0,
                    'credit'        => $tax_amount,
                    'remark'        => 'Tax Output',
                    'cli_sup_names' => $ledger_entity
                ];
            }

            /* CREATE JOURNAL */
            createJournalEntry(
                $conn,
                'Customer Invoice',
                $invoice_id,
                $invoice_date,
                "Invoice $invoice_number",
                $user_id,
                $lines
            );

            $stmt_item->close();
            $conn->commit();

            header("Location: ../customer_invoices/list_invoices.php?msg=invoice_created");
            exit;
        } catch (Exception $ex) {
            $conn->rollback();
            $errors[] = "Save failed: " . $ex->getMessage();
        }
    }
}

// Header & sidebar
require_once '../../includes/header.php';
require_once '../../includes/sidebar_ar.php';
?>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
    .content-wrapper {
        margin-left: 240px;
        padding: 25px;
    }

    .card {
        border-radius: 8px;
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.06);
    }
</style>

<div class="content-wrapper">
    <div class="card p-4">
        <img src="../../assets/images/logo.png" alt="Logo" class="page-logo" width="110px" height="100px" style="margin:20px ;">
        <h4 class="mb-3">Create New Invoice</h4>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($errors as $e) echo "<li>" . htmlspecialchars($e) . "</li>"; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" id="invoice_form">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">

            <div class="row g-3 mb-3">
                <div class="col-lg-5">
                    <label class="form-label">Select Client</label>
                    <select name="client_id" id="client_id" class="form-select">
                        <option value="">Select Client</option>
                        <?php
                        $clients_res = $conn->query("SELECT client_id, client_name FROM clients ORDER BY client_name ASC");
                        while ($c = $clients_res->fetch_assoc()):
                        ?>
                            <option value="<?= (int)$c['client_id'] ?>"><?= htmlspecialchars($c['client_name']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-lg-5">
                    <label class="form-label">Select Institute</label>
                    <select name="institute_id" id="institute_id" class="form-select">
                        <option value="">Select Institute</option>
                        <?php
                        $inst_res = $conn->query("SELECT institute_id, institute_name FROM institutes ORDER BY institute_name ASC");
                        while ($i = $inst_res->fetch_assoc()):
                        ?>
                            <option value="<?= (int)$i['institute_id'] ?>"><?= htmlspecialchars($i['institute_name']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-lg-2">
                    <label class="form-label">Invoice #</label>
                    <input type="text" name="invoice_number" class="form-control" value="<?= htmlspecialchars($invoice_number_default) ?>" readonly>
                </div>
            </div>

            <div id="entity_details_area" class="mb-3" style="display:<?= $prefill_entity ? 'block' : 'none' ?>;">
                <div class="row g-2">
                    <div class="col-md-3">
                        <label class="form-label small">CNI / INS</label>
                        <input type="text" id="entity_cni" class="form-control form-control-sm" readonly value="<?= $prefill_entity['CNI'] ?? '' ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small">Contact</label>
                        <input type="text" id="entity_contact" class="form-control form-control-sm" readonly value="<?= $prefill_entity['contact_number'] ?? '' ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small">Email</label>
                        <input type="text" id="entity_email" class="form-control form-control-sm" readonly value="<?= $prefill_entity['email'] ?? '' ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small">Address</label>
                        <input type="text" id="entity_address" class="form-control form-control-sm" readonly value="<?= $prefill_entity['address'] ?? '' ?>">
                    </div>
                </div>
            </div>

            <!-- Invoice Date and Due Date -->
            <div class="row g-3 mb-3">
                <div class="col-lg-2">
                    <label class="form-label">Invoice Date</label>
                    <input type="date" name="invoice_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="col-lg-2">
                    <label class="form-label">Due Date</label>
                    <input type="date" name="due_date" class="form-control" required>
                </div>
            </div>

            <h6 class="mt-3">Line Items</h6>
            <div class="table-responsive mb-3">
                <table class="table table-bordered" id="items_container">
                    <thead class="table-light">
                        <tr>
                            <th>Description</th>
                            <th>Qty</th>
                            <th>Rate</th>
                            <th>Tax %</th>
                            <th>Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><input type="text" name="items[0][description]" class="form-control item-desc"></td>
                            <td><input type="number" name="items[0][qty]" class="form-control item-qty" min="1" value="1"></td>
                            <td><input type="number" name="items[0][rate]" class="form-control item-rate" step="0.01" value="0.00"></td>
                            <td><input type="number" name="items[0][tax]" class="form-control item-tax" step="0.01" value="0"></td>
                            <td><input type="text" readonly class="form-control item-amount text-end" value="0.00"></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="mb-3">
                <button type="button" class="btn btn-sm btn-outline-secondary" id="add_item">+ Add Item</button>
            </div>

            <div class="row justify-content-end">
                <div class="col-md-4">
                    <div class="d-flex justify-content-between mb-2">
                        <strong>Subtotal:</strong>
                        <input type="text" id="subtotal" class="form-control text-end" readonly value="0.00">
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <strong>Tax:</strong>
                        <input type="text" id="tax" class="form-control text-end" readonly value="0.00">
                    </div>
                    <div class="d-flex justify-content-between mb-3">
                        <strong>Total:</strong>
                        <input type="text" id="total_amount" class="form-control text-end" readonly value="0.00">
                    </div>
                    <button type="submit" name="save_invoice" class="btn btn-primary w-100">💾 Save Invoice</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    let idx = 1;

    function recalcRow(row) {
        const qty = parseFloat(row.querySelector('.item-qty').value) || 0;
        const rate = parseFloat(row.querySelector('.item-rate').value) || 0;
        row.querySelector('.item-amount').value = (qty * rate).toFixed(2);
    }

    function calculateTotals() {
        let subtotal = 0,
            taxTotal = 0;
        document.querySelectorAll('#items_container tbody tr').forEach(r => {
            let amt = parseFloat(r.querySelector('.item-amount').value) || 0;
            let tax = parseFloat(r.querySelector('.item-tax').value) || 0;
            subtotal += amt;
            taxTotal += amt * (tax / 100);
        });
        document.getElementById('subtotal').value = subtotal.toFixed(2);
        document.getElementById('tax').value = taxTotal.toFixed(2);
        document.getElementById('total_amount').value = (subtotal + taxTotal).toFixed(2);
    }

    document.getElementById('add_item').addEventListener('click', function() {
        const tbody = document.querySelector('#items_container tbody');
        const row = document.createElement('tr');
        row.innerHTML = `
        <td><input type="text" name="items[${idx}][description]" class="form-control item-desc"></td>
        <td><input type="number" name="items[${idx}][qty]" class="form-control item-qty" value="1" min="1"></td>
        <td><input type="number" name="items[${idx}][rate]" class="form-control item-rate" step="0.01" value="0.00"></td>
        <td><input type="number" name="items[${idx}][tax]" class="form-control item-tax" step="0.01" value="0"></td>
        <td><input type="text" readonly class="form-control item-amount text-end" value="0.00"></td>
    `;
        tbody.appendChild(row);
        idx++;
        row.addEventListener('input', () => {
            recalcRow(row);
            calculateTotals();
        });
    });

    document.querySelectorAll('#items_container tbody tr').forEach(r => {
        r.addEventListener('input', () => {
            recalcRow(r);
            calculateTotals();
        });
    });

    // Auto-fill entity
    const clientSelect = document.getElementById('client_id');
    const instituteSelect = document.getElementById('institute_id');
    const entityArea = document.getElementById('entity_details_area');
    const entityCni = document.getElementById('entity_cni');
    const entityContact = document.getElementById('entity_contact');
    const entityEmail = document.getElementById('entity_email');
    const entityAddress = document.getElementById('entity_address');

    async function fetchEntity(id, type) {
        if (!id) {
            entityArea.style.display = 'none';
            return;
        }
        const resp = await fetch(`?action=entity_info&id=${id}&type=${type}`);
        const json = await resp.json();
        if (json.success) {
            entityArea.style.display = 'block';
            entityCni.value = json.data.CNI || '';
            entityContact.value = json.data.contact_number || '';
            entityEmail.value = json.data.email || '';
            entityAddress.value = json.data.address || '';
        } else entityArea.style.display = 'none';
    }

    clientSelect.addEventListener('change', () => {
        if (clientSelect.value) {
            instituteSelect.value = '';
            fetchEntity(clientSelect.value, 'client');
        } else entityArea.style.display = 'none';
    });
    instituteSelect.addEventListener('change', () => {
        if (instituteSelect.value) {
            clientSelect.value = '';
            fetchEntity(instituteSelect.value, 'institute');
        } else entityArea.style.display = 'none';
    });

    <?php if ($prefill_entity): ?>
        fetchEntity(<?= $prefill_id ?>, '<?= $prefill_type ?>');
    <?php endif; ?>
</script>

<?php require '../../includes/footer.php'; ?>