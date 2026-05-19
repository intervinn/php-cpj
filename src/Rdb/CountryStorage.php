<?php

namespace App\Rdb;

use App\Model\Country;
use App\Model\CountryRepository;
use Override;
use PDO;

class CountryStorage implements CountryRepository {
    private MySqlClient $db;

    public function __construct(MySqlClient $db) {
        $this->db = $db;
    }

    private string $selectCols = "id, square, population, iso_numeric AS isoNumeric, short_name AS shortName, full_name AS fullName, iso_alpha2 AS isoAlpha2, iso_alpha3 AS isoAlpha3";

    #[Override]
    public function getAll(): array {
        $stmt = $this->db->pdo->prepare("SELECT {$this->selectCols} FROM countries");
        $stmt->setFetchMode(PDO::FETCH_CLASS, Country::class);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    #[Override]
    public function getByCode(string $codeColumn, string $codeValue): ?Country {
        // Only allow trusted column names to prevent SQL injection
        $allowedCols = ['iso_alpha2', 'iso_alpha3', 'iso_numeric'];
        if (!in_array($codeColumn, $allowedCols)) return null;

        $stmt = $this->db->pdo->prepare("SELECT {$this->selectCols} FROM countries WHERE {$codeColumn} = :code");
        $stmt->execute(['code' => $codeValue]);
        $stmt->setFetchMode(PDO::FETCH_CLASS, Country::class);
        $country = $stmt->fetch();
        
        return $country ?: null;
    }

    #[Override]
    public function store(Country $country): void {
        $stmt = $this->db->pdo->prepare("
            INSERT INTO countries (square, population, iso_numeric, short_name, full_name, iso_alpha2, iso_alpha3)
            VALUES (:sq, :pop, :num, :short, :full, :a2, :a3)
        ");
        $stmt->execute([
            'sq' => $country->square,
            'pop' => $country->population,
            'num' => $country->isoNumeric,
            'short' => $country->shortName,
            'full' => $country->fullName,
            'a2' => $country->isoAlpha2,
            'a3' => $country->isoAlpha3
        ]);
    }

    #[Override]
    public function update(int $id, array $data): Country {
        $fields = [];
        $params = ['id' => $id];
        
        // Map camelCase to snake_case for DB updating
        $map = [
            'square' => 'square', 'population' => 'population', 
            'shortName' => 'short_name', 'fullName' => 'full_name'
        ];

        foreach ($data as $key => $value) {
            if (isset($map[$key])) {
                $fields[] = "{$map[$key]} = :{$key}";
                $params[$key] = $value;
            }
        }

        if (!empty($fields)) {
            $sql = "UPDATE countries SET " . implode(", ", $fields) . " WHERE id = :id";
            $this->db->pdo->prepare($sql)->execute($params);
        }

        // Return updated country by using existing method but fetching by ID.
        // For simplicity, we just run a quick select here.
        $stmt = $this->db->pdo->prepare("SELECT {$this->selectCols} FROM countries WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $stmt->setFetchMode(PDO::FETCH_CLASS, Country::class);
        return $stmt->fetch();
    }

    #[Override]
    public function delete(int $id): void {
        $stmt = $this->db->pdo->prepare("DELETE FROM countries WHERE id = :id");
        $stmt->execute(['id' => $id]);
    }

    #[Override]
    public function checkConflict(string $column, string $value, ?int $excludeId = null): bool {
        $sql = "SELECT COUNT(*) FROM countries WHERE {$column} = :val";
        $params = ['val' => $value];
        if ($excludeId) {
            $sql .= " AND id != :id";
            $params['id'] = $excludeId;
        }
        $stmt = $this->db->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn() > 0;
    }
}