<?php

declare(strict_types=1);

require __DIR__ . '/../src/Cnpj.php';

use CnpjComLetras\Cnpj;

$failures = 0;

function assertTrue(bool $cond, string $label): void
{
    global $failures;
    if ($cond) {
        echo "PASS  $label\n";
    } else {
        $failures++;
        echo "FAIL  $label\n";
    }
}

// Exemplo oficial da Receita Federal (documento "Cálculo do DV do CNPJ Alfanumérico")
assertTrue(Cnpj::checkDigits('12ABC34501DE') === '35', 'exemplo oficial 12.ABC.345/01DE -> DV 35');
assertTrue(Cnpj::isValid('12.ABC.345/01DE-35'), 'exemplo oficial com mascara e valido');
assertTrue(Cnpj::isValid('12abc34501de35'), 'minusculas sao normalizadas');
assertTrue(!Cnpj::isValid('12.ABC.345/01DE-36'), 'DV errado e invalido');

// CNPJs numéricos reais conhecidos
assertTrue(Cnpj::isValid('00.000.000/0001-91'), 'CNPJ numerico valido (00.000.000/0001-91)');
assertTrue(Cnpj::isValid('33.000.167/0001-01'), 'CNPJ numerico valido (33.000.167/0001-01)');
assertTrue(!Cnpj::isValid('00.000.000/0001-92'), 'CNPJ numerico com DV errado');

// Regras de rejeição
assertTrue(!Cnpj::isValid(''), 'vazio');
assertTrue(!Cnpj::isValid('123'), 'curto');
assertTrue(!Cnpj::isValid('11111111111111'), 'repetido');
assertTrue(!Cnpj::isValid('12ABC34501DEA5'), 'DV com letra e invalido');
assertTrue(Cnpj::validate('12ABC34501DEA5')['reason'] === 'dv_not_numeric', 'razao: DV nao numerico');
assertTrue(!Cnpj::isValid('12ÃBC34501DE35'), 'caractere fora de A-Z/0-9');

// Formatação
assertTrue(Cnpj::format('12ABC34501DE35') === '12.ABC.345/01DE-35', 'mascara completa');
assertTrue(Cnpj::format('12AB') === '12.AB', 'mascara parcial');

// Gerador: 5000 alfanuméricos e 5000 numéricos, todos devem validar
$genOk = true;
for ($i = 0; $i < 5000; $i++) {
    $a = Cnpj::generate(true);
    $n = Cnpj::generate(false);
    if (!Cnpj::isValid($a) || !preg_match('/[A-Z]/', substr($a, 0, 12))) {
        $genOk = false;
        echo "gen alfa falhou: $a\n";
        break;
    }
    if (!Cnpj::isValid($n) || preg_match('/[A-Z]/', $n)) {
        $genOk = false;
        echo "gen num falhou: $n\n";
        break;
    }
}
assertTrue($genOk, '10.000 CNPJs gerados validam');

// Explain coerente com checkDigits
$ex = Cnpj::explain('12ABC34501DE');
assertTrue($ex !== null && $ex['digits'] === '35' && $ex['dv1']['sum'] === 459 && $ex['dv2']['sum'] === 424, 'explain: somas e DVs corretos');

echo $failures === 0 ? "\nTodos os testes passaram.\n" : "\n$failures teste(s) falharam.\n";
exit($failures === 0 ? 0 : 1);
