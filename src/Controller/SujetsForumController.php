<?php

namespace App\Controller;

use App\Entity\SujetsForum;
use App\Form\SujetsForumType;
use App\Repository\SujetsForumRepository;
use App\Service\HuggingFaceAIService;
use App\Service\OpenAIService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/sujets/forum')]
final class SujetsForumController extends AbstractController
{
    #[Route(name: 'app_sujets_forum_index', methods: ['GET'])]
    public function index(Request $request, SujetsForumRepository $sujetsForumRepository): Response
    {
        $search = $request->query->get('search');
        $categorie = $request->query->get('categorie');
        $sort = $request->query->get('sort', 'date_creation');
        $order = strtolower($request->query->get('order', 'desc'));

        if (!\in_array($order, ['asc', 'desc'], true)) {
            $order = 'desc';
        }

        $sujets_forums = $sujetsForumRepository->searchFilterSort($search, $categorie, $sort, $order);
        $categories = \App\Form\SujetsForumType::CATEGORIES;

        return $this->render('sujets_forum/index.html.twig', [
            'sujets_forums' => $sujets_forums,
            'categories' => $categories,
            'search' => $search,
            'categorie_filter' => $categorie,
            'sort' => $sort,
            'order' => $order,
        ]);
    }

    #[Route('/new', name: 'app_sujets_forum_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        SujetsForumRepository $sujetsForumRepository,
        HuggingFaceAIService $aiService,
        OpenAIService $openAIService,
    ): Response {
        $sujetsForum = new SujetsForum();
        $form = $this->createForm(SujetsForumType::class, $sujetsForum);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $contenu = $sujetsForum->getContenu() ?? $sujetsForum->getTitre();
            if ($contenu !== null && trim($contenu) !== '') {
                $resume = $openAIService->generateSummary($contenu);
                if ($resume !== null) {
                    $sujetsForum->setResume($resume);
                }
            }
            $entityManager->persist($sujetsForum);
            $entityManager->flush();

            return $this->redirectToRoute('cards_forum', [], Response::HTTP_SEE_OTHER);
        }

        $allSujets = $sujetsForumRepository->searchFilterSort(null, null, 'date_creation', 'desc');
        $titres = array_map(static fn (SujetsForum $s) => $s->getTitre(), $allSujets);
        $suggestedSubject = $aiService->suggestNextSubject($titres);
        $statsByCat = $sujetsForumRepository->getStatsByCategory();
        $defaultCategory = !empty($statsByCat)
            ? array_key_first($statsByCat)
            : (SujetsForumType::CATEGORIES['Nouveautés & sorties'] ?? reset(SujetsForumType::CATEGORIES));

        return $this->render('sujets_forum/new.html.twig', [
            'sujets_forum' => $sujetsForum,
            'form' => $form,
            'suggested_subject' => $suggestedSubject,
            'stats_by_category' => $statsByCat,
            'default_category' => $defaultCategory,
        ]);
    }


    #[Route('/api/predict', name: 'app_sujets_forum_predict', methods: ['GET'])]
    public function predict(
        Request $request,
        SujetsForumRepository $sujetsForumRepository,
        HuggingFaceAIService $aiService,
    ): JsonResponse {
        $titre = $request->query->get('titre', '');
        $categorie = $request->query->get('categorie', '');
        $stats = $sujetsForumRepository->getStatsByCategory();
        $catStats = $stats[$categorie] ?? ['avg_messages' => 5];
        $predicted = $aiService->predictMessageCount($titre, $categorie, $catStats);
        return new JsonResponse(['predicted_messages' => $predicted]);
    }

    #[Route('/{id}', name: 'app_sujets_forum_show', methods: ['GET'])]
    public function show(SujetsForum $sujetsForum): Response
    {
        return $this->render('sujets_forum/show.html.twig', [
            'sujets_forum' => $sujetsForum,
        ]);
    }

    #[Route('/{id}/messages', name: 'app_sujets_forum_showB', methods: ['GET'])]
    public function showB(SujetsForum $sujetsForum): Response
    {
        return $this->render('sujets_forum/showB.html.twig', [
            'sujets_forum' => $sujetsForum,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_sujets_forum_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, SujetsForum $sujetsForum, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(SujetsForumType::class, $sujetsForum);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('cards_forum', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('sujets_forum/edit.html.twig', [
            'sujets_forum' => $sujetsForum,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_sujets_forum_delete', methods: ['POST'])]
    public function delete(Request $request, SujetsForum $sujetsForum, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete' . $sujetsForum->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($sujetsForum);
            $entityManager->flush();
        }

        return $this->redirectToRoute('cards_forum', [], Response::HTTP_SEE_OTHER);
    }
}
