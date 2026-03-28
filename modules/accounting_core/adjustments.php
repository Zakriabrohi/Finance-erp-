<?php
// Finance/modules/accounting_core/adjustments.php
require_once '../../includes/auth_check.php';
require_once '../../config/config.php';
require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';

function is_admin(){ return isset($_SESSION['role']) && $_SESSION['role'] === 'Admin'; }

// Create adjustment = manual journal
if (isset($_POST['create_adjustment']) && is_admin()) {
    $entry_date = $conn->real_escape_string($_POST['entry_date']);
    $description = $conn->real_escape_string($_POST['description']);
    $lines = $_POST['lines'] ?? [];
    $totalDr = 0; $totalCr = 0;
    foreach($lines as $ln) { $totalDr += floatval($ln['debit']); $totalCr += floatval($ln['credit']); }
    if (abs($totalDr - $totalCr) > 0.001) {
        $_SESSION['flash_error'] = "Adjustment must balance (total debit == total credit).";
    } else {
        $conn->begin_transaction();
        $stmt = $conn->prepare("INSERT INTO journal_entries (transaction_type, reference_id, entry_date, description, created_by) VALUES ('Adjustment', NULL, ?, ?, ?)");
        $user = $_SESSION['user_id'] ?? null;
        $stmt->bind_param("ssi",$entry_date,$description,$user);
        if ($stmt->execute()) {
            $jid = $stmt->insert_id; $stmt->close();
            $pline = $conn->prepare("INSERT INTO journal_lines (journal_id, account_id, debit, credit) VALUES (?,?,?,?)");
            foreach($lines as $ln) {
                $acc = (int)$ln['account_id'];
                $dr = floatval($ln['debit']); $cr = floatval($ln['credit']);
                $pline->bind_param("iidd",$jid,$acc,$dr,$cr);
                $pline->execute();
            }
            $pline->close();
            $conn->commit();
            $_SESSION['flash_success'] = "Adjustment posted.";
        } else {
            $conn->rollback();
            $_SESSION['flash_error'] = "Failed to post adjustment: " . $stmt->error;
        }
    }
    header("Location: adjustments.php"); exit;
}

// Fetch last adjustments
$res = $conn->prepare("SELECT journal_id, entry_date, description, created_by FROM journal_entries WHERE transaction_type='Adjustment' ORDER BY entry_date DESC");
$res->execute();
$adjRes = $res->get_result()->fetch_all(MYSQLI_ASSOC);

// accounts
$acctRes = $conn->query("SELECT account_id, account_code, account_name FROM chart_of_accounts ORDER BY account_code");
$accounts = $acctRes->fetch_all(MYSQLI_ASSOC);
?>

<div class="container" style="max-width:950px; margin-left:auto; margin-right:auto; margin-top:80px; position:relative; z-index:1;">
  <h3>Adjustments</h3>

  <?php if(!empty($_SESSION['flash_success'])): ?>
    <div class="alert alert-success"><?= $_SESSION['flash_success']; unset($_SESSION['flash_success']); ?></div>
  <?php endif; ?>
  <?php if(!empty($_SESSION['flash_error'])): ?>
    <div class="alert alert-danger"><?= $_SESSION['flash_error']; unset($_SESSION['flash_error']); ?></div>
  <?php endif; ?>

  <?php if(is_admin()): ?>
  <div class="card mb-3">
    <div class="card-body">
      <form method="post" id="adjustmentForm">
        <div class="row g-2 mb-2">
          <div class="col-md-3"><input type="date" name="entry_date" class="form-control" required value="<?= date('Y-m-d') ?>"></div>
          <div class="col-md-6"><input name="description" class="form-control" placeholder="Description" required></div>
        </div>

        <div id="lines">
          <div class="row g-2 mb-1 line">
            <div class="col-md-4">
              <select name="lines[0][account_id]" class="form-control" required>
                <option value="">Choose account</option>
                <?php foreach($accounts as $a): ?>
                  <option value="<?= $a['account_id'] ?>"><?= $a['account_code'] ?> - <?= htmlspecialchars($a['account_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-3"><input name="lines[0][debit]" class="form-control" placeholder="Debit (0 if none)"></div>
            <div class="col-md-3"><input name="lines[0][credit]" class="form-control" placeholder="Credit (0 if none)"></div>
            <div class="col-md-2"><button type="button" class="btn btn-sm btn-danger remove-line">Remove</button></div>
          </div>
        </div>

        <div class="mb-2">
          <button id="addLine" type="button" class="btn btn-secondary btn-sm">Add Line</button>
          <button name="create_adjustment" class="btn btn-success btn-sm">Post Adjustment</button>
        </div>
      </form>
    </div>
  </div>
  <?php endif; ?>

  <h5>Recent Adjustments</h5>
  <table class="table table-bordered">
    <thead><tr><th>Date</th><th>Description</th><th>Lines</th></tr></thead>
    <tbody>
      <?php foreach($adjRes as $a): ?>
      <tr>
        <td><?= htmlspecialchars($a['entry_date']) ?></td>
        <td><?= htmlspecialchars($a['description']) ?></td>
        <td>
          <?php
            $s = $conn->prepare("SELECT a.account_code, a.account_name, jl.debit, jl.credit 
                FROM journal_lines jl 
                JOIN chart_of_accounts a ON jl.account_id=a.account_id 
                WHERE jl.journal_id=?");
            $s->bind_param("i", $a['journal_id']); 
            $s->execute(); 
            $r = $s->get_result();
            while($l = $r->fetch_assoc()) {
              echo htmlspecialchars($l['account_code'].' '.$l['account_name']) . 
                   " Dr: ".number_format($l['debit'],2).
                   " Cr: ".number_format($l['credit'],2)."<br>";
            }
            $s->close();
          ?>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<script>
document.getElementById('addLine').addEventListener('click', function(){
  const lines = document.querySelectorAll('#lines .line');
  const idx = lines.length;
  const tpl = document.querySelector('#lines .line').outerHTML;
  let newRow = document.createElement('div');
  newRow.className = 'row g-2 mb-1 line';
  newRow.innerHTML = tpl.replaceAll('lines[0]', 'lines['+idx+']');
  document.getElementById('lines').appendChild(newRow);
});
document.addEventListener('click', function(e){
  if(e.target && e.target.classList.contains('remove-line')){
    const parent = e.target.closest('.line');
    if(document.querySelectorAll('#lines .line').length > 1) parent.remove();
  }
});
</script>

<?php require_once '../../includes/footer.php'; ?>
