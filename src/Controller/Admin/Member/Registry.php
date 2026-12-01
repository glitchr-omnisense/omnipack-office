<?php

namespace Base\Office\Controller\Admin\Member;

use Base\Admin\Attribute\CrudAction;
use Base\Admin\Controller\AbstractCrudAction;
use Base\Office\Controller\Admin\Crud\MemberCrudController;
use Base\Office\Entity\Member;
use Base\Office\Service\MemberRegistry;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Translation\TranslatorInterface;

/** The member read again from their register. */
#[CrudAction('/{entityId}/registry', crud: MemberCrudController::class)]
final class Registry extends AbstractCrudAction
{
    public function __construct(private readonly ?MemberRegistry $registry = null, private readonly ?TranslatorInterface $translator = null)
    {
    }

    public function __invoke(Request $request, string $entityId): Response
    {
        /** @var Member $member */
        $member = $this->findEntity($entityId);
        try {
            $professional = $this->registry?->refresh($member);
            if (null === $professional) {
                $this->addFlash('warning', $this->translator?->trans(null === $member->getRegistryId() ? 'admin.registry.no_id' : 'admin.registry.unknown', [], 'office') ?? '');
            } else {
                $this->addFlash('success', $this->translator?->trans('admin.registry.read', ['name' => $professional->name(), 'profession' => (string) ($professional->profession ?? '')], 'office') ?? '');
            }
        } catch (\Throwable $e) {
            $this->addFlash('danger', $this->translator?->trans('admin.registry.unavailable', ['error' => $e->getMessage()], 'office') ?? $e->getMessage());
        }

        return $this->redirect((string) ($request->headers->get('referer') ?: $this->generateUrl('admin_crud_members_index')));
    }
}
