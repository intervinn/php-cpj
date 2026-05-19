<?php

namespace App\Model;

interface CountryRepository {
    public function getAll(): array;
    public function getByCode(string $codeColumn, string $codeValue): ?Country;
    public function store(Country $country): void;
    public function update(int $id, array $data): Country;
    public function delete(int $id): void;
    public function checkConflict(string $column, string $value, ?int $excludeId = null): bool;
}