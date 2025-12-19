<?php
// GARANTE QUE A SESSÃO ESTÁ ATIVA PARA O PHP PODER LER AS VARIÁVEIS $_SESSION NO SCRIPT JS ABAIXO.
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>
<footer class="mt-auto py-2 text-center bg-black text-white border-top border-secondary">
    <div class="container">
        <p>&copy; <?php echo date("Y"); ?> Todos os direitos reservados: Thiago Marcelino Vieira.</p>
    </div>
</footer>

<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.12/cropper.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    const themeToggle = document.getElementById('theme-toggle');
    const body = document.body;
    const themeIcon = document.getElementById('theme-icon');
    
    // Função para aplicar o tema e atualizar o localStorage e o ícone
    function applyTheme(isLight) {
        if (isLight) {
            // Se isLight for TRUE (estamos aplicando o Modo CLARO)
            body.classList.add('light-mode');
            localStorage.setItem('theme', 'light');
            
            // O botão deve oferecer a opção de MUDAR para o modo ESCURO
            themeIcon.classList.remove('bi-sun');
            themeIcon.classList.add('bi-moon');
            themeToggle.childNodes[2].nodeValue = " Modo Escuro"; 
            
        } else {
            // Se isLight for FALSE (estamos aplicando o Modo ESCURO)
            body.classList.remove('light-mode');
            localStorage.setItem('theme', 'dark');
            
            // O botão deve oferecer a opção de MUDAR para o modo CLARO
            themeIcon.classList.remove('bi-moon');
            themeIcon.classList.add('bi-sun');
            themeToggle.childNodes[2].nodeValue = " Modo Claro";
        }
    }

    // 1. Verifica o tema salvo no localStorage ao carregar
    const savedTheme = localStorage.getItem('theme');

    if (savedTheme === 'light') {
        // Se o tema salvo for CLARO, aplica o modo CLARO
        applyTheme(true);
    } else {
        // Se não houver tema salvo (ou for 'dark'), mantém o modo ESCURO padrão
        applyTheme(false);
    }

    // 2. Adiciona o evento de clique ao botão
    themeToggle.addEventListener('click', (e) => {
        e.preventDefault(); 
        // Verifica se o body JÁ tem a classe 'light-mode'
        const isCurrentlyLight = body.classList.contains('light-mode');
        // Se estiver light, aplicamos o oposto (dark), e vice-versa.
        applyTheme(!isCurrentlyLight); 
    });
