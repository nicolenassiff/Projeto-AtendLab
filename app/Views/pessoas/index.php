<?php
$tituloPagina = 'Pessoas atendidas';
require __DIR__ . '/../layouts/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1">Pessoas atendidas</h1>
        <p class="text-secondary mb-0">Cadastro, edição e vinculação de usuários.</p>
    </div>
    <?php if (($_SESSION['usuario']['perfil'] ?? '') === 'admin'): ?>
    <button class="btn btn-success" type="button" onclick="novaPessoa()">
        <i class="bi bi-plus-lg"></i> Nova pessoa
    </button>
    <?php endif; ?>
</div>

<div id="alerta"></div>

<div class="card border-0 shadow-sm mb-4 d-none" id="cardFormulario">
    <div class="card-body">
        <h2 class="h5" id="tituloFormulario">Nova pessoa</h2>
        <form id="formPessoa">
            <input type="hidden" name="id" id="pessoaId">
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label">Nome *</label><input class="form-control" name="nome" required></div>
                <div class="col-md-3"><label class="form-label">Documento *</label><input class="form-control" name="documento" required></div>
                <div class="col-md-3"><label class="form-label">Telefone</label><input class="form-control" name="telefone"></div>
                <div class="col-md-6"><label class="form-label">E-mail *</label><input class="form-control" type="email" name="email" required></div>
                <div class="col-md-3"><label class="form-label">Curso</label><input class="form-control" name="curso"></div>
                <div class="col-md-3"><label class="form-label">Período</label><input class="form-control" name="periodo"></div>
                
                <div class="col-md-6">
                    <label class="form-label">Usuário Relacionado</label>
                    <select class="form-select" name="usuario_id" id="selectUsuario">
                        <option value="">Selecione um usuário...</option>
                    </select>
                </div>
                <div class="col-md-6"><label class="form-label">Status</label>
                    <select class="form-select" name="status">
                        <option value="ativo">Ativo</option>
                        <option value="inativo">Inativo</option>
                    </select>
                </div>
                <div class="col-12"><label class="form-label">Observações</label><textarea class="form-control" name="observacoes" rows="2"></textarea></div>
            </div>
            <div class="d-flex gap-2 mt-3">
                <button class="btn btn-success" type="submit">Salvar</button>
                <button class="btn btn-outline-secondary" type="button" onclick="fecharFormulario()">Cancelar</button>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Nome</th>
                    <th>Documento</th>
                    <th>E-mail</th>
                    <th>Usuário</th>
                    <th>Status</th>
                    <th class="text-end">Ações</th>
                </tr>
            </thead>
            <tbody id="tabelaPessoas">
                <tr><td colspan="6" class="text-center py-4">Carregando...</td></tr>
            </tbody>
        </table>
    </div>
</div>

<script>
    const formPessoa = document.getElementById('formPessoa');
    const cardFormulario = document.getElementById('cardFormulario');

    async function carregarUsuariosParaSelect() {
        try {
            const usuarios = AtendeLabApi.toList(await AtendeLabApi.get('usuarios', 'listar'));
            const select = document.getElementById('selectUsuario');
            select.innerHTML = '<option value="">Selecione um usuário...</option>' + 
                usuarios.map(u => `<option value="${u.id}">${AtendeLabApi.escape(u.nome)}</option>`).join('');
        } catch (e) { console.error('Erro ao carregar usuários', e); }
    }

    function abrirFormulario() {
        cardFormulario.classList.remove('d-none');
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function fecharFormulario() {
        cardFormulario.classList.add('d-none');
        formPessoa.reset();
        document.getElementById('pessoaId').value = '';
    }

    async function novaPessoa() {
        await carregarUsuariosParaSelect();
        fecharFormulario();
        document.getElementById('tituloFormulario').textContent = 'Nova pessoa';
        abrirFormulario();
    }

    function botoesAcaoPessoa(p) {
        if (typeof perfilUsuario === 'undefined' || perfilUsuario !== 'admin') return '-';
        const botaoStatus = p.status === 'ativo'
            ? `<button class="btn btn-sm btn-outline-danger" onclick="inativarPessoa(${Number(p.id)})">Inativar</button>`
            : `<button class="btn btn-sm btn-outline-success" onclick="reativarPessoa(${Number(p.id)})">Reativar</button>`;
        return `<button class="btn btn-sm btn-outline-secondary me-1" onclick="editarPessoa(${Number(p.id)})">Editar</button>${botaoStatus}`;
    }

    async function carregarPessoas() {
        try {
            const dados = AtendeLabApi.toList(await AtendeLabApi.get('pessoas', 'listar'));
            const tbody = document.getElementById('tabelaPessoas');
            if (!dados.length) {
                tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4">Nenhuma pessoa cadastrada.</td></tr>';
                return;
            }
            tbody.innerHTML = dados.map(p => `<tr>
            <td>${AtendeLabApi.escape(p.nome)}</td>
            <td>${AtendeLabApi.escape(p.documento)}</td>
            <td>${AtendeLabApi.escape(p.email)}</td>
            <td>${AtendeLabApi.escape(p.usuario_relacionado || 'Nenhum')}</td>
            <td><span class="badge ${p.status === 'ativo' ? 'text-bg-success' : 'text-bg-secondary'}">${AtendeLabApi.escape(p.status)}</span></td>
            <td class="text-end">${botoesAcaoPessoa(p)}</td>
        </tr>`).join('');
        } catch (error) { AtendeLabApi.showAlert('alerta', error.message, 'danger'); }
    }

    async function editarPessoa(id) {
        try {
            await carregarUsuariosParaSelect();
            const p = AtendeLabApi.toObject(await AtendeLabApi.get('pessoas', 'buscar', { id }));
            abrirFormulario();
            document.getElementById('tituloFormulario').textContent = 'Editar pessoa';
            document.getElementById('pessoaId').value = p.id ?? '';
            for (const [key, value] of Object.entries(p)) {
                const field = formPessoa.elements.namedItem(key);
                if (field) field.value = value ?? '';
            }
        } catch (error) { AtendeLabApi.showAlert('alerta', error.message, 'danger'); }
    }

    formPessoa.addEventListener('submit', async event => {
        event.preventDefault();
        const id = document.getElementById('pessoaId').value;
        try {
            await AtendeLabApi.post('pessoas', id ? 'atualizar' : 'criar', new FormData(formPessoa));
            AtendeLabApi.showAlert('alerta', id ? 'Pessoa atualizada com sucesso.' : 'Pessoa cadastrada com sucesso.');
            fecharFormulario(); await carregarPessoas();
        } catch (error) { AtendeLabApi.showAlert('alerta', error.message, 'danger'); }
    });

    async function inativarPessoa(id) {
        if (!confirm('Deseja inativar esta pessoa?')) return;
        try {
            await AtendeLabApi.post('pessoas', 'inativar', { id });
            await carregarPessoas();
        } catch (error) { AtendeLabApi.showAlert('alerta', error.message, 'danger'); }
    }

    async function reativarPessoa(id) {
        if (!confirm('Deseja reativar esta pessoa?')) return;
        try {
            await AtendeLabApi.post('pessoas', 'reativar', { id });
            await carregarPessoas();
        } catch (error) { AtendeLabApi.showAlert('alerta', error.message, 'danger'); }
    }

    document.addEventListener('DOMContentLoaded', carregarPessoas);
</script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>