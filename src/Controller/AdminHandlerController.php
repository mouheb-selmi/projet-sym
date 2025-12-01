<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class AdminHandlerController extends AbstractController
{
    #[Route('/admin/handler', name: 'app_admin_handler')]
    public function index(): Response
    {
        return $this->render('admin_handler/index.html.twig', [
            'controller_name' => 'AdminHandlerController',
        ]);
    }
}
