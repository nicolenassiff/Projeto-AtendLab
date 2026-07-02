<?php
$tituloPagina = 'Dashboard';
require_once __DIR__ . '/../layouts/header.php';

$isAluno = (isset($_SESSION['usuario']['perfil']) && $_SESSION['usuario']['perfil'] === 'aluno');
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1">Dashboard</h1>
    </div>
</div>

<div class="row g-3 mb-4">
    <?php if (!$isAluno): ?>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-secondary small">Pessoas cadastradas</div>
                    <div class="display-6 fw-semibold" id="totalPessoas">-</div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-secondary small">Tipos de atendimento</div>
                    <div class="display-6 fw-semibold" id="totalTipos">-</div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-secondary small">Atendimentos registrados</div>
                    <div class="display-6 fw-semibold" id="totalAtendimentos">-</div>
                </div>
            </div>
        </div>
        
    <?php endif; ?>

</div>

<?php if (!$isAluno): ?>
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <h2 class="h5">Acesso rápido</h2>
            <p class="text-secondary">Use os módulos abaixo para cadastrar e consultar dados reais do banco.</p>
            
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-success" href="<?= $baseUrl ?>?controller=frontend&action=pessoas">Gerenciar pessoas</a>
                <a class="btn btn-outline-success" href="<?= $baseUrl ?>?controller=frontend&action=tipos">Gerenciar tipos</a>
                <a class="btn btn-outline-success" href="<?= $baseUrl ?>?controller=frontend&action=usuarios">Gerenciar usuários</a>
                <a class="btn btn-outline-success" href="<?= $baseUrl ?>?controller=frontend&action=atendimentos">Registrar atendimentos</a>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <h2 class="h5 mb-1">Próximos atendimentos</h2>
        <p class="text-secondary">Atendimentos agendados para os próximos 7 dias.</p>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Data</th>
                        <th>Hora</th>
                        <th>Pessoa</th>
                        <th>Tipo</th>
                        <th>Responsável</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody id="tabelaProximosAtendimentos">
                    <tr>
                        <td colspan="6" class="text-center py-4">Carregando...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <h2 class="h5 mb-1">Últimos atendimentos</h2>
        <p class="text-secondary">Os últimos 5 atendimentos realizados.</p>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Data</th>
                        <th>Hora</th>
                        <th>Pessoa</th>
                        <th>Tipo</th>
                        <th>Responsável</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody id="tabelaUltimosAtendimentos">
                    <tr>
                        <td colspan="6" class="text-center py-4">Carregando...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function classeStatusAtendimento(status) {
    if (status === 'concluido') return 'bg-success';
    if (status === 'em_andamento') return 'bg-warning text-dark';
    return 'bg-info text-dark';
}

function renderizarTabelaAtendimentos(idTabela, lista, mensagemVazia) {
    const tbody = document.getElementById(idTabela);
    if (!tbody) return;

    if (!lista.length) {
        tbody.innerHTML = `<tr><td colspan="6" class="text-center py-4 text-muted">${mensagemVazia}</td></tr>`;
        return;
    }

    tbody.innerHTML = lista.map(a => {
        const dataFormatada = a.data_atendimento ? a.data_atendimento.split('-').reverse().join('/') : '';
        return `
            <tr>
                <td>${AtendeLabApi.escape(dataFormatada)}</td>
                <td>${AtendeLabApi.escape(a.hora_atendimento ?? '')}</td>
                <td>${AtendeLabApi.escape(a.pessoa_nome ?? '')}</td>
                <td>${AtendeLabApi.escape(a.tipo_nome ?? '')}</td>
                <td>${AtendeLabApi.escape(a.responsavel_nome ?? '')}</td>
                <td><span class="badge ${classeStatusAtendimento(a.status)}">${AtendeLabApi.escape(a.status ?? '')}</span></td>
            </tr>
        `;
    }).join('');
}

document.addEventListener('DOMContentLoaded', async () => {
    const elPessoas = document.getElementById('totalPessoas');
    const elTipos = document.getElementById('totalTipos');
    const elAtendimentos = document.getElementById('totalAtendimentos');
    const tabelaProximos = document.getElementById('tabelaProximosAtendimentos');
    const tabelaUltimos = document.getElementById('tabelaUltimosAtendimentos');

    try {
        const resposta = await AtendeLabApi.get('dashboard', 'resumo');
        const indicadores = resposta.indicadores ?? {};

        if (elPessoas) elPessoas.textContent = indicadores.total_pessoas ?? '-';
        if (elTipos) elTipos.textContent = indicadores.total_tipos ?? '-';
        if (elAtendimentos) elAtendimentos.textContent = indicadores.total_atendimentos ?? '-';

        renderizarTabelaAtendimentos('tabelaProximosAtendimentos', resposta.proximos_atendimentos ?? [], 'Nenhum atendimento agendado para os próximos 7 dias.');
        renderizarTabelaAtendimentos('tabelaUltimosAtendimentos', resposta.atendimentos_recentes ?? [], 'Nenhum atendimento registrado ainda.');
    } catch (error) {
        [elPessoas, elTipos, elAtendimentos].forEach((element) => {
            if (!element) return;
            element.textContent = '!';
            element.title = error.message;
        });

        [tabelaProximos, tabelaUltimos].forEach((tabela) => {
            if (!tabela) return;
            tabela.innerHTML = `<tr><td colspan="6" class="text-center py-4 text-danger">${AtendeLabApi.escape(error.message)}</td></tr>`;
        });
    }
});
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>