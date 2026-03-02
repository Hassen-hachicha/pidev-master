<?php

namespace App\Controller;

use App\Entity\SujetsForum;
use App\Form\SujetsForumType;
use App\Repository\SujetsForumRepository;
use App\Service\WikipediaGoogleService;
use Dompdf\Dompdf;
use Dompdf\Options;
use chillerlan\QRCode\QRCode;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class CardsController extends AbstractController
{
    #[Route('/cards', name: 'cards_forum', methods: ['GET'])]
    public function cards(Request $request, SujetsForumRepository $sujetsForumRepository): Response
    {
        $search = $request->query->get('search');
        $categorie = $request->query->get('categorie');
        $sort = $request->query->get('sort', 'date_creation');
        $order = strtolower((string) $request->query->get('order', 'desc'));

        if (!\in_array($order, ['asc', 'desc'], true)) {
            $order = 'desc';
        }

        $sujets_forums = $sujetsForumRepository->searchFilterSort($search, $categorie, $sort, $order);
        $categories = SujetsForumType::CATEGORIES;

        return $this->render('sujets_forum/lesAffiche.html.twig', [
            'sujets_forums' => $sujets_forums,
            'categories' => $categories,
            'search' => $search,
            'categorie_filter' => $categorie,
            'sort' => $sort,
            'order' => $order,
        ]);
    }

    #[Route('/cards/forum-qr-pdf/{id}', name: 'cards_forum_qr_pdf', methods: ['GET'])]
    public function generateForumQrPdf(
        SujetsForum $sujetsForum,
        WikipediaGoogleService $wikipediaGoogleService,
        UrlGeneratorInterface $urlGenerator,
    ): Response {
        $titre = $sujetsForum->getTitre() ?? '';
        $creePar = $sujetsForum->getCreePar() ?? '';
        $categorie = $sujetsForum->getCategorie() ?? '';
        $dateCreation = $sujetsForum->getDateCreation();

        // Récupérer la description Wikipedia (premier paragraphe)
        $wikiData = $wikipediaGoogleService->getWikipedia($titre);
        $descriptionWikipedia = $wikiData['extract'] ?: 'Aucune description disponible.';

        // Récupérer les images (Google ou fallback Wikipedia)
        $images = $wikipediaGoogleService->getGoogle($titre, 5);
        if (empty($images) && $wikiData['thumbnail']) {
            $images = [$wikiData['thumbnail']];
        }

        // Construire une URL logique pour Google Images à partir du titre du forum
        // Exemple : /google/titre-du-forum/image/
        $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', (string) $titre), '-'));
        if ($slug === '') {
            $slug = 'forum';
        }
        $qrData = '/google/' . $slug . '/image/';

        // Générer le QR code à partir de cette URL logique
        $qrCodeDataUri = (new QRCode())->render($qrData);

        // Générer le HTML pour le PDF
        $html = $this->renderView('sujets_forum/forum_qr_pdf.html.twig', [
            'titre' => $titre,
            'cree_par' => $creePar,
            'categorie' => $categorie,
            'date_creation' => $dateCreation,
            'description_wikipedia' => $descriptionWikipedia,
            'images' => $images,
            'qr_code_data_uri' => $qrCodeDataUri,
        ]);

        // Créer le PDF
        $options = new Options();
        $options->set('isRemoteEnabled', true);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return new Response($dompdf->output(), Response::HTTP_OK, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="forum-sujet-' . $sujetsForum->getId() . '.pdf"',
        ]);
    }
}