</script>
<script>
// --- SCRIPT SWEETALERT2 PARA EXCLUSÃO ---
document.addEventListener('DOMContentLoaded', () => {
    // 1. Seleciona todos os botões com a classe 'delete-btn'
    const deleteButtons = document.querySelectorAll('.delete-btn');

    deleteButtons.forEach(button => {
        button.addEventListener('click', (e) => {
            const deleteUrl = button.getAttribute('data-url');
            const alunoNome = button.getAttribute('data-nome');

            Swal.fire({
                title: 'Tem certeza?',
                html: `Você realmente deseja excluir o aluno <strong>${alunoNome}</strong>?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545', // Cor vermelha do btn-danger
                cancelButtonColor: '#6c757d', // Cor cinza do btn-secondary
                confirmButtonText: 'Sim, Excluir!',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    // 2. Se o usuário confirmar, redireciona para o link de exclusão
                    window.location.href = deleteUrl;
                }
            });
        });
    });
});
</script>
<script>
// --- SCRIPT SWEETALERT2 PARA TOASTS DE MENSAGENS (AGORA COM CORREÇÃO DE SESSION) ---
document.addEventListener('DOMContentLoaded', () => {

    const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 4000,
        timerProgressBar: true,
        didOpen: (toast) => {
            toast.addEventListener('mouseenter', Swal.stopTimer);
            toast.addEventListener('mouseleave', Swal.resumeTimer);
        }
    });

    // 1. Notificações vindas da SESSION (Sucesso ou Erro)
    // Esses dados são passados via PHP e lidos pelo JavaScript.
    
    // Lê e limpa a mensagem de sucesso
    const successMessage = '<?php echo isset($_SESSION["success_message"]) ? htmlspecialchars($_SESSION["success_message"]) : ""; unset($_SESSION["success_message"]); ?>';
    
    // Lê e limpa a mensagem de erro geral ou o erro específico de login (padronização)
    let errorMessage = '<?php echo isset($_SESSION["error_message"]) ? htmlspecialchars($_SESSION["error_message"]) : ""; unset($_SESSION["error_message"]); ?>';
    if (!errorMessage) {
        // Fallback para 'login_error' se o script PHP do login ainda usá-lo
        errorMessage = '<?php echo isset($_SESSION["login_error"]) ? htmlspecialchars($_SESSION["login_error"]) : ""; unset($_SESSION["login_error"]); ?>';
    }
    
    // 2. Notificações vindas da URL (apenas no login.php, por exemplo)
    const urlParams = new URLSearchParams(window.location.search);
    const status = urlParams.get('status');
    let statusMessage = '';
    let statusIcon = '';

    if (status === 'registered') {
        statusMessage = 'Cadastro realizado com sucesso! Faça o login.';
        statusIcon = 'success';
    } else if (status === 'deleted') {
        statusMessage = 'Sua conta foi excluída com sucesso.';
        statusIcon = 'info';
    } else if (urlParams.has('login_error')) {
        // Este bloco não é mais necessário se tratarmos o erro via SESSION (errorMessage acima),
        // mas é bom ter uma verificação aqui caso você mude a forma de passagem.
    }

    // DISPARANDO OS TOASTS
    
    // Dispara a mensagem de Sucesso (ex: após editar, cadastrar)
    if (successMessage) {
        Toast.fire({
            icon: 'success',
            title: successMessage
        });
    }

    // Dispara a mensagem de Erro (ex: erro no upload, erro de validação, erro de login)
    if (errorMessage) {
        // Para erros, é melhor usar o Swal normal (não o Toast), para que o usuário veja a mensagem imediatamente.
        Swal.fire({
            icon: 'error',
            title: 'Erro!',
            text: errorMessage,
            confirmButtonColor: '#dc3545'
        });
    }

    // Dispara a mensagem de Status via URL (ex: após cadastro/exclusão no login.php)
    if (statusMessage) {
        Toast.fire({
            icon: statusIcon,
            title: statusMessage
        });
    }
});
</script>
<script>
// --- SCRIPT SWEETALERT2 PARA BOTÕES RESTRITOS (Permissão Negada) ---
document.addEventListener('DOMContentLoaded', () => {
    
    // Seleciona todos os botões de edição restrita
    const restrictedButtons = document.querySelectorAll('.restricted-edit-btn, .restricted-delete-btn');

    restrictedButtons.forEach(button => {
        button.addEventListener('click', (e) => {
            // Previne a navegação/ação padrão do botão
            e.preventDefault(); 
            
            // Dispara o SweetAlert2 para Notificação de Restrição
            Swal.fire({
                icon: 'error', // Ícone de erro/proibição
                title: 'Acesso Negado!',
                text: 'Você não tem permissão para editar ou excluir contas de outros usuários.',
                confirmButtonColor: '#0d6efd',
                confirmButtonText: 'Entendi'
            });
        });
    });
});
</script>
<script>
// --- SCRIPT PARA MOSTRAR/ESCONDER SENHA (Bootstrap Icons) ---
document.addEventListener('DOMContentLoaded', () => {
    const toggleButtons = document.querySelectorAll('.toggle-password');

    toggleButtons.forEach(button => {
        button.addEventListener('click', () => {
            const targetId = button.getAttribute('data-target');
            const passwordInput = document.getElementById(targetId);
            const icon = button.querySelector('i');

            if (passwordInput && icon) {
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);

                // Alterna o ícone Bootstrap
                if (type === 'text') {
                    icon.classList.remove('bi-eye-slash');
                    icon.classList.add('bi-eye');
                } else {
                    icon.classList.remove('bi-eye');
                    icon.classList.add('bi-eye-slash');
                }
            }
        });
    });
});
</script>
<script>
// --- SCRIPT CROPPPERJS (Preview de Imagem e Recorte) ---
document.addEventListener('DOMContentLoaded', () => {
    const fileInput = document.getElementById('foto');
    const previewContainer = document.getElementById('previewContainer');
    const imageToCrop = document.getElementById('imageToCrop');
    const cropButton = document.getElementById('cropButton');
    const cancelCropButton = document.getElementById('cancelCropButton');
    const finalPreviewContainer = document.getElementById('finalPreviewContainer');
    const finalPreviewImage = document.getElementById('finalPreviewImage');
    const croppedImageDataInput = document.getElementById('croppedImageData');
    
    // Elemento exclusivo do form_edit.php
    const currentPhoto = document.getElementById('currentPhoto');
    
    let cropper;

    if (fileInput) {
        fileInput.addEventListener('change', (e) => {
            const files = e.target.files;
            if (files && files.length > 0) {
                const file = files[0];
                
                // --- 1. VALIDAÇÃO DE TIPO DE ARQUIVO (JS/SweetAlert2) ---
                if (!file.type.startsWith('image/')) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Tipo de Arquivo Inválido',
                        text: 'Por favor, selecione apenas arquivos de imagem (jpg, png, webp, etc.).',
                        confirmButtonColor: '#dc3545'
                    });
                    fileInput.value = ''; // Limpa o input
                    return;
                }

                const reader = new FileReader();
                reader.onload = (event) => {
                    imageToCrop.src = event.target.result;
                    previewContainer.classList.remove('d-none');
                    
                    // Esconde a foto atual (se estiver no form_edit)
                    if (currentPhoto) {
                        currentPhoto.style.display = 'none';
                    }
                    
                    // Inicializa o CropperJS (aspectRatio: 1 força o quadrado)
                    if (cropper) {
                        cropper.destroy();
                    }
                    cropper = new Cropper(imageToCrop, {
                        aspectRatio: 1, // Proporção 1:1 (Quadrado)
                        viewMode: 1, // Restringe a área de recorte ao container
                        autoCropArea: 0.8 // 80% da imagem é selecionada inicialmente
                    });
                };
                reader.readAsDataURL(file);
                
                // Limpa e esconde previews finais
                finalPreviewContainer.style.display = 'none';
                croppedImageDataInput.value = '';
            }
        });

        // Evento de Recorte
        cropButton.addEventListener('click', () => {
            if (cropper) {
                // Obtém os dados da imagem recortada como Base64 (JPEG, 90% qualidade)
                const croppedCanvas = cropper.getCroppedCanvas({
                    width: 300,
                    height: 300,
                });

                const base64Data = croppedCanvas.toDataURL('image/jpeg', 0.9);
                
                // 1. Preenche o campo oculto que será enviado ao PHP
                croppedImageDataInput.value = base64Data;
                
                // 2. Mostra o preview final
                finalPreviewImage.src = base64Data;
                finalPreviewContainer.style.display = 'block';
                
                // 3. Finaliza a interação
                fileInput.value = '';
                cropper.destroy();
                previewContainer.classList.add('d-none');
                
                Swal.fire({
                    icon: 'success',
                    title: 'Foto Pronta!',
                    text: 'A imagem foi recortada e está pronta para o upload.',
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 3000
                });
            }
        });
        
        // Evento de Cancelar Recorte
        cancelCropButton.addEventListener('click', () => {
            if (cropper) {
                cropper.destroy();
            }
            fileInput.value = ''; // Limpa o input file
            previewContainer.classList.add('d-none');
            croppedImageDataInput.value = '';
            finalPreviewContainer.style.display = 'none';
            
            // Reexibe a foto atual (se estiver no form_edit)
            if (currentPhoto) {
                currentPhoto.style.display = 'block';
            }
        });
    }
});
</script>
</body>
</html>