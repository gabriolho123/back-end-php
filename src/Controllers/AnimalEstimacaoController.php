<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Database\Connection;
use PDO;

class AnimalEstimacaoController extends BaseController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Connection::get();
    }

    public function index(): void
    {
        $stmt = $this->db->query('
            SELECT a.*, 
                   json_build_object(\'id\', c.id, \'nome\', c.nome) as cliente,
                   json_build_object(\'id\', r.id, \'nome\', r.nome, \'especie\', r.especie) as raca
            FROM animais_estimacao a
            LEFT JOIN clientes c ON c.id = a.cliente_id
            LEFT JOIN racas r ON r.id = a.raca_id
            ORDER BY a.id
        ');
        $animais = $stmt->fetchAll();
        $this->json($animais);
    }

    public function store(): void
    {
        $data = $this->getInput();
        $errors = $this->validateRequired($data, ['nome']);
        if ($errors) {
            $this->json(['erro' => $errors], 400);
            return;
        }

        $clienteId = !empty($data['cliente_id']) ? (int) $data['cliente_id'] : null;
        $racaId = !empty($data['raca_id']) ? (int) $data['raca_id'] : null;

        if ($clienteId && !$this->exists('clientes', $clienteId)) {
            $this->json(['erro' => 'Cliente não encontrado'], 400);
            return;
        }
        if ($racaId && !$this->exists('racas', $racaId)) {
            $this->json(['erro' => 'Raça não encontrada'], 400);
            return;
        }

        $stmt = $this->db->prepare('INSERT INTO animais_estimacao (nome, cliente_id, raca_id) VALUES (?, ?, ?) RETURNING *');
        $stmt->execute([$data['nome'], $clienteId, $racaId]);
        $animal = $stmt->fetch();
        $this->loadRelations($animal);
        $this->json($animal, 201);
    }

    public function show(string $id): void
    {
        $animal = $this->findOrFail('animais_estimacao', (int) $id);
        $this->loadRelations($animal);
        $stmt = $this->db->prepare('SELECT * FROM agendamentos WHERE animal_id = ?');
        $stmt->execute([$id]);
        $animal['agendamentos'] = $stmt->fetchAll();
        $this->json($animal);
    }

    public function update(string $id): void
    {
        $animal = $this->findOrFail('animais_estimacao', (int) $id);
        $data = $this->getInput();

        $nome = $data['nome'] ?? $animal['nome'];
        $clienteId = array_key_exists('cliente_id', $data) ? ($data['cliente_id'] ?: null) : $animal['cliente_id'];
        $racaId = array_key_exists('raca_id', $data) ? ($data['raca_id'] ?: null) : $animal['raca_id'];

        $stmt = $this->db->prepare('UPDATE animais_estimacao SET nome = ?, cliente_id = ?, raca_id = ? WHERE id = ? RETURNING *');
        $stmt->execute([$nome, $clienteId, $racaId, $id]);
        $animal = $stmt->fetch();
        $this->loadRelations($animal);
        $this->json($animal);
    }

    public function destroy(string $id): void
    {
        $this->findOrFail('animais_estimacao', (int) $id);
        $this->db->prepare('DELETE FROM animais_estimacao WHERE id = ?')->execute([$id]);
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

    private function exists(string $table, int $id): bool
    {
        $stmt = $this->db->prepare("SELECT 1 FROM {$table} WHERE id = ?");
        $stmt->execute([$id]);
        return (bool) $stmt->fetch();
    }

    private function loadRelations(array &$animal): void
    {
        if (!empty($animal['cliente_id'])) {
            $stmt = $this->db->prepare('SELECT id, nome, cpf, telefone FROM clientes WHERE id = ?');
            $stmt->execute([$animal['cliente_id']]);
            $animal['cliente'] = $stmt->fetch();
        } else {
            $animal['cliente'] = null;
        }
        if (!empty($animal['raca_id'])) {
            $stmt = $this->db->prepare('SELECT id, nome, especie FROM racas WHERE id = ?');
            $stmt->execute([$animal['raca_id']]);
            $animal['raca'] = $stmt->fetch();
        } else {
            $animal['raca'] = null;
        }
    }
}
