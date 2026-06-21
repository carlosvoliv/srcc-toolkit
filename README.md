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
- **`Validation`** — the ERCC oracle. `ValidadorArcc001` runs the full §11/§12
  rule set (formats, domains, the INSS/benefit and event/settlement conditional
  rules, batch CPF+contract duplicates) and `ValidadorArcc002` the consultation
  subset. Both accumulate every `Violacao` (code + field + message) instead of
  stopping at the first, so the operator can fix all flagged rows at once. The
  retro/gap windows (ERCC0027/0032), absent from the public manual, are opt-in.

- **`Serialization`** — `XmlWriter` emits the `<ARCC001>`/`<ARCC002>` layouts
  (fields in spec order, optional ones omitted when null); `NomeArquivo` builds
  and parses the `<tipo>_<ISPB>_<AAAAMMDD>_<NNNNN>` file name; `Encoding`
  converts to the UTF-16BE-without-BOM file channel; `PayloadApi` emits the
  operation field map for the JSON API body.

- **`Ingestion`** — `CsvReader` maps the positional, `;`-separated upload (§13)
  into raw inputs (header discarded, optional columns blank-tolerant, dateless
  `AAAAMMDD` expanded to `AAAA-MM-DD`), for ARCC001 and ARCC002.
- **`Retorno`** — `RetParser` reads the return files (ARCC001RET / ARCC002RET)
  into accepted/rejected items carrying the `CodErro`, keyed by CPF+contract so
  the sender can reconcile. Tolerant of leading noise before the XML.

Next: an operation-screen demo (send a batch — CSV / manual / DB — fix the
flagged rows, send, reconcile the return).

## Development

```bash
composer install
composer test    # PHPUnit
composer lint    # Pint (dry-run)
```

## License

MIT
