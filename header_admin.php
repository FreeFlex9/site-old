<?php
// Aumenta o tempo de vida da sessão para 4 horas (14400 segundos)
require_once 'session_bootstrap.php';
freeflex_start_session();
require_once 'conexao.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login_admin.php');
    exit;
}
$pagina_atual = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <title>Admin - FreeFlex</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/startbootstrap-sb-admin-2@4.1.4/css/sb-admin-2.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
  <style>
      .sidebar .nav-item .nav-link {
          padding-top: 0.8rem;
          padding-bottom: 0.8rem;
      }
      .sidebar .nav-item.active .nav-link {
          font-weight: bold;
          background-color: rgba(255, 255, 255, 0.1);
      }
      .sidebar-brand {
          height: 80px;
          display: flex;
          align-items: center;
          justify-content: center;
          background-color: white;
      }
      .sidebar-brand-icon img {
          max-height: 65px;
          margin-right: 5px;
      }
       @media (max-width: 768px) {
            .sidebar-brand-icon img {
                max-height: 50px;
                width: auto;
            }
        }
  </style>
</head>
<body id="page-top">
<div id="wrapper">
  <!-- Sidebar -->
  <ul class="navbar-nav bg-gradient-primary sidebar sidebar-dark accordion" id="accordionSidebar">
    <a class="sidebar-brand d-flex align-items-center justify-content-center" href="admin_demandas.php">
      <div class="sidebar-brand-icon">
        <img src="uploads/freeflex.png" alt="FreeFlex Logo">
      </div>
    </a>
    <hr class="sidebar-divider my-0">
    <li class="nav-item <?= ($pagina_atual == 'admin_demandas.php') ? 'active' : '' ?>">
      <a class="nav-link" href="admin_demandas.php">
        <i class="fas fa-fw fa-check-circle"></i>
        <span>Aprovar Contratações</span></a>
    </li>
    <li class="nav-item <?= ($pagina_atual == 'admin_aprovacoes_empresas.php') ? 'active' : '' ?>">
        <a class="nav-link" href="admin_aprovacoes_empresas.php">
            <i class="fas fa-fw fa-building"></i>
            <span>Aprovar Empresas</span>
        </a>
    </li>
    <li class="nav-item <?= ($pagina_atual == 'admin_aprovacoes_prestadores.php') ? 'active' : '' ?>">
        <a class="nav-link" href="admin_aprovacoes_prestadores.php">
            <i class="fas fa-fw fa-user-check"></i>
            <span>Aprovar Prestadores</span>
        </a>
    </li>
    <li class="nav-item <?= ($pagina_atual == 'admin_visualizar_demandas.php') ? 'active' : '' ?>">
        <a class="nav-link" href="admin_visualizar_demandas.php">
            <i class="fas fa-fw fa-list-alt"></i>
            <span>Visualizar Demandas</span>
        </a>
    </li>
    <li class="nav-item <?= ($pagina_atual == 'admin_servicos.php') ? 'active' : '' ?>">
      <a class="nav-link" href="admin_servicos.php">
        <i class="fas fa-fw fa-concierge-bell"></i>
        <span>Gerenciar Serviços</span></a>
    </li>
    <li class="nav-item <?= ($pagina_atual == 'admin_usuarios.php') ? 'active' : '' ?>">
      <a class="nav-link" href="admin_usuarios.php">
        <i class="fas fa-fw fa-users"></i>
        <span>Gerenciar Usuários</span></a>
    </li>
     <li class="nav-item <?= ($pagina_atual == 'admin_perfil.php') ? 'active' : '' ?>">
      <a class="nav-link" href="admin_perfil.php">
        <i class="fas fa-fw fa-user-cog"></i>
        <span>Meu Perfil</span></a>
    </li>
    <li class="nav-item <?= ($pagina_atual == 'admin_config_email.php') ? 'active' : '' ?>">
      <a class="nav-link" href="admin_config_email.php">
        <i class="fas fa-fw fa-envelope"></i>
        <span>E-mail / SMTP</span></a>
    </li>
    <hr class="sidebar-divider d-none d-md-block">
     <li class="nav-item">
        <a class="nav-link text-danger" href="logout.php" data-bs-toggle="modal" data-bs-target="#logoutModalAdmin">
            <i class="fas fa-sign-out-alt"></i>
            <span>Sair</span>
        </a>
    </li>
    <!-- Sidebar Toggler (Sidebar) -->
    <div class="text-center d-none d-md-inline mt-3">
        <button class="rounded-circle border-0" id="sidebarToggle"></button>
    </div>
  </ul>
  <!-- End of Sidebar -->

  <!-- Content Wrapper -->
  <div id="content-wrapper" class="d-flex flex-column">
    <div id="content">
      <nav class="navbar navbar-expand navbar-light bg-white topbar mb-4 static-top shadow">
        <!-- Sidebar Toggle (Topbar) -->
        <button id="sidebarToggleTop" class="btn btn-link d-md-none rounded-circle mr-3">
          <i class="fa fa-bars"></i>
        </button>
        <span class="navbar-text ms-3">Painel Administrativo</span>
         <!-- Topbar Navbar -->
        <ul class="navbar-nav ml-auto">
            <div class="topbar-divider d-none d-sm-block"></div>
            <!-- Nav Item - User Information -->
            <li class="nav-item dropdown no-arrow">
                <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button"
                    data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    <span class="mr-2 d-none d-lg-inline text-gray-600 small">Admin</span>
                    <img class="img-profile rounded-circle"
                        src="https://placehold.co/60/4e73df/ffffff?text=A">
                </a>
                <!-- Dropdown - User Information -->
                <div class="dropdown-menu dropdown-menu-end shadow animated--grow-in"
                    aria-labelledby="userDropdown">
                    <a class="dropdown-item" href="admin_perfil.php">
                        <i class="fas fa-user-cog fa-sm fa-fw mr-2 text-gray-400"></i>
                        Meu Perfil
                    </a>
                    <div class="dropdown-divider"></div>
                    <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#logoutModalAdmin">
                        <i class="fas fa-sign-out-alt fa-sm fa-fw mr-2 text-gray-400"></i>
                        Sair
                    </a>
                </div>
            </li>
        </ul>
      </nav>
      <!-- Begin Page Content -->
      <div class="container-fluid">
