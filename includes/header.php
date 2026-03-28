<?php
if(session_status() == PHP_SESSION_NONE){
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>SDC Finance ERP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
	<link rel="icon" type="image/png" href="/finance-erp/assets/images/only sdcouncil.png">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <style>
        body { background:#f5f7fa; margin:0; font-family:system-ui; }
        
        .top-header {
            height:65px;
            background:linear-gradient(to right, #1a5c36, #2c5aa0);
            color:white;
            padding:0 20px;
            display:flex;
            align-items:center;
            justify-content:space-between;
            position:fixed;
            top:0; left:0; right:0;
            z-index:999;
            box-shadow:0 3px 10px rgba(0,0,0,0.1);
            border-bottom:3px solid #d4af37;
        }
        
        .logo-container {
            display:flex;
            align-items:center;
            gap:15px;
        }
        
        .logo-img {
            width:50px;
            height:50px;
            border-radius:10px;
            background:white;
            padding:5px;
            border:2px solid #1a5c36;
        }
        
        .brand-name {
            font-size:1.4rem;
            font-weight:700;
        }
        
        .brand-name span {
            color:#d4af37;
        }
        
        .toggle-btn {
            background:#1a5c36;
            border:none;
            color:white;
            width:40px;
            height:40px;
            border-radius:8px;
            margin-right:10px;
            cursor:pointer;
        }
        
        .user-info {
            color:white;
            padding:8px 15px;
            background:rgba(255,255,255,0.1);
            border-radius:8px;
        }
        
        .logout-btn {
            color:#ffd700;
            text-decoration:none;
            margin-left:15px;
            font-weight:500;
        }
        
        /* SIDEBAR DESIGN */
        .sidebar {
            width:250px;
            background:linear-gradient(180deg, #1e2a47 0%, #2c3e50 100%);
            position:fixed;
            top:65px;
            bottom:0;
            left:0;
            color:white;
            padding-top:20px;
            overflow-y:auto;
            transition:0.3s;
            box-shadow:2px 0 10px rgba(0,0,0,0.1);
            z-index:998;
        }
        
        .sidebar-collapsed { left:-250px; }
        
        .sidebar ul {
            list-style:none;
            margin:0;
            padding:0;
        }
        
        .sidebar li {
            border-bottom:1px solid rgba(255,255,255,0.1);
        }
        
        .sidebar a {
            color:rgba(255,255,255,0.9);
            text-decoration:none;
            padding:14px 20px;
            display:block;
            border-left:4px solid transparent;
            transition:0.3s;
            font-size:0.95rem;
        }
        
        .sidebar a:hover {
            background:rgba(26, 147, 111, 0.2);
            border-left-color:#1a936f;
            color:white;
            padding-left:25px;
        }
        
        .sidebar a.active {
            background:rgba(44, 90, 160, 0.3);
            border-left-color:#2c5aa0;
            color:white;
            font-weight:600;
        }
        
        .sidebar ul ul {
            background:rgba(0,0,0,0.2);
            padding-left:15px;
        }
        
        .sidebar ul ul a {
            padding:10px 20px;
            font-size:0.9rem;
            border-left:2px solid rgba(255,255,255,0.1);
        }
        
        /* MAIN CONTENT */
        .content-wrapper {
            margin-left:250px;
            margin-top:80px;
            padding:25px;
            transition:0.3s;
        }
        
        .content-collapsed { margin-left:0 !important; }
        
        /* MOBILE */
        @media (max-width: 768px){
            .sidebar { left:-250px; }
            .content-wrapper { margin-left:0; }
        }
    </style>
</head>
<body>

<!-- TOP HEADER -->
<div class="top-header">
    <div class="logo-container">
        <button class="toggle-btn" id="toggleSidebar">☰</button>
        <!-- <img src="../../assets/images/logo of foundation second option circle-02.png" alt="Logo" class="logo-img"> -->
      <a href="/finance-erp/modules/dashboard/select_module.php">  <img src="/finance-erp/assets/images/only sdcouncil.png" 
     alt="Logo" class="logo-img"> </a>
        <div class="brand-name">SDC <span>Finance</span></div>
    </div>
    
    <div>
        <?php if(isset($_SESSION['username'])): ?>
            <span class="user-info">Welcome, <?= $_SESSION['username']; ?></span>
            <a href="../../logout.php" class="logout-btn">Logout</a>
        <?php endif; ?>
    </div>
</div>

<script>
// Toggle Sidebar
document.getElementById('toggleSidebar').addEventListener('click', function() {
    const sidebar = document.querySelector('.sidebar');
    const content = document.querySelector('.content-wrapper');
    
    sidebar.classList.toggle('sidebar-collapsed');
    content.classList.toggle('content-collapsed');
});

// Auto-collapse on mobile
if(window.innerWidth <= 768) {
    document.querySelector('.sidebar').classList.add('sidebar-collapsed');
    document.querySelector('.content-wrapper').classList.add('content-collapsed');
}

// Handle window resize
window.addEventListener('resize', function() {
    const sidebar = document.querySelector('.sidebar');
    const content = document.querySelector('.content-wrapper');
    
    if(window.innerWidth <= 768) {
        sidebar.classList.add('sidebar-collapsed');
        content.classList.add('content-collapsed');
    } else {
        sidebar.classList.remove('sidebar-collapsed');
        content.classList.remove('content-collapsed');
    }
});
</script>