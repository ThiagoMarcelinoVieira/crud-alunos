<?php
// ===== DADOS DO BANCO (InfinityFree) =====
$host   = 'sql112.infinityfree.com';
$user   = 'if0_40719239';
$pass   = 'T19533298t';
$dbname = 'if0_40719239_escola_db';

// ===== CRIA A CONEXÃO APENAS SE NÃO EXISTIR =====
if (!isset($conn)) {
    $conn = mysqli_connect($host, $user, $pass, $dbname);

    if (!$conn) {
        // Em produção, não exibir erro técnico
        die('Erro ao conectar com o banco de dados.');
    }

    // Garante charset correto
    mysqli_set_charset($conn, 'utf8mb4');
}
?>