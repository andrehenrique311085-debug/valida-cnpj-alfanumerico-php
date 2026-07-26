<?php

declare(strict_types=1);

require __DIR__ . '/../src/Cnpj.php';

use CnpjComLetras\Cnpj;

use PHPUnit\Framework\TestCase;

final class CnpjTest extends TestCase
{
    public function testExemploOficialReceita(): void
    {
        $this->assertSame('35', Cnpj::checkDigits('12ABC34501DE'));
        $this->assertTrue(Cnpj::isValid('12.ABC.345/01DE-35'));
    }

    public function testMinusculasNormalizadas(): void
    {
        $this->assertTrue(Cnpj::isValid('12abc34501de35'));
    }

    public function testDvErradoInvalido(): void
    {
        $this->assertFalse(Cnpj::isValid('12.ABC.345/01DE-36'));
    }

    public function testCnpjsNumericosReais(): void
    {
        $this->assertTrue(Cnpj::isValid('00.000.000/0001-91'));
        $this->assertTrue(Cnpj::isValid('33.000.167/0001-01'));
        $this->assertFalse(Cnpj::isValid('00.000.000/0001-92'));
    }

    public function testRegrasDeRejeicao(): void
    {
        $this->assertFalse(Cnpj::isValid(''));
        $this->assertFalse(Cnpj::isValid('123'));
        $this->assertFalse(Cnpj::isValid('11111111111111'));
        $this->assertFalse(Cnpj::isValid('12ABC34501DEA5'));
        $this->assertSame('dv_not_numeric', Cnpj::validate('12ABC34501DEA5')['reason']);
        $this->assertFalse(Cnpj::isValid('12ÃBC34501DE35'));
    }

    public function testFormatacao(): void
    {
        $this->assertSame('12.ABC.345/01DE-35', Cnpj::format('12ABC34501DE35'));
        $this->assertSame('12.AB', Cnpj::format('12AB'));
    }

    public function testGeradorMassa(): void
    {
        for ($i = 0; $i < 5000; $i++) {
            $a = Cnpj::generate(true);
            $n = Cnpj::generate(false);
            $this->assertTrue(Cnpj::isValid($a));
            $this->assertMatchesRegularExpression('/[A-Z]/', substr($a, 0, 12));
            $this->assertTrue(Cnpj::isValid($n));
            $this->assertDoesNotMatchRegularExpression('/[A-Z]/', $n);
        }
    }

    public function testExplainCoerente(): void
    {
        $ex = Cnpj::explain('12ABC34501DE');
        $this->assertNotNull($ex);
        $this->assertSame('35', $ex['digits']);
        $this->assertSame(459, $ex['dv1']['sum']);
        $this->assertSame(424, $ex['dv2']['sum']);
    }
}
