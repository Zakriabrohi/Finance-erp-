<?php
// list_client.php
include($_SERVER['DOCUMENT_ROOT'] . '/finance-erp/includes/auth_check.php');
include($_SERVER['DOCUMENT_ROOT'] . '/finance-erp/config/config.php');
include($_SERVER['DOCUMENT_ROOT'] . '/finance-erp/includes/header.php');
include($_SERVER['DOCUMENT_ROOT'] . '/finance-erp/includes/sidebar_ar.php');

// Delete Action
$msg = '';
if (isset($_POST['delete_user_id'])) {
    $user_id = $_POST['delete_user_id'];

    $stmt = $conn->prepare("DELETE FROM clients WHERE client_id = ?");
    $stmt->bind_param("i", $user_id);

    if ($stmt->execute()) {
        $msg = "Client deleted successfully!";
    } else {
        $msg = "Unable to delete client!";
    }
    $stmt->close();
}

// Search
$search = trim($_GET['search'] ?? '');
$safe = $conn->real_escape_string($search);

$searchQuery = "";
if ($safe !== '') {
    $s = "%{$safe}%";
    $searchQuery = "WHERE client_name LIKE '$s' 
                    OR contact_number LIKE '$s'
                    OR email LIKE '$s'
                    OR address LIKE '$s'
                    OR CNI LIKE '$s'
                    OR cnic_no LIKE '$s'";
}


$result = $conn->query("SELECT * FROM clients $searchQuery ORDER BY client_id DESC  ");
?>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
    /* Layout */
    .content-wrapper {
        margin-left: 260px;
        padding: 30px;
        margin-top: 70px;
    }

    .card {
        background: #fff;
        padding: 20px;
        border-radius: 12px;
        box-shadow: 0 3px 12px rgba(0, 0, 0, 0.08);
    }

    /* Top Bar */
    .top-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        margin-bottom: 20px;
    }

    @media (max-width:700px) {
        .top-bar {
            flex-direction: column;
            align-items: stretch;
            gap: 10px;
        }
    }

    /* Table */
    .table-wrap {
        overflow-x: auto;
    }

    .table td,
    .table th {
        vertical-align: middle;
    }

    .table th {
        white-space: nowrap;
    }

    /* Buttons */
    .btn-edit {
        background: #6f42c1;
        color: #fff;
        padding: 6px 10px;
        border-radius: 6px;
        border: 0;
    }

    .btn-edit:hover {
        opacity: .9;
        color: #fff;
    }

    .btn-delete {
        background: #dc3545;
        color: #fff;
        padding: 6px 10px;
        border-radius: 6px;
        border: 0;
    }

    .btn-secondary {
        background: #6c757d;
        color: #fff;
        border-radius: 6px;
        border: 0;
    }

    .btn-secondary:hover {
        opacity: .9;
    }

    /* Dropdown */
    .dropdown-custom {
        position: relative;
        display: inline-block;
    }

    .dropdown-custom .menu {
        position: absolute;
        top: calc(100% + 6px);
        right: 0;
        z-index: 1200;
        min-width: 200px;
        background: #fff;
        border: 1px solid rgba(0, 0, 0, 0.08);
        border-radius: 8px;
        padding: 6px 0;
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.06);
        display: none;
    }

    .dropdown-custom .menu.show {
        display: block;
    }

    .dropdown-custom .menu .item {
        display: block;
        padding: 8px 14px;
        color: #333;
        text-decoration: none;
        font-size: 14px;
    }

    .dropdown-custom .menu .item:hover {
        background: #f8f9fa;
        color: #111;
    }

    /* Alert */
    .alert {
        border-radius: 8px;
        padding: 10px 15px;
    }
</style>

