<?php
session_start(); 
require_once 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email_digitado = $_POST['email'];
    $senha_digitada = $_POST['senha'];

    if (empty($email_digitado) || empty($senha_digitada)) {
        $_SESSION['error_message'] = "Por favor, preencha o email e a senha.";
        header("Location: login.php");
        exit;
    }

    $sql = "SELECT id, nome, senha FROM alunos WHERE email = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $email_digitado);
    mysqli_stmt_execute($stmt);
    $resultado_consulta = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($resultado_consulta) === 1) {
        
        $dados_aluno = mysqli_fetch_assoc($resultado_consulta);
        $senha_hasheada_db = $dados_aluno['senha'];
        
        // Verificação da Senha
        if (password_verify($senha_digitada, $senha_hasheada_db)) {

            $_SESSION['aluno_id'] = $dados_aluno['id'];
            $_SESSION['aluno_nome'] = $dados_aluno['nome'];

            header("Location: index.php");
            exit;
        }
    }

    $_SESSION['login_error'] = "Email ou senha inválidos.";
    header("Location: login.php");
    exit;
}
?>