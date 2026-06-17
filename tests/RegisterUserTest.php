<?php

namespace App\Tests;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class RegisterUserTest extends WebTestCase
{
    public function testSomething(): void
    {
        #create fake client and make him point to a url
        $client = static::createClient();
       $client->request('GET', '/inscription');
       #remplir champs formulaire
        $client->submitForm('Valider', [



        'register_user[email]' =>'julie@.com',
         'register_user[plainPassword][first]' => '123456',
         'register_user[plainPassword][second]' => '123456',
         'register_user[firstname]' => 'julie',
         'register_user[lastname]' => 'doe',

                ]
        );
        $this->assertResponseRedirects('/connexion');
        $client->followRedirect();
        #est ce que dans la page compte est cree et tu peux avoir l alerte of success
        $this->assertSelectorExists('div:contains("Inscription réussie !")');


    }
}
