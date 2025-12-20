<?php
session_start(); 
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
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
    
    <div class="d-flex ms-auto">
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link" href="#" id="theme-toggle" aria-label="Alternar Tema">
                    <i class="bi bi-moon" id="theme-icon"></i>
                    Modo Escuro
                </a>
            </li>
        </ul>
    </div>
  </div>
</nav>
    <div class="container cont">
        <h1 id="titleCadastro" class="mb-4 text-center">Login</h1>

        <form action="process_login.php" method="POST">
            <div class="mb-3">
                <label for="email" class="form-label">Email:</label>
                <div class="input-group">
                    <input type="email" 
                           class="form-control" 
                           id="email" 
                           name="email" 
                           placeholder="Ex: seu.nome@exemplo.com"
                           required>
                    <span class="input-group-text">
                        <i class="bi bi-person"></i>
                    </span>
                </div>
            </div>

            <div class="mb-3">
                <label for="senha" class="form-label">Senha:</label>
                <div class="input-group">
                    <input type="password" 
                        class="form-control" 
                        id="senha" 
                        name="senha" 
                        placeholder="Digite sua senha de acesso"
                        required>
                    <button class="btn btn-outline-secondary toggle-password" 
                            type="button" 
                            data-target="senha"> 
                        <i class="bi bi-eye-slash" aria-label="Mostrar Senha"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100">Entrar</button>
        </form>
        <div class="text-center mt-3">
            <p>Não tem uma conta? <a href="register.php">Cadastre-se</a></p>
        </div>
    </div>
<?php
    require_once 'footer.php';
?>