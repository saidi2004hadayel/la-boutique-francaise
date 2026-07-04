<?php

namespace App\Controller\Admin;

use App\Service\CustomerSegmentationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/segmentation')]
#[IsGranted('ROLE_ADMIN')]
class SegmentationController extends AbstractController
{
    #[Route('/', name: 'admin_segmentation')]
    public function index(CustomerSegmentationService $segmentationService): Response
    {
        $segments = $segmentationService->getSegments();
        $segmentStats = $segmentationService->getSegmentStats();
        $totalCustomers = $segmentationService->getTotalUniqueCustomers();

        return $this->render('admin/segmentation/index.html.twig', [
            'segments' => $segments,
            'segmentStats' => $segmentStats,
            'totalCustomers' => $totalCustomers,
        ]);
    }

    #[Route('/{segment}', name: 'admin_segment_detail')]
    public function segmentDetail(string $segment, CustomerSegmentationService $segmentationService): Response
    {
        $segments = $segmentationService->getSegments();

        if (!isset($segments[$segment])) {
            $availableSegments = array_keys($segments);
            throw $this->createNotFoundException(
                'Segment "' . $segment . '" not found. Available segments: ' . implode(', ', $availableSegments)
            );
        }

        $segmentData = $segments[$segment];

        return $this->render('admin/segmentation/detail.html.twig', [
            'segment' => $segment,
            'users' => $segmentData,
            'content' => $segmentationService->getSegmentContent($segment),
        ]);
    }
}
