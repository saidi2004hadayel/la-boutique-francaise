<?php

namespace App\Controller\Admin;

use App\Entity\Conversation;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\Field;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class ConversationCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Conversation::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Conversation')
            ->setEntityLabelInPlural('Conversations')
            ->setSearchFields(['subject', 'user.email', 'user.firstName', 'user.lastName'])
            ->setDefaultSort(['updatedAt' => 'DESC'])
            ->setPageTitle('index', '💬 Chat Conversations')
            ->setPageTitle('detail', fn (Conversation $conversation) => sprintf('💬 %s', $conversation->getSubject()))
            ->setHelp('index', 'Manage all customer support conversations here.');
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')
                ->onlyOnIndex()
                ->setLabel('ID'),

            AssociationField::new('user')
                ->setLabel('Customer')
                ->setHelp('The customer who started this conversation')
                ->setFormTypeOptions([
                    'choice_label' => function ($user) {
                        return sprintf('%s %s (%s)',
                            $user->getFirstName() ?? '',
                            $user->getLastName() ?? '',
                            $user->getEmail()
                        );
                    },
                ])
                ->setColumns(6),

            AssociationField::new('admin')
                ->setLabel('Assigned Admin')
                ->setHelp('Admin who is handling this conversation')
                ->setFormTypeOptions([
                    'choice_label' => function ($user) {
                        return sprintf('%s %s (%s)',
                            $user->getFirstName() ?? '',
                            $user->getLastName() ?? '',
                            $user->getEmail()
                        );
                    },
                    'required' => false,
                ])
                ->setColumns(6),

            TextField::new('subject')
                ->setLabel('Subject')
                ->setHelp('The subject of the conversation')
                ->setColumns(12),

            ChoiceField::new('status')
                ->setLabel('Status')
                ->setChoices([
                    '🟢 Active' => 'active',
                    '🟡 Pending' => 'pending',
                    '🔴 Closed' => 'closed',
                ])
                ->setColumns(6)
                ->renderAsBadges([
                    'active' => 'success',
                    'pending' => 'warning',
                    'closed' => 'secondary',
                ]),

            DateTimeField::new('createdAt')
                ->setLabel('Created')
                ->setFormat('dd/MM/yyyy HH:mm')
                ->onlyOnIndex(),

            DateTimeField::new('updatedAt')
                ->setLabel('Last Updated')
                ->setFormat('dd/MM/yyyy HH:mm')
                ->onlyOnIndex(),

            // Unread count on index
            Field::new('unreadCount')
                ->setLabel('Unread')
                ->onlyOnIndex()
                ->formatValue(function ($value, $entity) {
                    $count = $entity->getUnreadCount($entity->getUser());
                    if ($count > 0) {
                        return sprintf('<span class="badge bg-danger">%d unread</span>', $count);
                    }
                    return '<span class="badge bg-success">✓ All read</span>';
                }),

            // Messages - Use entity in template
            Field::new('messages')
                ->setLabel('Messages')
                ->onlyOnDetail()
                ->setTemplatePath('admin/field/chat_messages.html.twig'),
        ];
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_DETAIL, Action::new('closeConversation', 'Close')
                ->setIcon('fa fa-check-circle')
                ->setCssClass('btn btn-warning')
                ->linkToRoute('admin_chat_close', ['id' => 'entityId'])
                ->displayIf(function (Conversation $conversation) {
                    return $conversation->getStatus() !== 'closed';
                })
            )
            ->add(Crud::PAGE_DETAIL, Action::new('reopenConversation', 'Reopen')
                ->setIcon('fa fa-undo')
                ->setCssClass('btn btn-success')
                ->linkToRoute('admin_chat_reopen', ['id' => 'entityId'])
                ->displayIf(function (Conversation $conversation) {
                    return $conversation->getStatus() === 'closed';
                })
            );
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add('status')
            ->add('user')
            ->add('admin')
            ->add('createdAt')
            ->add('subject');
    }
}
