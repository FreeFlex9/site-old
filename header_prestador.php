<?php
// Aumenta o tempo de vida da sessão para 4 horas (14400 segundos)
require_once 'session_bootstrap.php';
freeflex_start_session();

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'conexao.php';

if (!isset($_SESSION['prestador_id'])) {
    header("Location: login.php");
    exit;
}

$prestador_id = $_SESSION['prestador_id'];
$nome_prestador = $_SESSION['prestador_nome'] ?? 'Prestador'; 
$pagina_atual = basename($_SERVER['PHP_SELF']);

// Buscar status de aprovação e foto do prestador
$stmt_prestador_info = $pdo->prepare("SELECT foto_perfil, status_aprovacao FROM prestadores WHERE id = ?");
$stmt_prestador_info->execute([$prestador_id]);
$prestador_info = $stmt_prestador_info->fetch(PDO::FETCH_ASSOC);

$foto_perfil = $prestador_info['foto_perfil'] ?? null;
$status_aprovacao_prestador = $prestador_info['status_aprovacao'] ?? 'pendente';
$_SESSION['status_aprovacao'] = $status_aprovacao_prestador; // Atualiza na sessão

$foto_url = (!empty($foto_perfil) && file_exists($foto_perfil)) ? $foto_perfil .'?t='. time() : 'https://placehold.co/60/358c9c/ffffff?text=' . substr($nome_prestador, 0, 1); // Cor da marca

