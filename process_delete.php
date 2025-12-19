<?php
session_start();
require_once 'db.php';

// Verifica se o usuário está logado
if (!isset($_SESSION['aluno_id'])) {
    header("Location: login.php");
    exit();
}

if (isset($_GET['id'])) {

    $id_aluno_para_deletar = $_GET['id'];
    $id_usuario_logado = $_SESSION['aluno_id']; 

    // ===================================================
    // 1. VERIFICAÇÃO DE PERMISSÃO (CRUCIAL)
    // ===================================================
    if ($id_aluno_para_deletar != $id_usuario_logado) {
        $_SESSION['error_message'] = "Você não tem permissão para executar esta ação.";
        header("Location: index.php");
        exit();
    }
    // ===================================================

    // ===================================================
    // 2. LIMPEZA DE ARQUIVOS (Busca e Exclui a Foto)
    // ===================================================
    // 2.1. Busca o nome da foto no DB
    $sql_busca_foto = "SELECT foto FROM alunos WHERE id = ?";
    $stmt_busca_foto = mysqli_prepare($conn, $sql_busca_foto);
    mysqli_stmt_bind_param($stmt_busca_foto, "i", $id_aluno_para_deletar);
    mysqli_stmt_execute($stmt_busca_foto);
    $resultado_foto = mysqli_stmt_get_result($stmt_busca_foto);
    $aluno_db_foto = mysqli_fetch_assoc($resultado_foto);
    $foto_a_deletar = $aluno_db_foto['foto']; 
    mysqli_stmt_close($stmt_busca_foto);
    
    // 2.2. Deleta o arquivo do servidor (se existir)
    if (!empty($foto_a_deletar)) {
        $caminho_arquivo = "uploads/" . $foto_a_deletar;
        
        // Verifica se o arquivo existe e tenta deletar (ignora falha silenciosamente)
        if (file_exists($caminho_arquivo)) {
            unlink($caminho_arquivo); 
            // NOTA: Se o 'unlink' falhar (ex: erro de permissão), o código continua, 
            // mas o DB será deletado, o que é a prioridade.
        }
    }
    // ===================================================
    
    // ===================================================
    // 3. EXCLUSÃO DO REGISTRO NO BANCO DE DADOS
    // ===================================================
    $sql = "DELETE FROM alunos WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param($stmt, "i", $id_aluno_para_deletar);
    
    if (mysqli_stmt_execute($stmt)) {
        
        // Se a exclusão da própria conta foi bem-sucedida, destrói a sessão.
        session_destroy();
        
        // CORREÇÃO: Fechar Statement antes do exit
        mysqli_stmt_close($stmt);
        mysqli_close($conn);

        // Redireciona para o login com a mensagem de sucesso (lida pelo footer)
        header("Location: login.php?status=deleted");
        exit();
    } else {
        $_SESSION['error_message'] = "Erro ao excluir o aluno: " . mysqli_error($conn);
        
        // CORREÇÃO: Fechar Statement e conexão em caso de erro
        mysqli_stmt_close($stmt);
        mysqli_close($conn);
        
        header("Location: index.php");
        exit();
    }
} else {
     // Se o ID não foi fornecido na URL
    $_SESSION['error_message'] = "ID para exclusão não fornecido.";
    header("Location: index.php");
    exit();
}
?>