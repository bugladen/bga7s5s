# Pass → 128k notifications + phantom Festival of Fools draw

## Ask
Eddie: from `highDramaPlayerTurn`, only In-Hand Action + Pass. Pass → `Error: generated notifications are larger than 128k (135101)`. After the error, In-Hand Action briefly shows a private draw "because of Festival of Fools" even though FoF is still in the City Deck; refresh clears the card.

## Diagnosis
- Last Pass uses transition `"end"` → `HIGH_DRAMA_END` and auto-chains HD end → Plunder → Dusk cleanup in **one** BGA request. All notifies share one 128k packet.
- Sep 24 location Influence labels refresh (`notifyLocationInfluenceTotals`) fired **per** matching event inside `runEvents`. Dusk cleanup alone queues CardMoved (home) + CardEngaged per character/attachment → N full `locationInfluenceTotals` maps. 135k is only ~7k over — classic tip-over.
- FoF HD Forced can only run when `cardInCity` is true **and** the card is in `$this->cards`. City Deck is not loaded by `buildCity`, so a true City Deck FoF cannot handle events. The draw message is almost certainly from the failed Pass cascade (partial client flash / rollback): BGA rolls back the move when the packet exceeds 128k, which matches "card disappears on refresh."
- Still hardened `cardInCity` to prefer deck-row location over `Card->Location` — parkCard / moveCardInDeck can leave Location stale at a city site while the row sits elsewhere.

## Fix
1. `Theah::runEvents` — dirty-flag coalesce: one `notifyLocationInfluenceTotals` per drain (flush before chooseNext / EventTransition return / endOfEvents). WHY not drop the feature: labels must still update; just not N times in one packet.
2. `Theah::cardInCity` — deck `getCard` location wins when present (`is_callable` so FakeGame stubs without getCard still fall back).
3. FakeGame deck stub + FoF CITY_DECK silence regression.

## Follow-up: Eddie confirmed FoF in City Deck via DB
`card_location` is City Deck — not a “looked at the composition list” mistake. That means FoF is **not** in `buildCity()`’s `$this->cards`, so its HD-end Forced cannot run on Pass. Reveal Forced also can’t (same).

So the “drew Stubborn because of Festival of Fools” line is **not** live FoF rules firing. Best explanations left:
1. **Client flash of a rolled-back Pass packet** — Pass cascade generated a FoF-reason draw somehow (or reused a stale inject), hit 128k, BGA rolled DB back; private `drawCard` still painted until refresh. Matches “In-Hand then back out / refresh clears it.”
2. **Orphaned `EventCardDrawn` rows** in `events` with reason already baked as FoF inject from an earlier day (FoF was in play, draws queued, then FoF left city before drain). Worth checking: `SELECT event_id, event_serialized FROM events WHERE event_serialized LIKE '%EventCardDrawn%' OR event_serialized LIKE '%Festival%' OR event_serialized LIKE '%04cd07%'`.
3. **card_serialized.Location drift** — if Location still says Forum while `card_location` is City Deck, that alone still doesn’t put FoF in `$this->cards` (City Deck not loaded). Hardened `cardInCity` is defense-in-depth for the opposite drift / purgatory ghosts, not this case.

Eddie ran the events query — **empty**. Orphan-queue theory dead.

So FoF phantom is almost certainly: Pass request generates a drawCard notif (reason string somehow FoF — still unclear how if FoF can't handleEvent from City Deck), packet hits 128k, BGA rolls back DB + should not deliver notifs, but client still flashes private draw until refresh / In-Hand click re-surfaces buffered UI. Primary path forward remains coalesce deploy; FoF reason string is secondary if Pass still fails after.

## Resolved
Eddie deployed; **Pass works**. Coalesce was enough (135k → under 128k). FoF phantom was collateral of the failed packet — not pursued further.

## Feel
Trust the DB. FoF-in-deck makes the phantom draw a packet/rollback story. Coalesce was the right first cut; good it cleared without needing property-array trimming.
