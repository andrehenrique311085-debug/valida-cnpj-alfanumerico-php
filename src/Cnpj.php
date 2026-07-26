<?php

declare(strict_types=1);

namespace CnpjComLetras;

/**
 * Validação, formatação e geração de CNPJ alfanumérico (e numérico).
 *
 * Regras conforme a Receita Federal (IN RFB nº 2.229/2024):
 *  - 14 posições: as 12 primeiras (raiz + ordem) podem conter dígitos 0-9 e
 *    letras A-Z; as 2 últimas (dígitos verificadores) são sempre numéricas.
 *  - Valor de cada caractere para o cálculo do DV = código ASCII - 48
 *    ('0'-'9' -> 0-9, 'A'-'Z' -> 17-42).
 *  - DV por módulo 11, com os mesmos pesos do CNPJ tradicional.
 *
 * Porta fiel da implementação de referência em JavaScript usada em
 * https://cnpjcomletras.com.br — mesmo algoritmo e mensagens de erro.
 */
final class Cnpj
{
    /** @var int[] */
    private const WEIGHTS_DV1 = [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
    /** @var int[] */
    private const WEIGHTS_DV2 = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];

    private const DIGITS = '0123456789';
    private const LETTERS = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';

    private function __construct()
    {
        // Classe estática — não instanciável.
    }

    /** Remove máscara (pontos, barra, hífen, espaços) e normaliza para maiúsculas. */
    public static function strip(?string $value): string
    {
        $upper = strtoupper((string) $value);
        return preg_replace('/[.\-\/\s]/', '', $upper) ?? '';
    }

    private static function charValue(string $ch): int
    {
        return ord($ch) - 48;
    }

    /** @param int[] $weights */
    private static function calcDigit(string $base, array $weights): int
    {
        $sum = 0;
        foreach ($weights as $i => $w) {
            $sum += self::charValue($base[$i]) * $w;
        }
        $remainder = $sum % 11;
        return $remainder < 2 ? 0 : 11 - $remainder;
    }

    /** Calcula os 2 dígitos verificadores de uma base de 12 caracteres. Retorna string de 2 dígitos. */
    public static function checkDigits(string $base12): string
    {
        $dv1 = self::calcDigit($base12, self::WEIGHTS_DV1);
        $dv2 = self::calcDigit($base12 . $dv1, self::WEIGHTS_DV2);
        return (string) $dv1 . (string) $dv2;
    }

    /**
     * Valida um CNPJ (com ou sem máscara), aceitando os formatos numérico e alfanumérico.
     *
     * @return array{valid: bool, reason: ?string, stripped: string, formatted: ?string,
     *               isAlphanumeric: bool, expectedDigits: ?string}
     */
    public static function validate(?string $value): array
    {
        $stripped = self::strip($value);
        $result = [
            'valid' => false,
            'reason' => null,
            'stripped' => $stripped,
            'formatted' => null,
            'isAlphanumeric' => false,
            'expectedDigits' => null,
        ];

        if ($stripped === '') {
            $result['reason'] = 'empty';
            return $result;
        }
        if (strlen($stripped) !== 14) {
            $result['reason'] = 'length';
            return $result;
        }
        if (!preg_match('/^[0-9A-Z]{12}[0-9]{2}$/', $stripped)) {
            $result['reason'] = preg_match('/^[0-9A-Z]{14}$/', $stripped) ? 'dv_not_numeric' : 'invalid_chars';
            return $result;
        }
        if (preg_match('/^(.)\1{13}$/', $stripped)) {
            $result['reason'] = 'repeated';
            return $result;
        }

        $result['isAlphanumeric'] = (bool) preg_match('/[A-Z]/', $stripped);
        $expected = self::checkDigits(substr($stripped, 0, 12));
        $result['expectedDigits'] = $expected;

        if (substr($stripped, 12) !== $expected) {
            $result['reason'] = 'check_digits';
            return $result;
        }

        $result['valid'] = true;
        $result['formatted'] = self::format($stripped);
        return $result;
    }

    public static function isValid(?string $value): bool
    {
        return self::validate($value)['valid'];
    }

    /** Aplica a máscara XX.XXX.XXX/XXXX-XX (aceita entrada parcial). */
    public static function format(?string $value): string
    {
        $s = substr(self::strip($value), 0, 14);
        $out = '';
        $len = strlen($s);
        for ($i = 0; $i < $len; $i++) {
            if ($i === 2 || $i === 5) {
                $out .= '.';
            }
            if ($i === 8) {
                $out .= '/';
            }
            if ($i === 12) {
                $out .= '-';
            }
            $out .= $s[$i];
        }
        return $out;
    }

    /**
     * Gera um CNPJ válido para testes.
     *
     * @param bool $alphanumeric true (padrão) -> raiz pode conter letras; false -> só dígitos.
     * @param string|int|null $branch número da ordem/filial (padrão "0001").
     */
    public static function generate(bool $alphanumeric = true, $branch = null): string
    {
        $pool = $alphanumeric ? self::DIGITS . self::LETTERS : self::DIGITS;
        $poolLen = strlen($pool);

        $root8 = '';
        for ($i = 0; $i < 8; $i++) {
            $root8 .= $pool[random_int(0, $poolLen - 1)];
        }

        // Garante ao menos uma letra quando alfanumérico for solicitado.
        if ($alphanumeric && !preg_match('/[A-Z]/', $root8)) {
            $pos = random_int(0, 7);
            $letter = self::LETTERS[random_int(0, 25)];
            $root8 = substr($root8, 0, $pos) . $letter . substr($root8, $pos + 1);
        }

        $branchStr = $branch === null ? '0001' : (string) $branch;
        $branchStr = str_pad(substr($branchStr, -4), 4, '0', STR_PAD_LEFT);

        $base12 = $root8 . $branchStr;
        return $base12 . self::checkDigits($base12);
    }

    /**
     * Retorna o passo a passo do cálculo dos dígitos verificadores (uso didático/depuração).
     *
     * @return array{base: string, dv1: array, dv2: array, digits: string}|null
     */
    public static function explain(?string $value): ?array
    {
        $stripped = self::strip($value);
        if (strlen($stripped) < 12) {
            return null;
        }
        $base12 = substr($stripped, 0, 12);
        if (!preg_match('/^[0-9A-Z]{12}$/', $base12)) {
            return null;
        }

        $steps = static function (string $base, array $weights): array {
            $rows = [];
            $sum = 0;
            foreach ($weights as $i => $w) {
                $v = self::charValue($base[$i]);
                $rows[] = ['char' => $base[$i], 'value' => $v, 'weight' => $w, 'product' => $v * $w];
                $sum += $v * $w;
            }
            $remainder = $sum % 11;
            $digit = $remainder < 2 ? 0 : 11 - $remainder;
            return ['rows' => $rows, 'sum' => $sum, 'remainder' => $remainder, 'digit' => $digit];
        };

        $dv1 = $steps($base12, self::WEIGHTS_DV1);
        $dv2 = $steps($base12 . $dv1['digit'], self::WEIGHTS_DV2);

        return [
            'base' => $base12,
            'dv1' => $dv1,
            'dv2' => $dv2,
            'digits' => (string) $dv1['digit'] . (string) $dv2['digit'],
        ];
    }
}
