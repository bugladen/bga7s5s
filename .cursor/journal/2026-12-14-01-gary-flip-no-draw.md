# Gary A-side Forced: no draw on flip (v44)

Eddie: 05Gary printed text changed. Forced no longer draws 2 when she flips.

## Print (05Gary.v44.jpg / CAD-17A)
`Forced: When Rena has four or more wounds • Flip her. *(She retains all attachments, wounds, and states).*`

No "Draw two cards" clause.

## Change
- `_05Gary::handleEvent(EventCharacterWounded)`: removed the two `createCardDrawnEvent` queue + the "draws two cards, then Rena flips" notify. Still sync `flipToBSide` at 4+ wounds (same-Id A→B).
- `$this->Text` synced to v44 (comma drop on setup line + retain parenthetical on Forced).
- `Card_05Gary_Test`: threshold case now asserts **zero** draws + flip; renamed cases accordingly.

## WHY leave flip sync
Same as before — same numeric Id class swap must finish before later handlers still see A-side. Draw queue order used to matter for printed Draw→Flip; with draw gone, only the sync flip remains.

## Not touched
B-side (`_05GaryFlipped`), Reaction/Technique, setup equip. Flipped art Panache read looked ambiguous vs code `Panache = 5` — user only asked about draw; left stats alone.
