<?php
$page_title = "Lista de Alunos";
require_once 'header.php';
require_once 'db.php';

if (!isset($_SESSION['aluno_id'])) {
    header('Location: login.php');
    exit();
}

// --- 1. RECEBE O TERMO DE BUSCA E FILTRO ---
$termoBusca = isset($_GET['busca']) ? trim($_GET['busca']) : '';
$filtro = isset($_GET['filtro']) ? $_GET['filtro'] : 'mais_antigo';

// ---------------- INÍCIO - Lógica de Paginação + Busca + Filtro
// Paginação + busca segura (limit 5 por página)
$limit = 5;
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

$whereClause = "";
$bindTypes = "";
$bindValues = [];

// se houver pesquisa
if (!empty($termoBusca)) {
    $whereClause = " WHERE nome LIKE ? OR email LIKE ? OR curso LIKE ?";
    $paramBusca = "%" . $termoBusca . "%";
    // três parâmetros iguais
    $bindTypes = "sss";
    $bindValues[] = $paramBusca;
    $bindValues[] = $paramBusca;
    $bindValues[] = $paramBusca;
}

// Lógica de Ordenação (Filtros)
switch ($filtro) {
    case 'az':
        $orderBy = "nome ASC";
        break;
    case 'za':
        $orderBy = "nome DESC";
        break;
    case 'mais_novo':
        $orderBy = "id DESC";
        break;
    case 'mais_antigo':
    default:
        $orderBy = "id ASC";
        break;
}

// 1) contar total de registros que batem com a busca
$countSql = "SELECT COUNT(*) AS total FROM alunos" . $whereClause;
$countStmt = mysqli_prepare($conn, $countSql);
if ($countStmt === false) {
    die("Erro na preparação do COUNT: " . mysqli_error($conn));
}
if (!empty($bindValues)) {
    // bind dinâmico com call_user_func_array (cria referências)
    $bindParams = array_merge([$bindTypes], $bindValues);
    $tmp = [];
    foreach ($bindParams as $key => $value) $tmp[$key] = &$bindParams[$key];
    call_user_func_array([$countStmt, 'bind_param'], $tmp);
}
mysqli_stmt_execute($countStmt);
$countRes = mysqli_stmt_get_result($countStmt);
$rowCount = mysqli_fetch_assoc($countRes);
$total_users = (int) $rowCount['total'];
mysqli_stmt_close($countStmt);

// calcula total de páginas
$total_pages = ($total_users > 0) ? (int) ceil($total_users / $limit) : 1;
if ($page > $total_pages) $page = $total_pages;
$offset = ($page - 1) * $limit;
if ($offset < 0) $offset = 0;

// 2) query principal com LIMIT e OFFSET e ORDER BY DINÂMICO
$mainSql = "SELECT * FROM alunos" . $whereClause . " ORDER BY $orderBy LIMIT ? OFFSET ?";
$mainStmt = mysqli_prepare($conn, $mainSql);
if ($mainStmt === false) {
    die("Erro na preparação do SELECT: " . mysqli_error($conn));
}

// montar bind para a query principal
// tipos: (possível) "sss" + "ii"  OU apenas "ii" se nao houver busca
if (!empty($bindValues)) {
    $mainTypes = $bindTypes . "ii";
    // limites devem ser passados como inteiros
    $limitParam = (int) $limit;
    $offsetParam = (int) $offset;
    $bindParams = array_merge([$mainTypes], $bindValues, [$limitParam, $offsetParam]);
} else {
    $mainTypes = "ii";
    $limitParam = (int) $limit;
    $offsetParam = (int) $offset;
    $bindParams = [$mainTypes, $limitParam, $offsetParam];
}

// Criar referências e chamar bind_param dinamicamente
$tmp = [];
foreach ($bindParams as $key => $value) $tmp[$key] = &$bindParams[$key];
call_user_func_array([$mainStmt, 'bind_param'], $tmp);

mysqli_stmt_execute($mainStmt);
$resultado = mysqli_stmt_get_result($mainStmt); // resultado usado no loop abaixo
// ---------------- FIM da substituição

// ===================================================
// FIM DA LÓGICA DE BUSCA
// ===================================================
?>

