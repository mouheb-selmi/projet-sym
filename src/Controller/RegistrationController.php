<?php

namespace App\Controller;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Dotenv\Dotenv;

final class RegistrationController extends AbstractController
{
    #[Route('/registration', name: 'app_registration')]
    public function index(): Response
    {
        return $this->render('registration/index.html.twig', [
            'controller_name' => 'RegistrationController',
        ]);
    }
    #[Route('/registration/create', name: 'signup', methods: ['POST'])]
    public function signup(Request $request): JsonResponse
    {
        // Load .env file
        $dotenv = new Dotenv();
        $dotenv->load(__DIR__.'/../../.env'); // Fixed path

        $username = $request->request->get('username');
        $email = $request->request->get('email');
        $password = $request->request->get('password');
        $birthdate = $request->request->get('birthdate');

        if (empty($username) || empty($email) || empty($password) || empty($birthdate)) {
            return $this->json([
                'success' => false,
                'message' => 'All fields are required'
            ], 400);
        }

        if (!preg_match('/^[a-zA-Z0-9_-]+$/', $username)) {
            return $this->json([
                'success' => false,
                'message' => 'Username can only contain letters, numbers, underscores and hyphens'
            ], 400);
        }

        if (strlen($username) < 3 || strlen($username) > 30) {
            return $this->json([
                'success' => false,
                'message' => 'Username must be between 3 and 30 characters'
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
                'message' => 'Database connection failed: ' . $mysqli->connect_error
            ], 500);
        }

        try {
            $checkUsernameStmt = $mysqli->prepare("SELECT id FROM users WHERE username = ?");
            $checkUsernameStmt->bind_param("s", $username);
            $checkUsernameStmt->execute();
            $checkUsernameStmt->store_result();

            if ($checkUsernameStmt->num_rows > 0) {
                $checkUsernameStmt->close();
                $mysqli->close();
                return $this->json([
                    'success' => false,
                    'message' => 'Username already taken'
                ], 409);
            }
            $checkUsernameStmt->close();

            $checkEmailStmt = $mysqli->prepare("SELECT id FROM users WHERE email = ?");
            $checkEmailStmt->bind_param("s", $email);
            $checkEmailStmt->execute();
            $checkEmailStmt->store_result();

            if ($checkEmailStmt->num_rows > 0) {
                $checkEmailStmt->close();
                $mysqli->close();
                return $this->json([
                    'success' => false,
                    'message' => 'Email already registered'
                ], 409);
            }
            $checkEmailStmt->close();

            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $role = 'user'; // Define role as variable

            $insertStmt = $mysqli->prepare(
                "INSERT INTO users (username, email, password, birthdate, created_at, Role)
            VALUES (?, ?, ?, ?, NOW(), ?)"
            );

            $insertStmt->bind_param("sssss", $username, $email, $hashedPassword, $birthdate, $role);

            if ($insertStmt->execute()) {
                $userId = $insertStmt->insert_id;
                $insertStmt->close();
                $mysqli->close();

                return $this->json([
                    'success' => true,
                    'message' => 'Account created successfully',
                    'user_id' => $userId,
                    'user' => [
                        'username' => $username,
                        'email' => $email,
                        'birthdate' => $birthdate,
                        'role' => $role
                    ]
                ], 201);
            } else {
                $insertStmt->close();
                $mysqli->close();

                return $this->json([
                    'success' => false,
                    'message' => 'Failed to create account: ' . $mysqli->error
                ], 500);
            }

        } catch (\Exception $e) {
            if (isset($mysqli)) {
                $mysqli->close();
            }

            return $this->json([
                'success' => false,
                'message' => 'An error occurred: ' . $e->getMessage()
            ], 500);
        }
    }
}

