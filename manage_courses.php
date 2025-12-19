<?php
    $page_title = "Gerenciar Cursos";
    require_once 'header.php';
    require_once 'db.php';

    // Verificação de login (Apenas usuários logados podem gerenciar)
    if (!isset($_SESSION['aluno_id'])) {
        header('Location: login.php');
        exit();
    }

    // --- LÓGICA DE ADICIONAR CURSO ---
    // Agora o formulário de adição virá do Modal
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['novo_curso'])) {
        $novo_curso = trim($_POST['novo_curso']);
        if (!empty($novo_curso)) {
            $sql_add = "INSERT INTO cursos (nome_curso) VALUES (?)";
            $stmt_add = mysqli_prepare($conn, $sql_add);
            mysqli_stmt_bind_param($stmt_add, "s", $novo_curso);
            
            if (mysqli_stmt_execute($stmt_add)) {
                $_SESSION['success_message'] = "Curso adicionado com sucesso!";
            } else {
                if (mysqli_errno($conn) == 1062) {
                    $_SESSION['error_message'] = "Este curso já existe.";
                } else {
                    $_SESSION['error_message'] = "Erro ao adicionar curso: " . mysqli_error($conn);
                }
            }
            mysqli_stmt_close($stmt_add);
        } else {
            $_SESSION['error_message'] = "O nome do curso não pode ser vazio.";
        }
        header('Location: manage_courses.php');
        exit();
    }
    
    // --- LÓGICA DE EDITAR CURSO ---
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_id']) && isset($_POST['edit_nome_curso'])) {
        $edit_id = (int)$_POST['edit_id'];
        $edit_nome_curso = trim($_POST['edit_nome_curso']);

        if (!empty($edit_nome_curso) && $edit_id > 0) {
            $sql_edit = "UPDATE cursos SET nome_curso = ? WHERE id = ?";
            $stmt_edit = mysqli_prepare($conn, $sql_edit);
            mysqli_stmt_bind_param($stmt_edit, "si", $edit_nome_curso, $edit_id);
            
            if (mysqli_stmt_execute($stmt_edit)) {
                $_SESSION['success_message'] = "Curso '{$edit_nome_curso}' atualizado com sucesso!";
            } else {
                if (mysqli_errno($conn) == 1062) {
                    $_SESSION['error_message'] = "O nome do curso '{$edit_nome_curso}' já existe.";
                } else {
                    $_SESSION['error_message'] = "Erro ao atualizar curso: " . mysqli_error($conn);
                }
            }
            mysqli_stmt_close($stmt_edit);
        } else {
            $_SESSION['error_message'] = "Dados inválidos para edição.";
        }
        header('Location: manage_courses.php');
        exit();
    }

    // --- LÓGICA DE EXCLUIR CURSO ---
    if (isset($_GET['delete_id'])) {
        $delete_id = (int)$_GET['delete_id'];
        
        $sql_del = "DELETE FROM cursos WHERE id = ?";
        $stmt_del = mysqli_prepare($conn, $sql_del);
        mysqli_stmt_bind_param($stmt_del, "i", $delete_id);
        
        if (mysqli_stmt_execute($stmt_del)) {
            $_SESSION['success_message'] = "Curso excluído com sucesso!";
        } else {
            $_SESSION['error_message'] = "Erro ao excluir curso.";
        }
        mysqli_stmt_close($stmt_del);
        header('Location: manage_courses.php');
        exit();
    }

    // --- BUSCAR TODOS OS CURSOS ---
    $sql_list = "SELECT * FROM cursos ORDER BY nome_curso ASC";
    $result_list = mysqli_query($conn, $sql_list);
?>

<div class="container my-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="mb-0">Gerenciar Cursos</h1>
        <div class="d-flex gap-2">
            <!-- NOVO BOTÃO QUE ABRE O MODAL DE ADICIONAR -->
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCourseModal">
                 <i class="bi bi-plus-circle me-2"></i> Adicionar Novo Curso
            </button>
            <a href="index.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Voltar
            </a>
        </div>
    </div>

    <div class="row">
        <!-- Coluna da Direita (AGORA ÚNICA): Lista de Cursos -->
        <div class="col-12">
            <div class="card shadow-sm border-0 bg-body-tertiary">
                <div class="card-body p-0">
                    <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                        <table class="table table-hover mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Nome do Curso</th>
                                    <th class="text-end pe-4">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($result_list) > 0): ?>
                                    <?php while ($curso = mysqli_fetch_assoc($result_list)): ?>
                                        <tr>
                                            <td class="fw-bold"><?php echo htmlspecialchars($curso['nome_curso']); ?></td>
                                            <td class="text-end pe-4">
                                                <!-- Botão de Editar -->
                                                <button class="btn btn-warning btn-sm" 
                                                        title="Editar Nome"
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#editCourseModal"
                                                        data-id="<?php echo $curso['id']; ?>"
                                                        data-nome="<?php echo htmlspecialchars($curso['nome_curso']); ?>">
                                                    <i class="bi bi-pencil-square"></i>
                                                </button>
                                                
                                                <!-- Botão de Excluir Simplificado -->
                                                <button class="btn btn-danger btn-sm delete-btn" 
                                                        title="Excluir Curso"
                                                        data-url="manage_courses.php?delete_id=<?php echo $curso['id']; ?>"
                                                        data-nome="<?php echo htmlspecialchars($curso['nome_curso']); ?>">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="3" class="text-center py-4 text-muted">Nenhum curso cadastrado.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- =============================== -->
