<?php
namespace App\Classe;
class State{


    public  const STATE=[
   '3'=>[
       'label'=>'En cours de preparation',
       'email_subject' => 'Commande En cours de preparation',
       'email_template'=>'order_state_3.html'

   ],
    '4'=>[
        'label'=>'Expediée',
        'email_subject' => 'Commande expediée',
        'email_template'=>'order_state_4.html'
    ],
        '5'=>[
            'label'=>'Annulée',
            'email_subject' => 'Commande annulée',
            'email_template'=>'order_state_5.html'

        ],
        ];
}
