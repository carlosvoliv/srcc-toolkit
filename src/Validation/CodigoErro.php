<?php

declare(strict_types=1);

namespace Srcc\Validation;

/**
 * SRCC business error codes (spec §12) the institution can check *before*
 * sending, plus the layout-level catch-all EGEN0043 (mandatory field / domain,
 * enforced by the XSD). Registry-side codes that need server state or the time
 * window (grade horária, adesão, "registro ativo para inativação", duplicate
 * file name) are intentionally out of scope here.
 */
enum CodigoErro: string
{
    case Ercc0007 = 'ERCC0007';
    case Ercc0008 = 'ERCC0008';
    case Ercc0017 = 'ERCC0017';
    case Ercc0018 = 'ERCC0018';
    case Ercc0019 = 'ERCC0019';
    case Ercc0020 = 'ERCC0020';
    case Ercc0021 = 'ERCC0021';
    case Ercc0022 = 'ERCC0022';
    case Ercc0023 = 'ERCC0023';
    case Ercc0024 = 'ERCC0024';
    case Ercc0025 = 'ERCC0025';
    case Ercc0026 = 'ERCC0026';
    case Ercc0027 = 'ERCC0027';
    case Ercc0028 = 'ERCC0028';
    case Ercc0029 = 'ERCC0029';
    case Ercc0030 = 'ERCC0030';
    case Ercc0031 = 'ERCC0031';
    case Ercc0032 = 'ERCC0032';
    case Ercc0033 = 'ERCC0033';
    case Ercc0034 = 'ERCC0034';
    case Ercc0035 = 'ERCC0035';
    case Ercc0036 = 'ERCC0036';
    case Ercc0037 = 'ERCC0037';
    case Ercc0038 = 'ERCC0038';
    case Ercc0040 = 'ERCC0040';
    case Ercc0041 = 'ERCC0041';
    case Ercc0042 = 'ERCC0042';
    case Egen0043 = 'EGEN0043';

    public function mensagem(): string
    {
        return match ($this) {
            self::Ercc0007 => 'O CPF informado é inválido',
            self::Ercc0008 => 'O CNPJ informado é inválido',
            self::Ercc0017 => 'O Tipo do Empregador foi informado fora do domínio',
            self::Ercc0018 => 'O Número do Benefício deve ser informado para o Tipo de Empregador: INSS',
            self::Ercc0019 => 'O Canal de Liquidação foi informado fora do domínio',
            self::Ercc0020 => 'O Tipo do Evento foi informado fora do domínio',
            self::Ercc0021 => 'A Data do Contrato de Origem deve ser informada para o Tipo de Evento: Portabilidade com redução de PMT',
            self::Ercc0022 => 'A Data do Contrato de Origem deve ser informada para o Tipo de Evento: Refinanciamento com redução de PMT',
            self::Ercc0023 => 'A Data da Liquidação deve ser informada para o Tipo de Evento: Liquidação Antecipada',
            self::Ercc0024 => 'O Canal de Liquidação deve ser informado para o Tipo de Evento: Liquidação Antecipada',
            self::Ercc0025 => 'Não é permitido informar o Número do Benefício para Tipo de Empregador diferente de INSS',
            self::Ercc0026 => 'Não é permitido informar datas posteriores à data atual',
            self::Ercc0027 => 'O período máximo permitido para retroagir foi excedido',
            self::Ercc0028 => 'Não é permitido informar a Data do Contrato de Origem para o Tipo de Evento: Liquidação Antecipada',
            self::Ercc0029 => 'Não é permitido informar o Tipo da Liquidação para o Tipo de Evento: Portabilidade com redução de PMT',
            self::Ercc0030 => 'Não é permitido informar o Tipo da Liquidação para o Tipo de Evento: Refinanciamento com redução de PMT',
            self::Ercc0031 => 'Não é permitido informar em um único arquivo dois registros com a mesma chave (CPF e Número do Contrato)',
            self::Ercc0032 => 'O período máximo permitido entre a Data do Evento e a Data do Contrato de Origem foi excedido',
            self::Ercc0033 => 'O Tipo de Liquidação foi informado fora do domínio',
            self::Ercc0034 => 'O Tipo de Liquidação deve ser informado para o Tipo de Evento: Liquidação Antecipada',
            self::Ercc0035 => 'Não é permitido informar a Data da Liquidação para o Tipo de Evento: Portabilidade com redução de PMT',
            self::Ercc0036 => 'Não é permitido informar a Data da Liquidação para o Tipo de Evento: Refinanciamento com redução de PMT',
            self::Ercc0037 => 'Não é permitido informar o Canal da Liquidação para o Tipo de Evento: Portabilidade com redução de PMT',
            self::Ercc0038 => 'Não é permitido informar o Canal da Liquidação para o Tipo de Evento: Refinanciamento com redução de PMT',
            self::Ercc0040 => 'Caracteres informados no número do contrato não permitidos',
            self::Ercc0041 => 'A situação do registro foi informada fora do domínio',
            self::Ercc0042 => 'Não é permitido informar datas posteriores à data origem do contrato',
            self::Egen0043 => 'Campo obrigatório ausente ou domínio inválido (validação de leiaute)',
        };
    }
}
