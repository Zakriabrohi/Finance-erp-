    <?php
    session_start();
    require_once '../../config/config.php';
    require_once '../../includes/auth_check.php';


    // =============================================
    // FUNCTION: Get last WR number from database
    // =============================================
    function getLastWRNumber($conn)
    {
        $sql = "SELECT item_no FROM work_requisitions ORDER BY id DESC LIMIT 1";
        $result = $conn->query($sql);
        if ($result && $row = $result->fetch_assoc()) {
            // Remove non-digit part (WR-)
            $num = preg_replace('/\D/', '', $row['item_no']);
            return intval($num);
        }
        return 0;
    }

    $lastWR = getLastWRNumber($conn); // Get last WR number from DB

    // =============================================
    // FORM SUBMIT HANDLING
    // =============================================
    if (isset($_POST['submit'])) {

        $department     = $_POST['department_name'];
        $requisitioner  = $_POST['requisitioner_name'];
        $request_date   = $_POST['request_date'];
        $need_date      = $_POST['need_date'];
        $justification  = $_POST['justification'];
        $special        = $_POST['special'];

        // Arrays (items)
        $item_nos       = $_POST['item_no'];
        $item_names     = $_POST['item_name'];
        $item_descs     = $_POST['item_description'];
        $quantities     = $_POST['quantity'];
        $prices         = $_POST['price'];

        for ($i = 0; $i < count($item_names); $i++) {

            $sql = "INSERT INTO work_requisitions 
                (department_name, requisitioner_name, request_date, need_date, 
                 Justification_for_purchase, special_instructions, item_no, item_name, item_description, quantity, price)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = $conn->prepare($sql);
            if (!$stmt) {
                die("<div class='alert alert-danger'>SQL ERROR: " . $conn->error . "</div>");
            }

            $stmt->bind_param(
                "sssssssssid",
                $department,
                $requisitioner,
                $request_date,
                $need_date,
                $justification,
                $special,
                $item_nos[$i],
                $item_names[$i],
                $item_descs[$i],
                $quantities[$i],
                $prices[$i]
            );

            $stmt->execute();
            $stmt->close();
        }

        // ===============================
        // Redirect after POST to avoid reload resubmit
        // ===============================
        header("Location: " . $_SERVER['PHP_SELF'] . "?success=1");
        exit;
    }

    include('../../includes/header.php');
    include('../../includes/sidebar_ap.php');

    ?>


    <script>
        // ===========================
        // UNIQUE ITEM NUMBER SYSTEM
        // ===========================
        let nextItemNo = <?php echo $lastWR + 1; ?>; // continue from last DB WR number

        window.onload = function() {
            const firstRow = document.getElementsByName("item_no[]")[0];
            if (firstRow) {
                firstRow.value = "WR-" + nextItemNo;
                nextItemNo++;
            }
            calculateTotal();
        };

        // ===========================
        // Add new item row
        // ===========================
        function addRow() {
            let tbody = document.querySelector('#items_table tbody');
            let row = tbody.insertRow();

            row.innerHTML = `
            <td><input type="text" name="item_no[]" class="form-control" readonly></td>
            <td><input type="text" name="item_name[]" class="form-control" required></td>
            <td><input type="text" name="item_description[]" class="form-control" required></td>
            <td><input type="number" name="quantity[]" value="1" min="1" oninput="calculateTotal()" class="form-control" required></td>
            <td><input type="number" name="price[]" value="0" min="0" step="0.01" oninput="calculateTotal()" class="form-control" required></td>
            <td><button type="button" class="btn btn-danger" onclick="deleteRow(this)">X</button></td>
        `;

            row.querySelector('input[name="item_no[]"]').value = "WR-" + nextItemNo;
            nextItemNo++;
        }

        // ===========================
        // Delete a row
        // ===========================
        function deleteRow(btn) {
            const row = btn.closest("tr");
            row.remove();
            calculateTotal();
        }

        // ===========================
        // Calculate Total
        // ===========================
        function calculateTotal() {
            let qty = document.getElementsByName('quantity[]');
            let price = document.getElementsByName('price[]');
            let total = 0;
            for (let i = 0; i < qty.length; i++) {
                total += (parseFloat(qty[i].value) || 0) * (parseFloat(price[i].value) || 0);
            }
            document.getElementById('total_amount').innerText = total.toFixed(2);
        }
    </script>

    </head>
    <style>

    </style>

    <body>

        <div class="content-wrapper">

            <div class="main-content">
                <h2 class="mb-4">Work Requisition Form</h2>

                <form method="POST">
                    <div class="row mb-3">
                        <div class="col-md-3">
                            <label class="form-label">Department Name</label>
                            <input type="text" name="department_name" class="form-control" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Requisitioner Name</label>
                            <input type="text" name="requisitioner_name" class="form-control" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Request Date</label>
                            <input type="date" name="request_date" class="form-control" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Need Date</label>
                            <input type="date" name="need_date" class="form-control" required>
                        </div>
                        <div class="col-md-6 mt-3">
                            <label class="form-label">Justification For Purchase</label>
                            <input type="text" name="justification" class="form-control" required>
                        </div>
                        <div class="col-md-6 mt-3">
                            <label class="form-label">Special Instructions</label>
                            <input type="text" name="special" class="form-control" required>
                        </div>
                  

                         
                    </div>

                    <h4 class="mt-4">Items</h4>

                    <table class="table table-bordered" id="items_table">
                        <thead class="table-light">
                            <tr>
                                <th>Item No</th>
                                <th>Item</th>
                                <th>Description</th>
                                <th>Quantity</th>
                                <th>Price</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><input type="text" name="item_no[]" class="form-control" readonly></td>
                                <td><input type="text" name="item_name[]" class="form-control" required></td>
                                <td><input type="text" name="item_description[]" class="form-control" required></td>
                                <td><input type="number" name="quantity[]" value="1" min="1" oninput="calculateTotal()" class="form-control" required></td>
                                <td><input type="number" name="price[]" value="0" min="0" step="0.01" oninput="calculateTotal()" class="form-control" required></td>
                                <td><button type="button" class="btn btn-danger" onclick="deleteRow(this)">X</button></td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="total-row">
                                <td colspan="4" class="text-end">Total</td>
                                <td id="total_amount">0.00</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>

                    <button type="button" class="btn btn-secondary mb-3" onclick="addRow()">Add Item</button>
                    <br>
                    <input type="submit" name="submit" class="btn btn-primary" value="Submit Requisition">
                </form>
            </div>
        </div>


        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    </body>

    </html>