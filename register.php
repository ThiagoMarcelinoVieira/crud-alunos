<?php
    session_start();
    $page_title = "Cadastro";
    require_once 'db.php';
    require_once 'header.php';
?>
    <div class="container mb-5 cont">
        <h1 id="titleCadastro" class="mb-4">Cadastrar Novo Aluno</h1>
        
        <form action="process_register.php" method="POST" enctype="multipart/form-data">
            
            <div class="mb-3">
                <label for="foto" class="form-label">Foto do Aluno:</label>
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
                <label for="nome" class="form-label">Nome Completo: <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="nome" name="nome" required>
            </div>
            <div class="mb-3">
                <label for="email" class="form-label">Email: <span class="text-danger">*</span></label>
                <input type="email" class="form-control" id="email" name="email" required>
            </div>
            <div class="mb-3">
                <label for="curso" class="form-label">Curso:</label>
                <select class="form-select" id="curso" name="curso" required>
                    <?php
                        // Busca os cursos no banco de dados para preencher o select
                        // Assumindo que $conn já está aberto via require_once 'db.php'
                        $sql_cursos = "SELECT nome_curso FROM cursos ORDER BY nome_curso ASC";
                        $result_cursos = mysqli_query($conn, $sql_cursos);

                        if ($result_cursos && mysqli_num_rows($result_cursos) > 0) {
                            while ($row_curso = mysqli_fetch_assoc($result_cursos)) {
                                echo '<option value="' . htmlspecialchars($row_curso['nome_curso']) . '">' . htmlspecialchars($row_curso['nome_curso']) . '</option>';
                            }
                        }
                    ?>
                </select>
            </div>
            
            <div class="mb-3">
                <label for="senha" class="form-label">Senha: <span class="text-danger">*</span></label>
                <div class="input-group">
                    <input type="password" class="form-control" id="senha" name="senha" placeholder="Crie sua senha" required>
                    <button class="btn btn-outline-secondary toggle-password" type="button" data-target="senha" aria-label="Mostrar ou esconder senha">
                        <i class="bi bi-eye-slash"></i>
                    </button>
                </div>
            </div>
            <div class="mb-3">
                <label for="confirma_senha" class="form-label">Confirme a Senha: <span class="text-danger">*</span></label>
                <div class="input-group">
                    <input type="password" class="form-control" id="confirma_senha" name="confirma_senha" placeholder="Confirme sua senha" required>
                    <button class="btn btn-outline-secondary toggle-password" type="button" data-target="confirma_senha" aria-label="Mostrar ou esconder senha">
                        <i class="bi bi-eye-slash"></i>
                    </button>
                </div>
            </div>
            <button type="submit" class="btn btn-success">Cadastrar</button>
            <a href="login.php" class="btn btn-secondary">Voltar para o Login</a>
        </form>
    </div>
<?php
    require_once 'footer.php';
?>