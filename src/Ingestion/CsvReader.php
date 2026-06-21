<?php

declare(strict_types=1);

namespace Srcc\Ingestion;

use Srcc\Domain\ConsultaInput;
use Srcc\Domain\OperacaoInput;

/**
 * Reads the SRCC CSV upload (spec §13) into raw inputs: the first line is the
 * header and is discarded, columns are `;`-separated and positional (order
 * matters), optional columns are present but may be blank, and date columns
 * carry no dashes (`AAAAMMDD`) — they are expanded back to the layout's
 * `AAAA-MM-DD` so the validator and serializer see a single date shape.
 */
final class CsvReader
{
    /** @var list<string> */
    private const COLUNAS_ARCC001 = [
        'identdPartAdmdo', 'numCpf', 'tpEmpregador', 'numBeneficio', 'numMatricula',
        'numContrato', 'sitRegistro', 'tpEvento', 'dtEvento', 'dtContratoOrigem',
        'dtLiquidacaoContrato', 'canalLiquidacao', 'tpLiquidacao',
    ];

    /** @var list<string> */
    private const DATAS_ARCC001 = ['dtEvento', 'dtContratoOrigem', 'dtLiquidacaoContrato'];

    /** @var list<string> */
    private const COLUNAS_ARCC002 = [
        'identdPartAdmdo', 'numCpf', 'tpEmpregador', 'numBeneficio', 'numMatricula', 'dtBaseConsulta',
    ];

    /** @var list<string> */
    private const DATAS_ARCC002 = ['dtBaseConsulta'];

    /** @return list<OperacaoInput> */
    public function lerArcc001(string $conteudo): array
    {
        return array_map(
            static fn (array $linha): OperacaoInput => OperacaoInput::fromArray($linha),
            $this->linhas($conteudo, self::COLUNAS_ARCC001, self::DATAS_ARCC001),
        );
    }

    /** @return list<ConsultaInput> */
    public function lerArcc002(string $conteudo): array
    {
        return array_map(
            static fn (array $linha): ConsultaInput => ConsultaInput::fromArray($linha),
            $this->linhas($conteudo, self::COLUNAS_ARCC002, self::DATAS_ARCC002),
        );
    }

    /**
     * @param  list<string>  $colunas
     * @param  list<string>  $datas
     * @return list<array<string, string|null>>
     */
    private function linhas(string $conteudo, array $colunas, array $datas): array
    {
        $linhas = preg_split('/\r\n|\r|\n/', trim($conteudo)) ?: [];
        array_shift($linhas); // header line is discarded

        $resultado = [];
        foreach ($linhas as $linha) {
            if (trim($linha) === '') {
                continue;
            }

            $valores = explode(';', $linha);
            $registro = [];
            foreach ($colunas as $i => $campo) {
                $bruto = isset($valores[$i]) ? trim($valores[$i]) : '';
                $valor = $bruto === '' ? null : $bruto;
                if ($valor !== null && in_array($campo, $datas, true)) {
                    $valor = $this->expandirData($valor);
                }
                $registro[$campo] = $valor;
            }
            $resultado[] = $registro;
        }

        return $resultado;
    }

    /** `AAAAMMDD` → `AAAA-MM-DD`; anything else is left untouched for the validator to flag. */
    private function expandirData(string $valor): string
    {
        if (preg_match('/^\d{8}$/', $valor) !== 1) {
            return $valor;
        }

        return substr($valor, 0, 4).'-'.substr($valor, 4, 2).'-'.substr($valor, 6, 2);
    }
}
