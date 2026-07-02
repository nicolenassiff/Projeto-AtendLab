<?php
//Controller da entidade de usuários.
class UsuariosController{
    private PDO $pdo;

    public function __construct()
    {
        require __DIR__ . '/../../config/database.php';
        $this->pdo = $pdo;
    }

    private function exigirAdmin(): bool {
        if (($_SESSION['usuario']['perfil'] ?? null) !== 'admin') {
            http_response_code(403);
            echo json_encode(['erro' => 'Acesso negado: apenas administradores podem gerenciar usuários.'], JSON_UNESCAPED_UNICODE);
            return true;
        }
        return false;
    }

    public function listar(): void{
    header('Content-Type: application/json; charset=utf-8');

    $todos = filter_input(INPUT_GET, 'todos', FILTER_VALIDATE_BOOLEAN);

    $sql = 'SELECT id, nome, email, perfil, status
            FROM usuarios'
            . (!$todos ? ' WHERE status = :status' : '') .
            ' ORDER BY nome ASC';

    try {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($todos ? [] : ['status' => 'ativo']);
        $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Se o banco retornar vazio, garantimos um array vazio []
        echo json_encode($usuarios ?: [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode([]);
    }
}
    public function buscarPorID(): void{
        header('Content-Type: application/json; charset=utf-8');
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

        if (!$id){
            http_response_code(400);
            echo json_encode(['erro' => 'ID inválido.']);
            return;
        }

        $sql = 'SELECT id, nome, email, perfil, status, criado_em
                FROM usuarios
                WHERE id = :id';
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$usuario){
            http_response_code(404);
            echo json_encode(['erro' => 'Usuário não encontrado.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        echo json_encode($usuario, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }
    public function criar(): void{
        header('Content-Type: application/json; charset=utf-8');
        if ($this->exigirAdmin()) return;

        $nome = trim($_POST['nome'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $senha = $_POST['senha'] ?? '';
        $perfil = $_POST['perfil'] ?? 'atendente';
        $status = $_POST['status'] ?? 'ativo';

        if ($nome === '' || $email === '' || $senha === '') {
            http_response_code(400);
            echo json_encode(['erro' => 'Nome, e-mail e senha são obrigatórios.']);
            return;
        }

        if(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            echo json_encode(['erro' => 'E-mail inválido'], JSON_UNESCAPED_UNICODE);
            return;
        }

        if (!in_array($perfil, ['admin', 'atendente', 'aluno'], true)){
            http_response_code(400);
            echo json_encode(['erro' => 'Perfil inválido.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        if (!in_array($status, ['ativo', 'inativo'], true)) {
            http_response_code(400);
            echo json_encode(['erro' => 'Status inválido.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $senhaHash = password_hash($senha, PASSWORD_DEFAULT);

        try{
            $sql = 'INSERT INTO usuarios (nome, email, senha, perfil, status)
                    VALUES (:nome, :email, :senha, :perfil, :status)';
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':nome', $nome);
            $stmt->bindValue(':email', $email);
            $stmt->bindValue(':senha', $senhaHash);
            $stmt->bindValue(':perfil', $perfil);
            $stmt->bindValue(':status', $status);
            $stmt->execute();

            http_response_code(201);
            echo json_encode([
                'mensagem' => 'Usuário cadastrado com sucesso.',
                'id' => $this->pdo->lastInsertId()
            ], JSON_UNESCAPED_UNICODE);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['erro' => 'Erro ao cadastrar usuário', 'detalhe' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
    }
    public function atualizar(): void{

        header('Content-Type: application/json; charset=utf-8');
        if ($this->exigirAdmin()) return;

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $nome = trim($_POST['nome'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $perfil = $_POST['perfil'] ?? 'atendente';
        $status = $_POST['status'] ?? 'ativo';

        if (!$id || $nome === '' || $email === ''){
            http_response_code(400);
            echo json_encode(['erro' => 'ID, nome e e-mail são obrigatórios.']);
            return;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)){
            http_response_code(400);
            echo json_encode(['erro' => 'E-mail inválido.']);
            return;
        }

        if (!in_array($perfil, ['admin', 'atendente', 'aluno'], true)){
            http_response_code(400);
            echo json_encode(['erro' => 'Perfil inválido.']);
            return;
        }

        if (!in_array($status, ['ativo', 'inativo'], true)){
            http_response_code(400);
            echo json_encode(['erro' => 'Status inválido.']);
            return;
        }

        try {
            $sql = 'UPDATE usuarios
                    SET nome = :nome,
                        email = :email,
                        perfil = :perfil,
                        status = :status
                    WHERE id = :id';
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':nome', $nome);
            $stmt->bindValue(':email', $email);
            $stmt->bindValue(':perfil', $perfil);
            $stmt->bindValue(':status', $status);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();

            echo json_encode(['mensagem' => 'Usuário atualizado com sucesso.'], JSON_UNESCAPED_UNICODE);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['erro' => 'Erro ao atualizar usuário.']);
        }
    }

    public function inativar(): void{
        header('Content-Type: application/json; charset=utf-8');
        if ($this->exigirAdmin()) return;

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
 
        if (!$id) {
            http_response_code(400);
            echo json_encode(['erro' => 'ID inválido.']);
            return;
        }
 
        try {
            $sql  = 'UPDATE usuarios SET status = :status WHERE id = :id';
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':status', 'inativo');
            $stmt->bindValue(':id',     $id, PDO::PARAM_INT);
            $stmt->execute();
 
            echo json_encode(
                ['mensagem' => 'Usuário inativado com sucesso.'],
                JSON_UNESCAPED_UNICODE
            );
 
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['erro' => 'Erro ao inativar usuário.']);
        }
    }

    public function reativar(): void{
        header('Content-Type: application/json; charset=utf-8');
        if ($this->exigirAdmin()) return;

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

        if (!$id) {
            http_response_code(400);
            echo json_encode(['erro' => 'ID inválido.']);
            return;
        }

        try {
            $sql  = 'UPDATE usuarios SET status = :status WHERE id = :id';
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':status', 'ativo');
            $stmt->bindValue(':id',     $id, PDO::PARAM_INT);
            $stmt->execute();

            echo json_encode(
                ['mensagem' => 'Usuário reativado com sucesso.'],
                JSON_UNESCAPED_UNICODE
            );
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['erro' => 'Erro ao reativar usuário.']);
        }
    }

    public function excluir(): void{
        header('Content-type: application/json; charset=utf-8');
        if ($this->exigirAdmin()) return;

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

        if (!$id) {
            http_response_code(400);
            echo json_encode(['erro' => 'ID inválido']);
            return;
        }

        try {
            $sql = 'DELETE FROM usuarios WHERE id = :id';
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();

            echo json_encode(['mensagem' => 'Usuário excluído com sucesso.'], JSON_UNESCAPED_UNICODE);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['erro' => 'Erro ao excluir usuário']);
        }
    }
}