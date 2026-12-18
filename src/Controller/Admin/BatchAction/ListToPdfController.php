<?php

namespace App\Controller\Admin\BatchAction;

use App\Entity\Oeuvre;
use App\Service\PdfExportService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;

class ListToPdfController extends AbstractController
{
    private PdfExportService $pdfExportService;

    private EntityManagerInterface $entityManager;

    public function __construct(PdfExportService $pdfExportService, EntityManagerInterface $entityManager)
    {
        $this->pdfExportService = $pdfExportService;
        $this->entityManager = $entityManager;
    }

    /**
     * Route to generate a PDF for a list of Oeuvre entities.
     *
     * @throws SyntaxError
     * @throws RuntimeError
     * @throws LoaderError
     */
    #[Route('/list/to/zip', name: 'app_list_to_zip', methods: ['POST'])]
    public function indexZip(Request $request): Response
    {
        $selectedArtworks = array_map('intval', json_decode($request->request->getString('selectedArtworks', '[]'), true, 512, JSON_THROW_ON_ERROR));
        $zip = new \ZipArchive();
        $zipFilename = 'export_oeuvres_' . date('Y-m-d_His') . '.zip';
        $tempDir = sys_get_temp_dir();

        if ($zip->open($tempDir . '/' . $zipFilename, \ZipArchive::CREATE) !== true) {
            return new Response('Cannot open the zip file', Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        $includeExternal = $request->request->get('includeExternalLocation') === 'true';
        $includeInternal = $request->request->get('includeInternalLocation') === 'true';

        // Une seule requête pour toutes les œuvres
        $localisations = ($includeExternal || $includeInternal)
            ? $this->entityManager->getRepository(Oeuvre::class)->getMultipleLastLocalisation($selectedArtworks)
            : [];

        foreach ($selectedArtworks as $id) {
            $fields = $this->pdfExportService->getPdfContent($id);

            if ($request->request->get('includeBibliography') === 'true') {
                $fields['bibliographies'] = $this->pdfExportService->getBibliography($id);
            }

            if ($request->request->get('includeExhibition') === 'true') {
                $fields['exhibitions'] = $this->pdfExportService->getExhibition($id);
            }

            if ($includeExternal || $includeInternal) {
                $fields['last_localisation'] = $this->resolveLocalisation($localisations[$id] ?? [], $includeExternal, $includeInternal);
            }

            $pdfContent = $this->pdfExportService->generatePdf($fields, true);
            $pdfFilename = $fields['oeuvre']->getNumInventaire().' - '.$fields['oeuvre']->getTitre().'.pdf';

            $zip->addFromString($pdfFilename, $pdfContent);
        }

        $zip->close();

        return $this->file($tempDir . '/' . $zipFilename);
    }

    /**
     * Route to generate a PDF for a list of Oeuvre entities.
     *
     * @throws SyntaxError
     * @throws RuntimeError
     * @throws LoaderError
     */
    #[Route('/list/to/pdf', name: 'app_list_to_pdf', methods: ['POST'])]
    public function indexPdf(Request $request): Response
    {
        $selectedArtworks = array_map('intval', json_decode($request->request->getString('selectedArtworks', '[]'), true, 512, JSON_THROW_ON_ERROR));
        $htmlContent = '';
        $includeExternal = $request->request->get('includeExternalLocation') === 'true';
        $includeInternal = $request->request->get('includeInternalLocation') === 'true';

        // Une seule requête pour toutes les œuvres
        $localisations = ($includeExternal || $includeInternal)
            ? $this->entityManager->getRepository(Oeuvre::class)->getMultipleLastLocalisation($selectedArtworks)
            : [];

        foreach ($selectedArtworks as $id) {
            $fields = $this->pdfExportService->getPdfContent($id);

            if ($request->request->get('includeBibliography') === 'true') {
                $fields['bibliographies'] = $this->pdfExportService->getBibliography($id);
            }

            if ($request->request->get('includeExhibition') === 'true') {
                $fields['exhibitions'] = $this->pdfExportService->getExhibition($id);
            }

            if ($includeExternal || $includeInternal) {
                $fields['last_localisation'] = $this->resolveLocalisation($localisations[$id] ?? [], $includeExternal, $includeInternal);
            }

            $htmlContent .= $this->pdfExportService->generateHtml($fields);
        }

        $pdfContent = $this->pdfExportService->generatePdf([], false, $htmlContent);

        return new Response($pdfContent, Response::HTTP_OK, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="export_oeuvres_' . date('Y-m-d_His') . '.pdf"',
        ]);
    }

    private function resolveLocalisation(array $localisation, bool $includeExternal, bool $includeInternal): ?string
{
    if ($includeExternal && !empty($localisation['external_location_name'])) {
        return $localisation['external_location_name'];
    }

    if ($includeInternal && !empty($localisation['internal_location_label'])) {
        return $localisation['internal_location_label'];
    }

    return null;
}
}
