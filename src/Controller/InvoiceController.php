<?php

namespace App\Controller;

use App\Repository\OrderRepository;
use Dompdf\Dompdf;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class InvoiceController extends AbstractController
{  /*impressionde la facture
  d'un user
  */
    #[Route('/compte/facture/impression/{id_order}', name: 'app_invoice_customer')]
    public function printForCustomer(OrderRepository $orderRepository,$id_order): Response
    {
   //verification de l'objet commande ok par user existe?
        $order = $orderRepository->find($id_order);
        if(!$order){
      return $this->redirectToRoute('app_account');
        }

//verification pour object commande if ok pour user
        if($order->getUser() != $this->getUser()){
    return $this->redirectToRoute('app_account');
    }

         $dompdf = new Dompdf();
         $html= $this->renderView('invoice/index.html.twig',[
             'order' => $order
         ]);
         $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        #render html as pdf
         $dompdf->render();
         #load pdf to browser
         $dompdf->stream('facture.pdf',[
             "Attachment" => false
         ]);
         exit();
    }
    #for client
    #[Route('/admin/facture/impression/{id_order}', name: 'app_invoice_admin')]
    public function printForAdmin(OrderRepository $orderRepository,$id_order): Response
    {
        //verification de l'objet commande ok par user existe?
        $order = $orderRepository->find($id_order);
        if(!$order){
            return $this->redirectToRoute('admin');
        }



        $dompdf = new Dompdf();
        $html= $this->renderView('invoice/index.html.twig',[
            'order' => $order
        ]);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        #render html as pdf
        $dompdf->render();
        #load pdf to browser
        $dompdf->stream('facture.pdf',[
            "Attachment" => false
        ]);
        exit();
    }
}
