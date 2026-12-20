# Changelog

## 2.1.0

- PHP 8.1 or later is required (tested on 8.1, 8.2, 8.3 and 8.4); Guzzle 7.9 or later is required, Guzzle 6 is no longer supported.
- `SendVocalCampaignRequest` supports the simulation mode (`setSimulationMode()`), and no longer reads an undeclared property (#23).
- An empty API answer gives an empty array instead of a `TypeError`; an answer that is not a JSON object throws an `UnexpectedValueException` (#24).
- The client takes Guzzle request options as an optional third argument (timeout, proxy, certificate authority bundle...) (#25).
- `getSimulationMode()` returns `false` when the mode was never set, instead of a `TypeError`.
- PHPUnit tests and a GitHub Actions workflow.
