<?php
session_start();
require_once 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $nome_aluno = $_POST['nome'];
    $email_aluno = $_POST['email'];
    $curso_aluno = $_POST['curso'];
    $senha_digitada = $_POST['senha'];
    $confirmacao_senha = $_POST['confirma_senha'];

    if (empty($email_aluno) || empty($senha_digitada)) {
        $_SESSION['error_message'] = "Erro: Preencha todos os campos obrigatórios (*).";
        header("Location: register.php");
        exit;
    }

    if ($senha_digitada !== $confirmacao_senha) {
        $_SESSION['error_message'] = "Erro: As senhas não coincidem.";
        header("Location: register.php");
        exit;
    }

    // ===================================================
    // 1. VERIFICAÇÃO DE E-MAIL DUPLICADO (CORREÇÃO)
    // ===================================================
    $sql_check = "SELECT id FROM alunos WHERE email = ?";
    $stmt_check = mysqli_prepare($conn, $sql_check);
    mysqli_stmt_bind_param($stmt_check, "s", $email_aluno);
    mysqli_stmt_execute($stmt_check);
    mysqli_stmt_store_result($stmt_check);

    if (mysqli_stmt_num_rows($stmt_check) > 0) {
        $_SESSION['error_message'] = "Erro: Este e-mail já está cadastrado. Por favor, use outro.";
        mysqli_stmt_close($stmt_check);
        mysqli_close($conn);
        header("Location: register.php");
        exit;
    }
    mysqli_stmt_close($stmt_check);
    // Se o e-mail não existe, a execução continua.
    // ===================================================

    // Processamento da Senha
    $senha_hasheada = password_hash($senha_digitada, PASSWORD_DEFAULT);

    // ===================================================
    // Lógica de Upload da Foto (Base64/CropperJS)
    // ===================================================
    $novo_nome_foto = null;

    if (!empty($_POST['cropped_image_data'])) {
        $base64_img = $_POST['cropped_image_data'];
        
        $img_data = explode(';', $base64_img);
        
        if (count($img_data) < 2 || strpos($img_data[0], 'data:image/') === false) {
             $_SESSION['error_message'] = "Erro: Dados da imagem incompletos ou inválidos.";
             header("Location: register.php");
             exit;
        }

        $mime_type = explode(':', $img_data[0])[1]; 
        
        // 1. Validação de Tipo de Arquivo (MIME Type - Profissional)
        $allowed_mime_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($mime_type, $allowed_mime_types)) {
            $_SESSION['error_message'] = "Erro: Tipo de arquivo inválido. Use JPG, PNG, GIF ou WEBP.";
            header("Location: register.php");
            exit;
        }

        // 2. Decodificação e Salvamento
        $base64_string = explode(',', $base64_img)[1];
        $foto_decodificada = base64_decode($base64_string);
        
        $extensao = match ($mime_type) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
            default => 'jpg',
        };

        $novo_nome_foto = uniqid("foto_") . "." . $extensao;
        $caminho_destino = "uploads/" . $novo_nome_foto;

        if (file_put_contents($caminho_destino, $foto_decodificada) === false) {
             $_SESSION['error_message'] = "Erro ao salvar a imagem no servidor.";
             header("Location: register.php");
             exit;
        }
    }
    // ===================================================

    // INSERÇÃO NO BANCO DE DADOS
    $sql = "INSERT INTO alunos (foto, nome, email, curso, senha) VALUES (?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param($stmt, "sssss", $novo_nome_foto, $nome_aluno, $email_aluno, $curso_aluno, $senha_hasheada);
    
    if (mysqli_stmt_execute($stmt)) {
        
        mysqli_stmt_close($stmt);
        mysqli_close($conn);
        
        header("Location: login.php?status=registered");
        exit;
    } else {
        // Este bloco agora só lida com erros de inserção GERAIS, e não mais com duplicidade de e-mail
        $_SESSION['error_message'] = "Erro fatal ao tentar cadastrar: " . mysqli_error($conn);
        
        mysqli_stmt_close($stmt);
        mysqli_close($conn);
        
        header("Location: register.php");
        exit;
    }
}
?>