<div class="content-wrapper">

    <?php if ($msg != ''): ?>
        <div class="alert <?= strpos($msg, 'successfully') !== false ? 'alert-success' : 'alert-danger' ?>">
            <?= htmlspecialchars($msg) ?>
        </div>
    <?php endif; ?>

    <div class="card">

        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap">
            <h4 class="mb-0">Clients List</h4>
            <small class="text-muted">Total: <?= $result ? $result->num_rows : 0 ?></small>
        </div>

        <div class="top-bar">
            <a href="add_client.php" class="btn btn-primary btn-sm">+ Add New Client</a>

            <form method="GET" class="d-flex" role="search">
                <input class="form-control form-control-sm me-2" type="search"
                    name="search" placeholder="Search name / CNI / email / contact"
                    value="<?= htmlspecialchars($search) ?>">
                <button class="btn btn-success btn-sm" type="submit">Search</button>
            </form>
        </div>

        <div class="table-wrap">
            <table class="table table-striped table-bordered align-middle">
                <thead class="table-light">
                    <tr>
             
                        <th>CNI</th>
                        <th>Client Name</th>
                        <th>Contact</th>
                        <th>CNIC No</th>
                        <th>Email</th>
                        <th style="width:260px">Actions</th>
                    </tr>
                </thead>
                <tbody>

                    <?php if ($result && $result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <!-- <?php $uid = (int)$row['client_id']; ?> -->
                            <tr>
                  
                                <td><?= htmlspecialchars($row['CNI']) ?></td>
                                <td><?= htmlspecialchars($row['client_name']) ?></td>
                                <td><?= htmlspecialchars($row['contact_number']) ?></td>
                                <td><?= htmlspecialchars($row['cnic_no']) ?></td>
                                <td><?= htmlspecialchars($row['email']) ?></td>
                                <td>
                                    <div class="d-flex flex-wrap gap-2 align-items-center">

                                        <a href="/finance-erp/modules/accounting_core/ledger_details.php?type=client&id=<?= (int)$row['client_id'] ?>"
                                            class="btn btn-sm btn-edit">View</a>


                                        <a href="edit_client.php?id=<?= (int)$row['client_id']  ?>" class="btn btn-sm btn-secondary">Edit</a>

                                        <form method="POST" onsubmit="return confirm('Delete this client?');" style="margin:0;">
                                            <input type="hidden" name="delete_user_id" value="<?= (int)$row['client_id']  ?>">
                                            <button type="submit" class="btn btn-sm btn-delete">Delete</button>
                                        </form>

                                        <div class="dropdown-custom" data-dropdown-id="dd-<?= (int)$row['client_id']  ?>">
                                            <button type="button" class="btn btn-warning btn-sm dropdown-toggle-custom"
                                                aria-expanded="false" data-target="dd-<?= (int)$row['client_id']  ?>">
                                                Add New
                                            </button>

                                            <div class="menu" id="dd-<?= $uid ?>">
                                                <a class="item" href="/finance-erp/modules/quotation/add_quotation.php">✏️ Create Quotation</a>
                                                <a class="item" href="/finance-erp/modules/customer_invoices/add_invoice.php?client_id=<?= (int)$row['client_id'] ?>">🧾 Create Invoice</a>
                                                <!-- <a class="item" href="/finance-erp/modules/purchase_orders/add_po.php">📦 Purchase Order</a> -->
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-3">
                                No clients found.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
    (function() {
        function toggleMenu(menuEl, buttonEl) {
            const isOpen = menuEl.classList.contains('show');
            document.querySelectorAll('.dropdown-custom .menu').forEach(m => {
                if (m !== menuEl) m.classList.remove('show');
            });
            if (!isOpen) {
                menuEl.classList.add('show');
                buttonEl.setAttribute('aria-expanded', 'true');
            } else {
                menuEl.classList.remove('show');
                buttonEl.setAttribute('aria-expanded', 'false');
            }
        }

        document.addEventListener('click', function(ev) {
            const btn = ev.target.closest('.dropdown-toggle-custom');
            if (btn) {
                ev.preventDefault();
                const menu = document.getElementById(btn.getAttribute('data-target'));
                if (menu) toggleMenu(menu, btn);
                return;
            }
            if (!ev.target.closest('.dropdown-custom')) {
                document.querySelectorAll('.dropdown-custom .menu').forEach(m => m.classList.remove('show'));
                document.querySelectorAll('.dropdown-toggle-custom').forEach(b => b.setAttribute('aria-expanded', 'false'));
            }
        });

        document.addEventListener('keydown', function(ev) {
            if (ev.key === 'Escape') {
                document.querySelectorAll('.dropdown-custom .menu').forEach(m => m.classList.remove('show'));
                document.querySelectorAll('.dropdown-toggle-custom').forEach(b => b.setAttribute('aria-expanded', 'false'));
            }
        });
    })();
</script>

<?php include($_SERVER['DOCUMENT_ROOT'] . '/finance-erp/includes/footer.php'); ?>