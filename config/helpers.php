<?php
function has_permission($role, $module, $action, $conn) {
    $stmt = $conn->prepare("SELECT * FROM roles_permissions WHERE role_name=? AND module_name=?");
    $stmt->bind_param("ss", $role, $module);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    if(!$result) return false;
    switch($action) {
        case 'view': return $result['can_view'];
        case 'add': return $result['can_add'];
        case 'edit': return $result['can_edit'];
        case 'delete': return $result['can_delete'];
        default: return false;
    }
}

function format_currency($amount){
    return number_format($amount, 2);
}
?>
