<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class UserHandlerController extends AbstractController
{
    #[Route('/user/handler', name: 'app_user_handler')]
    public function index(): Response
    {
        return $this->render('user_handler/index.html.twig', [
            'controller_name' => 'UserHandlerController',
        ]);
    }
}
