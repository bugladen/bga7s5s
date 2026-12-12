# Equip-from-hand pay: null CHOSEN_CARD → MySQL 1064 softlock

## Bug
Live table T961196874 — page load while in `highDramaEquipActionPayForAttachmentFromHand`:

`SELECT card_serialized FROM card WHERE card_id = ` (empty) → MySQL 1064.

Stack: `argsHighDramaEquipActionPayForAttachmentFromHand` → `getCardObjectFromDb(NULL)` via `globals->get(CHOSEN_CARD)`.

Same class as in-hand pay null (2026-11-25-01 / Fraternité Pass) but different global: not stale active player — missing attachment id.

## Why CHOSEN_CARD can be gone
`CHOSEN_CARD` is the shared scratch global (Game.php comment: reused by duel actions/reactions). Equip select sets it, then EnteringPayState opens a reaction window (Yevgeni/Aurora/02021/nested Fraternité pay, etc.) before `endOfEvents` → pay UI. Any nested path that deletes/nulls/overwrites `CHOSEN_CARD` leaves pay args with null. From-play pay and `actHighDramaEquipAttachment` had the same read.

Card-specific equip UIs (Rum/Corncob/Teens/01044) already use `CHOSEN_ATTACHMENT` for this reason. HD basic equip did not.

## Fix
1. **Select (hand + play + Let's Haggle 01147)** — also `set(CHOSEN_ATTACHMENT, id)`.
2. **EventHub EnteringPayState** when `PAY_STATE_EQUIP_ATTACHMENT` — re-pin `CHOSEN_ATTACHMENT` from `event->cardId` so nested reaction clutter cannot erase the equip target before pay.
3. **Pay args + actHighDramaEquipAttachment** — prefer `CHOSEN_ATTACHMENT`, fall back to `CHOSEN_CARD`.
4. **getCardObjectFromDb** — reject null/empty before SQL (UserException instead of 1064). Still softlocks a fully-corrupt table, but stops the syntax-error softlock shape.

## Why not only null-guard
Guard alone turns page-load 1064 into a UserException softlock with no recovery. Pinning `CHOSEN_ATTACHMENT` is the actual fix so pay can still render after CHOSEN_CARD reuse.

## Tests
- `ArgumentsTrait_HighDrama_Test`: pay args with CHOSEN_ATTACHMENT set, CHOSEN_CARD deleted
- `FrameworkActions_EquipClaim_Test`: select asserts CHOSEN_ATTACHMENT

## Stuck live table
Already in pay with both globals empty still needs admin nudge. New games / mid-flow after EnteringPayState re-pin should be fine.