// Restrição de acesso se não aprovado
$paginas_permitidas_pendente = ['perfil_prestador.php', 'excluir_conta_prestador.php', 'logout.php'];
if ($status_aprovacao_prestador !== 'aprovado' && !in_array($pagina_atual, $paginas_permitidas_pendente)) {
    $_SESSION['aviso_pendencia'] = 'Seu cadastro está pendente de aprovação ou precisa de correções. Por favor, complete seu perfil e envie os documentos solicitados.';
    header("Location: perfil_prestador.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <title>FreeFlex - Painel do Prestador</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/startbootstrap-sb-admin-2@4.1.4/css/sb-admin-2.min.css" rel="stylesheet">
  <!-- Font Awesome -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
  <style>
      /* --- Cores da Marca --- */
      :root {
          --cor-primaria-prestador: #358c9c; /* Azul Esverdeado */
          --cor-secundaria-prestador: #F68716; /* Laranja */
          --cor-texto-escuro: #373636; /* Cinza Escuro */
      }

      /* --- Modernização Visual --- */
       body {
          background-color: #f0f2f5; 
      }
      .card {
          border: none; 
          border-radius: 15px; 
          box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1), 
                      inset 0 1px 1px rgba(255, 255, 255, 0.3), 
                      inset 0 -1px 1px rgba(0, 0, 0, 0.1); 
          transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
           background-color: #ffffff;
      }
       .card:hover {
          transform: translateY(-3px); 
          box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15),
                      inset 0 1px 1px rgba(255, 255, 255, 0.3),
                      inset 0 -1px 1px rgba(0, 0, 0, 0.1);
      }
       .card .card-header {
         background: linear-gradient(180deg, #f8f9fc 0%, #e9ecef 100%); 
         border-bottom: 1px solid #dee2e6;
         border-top-left-radius: 15px; 
         border-top-right-radius: 15px;
         color: var(--cor-texto-escuro);
       }
        .card .card-header .font-weight-bold.text-primary {
           color: var(--cor-primaria-prestador) !important; 
       }
        .card .card-header .font-weight-bold.text-success { /* Para headers de card verdes/alternativos */
           color: var(--cor-primaria-prestador) !important; 
       }


      .btn {
        border-radius: 8px; 
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.15); 
        transition: all 0.2s ease;
        border: none; 
      }
       .btn:hover {
         transform: translateY(-2px);
         box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
      }
       
       .btn-success, .btn-primary { /* Unificando estilo de botão primário para prestador */
          background-color: var(--cor-primaria-prestador);
          border-color: var(--cor-primaria-prestador);
          box-shadow: 0 0 5px rgba(53, 140, 156, 0.5), 
                      0 0 10px rgba(53, 140, 156, 0.4),
                      0 2px 5px rgba(0, 0, 0, 0.15); 
       }
       .btn-success:hover, .btn-primary:hover {
           background-color: #2a7a8a; /* Azul esverdeado mais escuro */
           border-color: #2a7a8a;
           box-shadow: 0 0 10px rgba(53, 140, 156, 0.7),
                       0 0 15px rgba(53, 140, 156, 0.6),
                       0 4px 10px rgba(0, 0, 0, 0.2);
       }
        .btn-warning { 
            background-color: var(--cor-secundaria-prestador);
            border-color: var(--cor-secundaria-prestador);
            color: #fff !important; /* Para contraste no laranja */
            box-shadow: 0 0 5px rgba(246, 135, 22, 0.5), 0 0 10px rgba(246, 135, 22, 0.4), 0 2px 5px rgba(0, 0, 0, 0.15);
        }
         .btn-warning:hover {
            background-color: #e07b14;
            border-color: #e07b14;
            color: #fff !important;
            box-shadow: 0 0 10px rgba(246, 135, 22, 0.7), 0 0 15px rgba(246, 135, 22, 0.6), 0 4px 10px rgba(0, 0, 0, 0.2);
        }

      .sidebar .nav-item .nav-link {
          padding-top: 0.8rem;
          padding-bottom: 0.8rem;
      }
      .nav-item.active .nav-link {
          font-weight: bold;
           background-color: rgba(255, 255, 255, 0.15); 
          border-radius: 5px;
          color: #fff !important;
      }
      /* Sidebar com cor primária do prestador */
      .sidebar.bg-gradient-primary { 
         background-color: var(--cor-primaria-prestador) !important; 
         background-image: linear-gradient(180deg, var(--cor-primaria-prestador) 10%, #257282 100%) !important; /* Gradiente Azul Esverdeado */
         background-size: cover;
      }
      .sidebar .nav-item .nav-link i { color: rgba(255, 255, 255, 0.8);  }
      .sidebar .nav-item.active .nav-link i { color: #fff; }
       .sidebar-brand-icon img { /* Estilo para o logo no brand */
         max-height: 65px; /* Ajuste conforme necessário */
         margin-right: 5px;
       }

.sidebar-brand {
    height: 80px; /* Garante que o contêiner tenha a altura automática baseada no conteúdo */
    display: flex; /* Para que a imagem e o contêiner de fundo se ajustem bem */
    align-items: center; /* Alinha o logo verticalmente no centro */
    justify-content: center; /* Alinha o logo horizontalmente no centro */
    background-color: white;
}
       .sidebar-brand-icon i { color: #fff; } 

       .navbar.topbar {
           box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
       }
        
       .dropdown-menu {
           border-radius: 10px;
           border: none;
           box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
       }
        .img-profile {
          border: 2px solid #fff; 
          box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
       }
        .text-gray-800 {
           color: var(--cor-texto-escuro) !important;
       }
       .text-primary { /* Títulos primários nos cards */
           color: var(--cor-primaria-prestador) !important;
       }
       /* Ajuste para texto de cabeçalho do sidebar */
       .sidebar-brand-text {
           color: #fff !important;
       }
       .sidebar .nav-item .nav-link span {
           color: rgba(255, 255, 255, 0.9) !important;
       }
       .sidebar .nav-item.active .nav-link span {
           color: #fff !important;
       }
      @media (max-width: 768px) {
        body {
            padding-top: env(safe-area-inset-top, 2rem); /* Safe area para câmera no topo */
            padding-bottom: env(safe-area-inset-bottom, 0);
        }
        body.sidebar-toggled {
             padding-top: 0;
        }
        .h1, h1 { font-size: 1.75rem; }
        .h2, h2 { font-size: 1.5rem; }
        .h3, h3 { font-size: 1.3rem; } /* Ex.: Page Heading */
        .h4, h4 { font-size: 1.15rem; }
        .h5, h5 { font-size: 1rem; }
        .h6, h6 { font-size: 0.9rem; }

        .btn {
            font-size: 0.875rem; /* 14px */
            padding: 0.375rem 0.75rem;
        }
        .btn-sm {
            font-size: 0.75rem; /* 12px */
            padding: 0.25rem 0.5rem;
        }
        .form-control, .form-select {
            font-size: 0.875rem; /* 14px */
        }
        .card-body {
            padding: 1rem;
        }
        .table {
            font-size: 0.875rem; /* 14px */
        }
        #content-wrapper {
             overflow-x: hidden;
        }
        .table-responsive {
            border: none;
        }
        .sidebar-brand-icon img {
            max-height: 50px; /* Logo ainda menor no mobile */
            width: auto;
        }
        .navbar.topbar {
            padding-top: 0.5rem;
            padding-bottom: 0.5rem;
            min-height: 56px; /* Para evitar que fique muito achatado */
        }
        .container-fluid {
            padding-left: 10px; /* Ajuste fino */
            padding-right: 10px;
        }
        .card .card-header { /* Reduzir padding do header do card no mobile */
            padding-top: 0.75rem;
            padding-bottom: 0.75rem;
        }
        .card .card-header .font-weight-bold { /* Reduzir fonte do título do card no mobile */
             font-size: 0.95rem;
        }
        .dropdown-menu { /* Garantir que o dropdown não seja muito largo */
            min-width: auto;
            max-width: 250px;
        }
        .dropdown-item {
            font-size: 0.875rem;
        }
    }
     a.card-link {
        text-decoration: none;
        color: inherit;
    }
    a.card-link .card:hover {
        background-color: #f8f9fc;
    }
  </style>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      if (window.innerWidth < 768) {
        document.body.classList.add('sidebar-toggled');
        const sidebar = document.getElementById('accordionSidebar');
        if (sidebar && !sidebar.classList.contains('toggled')) {
          sidebar.classList.add('toggled');
        }
      }
    });
  </script>
