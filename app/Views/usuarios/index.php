<?php
$tituloPagina = 'Gerenciar Usuários';
require __DIR__ . '/../layouts/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Usuários do Sistema</h1>
        <p class="text-secondary mb-0">Cadastro e edição de usuários.</p>
    </div>
    <button class="btn btn-success" type="button" onclick="abrirModalUsuario()">
        <i class="bi bi-plus-lg"></i> Novo Usuário
    </button>
</div>

<div id="alerta"></div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Nome</th>
                    <th>E-mail</th>
                    <th>Perfil</th>
                    <th>Status</th>
                    <th class="text-end">Ações</th>
                </tr>
            </thead>
            <tbody id="tabelaUsuarios"></tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="modalUsuario" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" id="formUsuario">
            <div class="modal-header">
                <h5 class="modal-title" id="tituloModalUsuario">Novo Usuário</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="userId">
                <div class="mb-3"><label>Nome</label><input class="form-control" name="nome" required></div>
                <div class="mb-3"><label>E-mail</label><input class="form-control" type="email" name="email" required></div>
                <div class="mb-3" id="grupoSenha">
                    <label>Senha</label>
                    <input class="form-control" type="password" name="senha" id="inputSenha">
                </div>
                <div class="mb-3">
                    <label>Perfil</label>
                    <select class="form-select" name="perfil">
                        <option value="atendente">Atendente</option>
                        <option value="admin">Administrador</option>
                        <option value="aluno">Aluno</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label>Status</label>
                    <select class="form-select" name="status">
                        <option value="ativo">Ativo</option>
                        <option value="inativo">Inativo</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary">Salvar</button>
            </div>
        </form>
    </div>
</div>

<script>
    const formUsuario   = document.getElementById('formUsuario');
    const modal         = new bootstrap.Modal(document.getElementById('modalUsuario'));
    const inputSenha    = document.getElementById('inputSenha');
    const grupoSenha    = document.getElementById('grupoSenha');
    const tituloModal   = document.getElementById('tituloModalUsuario');
    const tabelaUsuarios = document.getElementById('tabelaUsuarios');

    function abrirModalUsuario() {
        formUsuario.reset();
        document.getElementById('userId').value = '';
        grupoSenha.classList.remove('d-none');
        inputSenha.required = true;
        tituloModal.textContent = 'Novo Usuário';
        modal.show();
    }

    async function editarUsuario(id) {
        try {
            const usuario = AtendeLabApi.toObject(await AtendeLabApi.get('usuarios', 'buscar', { id }));

            formUsuario.reset();
            document.getElementById('userId').value = usuario.id ?? '';
            formUsuario.nome.value   = usuario.nome ?? '';
            formUsuario.email.value  = usuario.email ?? '';
            formUsuario.perfil.value = usuario.perfil ?? 'atendente';
            formUsuario.status.value = usuario.status ?? 'ativo';

            grupoSenha.classList.add('d-none');
            inputSenha.required = false;

            tituloModal.textContent = 'Editar Usuário';
            modal.show();
        } catch (err) {
            AtendeLabApi.showAlert('alerta', err.message, 'danger');
        }
    }

    async function inativarUsuario(id, nome) {
        if (!confirm(`Deseja realmente inativar o usuário "${nome}"?`)) {
            return;
        }

        try {
            await AtendeLabApi.post('usuarios', 'inativar', { id });
            AtendeLabApi.showAlert('alerta', 'Usuário inativado com sucesso!');
            carregarUsuarios();
        } catch (err) {
            AtendeLabApi.showAlert('alerta', err.message, 'danger');
        }
    }

    async function reativarUsuario(id, nome) {
        if (!confirm(`Deseja realmente reativar o usuário "${nome}"?`)) {
            return;
        }

        try {
            await AtendeLabApi.post('usuarios', 'reativar', { id });
            AtendeLabApi.showAlert('alerta', 'Usuário reativado com sucesso!');
            carregarUsuarios();
        } catch (err) {
            AtendeLabApi.showAlert('alerta', err.message, 'danger');
        }
    }

    async function carregarUsuarios() {
        tabelaUsuarios.innerHTML = '<tr><td colspan="5" class="text-center text-muted">Carregando...</td></tr>';

        try {
            const usuarios = AtendeLabApi.toList(await AtendeLabApi.get('usuarios', 'listar', { todos: 1 }));

            if (!usuarios.length) {
                tabelaUsuarios.innerHTML = '<tr><td colspan="5" class="text-center text-muted">Nenhum usuário encontrado.</td></tr>';
                return;
            }

            tabelaUsuarios.innerHTML = usuarios.map(u => {
                const nome    = AtendeLabApi.escape(u.nome);
                const email   = AtendeLabApi.escape(u.email ?? '-');
                const perfil  = AtendeLabApi.escape(u.perfil ?? '-');
                const status  = AtendeLabApi.escape(u.status ?? '-');
                const classeStatus = u.status === 'ativo' ? 'bg-success' : 'bg-secondary';
                const btnStatus = u.status === 'ativo'
                    ? `<button class="btn btn-sm btn-outline-danger btn-inativar" data-id="${u.id}" data-nome="${AtendeLabApi.escapeAttr(u.nome)}">Inativar</button>`
                    : `<button class="btn btn-sm btn-outline-success btn-reativar" data-id="${u.id}" data-nome="${AtendeLabApi.escapeAttr(u.nome)}">Reativar</button>`;

                return `
                    <tr>
                        <td>${nome}</td>
                        <td>${email}</td>
                        <td>${perfil}</td>
                        <td><span class="badge ${classeStatus}">${status}</span></td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-outline-secondary me-1 btn-editar" data-id="${u.id}">Editar</button>
                            ${btnStatus}
                        </td>
                    </tr>
                `;
            }).join('');
        } catch (err) {
            tabelaUsuarios.innerHTML = '<tr><td colspan="5" class="text-center text-danger">Erro ao carregar usuários.</td></tr>';
            AtendeLabApi.showAlert('alerta', err.message, 'danger');
        }
    }

    tabelaUsuarios.addEventListener('click', (e) => {
        const btnEditar = e.target.closest('.btn-editar');
        if (btnEditar) {
            editarUsuario(btnEditar.dataset.id);
            return;
        }

        const btnInativar = e.target.closest('.btn-inativar');
        if (btnInativar) {
            inativarUsuario(btnInativar.dataset.id, btnInativar.dataset.nome);
            return;
        }

        const btnReativar = e.target.closest('.btn-reativar');
        if (btnReativar) {
            reativarUsuario(btnReativar.dataset.id, btnReativar.dataset.nome);
        }
    });

    formUsuario.addEventListener('submit', async (e) => {
        e.preventDefault();

        const id = document.getElementById('userId').value;
        const action = id ? 'atualizar' : 'criar';

        try {
            await AtendeLabApi.post('usuarios', action, new FormData(formUsuario));
            modal.hide();
            AtendeLabApi.showAlert('alerta', id ? 'Usuário atualizado com sucesso!' : 'Usuário criado com sucesso!');
            carregarUsuarios();
        } catch (err) {
            AtendeLabApi.showAlert('alerta', err.message, 'danger');
        }
    });

    document.addEventListener('DOMContentLoaded', carregarUsuarios);
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
