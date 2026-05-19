<?php

namespace App\Model;

use App\Exception\ValidationException;
use App\Exception\NotFoundException;
use App\Exception\ConflictException;

class CountryScenarios {
    private CountryRepository $repository;

    public function __construct(CountryRepository $repository) {
        $this->repository = $repository;
    }

    public function getAll(): array {
        return $this->repository->getAll();
    }

    public function get(string $code): Country {
        $codeType = $this->detectAndValidateCode($code);
        $country = $this->repository->getByCode($codeType, $code);
        if (!$country) {
            throw new NotFoundException("Country not found by code: $code");
        }
        return $country;
    }

    public function store(array $data): void {
        $this->validateBasicData($data);
        
        $a2 = $data['isoAlpha2'] ?? '';
        $a3 = $data['isoAlpha3'] ?? '';
        $num = $data['isoNumeric'] ?? '';
        $short = $data['shortName'];
        $full = $data['fullName'];

        // Validate codes formatting
        if (!preg_match('/^[A-Z]{2}$/', $a2)) throw new ValidationException("Invalid ISO Alpha 2");
        if (!preg_match('/^[A-Z]{3}$/', $a3)) throw new ValidationException("Invalid ISO Alpha 3");
        if (!preg_match('/^\d{3}$/', $num)) throw new ValidationException("Invalid ISO Numeric");

        // Uniqueness constraints
        if ($this->repository->checkConflict('iso_alpha2', $a2)) throw new ConflictException("Alpha2 code exists");
        if ($this->repository->checkConflict('iso_alpha3', $a3)) throw new ConflictException("Alpha3 code exists");
        if ($this->repository->checkConflict('iso_numeric', $num)) throw new ConflictException("Numeric code exists");
        if ($this->repository->checkConflict('short_name', $short)) throw new ConflictException("Short name exists");
        if ($this->repository->checkConflict('full_name', $full)) throw new ConflictException("Full name exists");

        $country = new Country();
        $country->shortName = $short;
        $country->fullName = $full;
        $country->isoAlpha2 = $a2;
        $country->isoAlpha3 = $a3;
        $country->isoNumeric = $num;
        $country->population = $data['population'];
        $country->square = $data['square'];

        $this->repository->store($country);
    }

    public function edit(string $code, array $data): Country {
        $country = $this->get($code); // Validates code and existence

        // Verify codes are NOT being updated
        if (isset($data['isoAlpha2']) || isset($data['isoAlpha3']) || isset($data['isoNumeric'])) {
             throw new ValidationException("Country codes cannot be edited.");
        }

        // Validate population/square if provided
        if (isset($data['population']) && (!is_numeric($data['population']) || $data['population'] < 0)) {
            throw new ValidationException("Invalid population");
        }
        if (isset($data['square']) && (!is_numeric($data['square']) || $data['square'] < 0)) {
            throw new ValidationException("Invalid square");
        }
        
        // Uniqueness checks for names if updated
        if (isset($data['shortName']) && $data['shortName'] !== $country->shortName) {
            if ($this->repository->checkConflict('short_name', $data['shortName'], $country->id)) {
                throw new ConflictException("Short name conflicts with existing country.");
            }
        }
        if (isset($data['fullName']) && $data['fullName'] !== $country->fullName) {
            if ($this->repository->checkConflict('full_name', $data['fullName'], $country->id)) {
                throw new ConflictException("Full name conflicts with existing country.");
            }
        }

        return $this->repository->update($country->id, $data);
    }

    public function delete(string $code): void {
        $country = $this->get($code);
        $this->repository->delete($country->id);
    }

    private function detectAndValidateCode(string $code): string {
        if (preg_match('/^[A-Z]{2}$/', $code)) return 'iso_alpha2';
        if (preg_match('/^[A-Z]{3}$/', $code)) return 'iso_alpha3';
        if (preg_match('/^\d{3}$/', $code)) return 'iso_numeric';
        throw new ValidationException("Invalid code format. Must be 2 uppercase letters, 3 uppercase letters, or 3 digits.");
    }

    private function validateBasicData(array $data): void {
        if (empty($data['shortName']) || empty($data['fullName'])) {
            throw new ValidationException("Names cannot be empty");
        }
        if (!isset($data['population']) || !is_numeric($data['population']) || $data['population'] < 0) {
            throw new ValidationException("Population must be non-negative");
        }
        if (!isset($data['square']) || !is_numeric($data['square']) || $data['square'] < 0) {
            throw new ValidationException("Square must be non-negative");
        }
    }
}