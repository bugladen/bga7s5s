# Decipher the Strands sink log wrong player

## Bug
Notify: `${card_inject_code}: ${player_name} has chosen to sink ${card_count} cards.` showed the opponent (deck owner), not the player controlling `_02005`.

## Why
In `actFromCardWithIds` for state `02005_4`, `$playerId` is loaded from `Game::CHOSEN_OPPONENT` for deck validation / sink writes. That same local was reused for `getPlayerNameById($playerId)` in the notify. Reorder step (`02005_5`) already used `getActivePlayerName()`; manipulate announce already used `$this->ControllerId`. Only the sink line was wrong.

## Fix
Pass `$this->ControllerId` for `player_name`. Left a WHY comment so nobody "fixes" it back to `$playerId` thinking the variable name means the chooser.

## Tests
`tests\regression\tac\Card_02005_Test.php` — 11 pass. Suite does not assert notify args; behavior change is log-only.
