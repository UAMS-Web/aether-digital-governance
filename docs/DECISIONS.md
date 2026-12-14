# Decision log

The canonical record of **why** this repository is the way it is: the reasoning and the **rejected alternatives** behind decisions that have closed. It is the guard against silently relitigating a settled decision.

**Consult it before acting.** Before proposing a change, reopening a question, or picking an approach, check here first: the path under consideration may already be a decided-and-recorded one, or an explicitly rejected one. If it is, follow the record (or make the case to revisit it); do not quietly re-decide.

**When a seam closes, record the verdict in both places.** Capture the *what*, *why* and rejected alternatives **here** (the cross-ticket index) **and** in the GitHub issue's `## Decision` section (the per-ticket record), keeping the two in sync. This file does not replace the issue tracker, which stays the system of record for a single ticket's status.

See the [`design-decision-forks`](../.claude/rules/design-decision-forks.md) rule for how a fork is surfaced and driven to resolution before its verdict lands here.

## How to add an entry

Oldest first, one entry per closed decision, so **a new entry is appended to the end of the file**. Keep it terse; the issue carries the depth. Each entry is preceded by exactly one blank line, which `scripts/check-decision-log-order.mjs` enforces along with the date order. The file is marked `merge=union` in `.gitattributes`, so two branches that each append an entry merge without a conflict.

```markdown
## YYYY-MM-DD: <short decision title> (<#issue or area>)

**Decision.** <what was decided, in a sentence or two>

**Why.** <the reasoning that settled it>

**Rejected.** <the alternatives considered, and why each lost>

**Companion.** <link to the GitHub issue holding the full reasoning>
```

---

## 2026-06-23: Use the site search index for content policies (#1)

**Decision.** Search published entries for configured words, phrases or patterns in the Control Panel using the default local search index.

**Why.** Editors can find wording that needs review using an index the site already maintains.

**Rejected.** A separate crawler or a full governance platform would duplicate the index and add tools outside the scope of policy search.

**Companion.** [Issue #1](https://github.com/UAMS-Web/aether-digital-governance/issues/1).

## 2026-12-10: Start the digital governance package (#2)

**Decision.** Build Aether Digital Governance as an independent Statamic add-on using revision `541fc6d` of the UAMS package template.

**Why.** The add-on can be installed and tested separately from the host website.

**Rejected.** Starting with a new build and test setup would duplicate the shared tooling.

**Companion.** [Issue #2](https://github.com/UAMS-Web/aether-digital-governance/issues/2).

## 2026-12-10: Use a dedicated index for policy phrases (#1)

**Decision.** Use Statamic's local driver with a separate `aether_policy` index. Search published titles, page blocks, article text, summaries, descriptions, and biographies. Each editor sees only entries they have permission to view.

**Why.** The UAMS public index now uses Loupe and covers titles and page blocks. The policy tool needs other editorial fields and must be able to find every literal match among entries the editor can view.

**Rejected.** The public index's field list and hit limit suit public discovery. Changing either for policy search would change the public search behavior.

**Companion.** [Issue #1](https://github.com/UAMS-Web/aether-digital-governance/issues/1) and the [UAMS public index configuration](https://github.com/UAMS-Web/uams-statamic/blob/9a08fd24b01d145be694a9e11e94a483c7c981d4/config/statamic/search.php).

## 2026-12-14: Keep CI on Linux only (#17)

**Decision.** No job of this add-on gets a Windows or macOS leg.

**Why.** `src/` has no platform branch or path handling, and Statamic owns the file handling. Revisit if `src/` starts reading or writing paths itself, or a Windows or macOS user reports a defect the tests missed.

**Rejected.** A Windows leg for `pest`, or Windows and macOS legs: each makes a pull request wait on a slower leg with no platform behavior of its own to test.

**Companion.** [Issue #17](https://github.com/UAMS-Web/aether-digital-governance/issues/17).

## 2026-12-14: Raise the `statamic/cms` floor to `^6.43.2` (#22)

**Decision.** `composer.json` requires `statamic/cms` `^6.43.2`, as every repository does.

**Why.** The releases below 6.43.2 are not tested.

**Rejected.** Keeping `^6.35`, which allows releases nothing here runs.

**Companion.** [Issue #22](https://github.com/UAMS-Web/aether-digital-governance/issues/22).

## 2026-12-14: Hold `statamic/cms` at 6.43.x (#23)

**Decision.** `composer.lock` pins `statamic/cms` `v6.43.2`, and `config.audit.ignore` names the three advisories that affect it.

**Why.** The hold on UAMS-Web/uams-statamic#1523, for Statamic Forms 2 in 6.44, applies to this add-on. Revisit when the hold lifts.

**Rejected.** Keeping `v6.44.3`, which is outside the hold.

**Companion.** [Issue #23](https://github.com/UAMS-Web/aether-digital-governance/issues/23).
