# Syrneth Secrets equip before next scheme resolve

## Bug

SS (Init 27) moved Academic, then Through Thick and Thin (lower init) placed Renown *before* SS's optional Artifact purchase. Above-the-bar must finish before the next scheme starts.

## Root cause

All `EventResolveScheme` are queued upfront at **LOW** (turn order). Scheme interactive transitions are normally **MEDIUM** so they drain before the next scheme.

William's post-move equip used **LOW** so it waited for `CardMoved` (MEDIUM move only *queues* CardMoved; a MEDIUM equip queued beside the move FIFO-ran first → stale Location / empty ids). That LOW equip shared the tier with pending `EventResolveScheme` siblings that had **earlier event_ids** → next scheme won.

## Fix

Arm `PlanningEquipDiscountActive` on location confirm when Artifacts are affordable, but do **not** queue `05William_3` there. On `EventCardMoved` (`sourceId` = scheme, `cardId` = `CHOSEN_PERFORMER`, flag armed), queue `05William_3` at **MEDIUM**. Order: CardMoved → equip pick → next EventResolveScheme.

Also disarm if `EventCardMoving` is canceled (no CardMoved would fire; flag would leak into HD equips).

## Why not just MEDIUM at location confirm?

Still races ahead of CardMoved. `CHOSEN_LOCATION` helps args, but pay validation / UI still want Location settled. CardMoved listener keeps both constraints.

## Docs / tests

Updated create-scheme pattern-a / SKILL / references / walkthrough. `Card_05William_Test` +3 cases (CardMoved→MEDIUM, disarmed no-op, canceled Moving disarms). 10/10 PASS.

## Standing rule (user ask)

Capture for future agents: **all abilities above the separation bar must occur before the next scheme.** Rulebook Resolve Scheme: finish above-the-bar text top-to-bottom, then pass clockwise. Noted in create-scheme `SKILL.md` (Base Anatomy), `pattern-a.md` (hard rule), and checklist 53 / 53b (also corrected the outdated LOW post-move advice).

## Feel

The original LOW fix was correct for the stale-Location bug and incomplete for multi-scheme FIFO. Easy to miss because single-scheme games never hit it.
