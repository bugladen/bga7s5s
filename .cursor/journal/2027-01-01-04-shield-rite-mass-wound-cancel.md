# Shield Rite vs Divine Discipline + Hexenjagd

## Multi-wound overwrite
Reaction transitions sit at priority 6, so every MEDIUM wound from Divine Discipline drains before the prompt. Reaction_04058 intercepted each eligible one, overwriting its single saved wound. First sorcerer's wound vanished and a second prompt was left over.

Plan: hold one wound and park later eligible wounds in $deferredWounds. Decline releases original then deferred (so the next sorcerer gets an offer). Committing releases deferred before pay.

WHY defer rather than stack the whole flow (UL style): UL Pass, 02048 pressure and 02016/01014 redirects re-queue at MEDIUM, which would drop the flow behind the remaining wounds anyway, and then Hexenjagd's deleteEventsTargetingCard would eat a pending Divine Discipline wound on the target. Keeping FIFO means the queue is drained before any cancel sweep.

Decline marker moves onto the event (cancelDeclinedByCardIds) so two copies can't ping-pong. skipNextEvent stays only for in-flight games.

## Cancel restores original wound
Reversing the 2026-11-27 sweep decision. That was an agent's guess. Rulebook: effects follow the bullet; a replaced effect didn't occur. Canceling "the effects" cancels the replacement itself, so the original wound lands.

canceled=true on CharacterTargeted is ambiguous (UL/02048/Terraria/02016/01014 set it tentatively), so keep state and have each confirmed canceler call Reaction_04058::restoreWoundAfterCancel(). Original wound is retained after survive because Shield Rite may handle the event before the canceler.

## Done
Wired 01053, 01122, 01032, 05Terraria, 02048, 01186, 03cd21, and 01014's failed-redirect cancel. Direct calls are a bit scattered; any new "cancel the effects" card needs the same call. Noted in pattern-d.

Side benefit: keeping state through a tentative cancel also fixes the redirect vanishing when UL/Cloud Bottle passed or 02016/01014 rewrote targetId.

Declining one wound marks every Shield Rite copy in hand. Prompt now names the performer.

Altruistic (Reaction_03031) has the same overwrite shape. Left alone and offered.

Suite 6622 passed, same pre-existing Card_05Snek failure. Not played on BGA.

## Altruistic (Reaction_03031)
User approved. Same deferral approach across wound/move/engage.

WHY grouped: text says "suffers those effects instead", so effects from the same ability on the same character stay together in one ordered $heldEvents list. The old per-type slots remain only so in-flight games still release.

Added cancelDeclinedByCardIds to EventCardEngaged. Interventions keep skipNextEvent because that event has no such list.

Also wired revertCancellation into both Night of Drinking versions. It was deleting Triggered and leaving the held effect gone, the same hole Quick Reflexes had. Moved savedSourceId/savedAbilityId out of shouldReactToEvent so a later event can't change which ability validates the redirect.

Left the invalid-target-cancels behavior and the odd intervention branch alone.

Suite 6626 passed, same Snek failure.
