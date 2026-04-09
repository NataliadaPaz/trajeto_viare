<?php
// ARQUIVO: /destino_certo/includes/footer.php
// Rodapé comum a todas as páginas
?>
    <footer role="contentinfo" class="site-footer">
        <div class="footer-content">
            <div class="footer-info">
                <p><?php echo htmlspecialchars($rodape_texto ?? '© 2025 Destino Certo Turismo. Todos os direitos reservados.'); ?></p>
                <?php if (!empty($configuracoes['contato_email'])): ?>
                    <p>Email: <?php echo htmlspecialchars($configuracoes['contato_email']); ?></p>
                <?php endif; ?>
                <?php if (!empty($configuracoes['contato_telefone'])): ?>
                    <p>Telefone: <?php echo htmlspecialchars($configuracoes['contato_telefone']); ?></p>
                <?php endif; ?>
            </div>
            <div class="footer-social">
                <?php if (!empty($configuracoes['redes_instagram'])): ?>
                    <a href="<?php echo htmlspecialchars($configuracoes['redes_instagram']); ?>" target="_blank" rel="noopener noreferrer" aria-label="Instagram">Instagram</a>
                <?php endif; ?>
                <?php if (!empty($configuracoes['redes_facebook'])): ?>
                    <a href="<?php echo htmlspecialchars($configuracoes['redes_facebook']); ?>" target="_blank" rel="noopener noreferrer" aria-label="Facebook">Facebook</a>
                <?php endif; ?>
                <?php if (!empty($configuracoes['contato_whatsapp'])): ?>
                    <a href="https://wa.me/<?php echo htmlspecialchars($configuracoes['contato_whatsapp']); ?>" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp">WhatsApp</a>
                <?php endif; ?>
            </div>
        </div>
    </footer>
    <script src="/destino_certo/assets/js/acessibilidade.js"></script>
</body>
</html>
