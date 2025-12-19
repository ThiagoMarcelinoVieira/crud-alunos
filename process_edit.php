<?php
session_start();
require_once 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $id_aluno = $_POST['id'];
    
    // ===================================================
    // 1. VERIFICAÇÃO DE PERMISSÃO E BUSCA DE DADOS ATUAIS (INCLUINDO FOTO ANTIGA)
    // ===================================================
    if (!isset($_SESSION['aluno_id']) || $id_aluno != $_SESSION['aluno_id']) {
        $_SESSION['error_message'] = "Acesso negado. Você só pode editar seu próprio perfil.";
        header('Location: ' . (isset($_SESSION['aluno_id']) ? 'index.php' : 'login.php'));
        exit();
    }
    
    // Busca a foto atual antes de qualquer alteração no DB
    $sql_busca_foto = "SELECT foto FROM alunos WHERE id = ?";
    $stmt_busca_foto = mysqli_prepare($conn, $sql_busca_foto);
    mysqli_stmt_bind_param($stmt_busca_foto, "i", $id_aluno);
    mysqli_stmt_execute($stmt_busca_foto);
    $resultado_foto = mysqli_stmt_get_result($stmt_busca_foto);
    $aluno_db_foto = mysqli_fetch_assoc($resultado_foto);
    $foto_antiga = $aluno_db_foto['foto']; // Nome do arquivo de foto atual
    mysqli_stmt_close($stmt_busca_foto);

    // ===================================================

    $nome_aluno = $_POST['nome'];
    $email_aluno = $_POST['email'];
    $curso_aluno = $_POST['curso'];
    $senha_atual_digitada = $_POST['senha_atual'];
    $nova_senha_digitada = $_POST['senha'];
    $confirmacao_nova_senha = $_POST['confirmar_senha'];
    $excluir_foto = isset($_POST['excluir_foto']) ? true : false;


    // Preparação para o SQL Dinâmico
    $colunas_para_atualizar = [];
    $valores_para_vincular = [];
    $tipos_dos_valores = "";

    // Campos simples (Nome, Email, Curso)
    $colunas_para_atualizar[] = "nome = ?";
    $valores_para_vincular[] = $nome_aluno;
    $tipos_dos_valores .= "s";

    $colunas_para_atualizar[] = "email = ?";
    $valores_para_vincular[] = $email_aluno;
    $tipos_dos_valores .= "s";

    $colunas_para_atualizar[] = "curso = ?";
    $valores_para_vincular[] = $curso_aluno;
    $tipos_dos_valores .= "s";

    // Lógica de Alteração de Senha (inalterada)
    if (!empty($senha_atual_digitada)) {
        if (empty($nova_senha_digitada) || empty($confirmacao_nova_senha)) {
            $_SESSION['error_message'] = "Para alterar a senha, preencha todos os campos de senha.";
            header("Location: form_edit.php?id=" . $id_aluno);
            exit();
        }

        // Repetição de busca de senha para verificação de Senha Atual (poderia ser otimizado, mas mantemos assim por clareza)
        $sql_busca_senha = "SELECT senha FROM alunos WHERE id = ?";
        $stmt_busca_senha = mysqli_prepare($conn, $sql_busca_senha);
        mysqli_stmt_bind_param($stmt_busca_senha, "i", $id_aluno);
        mysqli_stmt_execute($stmt_busca_senha);
        $resultado = mysqli_stmt_get_result($stmt_busca_senha);
        $aluno_db = mysqli_fetch_assoc($resultado);
        $senha_hasheada_db = $aluno_db['senha'];
        mysqli_stmt_close($stmt_busca_senha);

        if (password_verify($senha_atual_digitada, $senha_hasheada_db)) {
            if ($nova_senha_digitada !== $confirmacao_nova_senha) {
                $_SESSION['error_message'] = "A nova senha e a confirmação de senha não coincidem.";
                header("Location: form_edit.php?id=" . $id_aluno);
                exit();
            }

            $nova_senha_hasheada = password_hash($nova_senha_digitada, PASSWORD_DEFAULT);
            $colunas_para_atualizar[] = "senha = ?";
            $valores_para_vincular[] = $nova_senha_hasheada;
            $tipos_dos_valores .= "s";
        } else {
            $_SESSION['error_message'] = "A Senha Atual está incorreta.";
            header("Location: form_edit.php?id=" . $id_aluno);
            exit();
        }
    }

    // ===================================================
    // 2. Lógica de Alteração e LIMPEZA de Foto
    // ===================================================
    $foto_para_deletar = null;

    if (!empty($_POST['cropped_image_data'])) {
        // ... (Seção de processamento da nova foto permanece a mesma) ...
        $base64_img = $_POST['cropped_image_data'];
        
        $img_data = explode(';', $base64_img);
        
        // Verifica se o array tem partes suficientes (mime type e base64 string)
        if (count($img_data) < 2 || strpos($img_data[0], 'data:image/') === false) {
             $_SESSION['error_message'] = "Erro: Dados da imagem incompletos ou inválidos.";
             header("Location: form_edit.php?id=" . $id_aluno);
             exit;
        }

        $mime_type = explode(':', $img_data[0])[1]; 
        
        // 2.1. Validação de Tipo de Arquivo (MIME Type - Robustez)
        $allowed_mime_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($mime_type, $allowed_mime_types)) {
            $_SESSION['error_message'] = "Erro: Tipo de arquivo inválido. Use JPG, PNG, GIF ou WEBP.";
            header("Location: form_edit.php?id=" . $id_aluno);
            exit;
        }

        // 2.2. Decodificação e Salvamento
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
             $_SESSION['error_message'] = "Erro ao salvar a nova imagem no servidor.";
             header("Location: form_edit.php?id=" . $id_aluno);
             exit;
        }

        // Adiciona a foto à atualização
        $colunas_para_atualizar[] = "foto = ?";
        $valores_para_vincular[] = $novo_nome_foto;
        $tipos_dos_valores .= "s";
        
        // **AÇÃO DE LIMPEZA 1:** Se uma nova foto foi enviada, a foto antiga deve ser deletada.
        if (!empty($foto_antiga)) {
            $foto_para_deletar = $foto_antiga;
        }

    } elseif ($excluir_foto) {
        // Se a opção "Excluir Foto" foi marcada
        $colunas_para_atualizar[] = "foto = ?";
        $valores_para_vincular[] = null; // Seta a coluna 'foto' para NULL
        $tipos_dos_valores .= "s";
        
        // **AÇÃO DE LIMPEZA 2:** Se a opção de exclusão for marcada, a foto antiga deve ser deletada.
        if (!empty($foto_antiga)) {
            $foto_para_deletar = $foto_antiga;
        }
    }

    // ===================================================
    
    // Se não há colunas para atualizar (apenas se a pessoa não alterou nada)
    if (empty($colunas_para_atualizar)) {
        $_SESSION['success_message'] = "Nenhuma alteração foi detectada e salva.";
        header("Location: index.php");
        exit();
    }

    // Montagem e Execução Final do SQL
    $lista_de_colunas = implode(", ", $colunas_para_atualizar);
    $valores_para_vincular[] = $id_aluno; // Adiciona o ID para a cláusula WHERE
    $tipos_dos_valores .= "i";
    
    $sql_final = "UPDATE alunos SET $lista_de_colunas WHERE id = ?";
    $stmt_final = mysqli_prepare($conn, $sql_final);
    
    mysqli_stmt_bind_param($stmt_final, $tipos_dos_valores, ...$valores_para_vincular);
    
    if (mysqli_stmt_execute($stmt_final)) {
        
        // ===================================================
        // AÇÃO DE LIMPEZA 3: EXECUTAR EXCLUSÃO DO ARQUIVO APÓS SUCESSO NO DB
        // ===================================================
        if ($foto_para_deletar) {
            $caminho_arquivo_antigo = "uploads/" . $foto_para_deletar;
            // Verifica se o arquivo existe e tenta deletá-lo
            if (file_exists($caminho_arquivo_antigo)) {
                unlink($caminho_arquivo_antigo);
                // NOTA: Não setamos um erro se a exclusão falhar, apenas notificamos que o DB foi atualizado.
            }
        }
        // ===================================================
        
        $_SESSION['success_message'] = "Aluno atualizado com sucesso!";
        header("Location: index.php");
        exit();
    } else {
        if (mysqli_errno($conn) == 1062) {
             $_SESSION['error_message'] = "Erro: Este e-mail já está cadastrado.";
        } else {
             $_SESSION['error_message'] = "Erro ao atualizar no banco de dados: " . mysqli_error($conn);
        }
        header("Location: form_edit.php?id=" . $id_aluno);
        exit();
    }
    
    mysqli_stmt_close($stmt_final);
    mysqli_close($conn);
}
?>