</head>
<body id="page-top">
<div id="wrapper">
  <!-- Sidebar -->
  <ul class="navbar-nav bg-gradient-primary sidebar sidebar-dark accordion" id="accordionSidebar">
    <a class="sidebar-brand d-flex align-items-center justify-content-center" href="painel_prestador.php">
      <div class="sidebar-brand-icon">
        <img src="uploads/freeflex.png" alt="FreeFlex Logo"> <!-- LOGO AQUI -->
      </div>
    </a>
    <hr class="sidebar-divider my-0">

    <li class="nav-item <?= ($pagina_atual == 'painel_prestador.php') ? 'active' : '' ?>">
      <a class="nav-link" href="painel_prestador.php">
        <i class="fas fa-fw fa-tachometer-alt"></i>
        <span>Painel</span></a>
    </li>

    <hr class="sidebar-divider">

    <li class="nav-item <?= ($pagina_atual == 'perfil_prestador.php') ? 'active' : '' ?>">
        <a class="nav-link" href="perfil_prestador.php">
            <i class="fas fa-fw fa-user-edit"></i>
            <span>Meu Perfil</span></a>
    </li>
     <li class="nav-item <?= ($pagina_atual == 'minhas_atividades.php') ? 'active' : '' ?>">
        <a class="nav-link" href="minhas_atividades.php">
            <i class="fas fa-fw fa-clipboard-list"></i>
            <span>Minhas Atividades</span></a>
    </li>

    <hr class="sidebar-divider">

    <li class="nav-item <?= ($pagina_atual == 'buscar_servicos_prestador.php') ? 'active' : '' ?>">
        <a class="nav-link" href="buscar_servicos_prestador.php">
           <i class="fas fa-fw fa-search-dollar"></i>
           <span>Buscar Serviços</span></a>
    </li>
    <li class="nav-item <?= ($pagina_atual == 'minhas_propostas_prestador.php') ? 'active' : '' ?>">
        <a class="nav-link" href="minhas_propostas_prestador.php">
            <i class="fas fa-fw fa-briefcase"></i>
            <span>Minhas Propostas</span></a>
    </li>
     <li class="nav-item <?= ($pagina_atual == 'avaliacoes_recebidas_prestador.php') ? 'active' : '' ?>">
        <a class="nav-link" href="avaliacoes_recebidas_prestador.php">
            <i class="fas fa-fw fa-star"></i>
            <span>Avaliações Recebidas</span></a>
    </li>

    

    <li class="nav-item">
        <a class="nav-link" href="logout.php" data-bs-toggle="modal" data-bs-target="#logoutModal"> 
            <i class="fas fa-sign-out-alt text-danger"></i>
            <span class="text-danger">Sair</span>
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
    <!-- Main Content -->
    <div id="content">
      <!-- Topbar -->
      <nav class="navbar navbar-expand navbar-light bg-white topbar mb-4 static-top shadow">

        <!-- Sidebar Toggle (Topbar) -->
        <button id="sidebarToggleTop" class="btn btn-link d-md-none rounded-circle mr-3">
          <i class="fa fa-bars"></i>
        </button>

        <!-- Topbar Navbar -->
        <ul class="navbar-nav ml-auto">

          <div class="topbar-divider d-none d-sm-block"></div>

          <!-- Nav Item - User Information -->
          <li class="nav-item dropdown no-arrow">
            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"> 
              <span class="mr-2 d-none d-lg-inline text-gray-600 small"><?= htmlspecialchars($nome_prestador) ?></span>
              <img class="img-profile rounded-circle" src="<?= $foto_url ?>">
            </a>
            <!-- Dropdown - User Information -->
            <div class="dropdown-menu dropdown-menu-end shadow animated--grow-in" aria-labelledby="userDropdown">
              <a class="dropdown-item" href="perfil_prestador.php">
                <i class="fas fa-user fa-sm fa-fw mr-2 text-gray-400"></i>
                Perfil
              </a>
              <a class="dropdown-item" href="minhas_atividades.php">
                 <i class="fas fa-clipboard-list fa-sm fa-fw mr-2 text-gray-400"></i>
                 Atividades
               </a>
              <a class="dropdown-item text-danger" href="excluir_conta_prestador.php">
                <i class="fas fa-trash-alt fa-sm fa-fw mr-2 text-danger"></i>
                Excluir conta
              </a>
              <div class="dropdown-divider"></div>
              <a class="dropdown-item" href="logout.php" data-bs-toggle="modal" data-bs-target="#logoutModal"> 
                <i class="fas fa-sign-out-alt fa-sm fa-fw mr-2 text-gray-400"></i>
                Sair
              </a>
            </div>
          </li>

        </ul>

      </nav>
      <!-- End of Topbar -->

      <!-- Begin Page Content -->
      <div class="container-fluid">
