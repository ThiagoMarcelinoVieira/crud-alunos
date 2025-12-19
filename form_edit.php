<?php
    session_start();

    // 1. Verifica se o usuário está logado
    if (!isset($_SESSION['aluno_id'])) {
        // Se não estiver logado, redireciona para o login
        header('Location: login.php');
        exit();
    }
    $page_title = "Editar Perfil";
    require_once 'db.php';
    require_once 'header.php';


    if (!isset($_GET['id'])) {
        // Se o ID não for fornecido
        $_SESSION['error_message'] = "Erro: ID do aluno não fornecido.";
        header('Location: index.php');
        exit;
    }
    $id = $_GET['id'];

    // 2. VERIFICAÇÃO DE PERMISSÃO: O ID na URL deve ser igual ao ID do usuário logado.
    if ($id != $_SESSION['aluno_id']) {
        $_SESSION['error_message'] = "Você não tem permissão para editar o perfil de outro usuário.";
        header('Location: index.php');
        exit;
    }

    $sql = "SELECT * FROM alunos WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param($stmt, "i", $id);

    mysqli_stmt_execute($stmt);
    $resultado = mysqli_stmt_get_result($stmt);
    $aluno = mysqli_fetch_assoc($resultado);

    if (!$aluno) {
        echo "Aluno não encontrado.";
        exit;
    }
?>

    <div class="container mb-5 cont">
        <h1 id="titleCadastro" class="mb-4 text-center">Editar Aluno (ID: <?php echo $aluno['id']; ?>)</h1>
        
        <form action="process_edit.php" method="POST" enctype="multipart/form-data">

            <input type="hidden" name="id" value="<?php echo $aluno['id']; ?>">
            
            <div class="mb-3">
                <label for="foto" class="form-label">Foto do Aluno:</label>
                <?php
                    $caminhoFoto = !empty($aluno['foto']) ? "uploads/" . $aluno['foto'] : "img/default_user.png";
                ?>
                
                <div class="mb-3">
                    <p>Foto Atual:</p>
                    <img src="<?php echo $caminhoFoto; ?>" id="currentPhoto" class="img-thumbnail" style="width: 150px; height: 150px; object-fit: cover;">
                    
                    <?php if (!empty($aluno['foto'])) : ?>
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" name="excluir_foto" value="1" id="excluirFotoCheck">
                            <label class="form-check-label" for="excluirFotoCheck">
                                Excluir foto atual (será usada foto padrão)
                            </label>
                        </div>
                    <?php endif; ?>
                </div>

                <input type="file" class="form-control" id="foto" name="foto" accept="image/*">
            </div>

            <div class="mb-3 d-none" id="previewContainer">
                <p>Pré-visualização e Recorte (Área 1:1):</p>
                <div class="img-container mb-3" style="max-width: 300px; max-height: 300px;">
                    <img id="imageToCrop" style="display: block; max-width: 100%;">
                </div>
                <button type="button" class="btn btn-sm btn-primary" id="cropButton">Recortar e Confirmar</button>
                <button type="button" class="btn btn-sm btn-danger" id="cancelCropButton">Cancelar Foto</button>
            </div>
            
            <input type="hidden" id="croppedImageData" name="cropped_image_data">
            
            <div class="mb-3" id="finalPreviewContainer" style="max-width: 150px; display: none;">
                <p>Foto Pronta:</p>
                <img id="finalPreviewImage" class="img-thumbnail" style="width: 150px; height: 150px; object-fit: cover;">
            </div>
            <div class="mb-3">
                <label for="nome">Nome:</label>
                <input type="text" class="form-control" name="nome" value="<?php echo $aluno['nome']; ?>">
            </div>
            <div class="mb-3">
                <label for="email">Email:</label>
                <input type="email" class="form-control" name="email" value="<?php echo $aluno['email']; ?>">
            </div>
            <div class="mb-3">
                <label for="curso" class="form-label">Curso:</label>
                <select class="form-select" id="curso" name="curso" required>
                    <?php
                        $sql_cursos = "SELECT nome_curso FROM cursos ORDER BY nome_curso ASC";
                        $result_cursos = mysqli_query($conn, $sql_cursos);
                        if ($result_cursos && mysqli_num_rows($result_cursos) > 0) {
                            while ($row_curso = mysqli_fetch_assoc($result_cursos)) {
                                // Verifica se o curso do aluno é igual ao curso atual do loop para marcar como selecionado
                                $selected = ($aluno['curso'] == $row_curso['nome_curso']) ? 'selected' : '';
                                echo '<option value="' . htmlspecialchars($row_curso['nome_curso']) . '" ' . $selected . '>' . htmlspecialchars($row_curso['nome_curso']) . '</option>';
                            }
                        }
                    ?>
                </select>
            </div>
            
             <hr>

            <p><strong>Alterar Senha</strong> (preencha todos os campos abaixo para modificar)</p>

            <div class="mb-3">
                <label for="senha_atual">Senha Atual:</label>
                <div class="input-group">
                    <input type="password" class="form-control" id="senha_atual" name="senha_atual" placeholder="Digite sua senha atual">
                    <button class="btn btn-outline-secondary toggle-password" type="button" data-target="senha_atual" aria-label="Mostrar ou esconder senha">
                        <i class="bi bi-eye-slash"></i>
                    </button>
                </div>
            </div>
            <div class="mb-3">
                <label for="senha_nova">Nova Senha:</label>
                <div class="input-group">
                    <input type="password" class="form-control" id="senha_nova" name="senha" placeholder="Digite a nova senha">
                    <button class="btn btn-outline-secondary toggle-password" type="button" data-target="senha_nova" aria-label="Mostrar ou esconder senha">
                        <i class="bi bi-eye-slash"></i>
                    </button>
                </div>
            </div>
            <div class="mb-3">
                <label for="confirmar_senha">Confirmar Nova Senha:</label>
                <div class="input-group">
                    <input type="password" class="form-control" id="confirmar_senha" name="confirmar_senha" placeholder="Confirme a nova senha">
                    <button class="btn btn-outline-secondary toggle-password" type="button" data-target="confirmar_senha" aria-label="Mostrar ou esconder senha">
                        <i class="bi bi-eye-slash"></i>
                    </button>
                </div>
            </div>
            <button type="submit" class="btn btn-success">Atualizar</button>
            <a href="index.php" class="btn btn-secondary">Cancelar</a>
        </form>
    </div>
<?php
    require_once 'footer.php';
?>