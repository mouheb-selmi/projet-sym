<?php

namespace App\Controller;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Dotenv\Dotenv;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class LoginController extends AbstractController
{
    #[Route('/login', name: 'app_login')]
    public function index(): Response
    {
        return $this->render('login/index.html.twig', [
            'controller_name' => 'LoginController',
        ]);
    }

    #[Route('/login/verify', name: 'login', methods: ['POST'])]
    public function login(Request $request): JsonResponse
    {
        $dotenv = new Dotenv();
        $dotenv->load(__DIR__.'/../../.env');

        $username = $request->request->get('username');
        $password = $request->request->get('password');

        if (empty($username) || empty($password)) {
            return $this->json([
                'success' => false,
                'message' => 'Please provide both username and password'
            ], 400);
        }

        $dbHost = $_ENV['DATABASE_HOST'] ?? 'localhost';
        $dbUser = $_ENV['DATABASE_USER'] ?? 'root';
        $dbPass = $_ENV['DATABASE_PASSWORD'] ?? '';
        $dbName = $_ENV['DATABASE_NAME'] ?? 'data';

        $mysqli = new \mysqli($dbHost, $dbUser, $dbPass, $dbName);

        if ($mysqli->connect_error) {
            return $this->json([
                'success' => false,
                'message' => 'Service temporarily unavailable'
            ], 500);
        }

        try {
            $loginStmt = $mysqli->prepare("SELECT id, username, email, password, birthdate, Role FROM users WHERE username = ? OR email = ?");
            $loginStmt->bind_param("ss", $username, $username);
            $loginStmt->execute();
            $loginStmt->store_result();

            if ($loginStmt->num_rows === 0) {
                $loginStmt->close();
                $mysqli->close();
                return $this->json([
                    'success' => false,
                    'message' => 'Invalid credentials'
                ], 401);
            }

            $loginStmt->bind_result($userId, $dbUsername, $dbEmail, $dbPassword, $dbBirthdate, $dbRole);
            $loginStmt->fetch();
            $loginStmt->close();

            if (password_verify($password, $dbPassword)) {
                $mysqli->close();

                return $this->json([
                    'success' => true,
                    'message' => 'Login successful',
                    'user' => [
                        'id' => $userId,
                        'username' => $dbUsername,
                        'email' => $dbEmail,
                        'birthdate' => $dbBirthdate,
                        'role' => $dbRole
                    ]
                ], 200);
            } else {
                $mysqli->close();
                return $this->json([
                    'success' => false,
                    'message' => 'Invalid credentials'
                ], 401);
            }

        } catch (\Exception $e) {
            if (isset($mysqli)) {
                $mysqli->close();
            }

            return $this->json([
                'success' => false,
                'message' => 'Authentication failed'
            ], 500);
        }
    }
}
