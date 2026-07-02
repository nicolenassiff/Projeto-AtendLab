<?php

class DashboardController
{
    private PDO $pdo;

    public function __construct()
    {
        require __DIR__ . '/../../config/database.php';
        $this->pdo = $pdo;
    }

    private function json(array $dados, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    }

    public function resumo(): void
    {
        try {
            $totalPessoas = (int) $this->pdo
                ->query("SELECT COUNT(*) FROM pessoas WHERE status_pessoas = 'ativo'")
                ->fetchColumn();

            $totalTipos = (int) $this->pdo
                ->query("SELECT COUNT(*) FROM tipos_atendimentos WHERE status = 'ativo'")
                ->fetchColumn();

            $totalAtendimentos = (int) $this->pdo
                ->query('SELECT COUNT(*) FROM atendimentos')
                ->fetchColumn();

            $perfil = $_SESSION['usuario']['perfil'] ?? 'aluno';
            $usuarioLogadoId = $_SESSION['usuario']['id'] ?? null;

            // Aluno só vê os atendimentos da própria pessoa vinculada;
            // atendente só vê os atendimentos pelos quais é responsável; admin vê tudo.
            $filtroPerfil = '';
            if ($perfil === 'aluno') {
                $filtroPerfil = ' AND p.usuario_id = :usuario_logado_id';
            } elseif ($perfil === 'atendente') {
                $filtroPerfil = ' AND a.usuario_id = :usuario_logado_id';
            }

            $sql = 'SELECT a.id_atendimentos, p.nome_pessoas AS pessoa_nome,
                           t.nome AS tipo_nome,
                           u.nome AS responsavel_nome,
                           a.descricao, a.status,
                           a.data_atendimento, a.hora_atendimento,
                           a.observacao_final
                    FROM atendimentos a
                    INNER JOIN pessoas p ON p.id_pessoas = a.pessoa_id
                    INNER JOIN tipos_atendimentos t ON t.id_tiposatendimentos = a.tipo_atendimento_id
                    INNER JOIN usuarios u ON u.id = a.usuario_id
                    WHERE a.data_atendimento < CURDATE()'
                    . $filtroPerfil .
                    ' ORDER BY a.data_atendimento DESC, a.hora_atendimento DESC
                    LIMIT 5';

            $stmtRecentes = $this->pdo->prepare($sql);
            if ($filtroPerfil !== '') {
                $stmtRecentes->bindValue(':usuario_logado_id', $usuarioLogadoId, PDO::PARAM_INT);
            }
            $stmtRecentes->execute();
            $recentes = $stmtRecentes->fetchAll(PDO::FETCH_ASSOC);

            $sqlProximos = 'SELECT a.id_atendimentos, p.nome_pessoas AS pessoa_nome,
                                   t.nome AS tipo_nome,
                                   u.nome AS responsavel_nome,
                                   a.status,
                                   a.data_atendimento, a.hora_atendimento
                            FROM atendimentos a
                            INNER JOIN pessoas p ON p.id_pessoas = a.pessoa_id
                            INNER JOIN tipos_atendimentos t ON t.id_tiposatendimentos = a.tipo_atendimento_id
                            INNER JOIN usuarios u ON u.id = a.usuario_id
                            WHERE a.data_atendimento BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)'
                            . $filtroPerfil .
                            ' ORDER BY a.data_atendimento ASC, a.hora_atendimento ASC';

            $stmtProximos = $this->pdo->prepare($sqlProximos);
            if ($filtroPerfil !== '') {
                $stmtProximos->bindValue(':usuario_logado_id', $usuarioLogadoId, PDO::PARAM_INT);
            }
            $stmtProximos->execute();
            $proximos = $stmtProximos->fetchAll(PDO::FETCH_ASSOC);

            $this->json([
                'indicadores' => [
                    'total_pessoas' => $totalPessoas,
                    'total_tipos' => $totalTipos,
                    'total_atendimentos' => $totalAtendimentos,
                ],
                'atendimentos_recentes' => $recentes,
                'proximos_atendimentos' => $proximos,
            ]);
        } catch (PDOException $e) {
            $this->json(['erro' => 'Não foi possível carregar o resumo do dashboard.'], 400);
        }
    }
}
