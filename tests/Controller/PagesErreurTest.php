<?php

namespace App\Tests\Controller;

use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Environment;

class PagesErreurTest extends KernelTestCase
{
    #[TestWith([403, 'Accès refusé'])]
    #[TestWith([404, 'Page introuvable'])]
    #[TestWith([500, 'Erreur du serveur'])]
    public function testPagePersonnalisee(int $code, string $titre): void
    {
        self::getContainer()->get(RequestStack::class)->push(Request::create('/'));

        // Nom sous lequel Symfony cherche la page d'erreur en production
        $page = self::getContainer()->get(Environment::class)->render('@Twig/Exception/error'.$code.'.html.twig');

        self::assertStringContainsString('<h1>'.$titre.'</h1>', $page);
    }
}
