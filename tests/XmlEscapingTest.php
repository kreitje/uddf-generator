<?php

declare(strict_types=1);

namespace Kreitje\UddfGenerator\Tests;

use Kreitje\UddfGenerator\Spec\V323\Common\Notes;
use Kreitje\UddfGenerator\Spec\V323\Diver\Buddy;
use Kreitje\UddfGenerator\Spec\V323\Diver\Diver;
use Kreitje\UddfGenerator\Spec\V323\Diver\Owner;
use Kreitje\UddfGenerator\Spec\V323\Diver\PersonalData;
use Kreitje\UddfGenerator\Spec\V323\DiveSite\DiveSite;
use Kreitje\UddfGenerator\Spec\V323\DiveSite\Geography;
use Kreitje\UddfGenerator\Spec\V323\Gas\GasDefinitions;
use Kreitje\UddfGenerator\Spec\V323\Gas\Mix;
use Kreitje\UddfGenerator\Spec\V323\Generator\Generator;
use Kreitje\UddfGenerator\Spec\V323\ProfileData\Dive;
use Kreitje\UddfGenerator\Spec\V323\ProfileData\InformationAfterDive;
use Kreitje\UddfGenerator\Spec\V323\ProfileData\InformationBeforeDive;
use Kreitje\UddfGenerator\Spec\V323\ProfileData\ProfileData;
use Kreitje\UddfGenerator\Spec\V323\ProfileData\RepetitionGroup;
use Kreitje\UddfGenerator\Spec\V323\ProfileData\Waypoint;
use Kreitje\UddfGenerator\Spec\V323\UddfGenerator;
use Kreitje\UddfGenerator\UddfParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class XmlEscapingTest extends TestCase
{
    private function document(string $text): UddfGenerator
    {
        return new UddfGenerator(
            generator: new Generator(name: $text),
            diver: new Diver(
                new Owner('owner', new PersonalData($text, $text)),
                [new Buddy('buddy', new PersonalData($text, $text))],
            ),
            diveSites: [new DiveSite('site', $text, geography: new Geography($text))],
            gasDefinitions: new GasDefinitions([new Mix('mix', $text, 0.21, 0.79)]),
            profileData: new ProfileData([
                new RepetitionGroup('group', [
                    new Dive(
                        'dive',
                        new InformationBeforeDive(new \DateTimeImmutable('2026-01-01T10:00:00')),
                        [new Waypoint(0.0, 0.0), new Waypoint(10.0, 60.0)],
                        new InformationAfterDive(10.0, 60.0, notes: new Notes([$text])),
                    ),
                ]),
            ]),
        );
    }

    private function assertTextSurvives(string $expected, string $text): void
    {
        $parsed = (new UddfParser())->parse($this->document($text)->generate());

        self::assertInstanceOf(UddfGenerator::class, $parsed);
        self::assertSame($expected, $parsed->generator->name);
        self::assertSame($expected, $parsed->diver->owner->personalData->firstName);
        self::assertSame($expected, $parsed->diver->buddies[0]->personalData->lastName);
        self::assertSame($expected, $parsed->diveSites[0]->name);
        self::assertSame($expected, $parsed->diveSites[0]->geography->location);
        self::assertSame($expected, $parsed->gasDefinitions->mixes[0]->name);
        self::assertSame(
            [$expected],
            $parsed->profileData->repetitionGroups[0]->dives[0]->informationAfterDive->notes->paragraphs,
        );
    }

    /** @return array<string, array{string}> */
    public static function textProvider(): array
    {
        return [
            'ampersand' => ['Bob & Sue'],
            'bare entity start' => ['AT&T; R&D'],
            'text that looks like an entity' => ['&amp; &lt;b&gt; &#65;'],
            'angle brackets and quotes' => ['<b>5 > 3</b> "it\'s"'],
            'CDATA end marker' => ['a ]]> b'],
            'accents and emoji' => ['Café Ñandú 🐢'],
            'line breaks' => ["One\r\nTwo\nThree\tFour"],
        ];
    }

    #[DataProvider('textProvider')]
    public function testTextSurvivesGeneratingAndParsing(string $text): void
    {
        $this->assertTextSurvives($text, $text);
    }

    public function testCharactersThatXmlForbidsAreRemoved(): void
    {
        $this->assertTextSurvives('Great dive', "Great\x00\x0B\x1F dive\u{FFFF}");
    }

    public function testAmpersandIsEscapedOnce(): void
    {
        $xml = $this->document('Bob & Sue')->generate();

        self::assertStringContainsString('<para>Bob &amp; Sue</para>', $xml);
        self::assertStringNotContainsString('&amp;amp;', $xml);
    }

    public function testEmptyTextStillProducesAnEmptyElement(): void
    {
        $xml = $this->document('')->generate();

        self::assertStringContainsString('<para/>', $xml);
    }
}
