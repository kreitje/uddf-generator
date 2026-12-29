<?php

declare(strict_types=1);

namespace Kreitje\UddfGenerator;

/**
 * A DOMDocument whose createElement() writes its value as literal text.
 *
 * The built-in method reads "&" in the value as the start of an entity, so
 * "Bob & Sue" loses its text and "&amp;" turns into "&". Callers pass plain,
 * unescaped text.
 *
 * @internal
 */
final class XmlDocument extends \DOMDocument
{
    /** Control characters, U+FFFE and U+FFFF, which XML 1.0 does not allow even when escaped. */
    private const FORBIDDEN_CHARACTERS = '/[\x00-\x08\x0B\x0C\x0E-\x1F]|\xEF\xBF[\xBE\xBF]/';

    public function createElement(string $localName, string $value = ''): \DOMElement
    {
        $element = parent::createElement($localName);
        $text = (string) preg_replace(self::FORBIDDEN_CHARACTERS, '', $value);

        if ($text !== '') {
            $element->appendChild($this->createTextNode($text));
        }

        return $element;
    }
}
