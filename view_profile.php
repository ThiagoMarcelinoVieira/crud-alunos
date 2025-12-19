<?php
    require_once 'header.php';
    require_once 'db.php';

    // 1. Verificar se o ID do aluno logado está na sessão (para segurança base)
    if (!isset($_SESSION['aluno_id'])) {
        header('Location: login.php');
        exit();
    }

    // 2. Verificar se o ID do aluno a ser visualizado foi passado na URL
    $alunoId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $aluno = null; // Variável para armazenar os dados do aluno

    if ($alunoId > 0) {
        // 3. Preparar a consulta SQL com placeholders para segurança (Prepared Statement)
        $sql = "SELECT * FROM alunos WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);

        if ($stmt) {
            // 4. Bind do parâmetro ID
            mysqli_stmt_bind_param($stmt, "i", $alunoId);
            
            // 5. Executar a consulta
            mysqli_stmt_execute($stmt);
            
            // 6. Obter o resultado
            $resultado = mysqli_stmt_get_result($stmt);

            if (mysqli_num_rows($resultado) == 1) {
                // Aluno encontrado
                $aluno = mysqli_fetch_assoc($resultado);
            }
            
            // 7. Fechar o statement
            mysqli_stmt_close($stmt);
        } else {
            // Se houver erro na preparação, registrar e usar SweetAlert
            $_SESSION['error_message'] = "Erro na preparação da consulta: " . mysqli_error($conn);
            $alunoId = 0; // Força a exibição do erro.
        }
    }

    // Se o aluno não for encontrado ou ID for inválido
    if (!$aluno) {
        // Se ainda não houver mensagem de erro, define uma para a SweetAlert
        if (!isset($_SESSION['error_message'])) {
            $_SESSION['error_message'] = "Aluno não encontrado ou ID inválido.";
        }
    }

    // Lógica para determinar o caminho da foto
    $caminhoFoto = "img/default_user.png";
    if ($aluno && !empty($aluno['foto'])) {
        $fotoPath = "uploads/" . $aluno['foto'];
        if (file_exists($fotoPath)) {
            $caminhoFoto = $fotoPath;
        }
    }

    // Se o aluno não foi encontrado, redireciona após a SweetAlert
    if (!$aluno) {
        // Usamos um script JS simples para mostrar a SweetAlert e redirecionar
        $jsScript = '
            <script>
                document.addEventListener("DOMContentLoaded", function() {
                    const errorMessage = "' . addslashes($_SESSION['error_message']) . '";
                    if (errorMessage) {
                        Swal.fire({
                            icon: "error",
                            title: "Erro de Perfil",
                            text: errorMessage,
                            confirmButtonText: "Voltar para a Lista"
                        }).then((result) => {
                            window.location.href = "index.php";
                        });
                    } else {
                        // Se por algum motivo o erro nao foi setado, ainda redirecionamos
                        window.location.href = "index.php";
                    }
                });
            </script>';
        unset($_SESSION['error_message']); // Limpa a mensagem após exibir
    }
?>

<!-- Conteúdo HTML do Perfil -->
<div class="container my-5 d-flex justify-content-center">
    <?php if ($aluno): ?>
        <div class="card profile-card bg-black text-white shadow-lg border border-info">
            <div class="card-body p-5">
                <div class="text-center mb-4">
                    <img src="<?php echo $caminhoFoto; ?>" alt="Foto de Perfil" class="img-fluid profile-image mb-3 border border-3 border-info">
                    <h2 class="card-title mb-0 display-6 font-weight-bold">
                        <?php echo htmlspecialchars($aluno['nome']); ?>
                    </h2>
                    <p class="idview">
                        Aluno ID: #<?php echo $aluno['id']; ?>
                    </p>
                </div>

                <hr class="border-info mb-4" id="linha">

                <!-- Detalhes do Perfil -->
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <div class="d-flex align-items-center mb-3">
                            <i class="bi bi-envelope-fill text-info me-3 h5"></i>
                            <div>
                                <h6 class="mb-0 small idview">E-mail:</h6>
                                <p class="mb-0"><?php echo htmlspecialchars($aluno['email']); ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="d-flex align-items-center mb-3">
                            <i class="bi bi-mortarboard-fill text-info me-3 h5"></i>
                            <div>
                                <h6 class="mb-0 small idview">Curso:</h6>
                                <p class="mb-0"><?php echo htmlspecialchars($aluno['curso']); ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="d-flex align-items-center mb-3">
                            <i class="bi bi-calendar-check-fill text-info me-3 h5"></i>
                            <div>
                                <h6 class="mb-0 small idview">Data de Cadastro:</h6>
                                <p class="mb-0"><?php echo date('d/m/Y', strtotime($aluno['data_cadastro'])); ?></p>
                            </div>
                        </div>
                    </div>
                    <!-- Você pode adicionar mais campos aqui conforme necessário -->
                </div>
                
                <hr class="border-info mt-4" id="linha">

                <!-- Botões de Ação -->
                <div class="d-flex justify-content-center gap-3 mt-4">
                    <a href="index.php" class="btn btn-secondary btn-lg">
                        <i class="bi bi-arrow-left-circle-fill"></i> Voltar
                    </a>
                    <?php if ($aluno['id'] === $_SESSION['aluno_id']): ?>
                        <a href="form_edit.php?id=<?php echo $aluno['id']; ?>" class="btn btn-warning btn-lg">
                            <i class="bi bi-pencil-square"></i> Editar Meu Perfil
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php else: ?>
        <!-- O script JS cuidará da exibição do erro e redirecionamento -->
        <div class="text-center mt-5">
            <h1 class="text-danger">Aguarde...</h1>
            <p>Redirecionando para a lista de alunos.</p>
        </div>
        <?php echo $jsScript ?? ''; // Garante que o script seja inserido se $aluno for falso ?>
    <?php endif; ?>
</div>

<?php
    mysqli_close($conn);
    // Incluir o script JS para SweetAlert e o rodapé
    if (isset($jsScript) && !$aluno) {
        echo $jsScript;
    }
    require_once 'footer.php';
?>