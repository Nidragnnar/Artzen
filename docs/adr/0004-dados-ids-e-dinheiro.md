# ADR 0004 — Identificadores, dinheiro e datas

- Status: aceita (2026-12-19)

## Decisão
- Chave primária **UUID v7** (tipo `uuid` nativo do PostgreSQL; trait `HasUuids` do Laravel). Sem ID numérico exposto.
- Dinheiro em **inteiro de unidades mínimas** (`bigint`, centavos) + `currency char(3)` (BRL, USD).
- Nunca somar moedas diferentes; sem conversão cambial sem cotação confiável.
- Timestamps em UTC; prazos como `date` interpretados no fuso do workspace.
- Enums como `varchar` + `CHECK`, espelhados em Enums PHP.
- Cada migration é criada na fase que a usa.
