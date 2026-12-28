<?php

    namespace pachno\core\framework;

    use pachno\core\helpers\TextParserMarkdown;
    use PragmaRX\Google2FAQRCode\Google2FA as Google2FAQRCode;
    use PHPUnit\Framework\TestCase;

    class Php85CompatibilityTest extends TestCase
    {

        public function testRequestHandlesMissingAcceptHeader(): void
        {
            $server = $_SERVER;
            unset($_SERVER['HTTP_ACCEPT']);
            try {
                $request = new Request();
                $this->assertSame('', $request->getHttpAcceptHeader());
                $this->assertSame([], $request->getSortedAcceptHeaders());
            } finally {
                $_SERVER = $server;
            }
        }

        public function testI18nDateFormattingReplacesStrftime(): void
        {
            $i18n = new I18n('en_US');
            $timestamp = strtotime('2026-12-28 14:45:00 UTC');

            $this->assertSame('December 28, 2026', $i18n->formatTime($timestamp, 5, true, true));
            $this->assertSame('14h 45m', $i18n->formatTime($timestamp, 18, true, true));
            $this->assertSame('2026-12-28', $i18n->formatTime($timestamp, 24, true, true));
            $this->assertSame('14:45 - Mon Dec 28, 2026', $i18n->formatTime($timestamp, 1, true, true));
        }

        public function testI18nUtf8ConversionUsesMbstring(): void
        {
            $i18n = new class('en_US') extends I18n {
                public function setTestCharset(string $charset): void
                {
                    $this->_charset = $charset;
                }

                public function getCharset()
                {
                    return $this->_charset;
                }
            };
            $i18n->setTestCharset('iso-8859-1');

            $encoded = $i18n->decodeUTF8('Grüße');
            $this->assertSame('Grüße', mb_convert_encoding($encoded, 'UTF-8', 'ISO-8859-1'));
            $this->assertSame('Grüße', $i18n->encodeUTF8($encoded));
        }

        public function testMarkdownParserUsesParsedown(): void
        {
            $parser = new TextParserMarkdown();

            $this->assertStringContainsString('<strong>Bold</strong>', $parser->text('**Bold**'));
        }

        public function testGoogle2faQrCodeGeneration(): void
        {
            $google2fa = new Google2FAQRCode();
            $qr_code = $google2fa->getQRCodeInline('Pachno', 'test@example.com', 'JBSWY3DPEHPK3PXP');

            $this->assertStringStartsWith('data:image/', $qr_code);
        }

    }
