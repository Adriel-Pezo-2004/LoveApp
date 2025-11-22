<?php
// sidebar.php
$current_page = basename($_SERVER['PHP_SELF'], '.php');
?>

<style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    .sidebar {
        width: 250px;
        height: 100vh;
        background-color: #000;
        position: fixed;
        left: 0;
        top: 0;
        padding: 20px 0;
        font-family: Arial, sans-serif;
    }

    .sidebar-logo {
        padding: 20px;
        text-align: center;
        border-bottom: 1px solid #333;
        margin-bottom: 20px;
    }

    .sidebar-logo h2 {
        color: #e40047;
        font-size: 24px;
        font-weight: bold;
    }

    .sidebar-menu {
        list-style: none;
    }

    .sidebar-menu li {
        margin: 5px 0;
    }

    .sidebar-menu a {
        display: flex;
        align-items: center;
        padding: 15px 25px;
        color: #fff;
        text-decoration: none;
        transition: all 0.3s ease;
        border-left: 4px solid transparent;
    }

    .sidebar-menu a:hover {
        background-color: #1a1a1a;
        border-left-color: #e40047;
        padding-left: 30px;
    }

    .sidebar-menu a.active {
        background-color: #1a1a1a;
        border-left-color: #e40047;
        color: #e40047;
    }

    .sidebar-menu a svg {
        width: 20px;
        height: 20px;
        margin-right: 15px;
        fill: currentColor;
    }

    .main-content {
        margin-left: 250px;
        padding: 20px;
    }
</style>

<aside class="sidebar">
    <div class="sidebar-logo">
        <h2>LOGO</h2>
    </div>
    
    <ul class="sidebar-menu">
        <li>
            <a href="/loveapp/app/dashboard/dashboard.php" class="<?php echo ($current_page == 'dashboard') ? 'active' : ''; ?>">
                <svg viewBox="0 0 24 24">
                    <path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/>
                </svg>
                Dashboard
            </a>
        </li>
        
        <li>
            <a href="/loveapp/app/servicios/servicios.php" class="<?php echo ($current_page == 'servicios') ? 'active' : ''; ?>">
                <svg viewBox="0 0 24 24">
                    <path d="M12 2L2 7v10c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V7l-10-5zm0 10.99h7c-.53 4.12-3.28 7.79-7 8.94V12H5V7.89l7-3.11v8.21z"/>
                </svg>
                Servicios
            </a>
        </li>
        
        <li>
            <a href="/loveapp/app/clientes/clientes.php" class="<?php echo ($current_page == 'clientes') ? 'active' : ''; ?>">
                <svg viewBox="0 0 24 24">
                    <path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/>
                </svg>
                Clientes
            </a>
        </li>
        
        <li>
            <a href="/loveapp/app/facturas/facturas.php" class="<?php echo ($current_page == 'facturas') ? 'active' : ''; ?>">
                <svg viewBox="0 0 24 24">
                    <path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/>
                </svg>
                Facturas
            </a>
        </li>
    </ul>
</aside>