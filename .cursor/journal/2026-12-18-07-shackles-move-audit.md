# Shackles (`_03066`) Move-Interaction Audit Across All Cards

## Why This Audit Was Needed

`Shackles` (`modules/php/cards/faf/_03066.php`) stamps `Game::SHACKLES_CONDITION` on an opposing City character until unequipped or destroyed at `EventHighDramaPhaseEnd`. `Character::eventCheckCore()` rejects `EventCardMoving` (unless `$event->unstoppable`) when `SHACKLES_CONDITION` or `HARPOON_CONDITION` is present.

However, relying solely on `eventCheckCore()` at move-resolution time caused **five systemic failure modes** across the codebase:

1. **Basic Move & Pure-Move Availability/UI Traps**: `Theah::playerCanMove()`, `Theah::characterCanMove()`, `ArgumentsTrait::argsHighDramaMoveActionChoosePerformer()`, and ~50 pure-move cards offered Shackled characters as movable performers or targets — leading to wasted costs, dead-end no-Back states, or error popups.
2. **Uncaught `UserException` Deadlocks in `handleEvent()`**: `Theah::queueEvent()` catches `UserException` and drops only that event, whereas `Theah::runEvents()` does **not** catch `UserException` thrown from `handleEvent()`. Cards that called `$theah->eventCheck($moveEvent)` directly inside `handleEvent()` (`EventCharacterTargeted` / `EventActionTriggered` / `EventCardMoved`) would permanently deadlock the table if a target was Shackled (or became Shackled via a redirect like Vittoria/Divine Intervention).
3. **"Do As Much As Possible" (Rulebook p. 21) Broken on Multi-Effect Cards**: Cards with independent effects alongside a move (e.g., `Action_01046a` Engage+Wound+Move, `Action_01117` Move Renown+Move Ekaterina, `Action_03032` Wound+Move+Extra Action, `Action_04015` Dietrichs Move+Heal+Discard, `Action_04028`/`Action_04032`/`Action_05Retainer` two-character moves, `Action_04cd04` Uncontrol+Move) either called direct `eventCheck($moveEvent)` (killing the whole action or soft-locking in a no-Back location picker) or refused to resolve when one character couldn't move.
4. **Dependent / Cost-Gated Effects Firing Without the Move**: Cards like `Action_01028` (Thug moving gives +1 Influence), `Action_03051` (Yepikhodov en garde attachments at destination), `Action_03026` (move then wound at new location), `Action_05DabneyUS01` (move then challenge), `Reaction_02058` (move to intervene) would either grant phantom bonuses, wound at the wrong location, or illegally intervene without moving.
5. **Notification / State-Update Ordering Bugs**: Several actions (`FrameworkActionsTrait::actHighDramaMoveActionDestinationChosen`, `Action_01085`, `Action_04004`, `Reaction_01039`, `Reaction_01089`, `Reaction_03027b`, `Reaction_03049`) sent `"moves to X"` notifications or called `$this->setUsed(true)` before checking whether the move could actually succeed.

## Key Design Decisions

- **Added `Character::cannotMove(): bool`** (`modules/php/cards/Character.php`): Single source of truth checking `hasCondition(Game::SHACKLES_CONDITION) || hasCondition(Game::HARPOON_CONDITION)`. Centralizing this prevents future drift between Shackles, Harpoon, and any future cannot-move restraint.
- **No direct `$theah->eventCheck($moveEvent)` inside `handleEvent()`**: Let `queueEvent()` run `eventCheck()` safely so a blocked move drops cleanly without throwing an uncaught `UserException` out of `runEvents()`. Only call `eventCheck()` directly in `actFromAction*` when we intentionally want to reject the player's interactive click before mutating state/notifying.
- **Rulebook Trichotomy Applied Consistently**:
  - **Pure-move** (or move-dependent): Exclude `! $c->cannotMove()` from `isAvailableToPlayer()`, `getPerformersForAction()`, `getArgsFromAction()`, and `isValidTargetForAbility()`.
  - **Two-character moves** (`Action_04028`, `Action_04032`, `Action_05Retainer`): Remain available as long as at least one character can move; queue only the movable character(s)' `EventCardMoving` and log accurately.
  - **Independent multi-effect** (`Action_01046a`, `Action_01117`, `Action_03026`, `Action_03032`, `Action_04015`, `Action_04cd04`): Skip no-Back location pickers when `cannotMove()` and resolve all remaining non-move effects cleanly.
  - **Engaged + Shackled dual-choice targets** (`Action_01026`, `Action_01044`, `Action_04049`): Exclude targets that are both Engaged and Shackled (since neither effect can happen), and disallow the Move branch when Shackled.

## Scope & Verification

- Audited all ~95 remaining move-capable files across `core` (`_7s5s`), `tac`, `faf`, `bas`, and `cad` (building on the prior duel-card audit in `2026-12-18-06-harpoon-swap-move-audit.md`).
- Updated 68 card/framework files + `StatesTrait.php` + `Action_01060_Test.php` + `Card_03066_Test.php`.
- Verified `php tests/run.php` passes completely (exit code 0).
- Codified the compatibility checklist in `.cursor/rules/shackles-move-compatibility.mdc` (auto-scoped to `**/cards/**/*.php`), cross-linked it from `.cursor/rules/harpoon-swap-move-compatibility.mdc`, and added pointers in all 7 `.claude/skills/create-*/wiring.md` files so future card creation inherits these rules automatically.
