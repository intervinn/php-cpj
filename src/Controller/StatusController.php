<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class StatusController extends AbstractController {
    #[Route("/api", methods: ["GET"])]
    public function status(Request $request) : Response {
        return $this->json([
            "status" => "server is running",
            "host" => $request->getHost(),
            "protocol" => $request->getScheme()
        ]);
    }

    #[Route("/api/ping")]
    public function ping(Request $request) : Response {
        return $this->json([
            "status" => "pong"
        ]);
    }
}