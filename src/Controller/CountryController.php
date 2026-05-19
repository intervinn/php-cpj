<?php

namespace App\Controller;

use App\Model\CountryScenarios;
use App\Exception\ValidationException;
use App\Exception\NotFoundException;
use App\Exception\ConflictException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route("/api/country")]
class CountryController extends AbstractController {
    private CountryScenarios $scenarios;

    public function __construct(CountryScenarios $scenarios) {
        $this->scenarios = $scenarios;
    }

    #[Route("", methods: ["GET"])]
    public function getAll(): JsonResponse {
        return $this->json($this->scenarios->getAll());
    }

    #[Route("/{code}", methods: ["GET"])]
    public function getCountry(string $code): JsonResponse {
        try {
            return $this->json($this->scenarios->get($code));
        } catch (ValidationException $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        } catch (NotFoundException $e) {
            return $this->json(['error' => $e->getMessage()], 404);
        }
    }

    #[Route("", methods: ["POST"])]
    public function store(Request $request): JsonResponse {
        try {
            $data = json_decode($request->getContent(), true) ?? [];
            $this->scenarios->store($data);
            return $this->json(null, 204);
        } catch (ValidationException $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        } catch (ConflictException $e) {
            return $this->json(['error' => $e->getMessage()], 409);
        }
    }

    #[Route("/{code}", methods: ["PATCH"])]
    public function edit(string $code, Request $request): JsonResponse {
        try {
            $data = json_decode($request->getContent(), true) ?? [];
            $updatedCountry = $this->scenarios->edit($code, $data);
            return $this->json($updatedCountry, 200);
        } catch (ValidationException $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        } catch (NotFoundException $e) {
            return $this->json(['error' => $e->getMessage()], 404);
        } catch (ConflictException $e) {
            return $this->json(['error' => $e->getMessage()], 409);
        }
    }

    #[Route("/{code}", methods: ["DELETE"])]
    public function delete(string $code): JsonResponse {
        try {
            $this->scenarios->delete($code);
            return $this->json(null, 204);
        } catch (ValidationException $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        } catch (NotFoundException $e) {
            return $this->json(['error' => $e->getMessage()], 404);
        }
    }
}