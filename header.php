<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? htmlspecialchars($page_title): 'Projeto Backend'; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.12/cropper.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" type="text/css" href="css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400..900;1,400..900&display=swap" rel="stylesheet">
</head>
<body class="bg-dark text-white d-flex flex-column min-vh-100">

<nav class="navbar navbar-expand-lg navbar-dark bg-black mb-5 shadow-sm" id="nav">
  <div class="container-fluid">
    <a class="navbar-brand" href="index.php">
        <i class="bi bi-mortarboard-fill me-2"></i>
        CRUD DE ALUNOS
        <i class="bi bi-mortarboard-fill me-2"></i>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNavDropdown" aria-controls="navbarNavDropdown" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNavDropdown">
      <ul class="navbar-nav ms-auto">

        <!-- INÍCIO DO BLOCO DE CONDIÇÃO -->
        <?php if (isset($_SESSION['aluno_id']) && isset($_SESSION['aluno_nome'])): ?>
            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle" href="#" id="navbarDropdownMenuLink" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-person-circle"></i>
                    <?php echo htmlspecialchars($_SESSION['aluno_nome']); ?>
                </a>
                <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end" aria-labelledby="navbarDropdownMenuLink">
                    <li>
                        <a class="dropdown-item" href="index.php">
                            <i class="bi bi-list-ul"></i>
                            Lista de Alunos
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="dashboard.php">
                            <i class="bi bi-bar-chart-line-fill"></i>
                            Dashboard
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="manage_courses.php">
                            <i class="bi bi-gear-fill"></i> Gerenciar Cursos
                        </a>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <a class="dropdown-item" href="#" id="theme-toggle">
                            <i class="bi bi-moon" id="theme-icon"></i>
                            Modo Escuro
                        </a>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <a class="dropdown-item" href="form_edit.php?id=<?php echo $_SESSION['aluno_id']; ?>">
                            <i class="bi bi-pencil-square"></i>
                            Editar Perfil
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item text-danger" id="sair" href="logout.php">
                            <i class="bi bi-box-arrow-right"></i>
                            Sair
                        </a>
                    </li>
                </ul>
            </li>
        <?php else: ?>
            <!-- Mostrar link de login/cadastro quando não estiver logado -->
            <li class="nav-item">
                <a class="nav-link" href="login.php">
                    <i class="bi bi-box-arrow-in-right"></i> Entrar
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="register.php">
                    <i class="bi bi-person-plus-fill"></i> Cadastrar
                </a>
            </li>
        <?php endif; ?>
        <!-- FIM DO BLOCO DE CONDIÇÃO -->
        
      </ul>
    </div>
  </div>
</nav>