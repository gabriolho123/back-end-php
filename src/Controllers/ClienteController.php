<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Database\Connection;
use PDO;

class ClienteController extends BaseController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Connection::get();
    }

    public function index(): void
    {
        $stmt = $this->db->query('
            SELECT c.*, 
                   COALESCE(json_agg(json_build_object(\'id\', a.id, \'nome\', a.nome)) 
                       FILTER (WHERE a.id IS NOT NULL), \'[]\') as animais
            FROM clientes c
            LEFT JOIN animais_estimacao a ON a.cliente_id = c.id
            GROUP BY c.id
            ORDER BY c.id
        ');
        $clientes = $stmt->fetchAll();
        foreach ($clientes as &$c) {
            $c['animais'] = json_decode($c['animais'], true);
        }
        $this->json($clientes);
    }

    public function store(): void
    {
        $data = $this->getInput();
        $errors = $this->validateRequired($data, ['nome', 'cpf']);
        if ($errors) {
            $this->json(['erro' => $errors], 400);
            return;
        }

        if (strlen($data['cpf']) !== 11) {
            $this->json(['erro' => 'CPF deve ter 11 dígitos'], 400);
            return;
        }

        try {
            $stmt = $this->db->prepare('INSERT INTO clientes (nome, cpf, telefone) VALUES (?, ?, ?) RETURNING *');
            $stmt->execute([
                $data['nome'],
                $data['cpf'],
                $data['telefone'] ?? null,
            ]);
            $this->json($stmt->fetch(), 201);
        } catch (\PDOException $e) {
            if (str_contains($e->getMessage(), 'unique')) {
                $this->json(['erro' => 'CPF já cadastrado'], 409);
            } else {
                throw $e;
            }
        }
    }

    public function show(string $id): void
    {
        $cliente = $this->findOrFail('clientes', (int) $id);
        $stmt = $this->db->prepare('SELECT id, nome FROM animais_estimacao WHERE cliente_id = ?');
        $stmt->execute([$id]);
        $cliente['animais'] = $stmt->fetchAll();
        $this->json($cliente);
    }

    public function update(string $id): void
    {
        $cliente = $this->findOrFail('clientes', (int) $id);
        $data = $this->getInput();

        $nome = $data['nome'] ?? $cliente['nome'];
        $cpf = $data['cpf'] ?? $cliente['cpf'];
        $telefone = array_key_exists('telefone', $data) ? $data['telefone'] : $cliente['telefone'];

        try {
            $stmt = $this->db->prepare('UPDATE clientes SET nome = ?, cpf = ?, telefone = ? WHERE id = ? RETURNING *');
            $stmt->execute([$nome, $cpf, $telefone, $id]);
            $this->json($stmt->fetch());
        } catch (\PDOException $e) {
            if (str_contains($e->getMessage(), 'unique')) {
                $this->json(['erro' => 'CPF já cadastrado'], 409);
            } else {
                throw $e;
            }
        }
    }

    public function destroy(string $id): void
    {
        $this->findOrFail('clientes', (int) $id);
        $this->db->prepare('DELETE FROM clientes WHERE id = ?')->execute([$id]);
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
