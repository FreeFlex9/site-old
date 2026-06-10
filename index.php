<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>FreeFlex - Conectando Empresas e Prestadores de Serviços</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
  <style>
    :root {
      --cor-primaria: #358c9c; /* Azul Esverdeado FreeFlex */
      --cor-secundaria: #F68716; /* Laranja FreeFlex */
      --cor-texto-escuro: #373636;
      --cor-texto-claro: #f8f9fa;
      --cor-fundo-secao-clara: #ffffff;
      --cor-fundo-secao-escura: #f0f2f5;
    }

    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      color: var(--cor-texto-escuro);
      line-height: 1.6;
    }

    /* Animações */
    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(20px); }
      to { opacity: 1; transform: translateY(0); }
    }

    .fade-in-section {
      animation: fadeIn 1s ease-out forwards;
      opacity: 0; /* Inicialmente invisível para a animação funcionar ao scrollar */
    }

    /* Header (Navbar) */
    .navbar-custom {
      background-color: var(--cor-fundo-secao-clara);
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
      padding: 1rem 0;
    }
    .navbar-custom .navbar-brand img {
      max-height: 50px; /* Ajuste o tamanho do logo */
    }
    .navbar-custom .nav-link {
      color: var(--cor-texto-escuro);
      font-weight: 500;
      margin-left: 15px;
      transition: color 0.3s ease;
    }
    .navbar-custom .nav-link:hover {
      color: var(--cor-primaria);
    }
    .navbar-custom .btn-login {
      margin-left: 15px;
      padding: 0.5rem 1.2rem;
      border-radius: 25px;
      font-weight: 500;
      transition: background-color 0.3s ease, color 0.3s ease;
    }
    .btn-empresa {
      background-color: var(--cor-primaria);
      color: var(--cor-texto-claro);
      border: 2px solid var(--cor-primaria);
    }
    .btn-empresa:hover {
      background-color: #2a7a8a;
      color: var(--cor-texto-claro);
      border-color: #2a7a8a;
    }
    .btn-prestador {
      background-color: transparent;
      color: var(--cor-secundaria);
      border: 2px solid var(--cor-secundaria);
    }
    .btn-prestador:hover {
      background-color: var(--cor-secundaria);
      color: var(--cor-texto-claro);
    }

    /* Hero Section */
    .hero-section {
      background: linear-gradient(135deg, var(--cor-primaria) 0%, #2a7a8a 100%);
      color: var(--cor-texto-claro);
      padding: 100px 0 80px 0;
      text-align: center;
      position: relative;
      overflow: hidden;
    }
    .hero-section::before { /* Elemento decorativo */
      content: '';
      position: absolute;
      bottom: -50px;
      left: -50px;
      width: 200px;
      height: 200px;
      background: rgba(255,255,255,0.1);
      border-radius: 50%;
      opacity: 0.5;
      transform: rotate(45deg);
    }
     .hero-section::after { /* Elemento decorativo */
      content: '';
      position: absolute;
      top: -50px;
      right: -50px;
      width: 150px;
      height: 150px;
      background: rgba(255,255,255,0.08);
      border-radius: 30% 70% 70% 30% / 30% 30% 70% 70% ; /* Forma orgânica */
      opacity: 0.5;
    }
    .hero-title {
      font-size: 3.2rem;
      font-weight: 700;
      margin-bottom: 20px;
      text-shadow: 2px 2px 4px rgba(0,0,0,0.2);
    }
    .hero-subtitle {
      font-size: 1.3rem;
      margin-bottom: 40px;
      max-width: 700px;
      margin-left: auto;
      margin-right: auto;
    }
    .hero-buttons .btn {
      padding: 12px 35px;
      font-size: 1.1rem;
      border-radius: 30px;
      margin: 10px;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    }
    .hero-buttons .btn-light {
        background-color: var(--cor-texto-claro);
        color: var(--cor-primaria);
        font-weight: bold;
    }
    .hero-buttons .btn-light:hover {
        background-color: #e9ecef;
    }
    .hero-buttons .btn-outline-light {
        border-color: var(--cor-texto-claro);
        color: var(--cor-texto-claro);
    }
     .hero-buttons .btn-outline-light:hover {
        background-color: var(--cor-texto-claro);
        color: var(--cor-primaria);
        font-weight: bold;
    }


    /* Seção de Benefícios */
    .benefits-section {
      padding: 80px 0;
      background-color: var(--cor-fundo-secao-clara);
    }
    .section-title {
      text-align: center;
      font-size: 2.5rem;
      font-weight: 600;
      color: var(--cor-primaria);
      margin-bottom: 60px;
      position: relative;
    }
    .section-title::after {
      content: '';
      display: block;
      width: 80px;
      height: 4px;
      background-color: var(--cor-secundaria);
      margin: 15px auto 0;
      border-radius: 2px;
    }
    .benefit-card {
      background-color: #fff;
      border-radius: 15px;
      padding: 30px;
      margin-bottom: 30px;
      box-shadow: 0 5px 25px rgba(0,0,0,0.08);
      transition: transform 0.3s ease, box-shadow 0.3s ease;
      border-left: 5px solid transparent; /* Borda inicial transparente */
    }
    .benefit-card:hover {
      transform: translateY(-10px);
      box-shadow: 0 10px 35px rgba(0,0,0,0.12);
    }
    .benefit-card.empresa {
      border-left-color: var(--cor-primaria);
    }
    .benefit-card.prestador {
      border-left-color: var(--cor-secundaria);
    }
    .benefit-icon {
      font-size: 2.8rem;
      margin-bottom: 20px;
      display: inline-block;
      padding: 15px;
      border-radius: 50%;
      background-color: rgba(0,0,0,0.05);
    }
    .benefit-card.empresa .benefit-icon {
      color: var(--cor-primaria);
       background-color: rgba(53, 140, 156, 0.1);
    }
    .benefit-card.prestador .benefit-icon {
      color: var(--cor-secundaria);
      background-color: rgba(246, 135, 22, 0.1);
    }
    .benefit-card h4 {
      font-size: 1.5rem;
      font-weight: 600;
      margin-bottom: 15px;
    }
    .benefit-card ul {
      list-style: none;
      padding-left: 0;
    }
    .benefit-card ul li {
      padding-left: 25px;
      position: relative;
      margin-bottom: 10px;
    }
    .benefit-card ul li::before {
      content: '\f00c'; /* FontAwesome check icon */
      font-family: 'Font Awesome 5 Free';
      font-weight: 900;
      position: absolute;
      left: 0;
      top: 2px;
      font-size: 0.9rem;
    }
    .benefit-card.empresa ul li::before {
        color: var(--cor-primaria);
    }
    .benefit-card.prestador ul li::before {
        color: var(--cor-secundaria);
    }

    /* Como Funciona */
    .how-it-works-section {
        padding: 80px 0;
        background-color: var(--cor-fundo-secao-escura);
    }
    .step-card {
        text-align: center;
        padding: 25px;
    }
    .step-icon {
        font-size: 3.5rem;
        color: var(--cor-primaria);
        margin-bottom: 20px;
        display: inline-block;
        padding: 20px;
        border-radius: 50%;
        background-color: rgba(53, 140, 156, 0.1);
        transition: transform 0.3s ease, color 0.3s ease;
    }
     .step-card:hover .step-icon {
        transform: scale(1.1) rotate(5deg);
        color: var(--cor-secundaria);
        background-color: rgba(246, 135, 22, 0.1);
    }
    .step-card h5 {
        font-size: 1.3rem;
        font-weight: 600;
        margin-bottom: 10px;
        color: var(--cor-texto-escuro);
    }
    .step-card p {
        font-size: 0.95rem;
        color: #555; 
    }

    /* Call to Action (CTA) */
    .cta-section {
        background: var(--cor-secundaria);
        color: var(--cor-texto-claro);
        padding: 70px 0;
        text-align: center;
    }
    .cta-section h2 {
        font-size: 2.4rem;
        font-weight: 600;
        margin-bottom: 20px;
    }
    .cta-section p {
        font-size: 1.15rem;
        margin-bottom: 30px;
    }
    .cta-section .btn {
        padding: 12px 35px;
        font-size: 1.1rem;
        border-radius: 30px;
        margin: 0 10px;
        text-transform: uppercase;
    }
     .cta-section .btn-primary-custom { /* Botão com cor primária da marca */
        background-color: var(--cor-primaria);
        color: var(--cor-texto-claro);
        border: 2px solid var(--cor-primaria);
    }
     .cta-section .btn-primary-custom:hover {
        background-color: #2a7a8a;
        border-color: #2a7a8a;
    }
     .cta-section .btn-light-custom {
        background-color: var(--cor-texto-claro);
        color: var(--cor-secundaria);
        border: 2px solid var(--cor-texto-claro);
        font-weight: bold;
    }
    .cta-section .btn-light-custom:hover {
        background-color: #e9ecef;
        border-color: #e9ecef;
    }

    /* Footer */
    footer {
      background-color: #343a40;
      color: #adb5bd;
      padding: 40px 0 20px 0;
      text-align: center;
    }
    footer p {
      margin-bottom: 5px;
      font-size: 0.9rem;
    }
    footer a {
        color: #adb5bd;
        text-decoration: none;
    }
    footer a:hover {
        color: var(--cor-texto-claro);
    }

    /* Scroll Observer Target (for JS animation triggering) */
    .scroll-target {
        opacity: 0; /* Start hidden */
    }

    /* Mobile Adjustments */
    @media (max-width: 768px) {
        .hero-title { font-size: 2.5rem; }
        .hero-subtitle { font-size: 1.1rem; }
        .section-title { font-size: 2rem; }
        .benefit-card h4 { font-size: 1.3rem; }
        .step-card h5 { font-size: 1.15rem; }
        .cta-section h2 { font-size: 2rem; }
        .cta-section p { font-size: 1rem; }
        .navbar-custom .navbar-toggler { margin-right: 15px;}
        .navbar-collapse { padding: 15px; background-color: var(--cor-fundo-secao-clara); border-top: 1px solid #eee;}
        .navbar-custom .nav-link { margin-left: 0; margin-bottom: 10px;}
        .navbar-custom .btn-login { margin-left: 0; margin-top:10px; display:block; text-align:center;}
    }

  </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-custom fixed-top">
  <div class="container">
    <a class="navbar-brand" href="#">
      <img src="uploads/freeflex.png" alt="FreeFlex Logo">
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav ms-auto align-items-center">
        <li class="nav-item">
          <a class="nav-link" href="#beneficios">Benefícios</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="#como-funciona">Como Funciona</a>
        </li>
        <li class="nav-item">
          <a class="btn btn-login btn-empresa" href="login.php">Entrar</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="cadastro_prestador.php">Cadastro prestador</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="cadastro_empresa.php">Cadastro empresa</a>
        </li>
      </ul>
    </div>
  </div>
</nav>

<section class="hero-section">
  <div class="container">
    <div class="row align-items-center">
        <div class="col-lg-12">
            <h1 class="hero-title scroll-target">Conectando Talentos e Oportunidades</h1>
            <p class="hero-subtitle scroll-target">A FreeFlex é a ponte inteligente entre empresas que buscam agilidade e prestadores de serviços qualificados prontos para a ação.</p>
            <div class="hero-buttons scroll-target">
              <a href="login.php" class="btn btn-light">Entrar</a>
              <a href="cadastro_empresa.php" class="btn btn-outline-light">Contratar (cadastro empresa)</a>
              <a href="cadastro_prestador.php" class="btn btn-outline-light">Oferecer (cadastro prestador)</a>
            </div>
        </div>
    </div>
  </div>
</section>

<section id="beneficios" class="benefits-section">
  <div class="container">
    <h2 class="section-title scroll-target">Vantagens Exclusivas</h2>
    <div class="row">
      <div class="col-lg-6 mb-4">
        <div class="benefit-card empresa scroll-target">
          <div class="benefit-icon"><i class="fas fa-building"></i></div>
          <h4>Para Empresas</h4>
          <p>Agilidade e flexibilidade para suas demandas operacionais.</p>
          <ul>
            <li>Acesso rápido a prestadores qualificados e verificados.</li>
            <li>Flexibilidade para contratar por hora ou dia, conforme sua necessidade.</li>
            <li>Gestão simplificada de agendamentos e pagamentos.</li>
            <li>Redução de burocracia e custos com contratações tradicionais.</li>
            <li>Avaliações e histórico para escolher os melhores profissionais.</li>
          </ul>
        </div>
      </div>
      <div class="col-lg-6 mb-4">
        <div class="benefit-card prestador scroll-target">
          <div class="benefit-icon"><i class="fas fa-tools"></i></div>
          <h4>Para Prestadores</h4>
          <p>Autonomia e novas oportunidades para sua carreira.</p>
          <ul>
            <li>Liberdade para definir seus horários e aceitar os serviços que desejar.</li>
            <li>Acesso a diversas oportunidades de trabalho em sua área.</li>
            <li>Plataforma segura e transparente para negociação e recebimento.</li>
            <li>Construa sua reputação com avaliações positivas de empresas.</li>
            <li>Menos tempo buscando clientes, mais tempo produzindo.</li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</section>

<section id="como-funciona" class="how-it-works-section">
    <div class="container">
        <h2 class="section-title scroll-target">Simples e Eficiente</h2>
        <div class="row">
            <div class="col-md-4 scroll-target">
                <div class="step-card">
                    <div class="step-icon"><i class="fas fa-user-plus"></i></div>
                    <h5>1. Cadastre-se</h5>
                    <p>Empresas e prestadores criam seus perfis detalhados. Prestadores informam suas especialidades e empresas, suas necessidades.</p>
                </div>
            </div>
            <div class="col-md-4 scroll-target">
                <div class="step-card">
                    <div class="step-icon"><i class="fas fa-search-dollar"></i></div>
                    <h5>2. Conecte-se</h5>
                    <p>Empresas publicam demandas de serviço. Prestadores buscam oportunidades e enviam propostas ou são contratados diretamente.</p>
                </div>
            </div>
            <div class="col-md-4 scroll-target">
                <div class="step-card">
                    <div class="step-icon"><i class="fas fa-calendar-check"></i></div>
                    <h5>3. Realize</h5>
                    <p>Serviços agendados e confirmados. Após a realização, empresas avaliam os prestadores, construindo uma comunidade confiável.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="cta-section scroll-target">
  <div class="container">
    <h2>Pronto para Começar?</h2>
    <p>Junte-se à FreeFlex hoje mesmo e descubra um novo jeito de trabalhar e contratar.</p>
    <a href="cadastro_empresa.php" class="btn btn-light-custom">Cadastrar Empresa</a>
    <a href="cadastro_prestador.php" class="btn btn-primary-custom">Cadastrar Prestador</a>
  </div>
</section>

<footer>
  <div class="container">
    <p>&copy; <?php echo date('Y'); ?> FreeFlex. Todos os direitos reservados.</p>
    <p>
        <a href="#">Termos de Uso</a> | <a href="#">Política de Privacidade</a>
    </p>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
  // Animação de fade-in ao scrollar
  document.addEventListener('DOMContentLoaded', () => {
    const observerOptions = {
      root: null, // observa em relação ao viewport
      rootMargin: '0px',
      threshold: 0.1 // dispara quando 10% do elemento está visível
    };

    const observerCallback = (entries, observer) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add('fade-in-section');
          observer.unobserve(entry.target); // Para a observação após animar
        }
      });
    };

    const observer = new IntersectionObserver(observerCallback, observerOptions);
    const targets = document.querySelectorAll('.scroll-target');
    targets.forEach(target => observer.observe(target));

    // Smooth scroll para links internos
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const targetId = this.getAttribute('href');
            const targetElement = document.querySelector(targetId);
            if (targetElement) {
                 // Ajuste para altura do navbar fixo
                const navbarHeight = document.querySelector('.navbar-custom').offsetHeight;
                const targetPosition = targetElement.getBoundingClientRect().top + window.pageYOffset - navbarHeight;
                
                window.scrollTo({
                    top: targetPosition,
                    behavior: 'smooth'
                });
            }
        });
    });

  });
</script>
</body>
</html>