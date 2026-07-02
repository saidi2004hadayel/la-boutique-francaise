<?php
namespace App\EventSubscriber;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

class LoginSubscriber implements EventSubscriberInterface
{

private $security;
private $em;

    public function __construct(Security $security, EntityManagerInterface $em)
    {
        $this->em = $em;
        $this->security = $security;

    }
    public function onLogin(): void
    {



        // Mettre à jour la date de dernière connexion
        $user = $this->security->getUser();
        $user->setlastloginAt(new \DateTime());
        $this->em->flush();

        // Update last login date
        // $user->setLastLoginAt(new \DateTime());
        // $this->entityManager->flush();


    }

    public static function getSubscribedEvents(): array
    {
        return [
            LoginSuccessEvent::class => 'onLogin',
        ];
    }
}
