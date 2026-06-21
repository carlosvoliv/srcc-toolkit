# srcc-toolkit

A framework-agnostic PHP engine for the **SRCC** (*Serviço de Registro de Crédito
Consignado*, operated by Núclea): build, **validate** and serialize the **ARCC001**
(operation registration) and **ARCC002** (contract-condition consultation)
messages from the public spec **MAPX-OP093-2021**.

The headline is the **regulatory rule validator**: the conditional business rules
that decide whether an operation can be sent are modelled as a testable engine
that returns per-operation, per-field violations carrying their **ERCC** codes —
so an operator can fix exactly what's wrong before sending.

> Grounded only in Núclea's **public** layout manual
> ([MAPX-OP093-2021](https://www2.nuclea.com.br/Compliance/MAPX-OP093-2021%20-%20Manual%20de%20Leiautes%20de%20Arquivos%20do%20SRCC.pdf),
> classified *público*). No institution-specific endpoints, payloads or data.

## Status

Early. The domain is in place:

- **`Domain`** — the enums (`TipoEmpregador`, `TipoEvento`, `CanalLiquidacao`,
  `TipoLiquidacao`, `SituacaoRegistro`) and value objects (`Cpf` with check
  digits, `CnpjBase`, `Contrato`, `Beneficio`, `DataSrcc`) per the field
  dictionary, plus the raw `OperacaoInput` (ARCC001) and `ConsultaInput`
  (ARCC002) — the correctable shapes a source produces.

Next: the `Validation` engine (the ERCC oracle for ARCC001 + ARCC002),
serialization (XML file layout + JSON API), CSV ingestion, the return parser,
and an operation-screen demo (send a batch — CSV / manual / DB — fix the
flagged rows, send, reconcile the return).

## Development

```bash
composer install
composer test    # PHPUnit
composer lint    # Pint (dry-run)
```

## License

MIT
