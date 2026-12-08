<?php

namespace App\Controller;

use App\Entity\Category;
use App\Repository\CategoryRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ApiCategoryController extends AbstractController
{
    #[Route('/api/categories', name: 'api_category_index', methods: ['GET'])]
    public function index(CategoryRepository $categories): JsonResponse
    {
        return $this->json(
            $categories->findBy([], ['name' => 'ASC']),
            Response::HTTP_OK,
            context: ['groups' => ['category:read']],
        );
    }

    #[Route('/api/categories/{id}', name: 'api_category_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Category $category): JsonResponse
    {
        return $this->json(
            $category,
            Response::HTTP_OK,
            context: ['groups' => ['category:read']],
        );
    }
}