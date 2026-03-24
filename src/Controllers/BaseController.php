<?php

declare(strict_types=1);

namespace App\Controllers;

/**
 * Controller base com métodos utilitários para resposta JSON
 */
abstract class BaseController
{
    protected function json(mixed $data, int $status = 200): void
    {
        http_response_code($status);
        if ($status === 204) {
            return;
        }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }

    protected function getInput(): array
    {
        $input = file_get_contents('php://input');
        $decoded = json_decode($input ?: '{}', true);
        return is_array($decoded) ? $decoded : [];
    }

    protected function validateRequired(array $data, array $fields): ?array
    {
        $errors = [];
        foreach ($fields as $field) {
            if (empty($data[$field])) {
                $errors[] = "Campo '$field' é obrigatório";
            }
        }
        return empty($errors) ? null : $errors;
    }
}
