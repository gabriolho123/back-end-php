<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Database\Connection;
use PDO;

class ServicoController extends BaseController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Connection::get();
    }

    public function index(): void
    {
        $stmt = $this->db->query('SELECT * FROM servicos ORDER BY id');
        $this->json($stmt->fetchAll());
    }

    public function store(): void
    {
        $data = $this->getInput();
        $errors = $this->validateRequired($data, ['preco']);
        if ($errors) {
            $this->json(['erro' => $errors], 400);
            return;
        }

        $descricao = $data['descricao'] ?? null;
        $preco = (float) $data['preco'];

        if ($preco < 0) {
            $this->json(['erro' => 'Preço deve ser positivo'], 400);
            return;
        }

        $stmt = $this->db->prepare('INSERT INTO servicos (descricao, preco) VALUES (?, ?) RETURNING *');
        $stmt->execute([$descricao, $preco]);
        $this->json($stmt->fetch(), 201);
    }

    public function show(string $id): void
    {
        $servico = $this->findOrFail('servicos', (int) $id);
        $this->json($servico);
    }

    public function update(string $id): void
    {
        $servico = $this->findOrFail('servicos', (int) $id);
        $data = $this->getInput();

        $descricao = array_key_exists('descricao', $data) ? $data['descricao'] : $servico['descricao'];
        $preco = array_key_exists('preco', $data) ? (float) $data['preco'] : (float) $servico['preco'];

        $stmt = $this->db->prepare('UPDATE servicos SET descricao = ?, preco = ? WHERE id = ? RETURNING *');
        $stmt->execute([$descricao, $preco, $id]);
        $this->json($stmt->fetch());
    }

    public function destroy(string $id): void
    {
        $this->findOrFail('servicos', (int) $id);
        $this->db->prepare('DELETE FROM servicos WHERE id = ?')->execute([$id]);
        $this->json(null, 204);
    }

    private function findOrFail(string $table, int $id): array
    {
        $stmt = $this->db->prepare("SELECT * FROM {$table} WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            $this->json(['erro' => 'Recurso não encontrado'], 404);
            exit;
        }
        return $row;
    }
}
