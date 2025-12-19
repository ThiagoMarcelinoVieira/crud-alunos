<?php
// gerar_pdf.php
define('FPDF_FONTPATH', 'pdf/font/');
require('pdf/fpdf.php');
require_once 'db.php'; // Sua conexão com o banco

// --- 1. RECEBE OS MESMOS FILTROS DO INDEX.PHP ---
// Isso garante que o PDF respeite a busca que o usuário fez na tela
$termoBusca = isset($_GET['busca']) ? trim($_GET['busca']) : '';
$filtro = isset($_GET['filtro']) ? $_GET['filtro'] : 'mais_antigo';

// --- 2. PREPARAÇÃO DA QUERY (Cópia da lógica do index, mas SEM LIMIT/OFFSET) ---
$whereClause = "";
$bindTypes = "";
$bindValues = [];

if (!empty($termoBusca)) {
    $whereClause = " WHERE nome LIKE ? OR email LIKE ? OR curso LIKE ?";
    $paramBusca = "%" . $termoBusca . "%";
    $bindTypes = "sss";
    $bindValues[] = $paramBusca;
    $bindValues[] = $paramBusca;
    $bindValues[] = $paramBusca;
}

switch ($filtro) {
    case 'az': $orderBy = "nome ASC"; break;
    case 'za': $orderBy = "nome DESC"; break;
    case 'mais_novo': $orderBy = "id DESC"; break;
    case 'mais_antigo': default: $orderBy = "id ASC"; break;
}

// Query para pegar TODOS os registros filtrados (sem paginação)
$sql = "SELECT * FROM alunos" . $whereClause . " ORDER BY $orderBy";
$stmt = mysqli_prepare($conn, $sql);

if (!empty($bindValues)) {
    $bindParams = array_merge([$bindTypes], $bindValues);
    $tmp = [];
    foreach ($bindParams as $key => $value) $tmp[$key] = &$bindParams[$key];
    call_user_func_array([$stmt, 'bind_param'], $tmp);
}

mysqli_stmt_execute($stmt);
$resultado = mysqli_stmt_get_result($stmt);

// --- 3. CONFIGURAÇÃO DO PDF (CLASSE EXTENDIDA PARA CABEÇALHO/RODAPÉ) ---
class PDF extends FPDF {
    // Cabeçalho da página
    function Header() {
        // Fonte Arial Negrito 15
        $this->SetFont('Arial', 'B', 16);
        // Título
        $this->Cell(0, 10, utf8_decode('Relatório Completo de Alunos'), 0, 1, 'C');
        // Linha divisória
        $this->SetLineWidth(0.5);
        $this->Line(10, 22, 287, 22); // Linha ajustada para A4 Paisagem (Landscape)
        $this->Ln(15);
        
        // Cabeçalho da Tabela
        $this->SetFont('Arial', 'B', 10);
        $this->SetFillColor(200, 200, 200); // Cinza claro
        
        // Larguras das colunas (Soma deve dar aprox 277 no Landscape)
        // ID(15) + Nome(70) + Email(110) + Curso(82) = 277
        $this->Cell(15, 10, 'ID', 1, 0, 'C', true);
        $this->Cell(70, 10, 'Nome', 1, 0, 'L', true);
        $this->Cell(110, 10, 'Email', 1, 0, 'L', true);
        $this->Cell(82, 10, 'Curso', 1, 1, 'L', true);
    }

    // Rodapé da página
    function Footer() {
        // Posicionamento a 1.5 cm do fim
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        // Número da página
        $this->Cell(0, 10, utf8_decode('Página ') . $this->PageNo() . '/{nb}', 0, 0, 'C');
        // Data de geração
        $this->SetX(-50);
        $this->Cell(40, 10, date('d/m/Y H:i'), 0, 0, 'R');
    }
}

// Criação do objeto PDF em PAISAGEM (Landscape) para caber melhor os emails
$pdf = new PDF('L', 'mm', 'A4'); 
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetFont('Arial', '', 10);

// --- 4. PREENCHIMENTO DOS DADOS ---
if (mysqli_num_rows($resultado) > 0) {
    while ($row = mysqli_fetch_assoc($resultado)) {
        // Verifica se o texto é muito grande e corta se necessário para não quebrar o layout
        $nome = substr($row['nome'], 0, 45); 
        $email = substr($row['email'], 0, 60); 
        $curso = substr($row['curso'], 0, 50);

        $pdf->Cell(15, 10, $row['id'], 1, 0, 'C');
        $pdf->Cell(70, 10, utf8_decode($nome), 1, 0, 'L');
        $pdf->Cell(110, 10, utf8_decode($email), 1, 0, 'L');
        $pdf->Cell(82, 10, utf8_decode($curso), 1, 1, 'L');
    }
} else {
    $pdf->Cell(0, 10, utf8_decode('Nenhum aluno encontrado com os filtros atuais.'), 1, 1, 'C');
}

// Limpa qualquer buffer de saída anterior para evitar erro no PDF
ob_end_clean(); 
$pdf->Output('I', 'lista_alunos.pdf'); // 'I' envia para o navegador
?>