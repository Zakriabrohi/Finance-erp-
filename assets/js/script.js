// File: Finance/assets/js/script.js

// Example: dynamic item addition for invoices
function addItemRow() {
    const container = document.getElementById('items');
    const div = document.createElement('div');
    div.innerHTML = `
        <input type="text" name="item_description[]" placeholder="Description">
        <input type="number" name="item_qty[]" placeholder="Qty">
        <input type="number" name="item_rate[]" placeholder="Rate">
        <input type="number" name="item_amount[]" placeholder="Amount">
    `;
    container.appendChild(div);
}
