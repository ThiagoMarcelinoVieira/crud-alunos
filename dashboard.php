<?php
    // O header.php já deve ter o session_start()
    require_once 'header.php';
    require_once 'db.php'; 
    
    // Verificação de login
    if (!isset($_SESSION['aluno_id'])) {
        header('Location: login.php');
        exit();
    }
    
    // ===================================================
    // 1. Consultas para Métricas da Dashboard
    // ===================================================

    // Total de Alunos
    $sql_total_alunos = "SELECT COUNT(id) AS total FROM alunos";
    $result_total_alunos = mysqli_query($conn, $sql_total_alunos);
    $total_alunos = mysqli_fetch_assoc($result_total_alunos)['total'] ?? 0;

    // Total de Cursos Únicos
    $sql_total_cursos = "SELECT COUNT(DISTINCT curso) AS total_cursos FROM alunos";
    $result_total_cursos = mysqli_query($conn, $sql_total_cursos);
    $total_cursos = mysqli_fetch_assoc($result_total_cursos)['total_cursos'] ?? 0;
    
    // Aluno Mais Novo (quem se cadastrou por último)
    // >>> CORREÇÃO AQUI: Usando data_cadastro <<<
    $sql_aluno_recente = "SELECT nome FROM alunos ORDER BY data_cadastro DESC LIMIT 1"; 
    $result_aluno_recente = mysqli_query($conn, $sql_aluno_recente);
    $aluno_recente_row = mysqli_fetch_assoc($result_aluno_recente);
    $aluno_recente = $aluno_recente_row ? $aluno_recente_row['nome'] : 'Nenhum';

?>

<div class="container mb-5">
    <h1 id="titleCadastro" class="mb-5 text-center">Dashboard de Alunos</h1>

    <div class="row mb-5">
        
        <div class="col-md-4 mb-4">
            <div class="card text-white bg-primary shadow-sm h-100">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="card-title">Total de Alunos</h5>
                        <p class="card-text fs-1 fw-bold"><?php echo $total_alunos; ?></p>
                    </div>
                    <i class="bi bi-people-fill fs-1"></i>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-4">
            <div class="card text-white bg-success shadow-sm h-100">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="card-title">Cursos Únicos</h5>
                        <p class="card-text fs-1 fw-bold"><?php echo $total_cursos; ?></p>
                    </div>
                    <i class="bi bi-journal-bookmark-fill fs-1"></i>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-4">
            <div class="card text-white bg-info shadow-sm h-100">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="card-title">Último Aluno</h5>
                        <p class="card-text fs-4 fw-bold"><?php echo htmlspecialchars($aluno_recente); ?></p>
                    </div>
                    <i class="bi bi-person-plus-fill fs-1"></i>
                </div>
            </div>
        </div>

    </div>
    <hr class="my-5">

    <h2 class="mb-5">Últimos 5 Cadastrados</h2>
    <div class="table-responsive">
        <table class="table table-hover table-dark rounded overflow-hidden shadow-sm">
            <thead class="bg-black text-white">
                <tr>
                    <th class="text-start">Nome</th>
                    <th class="text-start">Email</th>
                    <th class="text-start">Curso</th>
                    <th class="text-start">Data de Cadastro</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // Consulta para Últimos 5 Cadastrados
                // >>> CORREÇÃO AQUI: Usando data_cadastro <<<
                $sql_ultimos = "SELECT nome, email, curso, data_cadastro FROM alunos ORDER BY data_cadastro DESC LIMIT 5";
                $result_ultimos = mysqli_query($conn, $sql_ultimos);

                if ($result_ultimos && mysqli_num_rows($result_ultimos) > 0) {
                    while ($aluno_ultimos = mysqli_fetch_assoc($result_ultimos)):
                ?>
                    <tr>
                        <td><?php echo htmlspecialchars($aluno_ultimos['nome']); ?></td>
                        <td><?php echo htmlspecialchars($aluno_ultimos['email']); ?></td>
                        <td><?php echo htmlspecialchars($aluno_ultimos['curso']); ?></td>
                        <td><?php echo date('d/m/Y', strtotime($aluno_ultimos['data_cadastro'])); ?></td>
                    </tr>
                <?php
                    endwhile;
                } else {
                    echo '<tr><td colspan="4" class="text-center">Nenhum aluno cadastrado recentemente.</td></tr>';
                }
                ?>
            </tbody>
        </table>
    </div>
    
    <div class="text-center mt-4">
        <a href="index.php" class="btn btn-secondary">
            <i class="bi bi-list-ul"></i> Ver Lista Completa de Alunos
        </a>
    </div>

</div>

<?php
    // FECHAMENTO CORRETO: Última coisa antes do footer para não interromper scripts.
    mysqli_close($conn); 
    require_once 'footer.php';
?>