<div class="container">
    <div class="d-flex justify-content-between align-items-center">
        <h1 id="titleCadastro" class="mb-4 text-center">Lista de Alunos</h1>
    </div>

    <!-- Seção de Adicionar e Busca/Filtro -->
    <div class="row mb-3 align-items-center">
        <div class="col-md-4 mb-3 mb-md-0">
            <a href="register.php" class="btn btn-primary" id="btn-add-aluno">
                <i class="bi bi-person-plus-fill me-2"></i> Adicionar Novo Aluno
            </a>
        </div>

        <div class="col-md-8">
            <form action="index.php" method="GET" class="d-flex gap-2">

                <!-- FILTRO DROPDOWN ADICIONADO -->
                <select id="filtro" name="filtro" class="form-select w-auto" onchange="this.form.submit()">
                    <option value="mais_antigo" <?php if ($filtro == 'mais_antigo') echo 'selected'; ?>>Mais Antigos</option>
                    <option value="mais_novo" <?php if ($filtro == 'mais_novo') echo 'selected'; ?>>Mais Novos</option>
                    <option value="az" <?php if ($filtro == 'az') echo 'selected'; ?>>A - Z</option>
                    <option value="za" <?php if ($filtro == 'za') echo 'selected'; ?>>Z - A</option>
                </select>

                <input type="search"
                    class="form-control me-2"
                    placeholder="Pesquisar por nome, email ou curso..."
                    aria-label="Pesquisar"
                    name="busca"
                    value="<?php echo htmlspecialchars($termoBusca); ?>">
                <button class="btn btn-outline-success" type="submit">Buscar</button>
                <?php if (!empty($termoBusca)): ?>
                    <a href="index.php" class="btn btn-outline-danger ms-2">Limpar</a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- NOVO BOTÃO DE GERAR PDF - LARGURA TOTAL -->
    <div class="row mb-2">
        <div class="col-12">
            <a href="gerar_pdf.php?busca=<?php echo urlencode($termoBusca); ?>&filtro=<?php echo urlencode($filtro); ?>" id="btn-gerar-pdf"
                class="btn w-100 shadow-sm"
                target="_blank"
                title="Gerar PDF da lista completa">
                <i class="bi bi-file-earmark-pdf-fill me-2"></i>
                Gerar PDF (<?php echo $total_users; ?> Alunos)
            </a>
        </div>
    </div>

    <!-- Tabela principal que será convertida em PDF (Demos um ID para ela) -->
    <div id="tabela-alunos-container" class="table-responsive">
        <table id="tabela-alunos" class="table table-striped">
            <thead>
                <tr>
                    <th style="width: 3%;">ID</th>
                    <th style="width: 7%;">Foto</th>
                    <th style="width: 20%;">Nome</th>
                    <th style="width: 30%;">Email</th>
                    <th style="width: 25%;">Curso</th>
                    <th style="width: 25%;">Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // O loop agora usa $resultado, que é o objeto retornado por mysqli_stmt_get_result
                if (mysqli_num_rows($resultado) > 0) {
                    // --- LOOP WHILE ---
                    while ($aluno = mysqli_fetch_assoc($resultado)) {

                        // --- LÓGICA DA FOTO ---
                        $arquivoFoto = $aluno['foto'];

                        if (empty($arquivoFoto)) {
                            $caminhoFoto = "img/default_user.png";
                        } else {
                            $caminhoFoto = "uploads/" . $arquivoFoto;
                        }
                        // ----------------------
                ?>

                        <tr>
                            <td><?php echo $aluno['id']; ?></td>
                            <td>
                                <img src="<?php echo $caminhoFoto; ?>" alt="Foto" class="foto-perfil">
                            </td>
                            <td><?php echo $aluno['nome']; ?></td>
                            <td><?php echo $aluno['email']; ?></td>
                            <td><?php echo $aluno['curso']; ?></td>
                            <td>
                                <?php
                                // ID do aluno da linha atual
                                $alunoIdAtual = $aluno['id'];
                                // ID do usuário logado na sessão
                                $usuarioLogadoId = $_SESSION['aluno_id'];

                                if ($usuarioLogadoId == $alunoIdAtual) {
                                    // 1. SE FOR O PRÓPRIO USUÁRIO (Permissão Total)
                                ?>
                                    <a href="view_profile.php?id=<?php echo $aluno['id']; ?>" class="btn btn-info btn-sm" title="Ver Perfil">
                                        <i class="bi bi-eye-fill"></i>
                                    </a>
                                    <a href="form_edit.php?id=<?php echo $alunoIdAtual; ?>" class="btn btn-warning btn-sm" title="Editar">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                    <button type="button"
                                        class="btn btn-danger btn-sm delete-btn"
                                        data-url="process_delete.php?id=<?php echo $alunoIdAtual; ?>"
                                        data-nome="<?php echo htmlspecialchars($aluno['nome']); ?>" title="Excluir">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                <?php
                                } else {
                                    // 2. SE FOR OUTRO USUÁRIO (Restrição)
                                ?>
                                    <a href="view_profile.php?id=<?php echo $aluno['id']; ?>" class="btn btn-info btn-sm" title="Ver Perfil">
                                        <i class="bi bi-eye-fill"></i>
                                    </a>
                                    <button type="button"
                                        class="btn btn-warning btn-sm restricted-edit-btn" title="Editar">
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                    <button type="button"
                                        class="btn btn-danger btn-sm restricted-delete-btn" title="Excluir">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                <?php
                                }
                                ?>
                            </td>
                        </tr>
                <?php
                    } // FIM DO LOOP WHILE
                } else {
                    echo '<tr><td colspan="6" class="text-center">Nenhum aluno encontrado.</td></tr>';
                }
                ?>
            </tbody>
        </table>
    </div>

    <!-- PAGINAÇÃO -->
    <?php if ($total_users > 0): ?>
        <nav aria-label="Paginação">
            <ul class="pagination justify-content-center">
                <!-- botão Anterior -->
                <li class="page-item <?php if ($page <= 1) echo 'disabled'; ?>">
                    <a class="page-link" href="?<?php
                                                $qs = $_GET;
                                                $qs['page'] = $page - 1;
                                                echo http_build_query($qs);
                                                ?>" tabindex="-1">Anterior</a>
                </li>

                <!-- números de página (limite de exibição compacto se muitas páginas) -->
                <?php
                // estratégia simples: mostrar janelas de páginas (ex: current +/- 2)
                $start = max(1, $page - 2);
                $end = min($total_pages, $page + 2);
                if ($start > 1) {
                    // link para primeira página
                    $qs = $_GET;
                    $qs['page'] = 1;
                    echo '<li class="page-item"><a class="page-link" href="?' . http_build_query($qs) . '">1</a></li>';
                    if ($start > 2) echo '<li class="page-item disabled"><span class="page-link">…</span></li>';
                }
                for ($p = $start; $p <= $end; $p++):
                    $qs = $_GET;
                    $qs['page'] = $p;
                    $active = ($p == $page) ? 'active' : '';
                ?>
                    <li class="page-item <?php echo $active; ?>">
                        <a class="page-link" href="?<?php echo http_build_query($qs); ?>"><?php echo $p; ?></a>
                    </li>
                <?php endfor;
                if ($end < $total_pages) {
                    if ($end < $total_pages - 1) echo '<li class="page-item disabled"><span class="page-link">…</span></li>';
                    $qs = $_GET;
                    $qs['page'] = $total_pages;
                    echo '<li class="page-item"><a class="page-link" href="?' . http_build_query($qs) . '">' . $total_pages . '</a></li>';
                }
                ?>

                <!-- botão Próxima -->
                <li class="page-item <?php if ($page >= $total_pages) echo 'disabled'; ?>">
                    <a class="page-link" href="?<?php
                                                $qs = $_GET;
                                                $qs['page'] = $page + 1;
                                                echo http_build_query($qs);
                                                ?>">Próxima</a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>

