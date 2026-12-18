<?php

namespace App\Controller\Admin\BatchAction;

use App\Service\CsvExportService;
use EasyCorp\Bundle\EasyAdminBundle\Dto\BatchActionDto;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ListToCsvController extends AbstractController
{
    private CsvExportService $csvExportService;

    public function __construct(CsvExportService $csvExportService)
    {
        $this->csvExportService = $csvExportService;
    }

    #[Route('/list/to/csv', name: 'app_list_to_csv', methods: ['POST'])]
    public function index(Request $request): Response
    {
        $selectedArtworks = array_map('intval', json_decode($request->request->getString('selectedArtworks', '[]'), true, 512, JSON_THROW_ON_ERROR));
        $fields = ["numInventaire", "titre", "FirstMonth", "FirstYear", "SecondMonth", "SecondYear", "dimensions", "DimensionWithFrame", "description", "commentairePublic", "lastLocalisation"];
        $csvContent = $this->csvExportService->generateCsv($selectedArtworks, $fields);

        $filename = 'export_oeuvres_'.date('Y-m-d').'.csv';
        $response = new Response($csvContent);
        $response->headers->set('Content-Type', 'text/csv');
        $response->headers->set('Content-Disposition', 'attachment; filename="'.$filename.'"');

        return $response;
    }
}
