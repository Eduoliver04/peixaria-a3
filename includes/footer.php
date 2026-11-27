</main>

<footer class="text-center text-body-secondary small py-4">
    <?= e(APP_NOME) ?> · Trabalho A3 · <?= date('Y') ?>
</footer>

<!-- Modal de confirmação de exclusão (reutilizado em todas as listagens) -->
<div class="modal fade" id="modalExcluir" tabindex="-1" aria-labelledby="modalExcluirTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" class="modal-content" id="formExcluir">
            <?= csrfCampo() ?>
            <div class="modal-header">
                <h5 class="modal-title" id="modalExcluirTitulo"><i class="bi bi-exclamation-triangle text-danger me-2"></i>Confirmar exclusão</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body">
                Deseja realmente excluir <strong id="modalExcluirNome"></strong>? Esta ação não pode ser desfeita.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-danger"><i class="bi bi-trash me-1"></i>Excluir</button>
            </div>
        </form>
    </div>
</div>

<script src="<?= url('/assets/vendor/bootstrap/js/bootstrap.bundle.min.js') ?>"></script>
<script>
// Preenche o modal de exclusão com a ação e o nome do registro clicado
document.getElementById('modalExcluir')?.addEventListener('show.bs.modal', function (evento) {
    const botao = evento.relatedTarget;
    document.getElementById('formExcluir').action = botao.dataset.acao;
    document.getElementById('modalExcluirNome').textContent = botao.dataset.nome;
});
</script>
</body>
</html>
