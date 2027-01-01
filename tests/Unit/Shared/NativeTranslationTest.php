<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared;

use App\Shared\LocaleCatalog;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Translation\DataCollector\TranslationDataCollector;
use Symfony\Component\Translation\DataCollectorTranslator;

final class NativeTranslationTest extends KernelTestCase
{
    public function testEverySupportedLocaleLoadsItsNativeXliffCatalog(): void
    {
        $translator = $this->translator();

        foreach (LocaleCatalog::codes() as $locale) {
            $catalogue = $translator->getCatalogue($locale);
            self::assertSame($locale, $catalogue->getLocale());
            self::assertTrue($catalogue->defines('home.title', 'messages'), $locale);
            self::assertNotSame(
                'home.title',
                $translator->trans('home.title', [], 'messages', $locale),
                $locale
            );
        }
    }

    public function testReferenceCatalogsAreCompleteAndDraftCatalogsAreSubsets(): void
    {
        $translator = $this->translator();
        $french = $translator->getCatalogue('fr')->all('messages');
        $english = $translator->getCatalogue('en')->all('messages');

        self::assertCount(135, $french);
        self::assertCount(135, $english);
        self::assertSame(array_keys($french), array_keys($english));

        foreach (LocaleCatalog::codes() as $locale) {
            if (in_array($locale, ['fr', 'en'], true)) {
                continue;
            }

            $messages = $translator->getCatalogue($locale)->all('messages');
            self::assertCount(90, $messages, $locale);
            self::assertSame([], array_diff_key($messages, $french), $locale);
            self::assertArrayNotHasKey('orchestrator.environment_overview', $messages, $locale);
        }
    }

    public function testNativeTranslatorUsesFallbackAndReturnsMissingId(): void
    {
        $translator = $this->translator();

        self::assertSame(
            'Vue d’ensemble des environnements et de leur configuration déclarée.',
            $translator->trans('orchestrator.environment_overview', [], 'messages', 'es')
        );
        self::assertSame(
            'Overview of environments and their declared configuration.',
            $translator->trans('orchestrator.environment_overview', [], 'messages', 'en')
        );
        self::assertSame(
            'missing.native_key',
            $translator->trans('missing.native_key', [], 'messages', 'es')
        );
    }

    public function testNativeCollectorRecordsDefinedFallbackAndMissingMessages(): void
    {
        $translator = $this->translator();
        $translator->trans('home.title', [], 'messages', 'fr');
        $translator->trans('orchestrator.environment_overview', [], 'messages', 'es');
        $translator->trans('missing.native_key', [], 'messages', 'es');

        $messages = $translator->getCollectedMessages();
        self::assertCount(3, $messages);
        self::assertSame(DataCollectorTranslator::MESSAGE_DEFINED, $messages[0]['state']);
        self::assertSame(DataCollectorTranslator::MESSAGE_EQUALS_FALLBACK, $messages[1]['state']);
        self::assertSame(DataCollectorTranslator::MESSAGE_MISSING, $messages[2]['state']);
        self::assertSame('fr', $messages[1]['fallbackLocale']);
        self::assertNull($messages[2]['fallbackLocale']);

        $collector = static::getContainer()->get('data_collector.translation');
        self::assertInstanceOf(TranslationDataCollector::class, $collector);
        $collector->collect(Request::create('/es/'), new Response());
        $collector->lateCollect();

        self::assertSame('translation', $collector->getName());
        self::assertSame(1, $collector->getCountDefines());
        self::assertSame(1, $collector->getCountFallbacks());
        self::assertSame(1, $collector->getCountMissings());
    }

    private function translator(): DataCollectorTranslator
    {
        self::bootKernel();
        $translator = static::getContainer()->get('translator');
        self::assertInstanceOf(DataCollectorTranslator::class, $translator);

        return $translator;
    }
}
