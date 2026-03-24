<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Database\Connection;
use PDO;

class RacaController extends BaseController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Connection::get();
    }

    public function index(): void
    {
        $stmt = $this->db->query('SELECT * FROM racas ORDER BY id');
        $racas = $stmt->fetchAll();
        $this->json($racas);
    }

    public function store(): void
    {
        $data = $this->getInput();
        $errors = $this->validateRequired($data, ['nome', 'especie']);
        if ($errors) {
            $this->json(['erro' => $errors], 400);
            return;
        }

        $stmt = $this->db->prepare('INSERT INTO racas (nome, especie) VALUES (?, ?) RETURNING *');
        $stmt->execute([$data['nome'], $data['especie']]);
        $raca = $stmt->fetch();
        $this->json($raca, 201);
    }

    public function show(string $id): void
    {
        $raca = $this->findOrFail('racas', (int) $id);
        $this->json($raca);
    }

    public function update(string $id): void
    {
        $raca = $this->findOrFail('racas', (int) $id);
        $data = $this->getInput();

        $nome = $data['nome'] ?? $raca['nome'];
        $especie = $data['especie'] ?? $raca['especie'];

        $stmt = $this->db->prepare('UPDATE racas SET nome = ?, especie = ? WHERE id = ? RETURNING *');
        $stmt->execute([$nome, $especie, $id]);
        $this->json($stmt->fetch());
    }

    public function destroy(string $id): void
    {
        $this->findOrFail('racas', (int) $id);
        $this->db->prepare('DELETE FROM racas WHERE id = ?')->execute([$id]);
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
