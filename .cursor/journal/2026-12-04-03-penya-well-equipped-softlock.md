# Penya sink → Well-Equipped empty performer soft-lock

## Bug
Live: Penya City Action (Action_04cd01b) sunk Penya (only attachment on Valeri) to play Well-Equipped from opponent discard. Landed on `highDramaInHandActionChoosePerformer` with **zero** legal performers. `ABNORMAL_FLOW` hid Back — soft-lock.

## Why
Penya sink is paid at commit **before** the stolen Risk's performer/pay UI. Availability probed Well-Equipped while Penya was still attached (`countsAsEquipped` true). After sink, Valeri was unequipped → empty chooser.

Same class as in-play Crabs/Siren's empty-performer escape (2026-10-31), but in-hand had no Pass and Back is intentionally hidden under abnormalFlow (clone injection).

## Fix
1. **Prevention (`Action_04cd01b`)**: `withPenyaSinkSimulated` temporarily clears Penya's AttachedToId + host Attachments around availability probes (isAvailable + args list). Well-Equipped (and any other post-sink gate) only offered if still legal after sink. Also added Improvising's `withDiscardRiskControlledBy` (Patricia ControllerId hole noted 2026-11-28).
2. **Escape**: `actHighDramaInHandActionCancelNoPerformer` — Pass when ids empty. Clone shells discard-as-played so PendingCleanup + ActionResolved sinks the stolen Risk; non-clones stay in hand. `cancelled` → PLAYER_TURN_EVENTS. JS Pass button; zombie picks cancel when empty.

## WHY not delay the sink
Card text / existing commit comments: sink is the cost, paid at commit so opponent/risk Back does not refund. Simulating post-cost board for availability keeps that timing.

## Tests
- Action_04cd01b: Well-Equipped blocked when Penya is sole attachment; still offered with a second weapon; Attachments[] wired in `equipped()`.
- FrameworkActions: in-hand CancelNoPerformer resolve / refuse.

## Live table
Stuck game needs this build uploaded; Pass on empty chooser unsticks after deploy. Cannot repair mid-flight without the new action. Penya stays sunk (cost already paid).
