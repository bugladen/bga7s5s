# Action_05Serenissima unavailable — Engaged gate

## Question
User: Bureaucracy in discard, but no Engaged at Patricia's location — is the Action gated on Engaged?

## Answer
Yes it was. `isAvailableToPlayer` needed Covert + eligible discard + nonempty Engaged targets. User then asked to unblock.

## Fix (user request)
Unblock Engaged offer-gate. Cost = Bureaucracy/Discovery in discard (+ Covert) only.
Engaged remains the En Garde *effect* filter (ready still not highlighted).
Empty Engaged on step 2 → Pass button (`actFromCardPass`); Pass pays locker cost, skips Engarde, ActionResolved.
Pass rejected if Engaged targets exist (effect mandatory, not "you may").

Files: Action_05Serenissima.php, State_highDramaPhase05Serenissima_2 (pass transition + actFromCardPass), OnUpdateActionButtons.cad.js (Pass when ids empty), tests.

## WHY Pass still pays locker
Left of • is the cost; player already chose the discard card on step 1. Pass only skips the right-of-• Engarde when nobody is Engaged — does not refund the cost. Cost stays deferred until Pass/target so Back on step 1 remains legal.

## Trap while editing
Engaged vs Engarded look almost identical. Engarde factory = `createCardEngardedEvent` / `EventCardEngarded` (r). Engage = `createCardEngagedEvent` / `EventCardEngaged` (g). A Write rewrite briefly swapped to Engaged and broke the survive-hook test — fixed back to Engarded.

## Tests
`php tests/run.php tests\regression\cad\Action_05Serenissima_Test.php` — 5 PASS.
