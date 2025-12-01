<footer class="mt-5 py-4" 
        style="background-color:#ffffff; color:#000000; box-shadow: 0 -2px 4px rgba(0,0,0,0.08);">
    <div class="container">
        <div class="row">
            <div class="col-md-6">
                <h5>🛡️ Portal de Integridade</h5>
                <p class="mb-0">
                    Promovendo transparência e integridade na Secretaria XYZ.
                </p>
                <p class="mb-0">
                    Contato: <a href="#" onclick="document.getElementById('faleConoscoModal').style.display='block';return false;">emaildasuaugi@sp.gov.br</a> - (11) 1234-5678
                </p>
            </div>
            <div class="col-md-6 text-md-end">
                <p class="mb-0">
                    © Nome do seu Setor
                </p>
                <p class="mb-0">
                    Nome da Sua Coordenadoria
                </p>
                <p class="mb-0">
                    Nome da Sua Subsecretaria
                </p>
                <p class="mb-0"><small><!-- Área Administrativa removida --></small></p>
            </div>
        </div>
    </div>
</footer>



    <!-- Bootstrap JS -->
    <script src="/public/assets/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script>
        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth'
                    });
                }
            });
        });
        
        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                if (alert.classList.contains('alert-dismissible')) {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                }
            });
        }, 5000);
    </script>

<!-- Modal Fale Conosco -->
<div id="faleConoscoModal" 
     style="display:none;position:fixed;top:0;left:0;width:100vw;height:100vh;background:rgba(0,0,0,0.5);z-index:9999;">
    <div style="display:flex;align-items:center;justify-content:center;height:100vh;">
        <div style="background:#fff;padding:32px 40px;border-radius:12px;box-shadow:0 4px 24px rgba(0,0,0,0.12);
                    position:relative;max-width:500px;width:100%;">
            
            <!-- Botão fechar -->
            <span style="position:absolute;top:12px;right:16px;cursor:pointer;font-size:28px;color:#2563eb;"
                  onclick="document.getElementById('faleConoscoModal').style.display='none';">&times;</span>
            
            <!-- Título -->
            <h2 style="color:#1e40af;font-weight:600;margin-bottom:24px;text-align:center">
                <i class="fas fa-envelope me-2"></i> Fale Conosco
            </h2>
            
            <!-- Formulário -->
            <form method="post" action="/public/fale_conosco.php" id="faleConoscoForm">
                
                <div class="mb-3">
                    <label for="nome" class="form-label">Nome:</label>
                    <input type="text" name="nome" id="nome" class="form-control" required>
                </div>
                
                <div class="mb-3">
                    <label for="email" class="form-label">E-mail:</label>
                    <input type="email" name="email" id="email" class="form-control" required>
                </div>
                
                <div class="mb-3">
                    <label for="mensagem" class="form-label">Mensagem:</label>
                    <textarea name="mensagem" id="mensagem" rows="4" class="form-control" required></textarea>
                </div>
                
                <button type="submit" class="btn btn-primary w-100">Enviar</button>
            </form>
            
            <!-- Mensagem de retorno -->
            <div id="faleConoscoMsg" class="sucesso mt-3" style="display:none;text-align:center;"></div>
        </div>
    </div>
</div>

<script>
// Exibe mensagem de confirmação se enviada via GET
if(window.location.search.includes('fale_enviado=1')){
    document.getElementById('faleConoscoModal').style.display='block';
    document.getElementById('faleConoscoMsg').style.display='block';
    document.getElementById('faleConoscoMsg').innerText = 'Mensagem enviada com sucesso!';
    document.getElementById('faleConoscoForm').style.display='none';
}
</script>
</body>
</html>

