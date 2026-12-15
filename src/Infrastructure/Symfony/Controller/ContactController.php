<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Symfony\Controller;

use AlexandreBulete\DddContactBundle\Infrastructure\Symfony\ContactForm;
use AlexandreBulete\DddContactBundle\Infrastructure\Symfony\ContactOutcome;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The contact page, with ddd-contact-bundle's form. Template:
 * @DddSite/theme/contact.html.twig.
 */
final class ContactController extends AbstractController
{
    public function __construct(
        private readonly ContactForm $contact,
    ) {
    }

    public function __invoke(Request $request): Response
    {
        $form = $this->contact->create();
        $outcome = $this->contact->handle($form, $request);
        if (ContactOutcome::Sent === $outcome) {
            // Post/redirect/get: a reload never sends the message twice.
            return $this->redirectToRoute('site_contact', ['sent' => 1]);
        }

        return $this->render('@DddSite/theme/contact.html.twig', [
            'form' => $form,
            'sent' => $request->query->getBoolean('sent'),
        ], new Response(status: \in_array($outcome, [ContactOutcome::Invalid, ContactOutcome::TooMany], true) ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }
}