</div>

<!-- Adiciona a biblioteca html2pdf.js -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // ------------------------------------
        // Lógica para restrição de edição/exclusão (mantida)
        // ------------------------------------
        const restrictedEditBtns = document.querySelectorAll('.restricted-edit-btn');
        const restrictedDeleteBtns = document.querySelectorAll('.restricted-delete-btn');

        restrictedEditBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                Swal.fire({
                    title: "Acesso Restrito",
                    text: "Você só pode editar seu próprio perfil.",
                    icon: "error",
                    confirmButtonText: "Entendi"
                });
            });
        });

        restrictedDeleteBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                Swal.fire({
                    title: "Acesso Restrito",
                    text: "Você só pode excluir seu próprio perfil.",
                    icon: "error",
                    confirmButtonText: "Entendi"
                });
            });
        });

        // ------------------------------------
        // Lógica de exclusão com SweetAlert (mantida)
        // ------------------------------------
        const deleteButtons = document.querySelectorAll('.delete-btn');
        deleteButtons.forEach(button => {
            button.addEventListener('click', (e) => {
                e.preventDefault();
                const deleteUrl = button.dataset.url;
                const nomeAluno = button.dataset.nome;

                Swal.fire({
                    title: `Excluir aluno ${nomeAluno}?`,
                    text: "Esta ação é irreversível.",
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
    });
</script>

<?php
// Fecha as instruções preparadas e a conexão
mysqli_stmt_close($mainStmt);
mysqli_close($conn);
require_once 'footer.php';
?>