---
name: transaction-import
description: How bank-statement import strategies are structured (Nubank CSV files) and how imported transactions are deduped. Use when working on app/Actions/ImportTransactionsFile or the transaction import feature.
---

### Transaction import

`app/Actions/ImportTransactionsFile/` contains bank-statement import strategies (`ProcessNubankCreditCardFile`, `ProcessNubankCurrencyFile`) behind `CsvStrategy`/the `ImportTransactionsFileTypes` enum, wired through `ProcessNubankCreditCardFiles`/`ProcessNubankCurrencyFiles` contracts. Imported transactions carry an `import_hash` used by `RemovesDuplicatedTransactions` (on `ManageTransaction`) to dedupe re-imports.