<!-- 1. Modal de ADIÇÃO de Curso (Novo) -->
<!-- =============================== -->
<div class="modal fade" id="addCourseModal" tabindex="-1" aria-labelledby="addCourseModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-body-tertiary">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="addCourseModalLabel"><i class="bi bi-plus-circle me-2"></i> Adicionar Novo Curso</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <!-- Usa o mesmo endpoint, mas com a chave 'novo_curso' para o PHP processar -->
            <form action="manage_courses.php" method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="input_novo_curso" class="form-label text-dark">Nome do Curso:</label>
                        <input type="text" class="form-control" id="input_novo_curso" name="novo_curso" placeholder="Ex: Engenharia Civil" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success"><i class="bi bi-save"></i> Salvar Curso</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- =============================== -->
<!-- 2. Modal de EDIÇÃO de Curso (Existente) -->
<!-- =============================== -->
<div class="modal fade" id="editCourseModal" tabindex="-1" aria-labelledby="editCourseModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-body-tertiary">
            <div class="modal-header bg-warning">
                <h5 class="modal-title text-body" id="editCourseModalLabel">Editar Curso</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="manage_courses.php" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="edit_id" id="edit_id">
                    <div class="mb-3">
                        <label for="edit_nome_curso" class="form-label text-dark">Novo Nome do Curso:</label>
                        <input type="text" class="form-control" id="edit_nome_curso" name="edit_nome_curso" placeholder="Operador de Microcomputador" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-warning"><i class="bi bi-check-lg"></i> Salvar Alterações</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Script específico para exclusão e edição de curso -->
<script>
document.addEventListener('DOMContentLoaded', () => {
    // ------------------------------------
    // Lógica para o SweetAlert de EXCLUSÃO
    // ------------------------------------
    const deleteButtons = document.querySelectorAll('.delete-course-btn');
    deleteButtons.forEach(button => {
        button.addEventListener('click', (e) => {
            e.preventDefault();
            const deleteUrl = button.dataset.url;
            const nomeCurso = button.dataset.nome;

            Swal.fire({
                title: `Excluir curso "${nomeCurso}"?`,
                text: "Esta ação removerá o curso da lista de opções permanentemente. Alunos cadastrados neste curso não terão o campo atualizado.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Sim, Excluir',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = deleteUrl;
                }
            });
        });
    });

    // ------------------------------------
    // Lógica para preencher o Modal de EDIÇÃO
    // ------------------------------------
    const editButtons = document.querySelectorAll('.edit-course-btn');
    const editIdInput = document.getElementById('edit_id');
    const editNomeCursoInput = document.getElementById('edit_nome_curso');
    const modalTitle = document.getElementById('editCourseModalLabel');

    editButtons.forEach(button => {
        button.addEventListener('click', () => {
            const id = button.dataset.id;
            const nome = button.dataset.nome;
            
            // Preenche os campos do modal com os dados do curso
            editIdInput.value = id;
            editNomeCursoInput.value = nome;
            modalTitle.textContent = `Editar Curso: ${nome}`;
        });
    });
    
    // ------------------------------------
    // Lógica para limpar o campo do Modal de ADIÇÃO ao abrir
    // ------------------------------------
    const addCourseModal = document.getElementById('addCourseModal');
    if (addCourseModal) {
        addCourseModal.addEventListener('shown.bs.modal', () => {
            const inputNovoCurso = document.getElementById('input_novo_curso');
            if (inputNovoCurso) {
                // Foca e limpa o campo ao abrir
                inputNovoCurso.value = '';
                inputNovoCurso.focus();
            }
        });
    }
});
</script>

<?php
    mysqli_close($conn);
    require_once 'footer.php';
?>