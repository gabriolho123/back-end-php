<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Database\Connection;
use PDO;

class AgendamentoController extends BaseController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Connection::get();
    }

    public function index(): void
    {
        $stmt = $this->db->query('
            SELECT ag.*, 
                   json_build_object(\'id\', a.id, \'nome\', a.nome) as animal,
                   COALESCE(
                       (SELECT json_agg(json_build_object(\'id\', s.id, \'descricao\', s.descricao, \'preco\', s.preco))
                        FROM itens_agendamento ia
                        JOIN servicos s ON s.id = ia.servico_id
                        WHERE ia.agendamento_id = ag.id),
                       \'[]\'
                   ) as servicos
            FROM agendamentos ag
            LEFT JOIN animais_estimacao a ON a.id = ag.animal_id
            ORDER BY ag.id
        ');
        $agendamentos = $stmt->fetchAll();
        foreach ($agendamentos as &$ag) {
            $ag['servicos'] = json_decode($ag['servicos'], true);
        }
        $this->json($agendamentos);
    }

    public function store(): void
    {
        $data = $this->getInput();
        $errors = $this->validateRequired($data, ['data_hora', 'animal_id']);
        if ($errors) {
            $this->json(['erro' => $errors], 400);
            return;
        }

        $animalId = (int) $data['animal_id'];
        if (!$this->exists('animais_estimacao', $animalId)) {
            $this->json(['erro' => 'Animal não encontrado'], 400);
            return;
        }

        $stmt = $this->db->prepare('INSERT INTO agendamentos (data_hora, animal_id) VALUES (?, ?) RETURNING *');
        $stmt->execute([$data['data_hora'], $animalId]);
        $agendamento = $stmt->fetch();

        $servicos = $data['servicos'] ?? [];
        if (is_array($servicos) && !empty($servicos)) {
            $insertStmt = $this->db->prepare('INSERT INTO itens_agendamento (agendamento_id, servico_id) VALUES (?, ?)');
            foreach ($servicos as $servicoId) {
                $servicoId = (int) $servicoId;
                if ($this->exists('servicos', $servicoId)) {
                    $insertStmt->execute([$agendamento['id'], $servicoId]);
                }
            }
        }

        $this->loadRelations($agendamento);
        $this->json($agendamento, 201);
    }

    public function show(string $id): void
    {
        $agendamento = $this->findOrFail('agendamentos', (int) $id);
        $this->loadRelations($agendamento);
        $this->json($agendamento);
    }

    public function update(string $id): void
    {
        $agendamento = $this->findOrFail('agendamentos', (int) $id);
        $data = $this->getInput();

        $dataHora = $data['data_hora'] ?? $agendamento['data_hora'];
        $animalId = $data['animal_id'] ?? $agendamento['animal_id'];

        $stmt = $this->db->prepare('UPDATE agendamentos SET data_hora = ?, animal_id = ? WHERE id = ? RETURNING *');
        $stmt->execute([$dataHora, $animalId, $id]);
        $agendamento = $stmt->fetch();

        if (array_key_exists('servicos', $data)) {
            $this->db->prepare('DELETE FROM itens_agendamento WHERE agendamento_id = ?')->execute([$id]);
            $servicos = is_array($data['servicos']) ? $data['servicos'] : [];
            if (!empty($servicos)) {
                $insertStmt = $this->db->prepare('INSERT INTO itens_agendamento (agendamento_id, servico_id) VALUES (?, ?)');
                foreach ($servicos as $servicoId) {
                    $servicoId = (int) $servicoId;
                    if ($this->exists('servicos', $servicoId)) {
                        $insertStmt->execute([$id, $servicoId]);
                    }
                }
            }
        }

        $this->loadRelations($agendamento);
        $this->json($agendamento);
    }

    public function destroy(string $id): void
    {
        $this->findOrFail('agendamentos', (int) $id);
        $this->db->prepare('DELETE FROM itens_agendamento WHERE agendamento_id = ?')->execute([$id]);
        $this->db->prepare('DELETE FROM agendamentos WHERE id = ?')->execute([$id]);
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

    private function loadRelations(array &$agendamento): void
    {
        if (!empty($agendamento['animal_id'])) {
            $stmt = $this->db->prepare('
                SELECT a.*, 
                       json_build_object(\'id\', c.id, \'nome\', c.nome) as cliente,
                       json_build_object(\'id\', r.id, \'nome\', r.nome) as raca
                FROM animais_estimacao a
                LEFT JOIN clientes c ON c.id = a.cliente_id
                LEFT JOIN racas r ON r.id = a.raca_id
                WHERE a.id = ?
            ');
            $stmt->execute([$agendamento['animal_id']]);
            $agendamento['animal'] = $stmt->fetch();
        } else {
            $agendamento['animal'] = null;
        }
        $stmt = $this->db->prepare('
            SELECT s.* FROM servicos s
            JOIN itens_agendamento ia ON ia.servico_id = s.id
            WHERE ia.agendamento_id = ?
        ');
        $stmt->execute([$agendamento['id']]);
        $agendamento['servicos'] = $stmt->fetchAll();
    }
}
