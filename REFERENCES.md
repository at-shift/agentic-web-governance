# References and Evidence Map

**Last reviewed:** 2026-12-27

## 1. Evidence levels

This project labels claims as:

| Level | Meaning | Use |
|---|---|---|
| A | Implemented or production-grounded platform capability | May be a current implementation dependency |
| B | Published standard or active upstream design with evolving adoption | Preserve an adapter boundary |
| C | Research-backed architectural direction | Use as a hypothesis, not a protocol requirement |
| D | Speculative or long-term ecosystem idea | Research only or non-goal |

An evidence level is not a security rating or endorsement.

## 2. WordPress and upstream agent infrastructure

### WordPress Abilities API [A]

- [Abilities API handbook](https://developer.wordpress.org/apis/abilities-api/)
- [WordPress 7.2 stable release](https://wordpress.org/download/releases/7-2/), published 2026-12-08
- [WordPress 7.1.5 security release](https://wordpress.org/news/2026/11/wordpress-7-1-5-release/)
- [Abilities API hooks](https://developer.wordpress.org/apis/abilities-api/hooks/)
- [WordPress 7.1 execution lifecycle filters](https://make.wordpress.org/core/2026/07/29/new-execution-lifecycle-filters-for-the-abilities-api-in-wordpress-7-1/)
- [`WP_Ability::execute()` reference](https://developer.wordpress.org/reference/classes/wp_ability/execute/)
- [`wp_register_ability()` reference](https://developer.wordpress.org/reference/functions/wp_register_ability/)
- [Abilities REST API endpoints](https://developer.wordpress.org/apis/abilities-api/rest-api-endpoints/)
- [WP-CLI `wp ability`](https://developer.wordpress.org/cli/commands/ability/)
- [WordPress Core: content-query development commit](https://github.com/WordPress/wordpress-develop/commit/213ecca2)
- [WordPress Core: users-query development commit](https://github.com/WordPress/wordpress-develop/commit/39981fd0)
- [WordPress Core: settings-get development commit](https://github.com/WordPress/wordpress-develop/commit/b6512b1e)
- [WordPress Core: required capabilities for Abilities](https://github.com/WordPress/wordpress-develop/commit/1881d63d19)
- [WordPress Core: content-query author filter contract](https://github.com/WordPress/wordpress-develop/commit/e29e51dac6)
- [WordPress Core: content-query author visibility](https://github.com/WordPress/wordpress-develop/commit/38a613a3f9)
- [WordPress Core: shared input coercion](https://github.com/WordPress/wordpress-develop/commit/d1406a35d9)
- [WordPress Core: schema-preserving REST results](https://github.com/WordPress/wordpress-develop/commit/8af9d90441)
- [WordPress Core: direct permission-check input preparation](https://github.com/WordPress/wordpress-develop/commit/4110c7f0a3)
- [WordPress Core: required registered categories](https://github.com/WordPress/wordpress-develop/commit/3fe7aba7db)
- [WordPress Core: shared `prepare_input()` API](https://github.com/WordPress/wordpress-develop/commit/d30bfa8c80)
- [WordPress 7.2 Beta 5](https://wordpress.org/news/2026/11/wordpress-7-2-beta-5/)

Verified project use: WordPress provides a central registry for machine-readable
capabilities with JSON Schema, execution callbacks, and permission callbacks.
The reference implementation requires WordPress 7.1 because it adds the
post-permission authorization filter used as the governance boundary. This is
the canonical WordPress application-capability layer.

October development-branch commits add `core/content-query`, `core/users-query`,
and `core/settings-get` for WordPress 7.2. They are implemented upstream
development work at that review, not proof of availability in the then-pinned
WordPress 7.1 stack.
Newly registered or public Abilities do not automatically enter AWG's governed
allowlist; application permission and explicit MCP exposure remain necessary.

Further merged 7.2 development work adds `required_capabilities`, checked before
an optional permission callback, and capability-based discovery filtering that
does not run permission callbacks or grant execution. The final permission
filter still receives a missing-capability denial. Other changes replace the
content-query author-slug filter with an author object and restrict author
metadata visibility. These are implementation and compatibility review
candidates at the October review, not tested features of its pinned 7.1
reference stack. Selected native 7.2 assertions are now recorded below. See the [WordPress validation checklist](mappings/WORDPRESS.md#42-wordpress-72-validation-candidate).

WordPress 7.1.4 is a published security release from October 28. The November 1 isolated
E2E pinned that patched 7.1 release rather than the original 7.1 archive.
On November 1 it completed with `ACCEPTED` against MCP Adapter 0.7.1; official
core checksums matched 3,782 files, and setup refused the old cached core.
Historical acceptance and deployed-site state remain distinct. Separately,
7.2 development adds shared input coercion before permission/execution and
schema-preserving REST result encoding. Those changes are compatibility
candidates, not behavior claimed for the 7.1.4 test stack.

November 6 development work clarifies that direct permission probes must
prepare input in normalization, validation, and coercion order, and removes
the development branch's automatic `uncategorized` fallback. These remain 7.2
compatibility candidates. The existing reference already registers an explicit
category; neither a baseline upgrade nor a callback wrapper is added here.

November 10 development commit `d30bfa8c80` supersedes the manual preparation
sequence with public `prepare_input()`, used by execution and REST permission
probes. It replaces unreleased `coerce_input()` with protected sanitization.
Update the 7.2 compatibility candidate accordingly; Beta 5's publication
did not establish AWG acceptance or change the then-pinned 7.1.4 baseline.

On November 24, the isolated E2E accepted WordPress 7.1.5 (November 18 security
release) with official MCP Adapter 0.7.2. Setup pins both archive digests;
Core file checksums were separately verified. This supersedes the local tested
patch baseline, not the historical deployed HTTPS result. WordPress 7.2 RC 2
is prerelease work. November 23 development commit
[`9d7b7c2e3a`](https://github.com/WordPress/wordpress-develop/commit/9d7b7c2e3aef21b32cea66cc842a0c10337d6908)
revalidates input changed by sanitization before callbacks; keep that in the
7.2 validation candidate rather than attributing it to 7.1.5.

December 3 Core main commit
[`9fe0c057a65a`](https://github.com/WordPress/wordpress-develop/commit/9fe0c057a65a8813218874f307d1145c59c353e4)
marks output-error changes as 7.3 development, not WordPress 7.2 RC behavior.
Schema mismatch and filter rejection get distinct codes after execution;
effects may already exist. Preserve outcome reconciliation before retrying.
At the December 6 review, WordPress 7.2 RC 4 was prerelease software and the
accepted local stack was 7.1.5 / Adapter 0.7.2.

On December 13, the isolated E2E accepted published WordPress 7.2 (December 8)
with MCP Adapter 0.7.3. The synthetic fixture adds native combined-capability
refusal on direct/REST/MCP paths and changed-value sanitization/revalidation,
including one reservation for the sanitized MCP input. All 4,127 Core manifest
checksums and the Adapter asset digest matched. A fresh-install fixture ordering
bug was fixed. This advances the local baseline, not public-site deployment,
full 7.2 feature coverage or AISVS conformance. See the [acceptance scope](examples/wordpress/e2e/README.md).

December 9-11 Core main adds [content create/update/delete Abilities](https://github.com/WordPress/wordpress-develop/commit/05ffb49dc13b3c839affff4af4f91f3a7266cc90), destructive
idempotent PUT routing, revised request-body handling, and `open_world`; the
[annotation explicitly targets 7.3](https://github.com/WordPress/wordpress-develop/commit/756ccc8a7ad3f0de49dc04255c592a145e387057). These are development compatibility
candidates, not features exercised by the released 7.2 E2E. New write Abilities
remain outside AWG's allowlist; hints and HTTP verbs are not execution authority
or proof that a failed response can be safely replayed.

### Official WordPress MCP Adapter [A]

- [WordPress MCP Adapter repository](https://github.com/WordPress/mcp-adapter)
- [MCP Adapter 0.7.0 release](https://github.com/WordPress/mcp-adapter/releases/tag/v0.7.0)
- [MCP Adapter 0.7.1 release](https://github.com/WordPress/mcp-adapter/releases/tag/v0.7.1)
- [MCP Adapter 0.7.2 release](https://github.com/WordPress/mcp-adapter/releases/tag/v0.7.2)
- [MCP Adapter 0.7.4 release](https://github.com/WordPress/mcp-adapter/releases/tag/v0.7.4), published 2026-12-16
- [MCP Adapter 0.7.3 release](https://github.com/WordPress/mcp-adapter/releases/tag/v0.7.3), published 2026-12-10
- [MCP Adapter input preparation fix](https://github.com/WordPress/mcp-adapter/pull/444)
- [MCP Adapter input migration notes](https://github.com/WordPress/mcp-adapter/blob/v0.7.2/docs/migration/ability-input-preparation.md)
- [MCP Adapter session-storage fix](https://github.com/WordPress/mcp-adapter/pull/386)
- [MCP Adapter unavailable-Ability handling](https://github.com/WordPress/mcp-adapter/pull/385)
- [MCP Adapter 0.7.0 migration guide](https://github.com/WordPress/mcp-adapter/blob/trunk/docs/migration/v0.7.0.md)
- [Default MCP server guide](https://github.com/WordPress/mcp-adapter/blob/trunk/docs/guides/default-server.md)
- [Creating Abilities for MCP](https://github.com/WordPress/mcp-adapter/blob/trunk/docs/guides/creating-abilities.md)
- [WordPress AI Building Blocks](https://make.wordpress.org/ai/2025/07/17/mcp-adapter/)

Verified project use: the official adapter bridges WordPress Abilities to MCP
tools, resources, and prompts and provides HTTP/STDIO transports, permissions,
multi-server support, and observability extension points. This project must not
ship a competing generic MCP server. Version 0.7.0 adds exact MCP `2026-07-28`
support, sessionless discovery, per-request protocol metadata, and elicitation
for direct callable tools. It also rejects universally invalid components,
removes legacy generated validators and their validation filter, requires
custom transports to use the current request/orchestration boundary, and
deprecates bundling the adapter as a Composer library in favor of installing
the canonical plugin. The AWG reference plugin does not extend those removed
internals or bundle the adapter. On 2026-10-12, the isolated reference E2E
completed with `ACCEPTED` against 0.7.0 using exact MCP `2026-07-28`, including
sessionless discovery, authenticated execution, application-permission denial,
rate limiting, and minimized evidence. The earlier deployed HTTPS result
remains separate historical evidence against 0.6.1.

Released 0.7.1 caps stored initialization parameters at 4 KiB per session,
rejects oversized initialization, recovers oversized old session rows, and
omits client icons from session storage. Non-exposed and missing Abilities now
share `ability_not_found`. On 2026-10-18, the isolated E2E completed with
`ACCEPTED` against 0.7.1, including oversized-initialization rejection without
session writes and non-exposed-Ability refusal without metadata disclosure.
These bounded upstream stores support availability and privacy; they do not
replace AWG evidence, budgets, or application authorization. Historical HTTPS
acceptance does not establish that a deployed installation has been patched.

Released 0.7.2 prepares and validates Ability input before permission probes.
Invalid input stops before permission and late pre-tool/pre-prompt filters;
normalization belongs earlier, such as `wp_ability_normalize_input`. The
November 24 local E2E verifies invalid-input refusal, direct/MCP normalized
input parity, one governance reservation per call, and native permission
denial. Its older-client header fix does not relax `2026-07-28` requirements;
a headerless current-revision request is still refused. These tests do not
establish prompt-path coverage, OAuth conformance, or production deployment.

Released Adapter 0.7.3 includes [PR 413](https://github.com/WordPress/mcp-adapter/pull/413):
STDIO flushes its runtime object cache before each message where supported.
HTTP is unaffected. A future STDIO integration must test external state and
permission changes in a long-lived process and unsupported flush backends.
December 13 HTTP acceptance does not establish that path.

The same release adds `open_world` annotation mapping (Core spelling takes
precedence; null falls back to `openWorldHint`) and `resources/read` content-list
reindexing to preserve JSON array shape. These are published Adapter contracts;
Core's built-in annotation remains 7.3 development. The current reference has
no resource consumer or new annotation to migrate; no untested path is claimed.

On December 20, isolated HTTP E2E accepted WordPress 7.2 with released Adapter
0.7.4. The new test exercises fixed client-facing exception text after a
recorded synthetic effect and checks malformed initialization's `-32602`
classification. This validates the tool wrapper, with server logs and other
component paths to be assessed separately. An execution error does not
establish rollback. AWG does not use the newly deprecated protocol-version
helpers. [Release and scope](examples/wordpress/e2e/README.md).

### Automattic Agents API [B]

- [Automattic Agents API repository](https://github.com/Automattic/agents-api)
- [Agents API 0.12.0 release](https://github.com/Automattic/agents-api/releases/tag/v0.12.0)
- [Agents API 0.12.1 release](https://github.com/Automattic/agents-api/releases/tag/v0.12.1)
- [Agents API 0.13.0 release](https://github.com/Automattic/agents-api/releases/tag/v0.13.0)
- [Agents API 0.14.0 release](https://github.com/Automattic/agents-api/releases/tag/v0.14.0)
- [Agents API 0.15.0 release](https://github.com/Automattic/agents-api/releases/tag/v0.15.0)
- [Agents API 0.16.0 release](https://github.com/Automattic/agents-api/releases/tag/v0.16.0)
- [Agents API 0.16.1 release](https://github.com/Automattic/agents-api/releases/tag/v0.16.1)
- [Agents API 0.17.0 release](https://github.com/Automattic/agents-api/releases/tag/v0.17.0), published 2026-11-28 (changelog dated November 27)
- [Agents API 0.18.0 release](https://github.com/Automattic/agents-api/releases/tag/v0.18.0), published 2026-11-29
- [Agents API 0.19.0 release](https://github.com/Automattic/agents-api/releases/tag/v0.19.0), published 2026-12-01
- [Agents API 0.20.0 release](https://github.com/Automattic/agents-api/releases/tag/v0.20.0), published 2026-12-03
- [Agents API 0.21.0 release](https://github.com/Automattic/agents-api/releases/tag/v0.21.0), published 2026-12-03
- [Agents API: principal-derived resolution actor](https://github.com/Automattic/agents-api/pull/594)
- [Agents API: newest-copy lazy bootstrap](https://github.com/Automattic/agents-api/pull/595)
- [Agents API: claim-bound chat writes](https://github.com/Automattic/agents-api/pull/586)
- [Agents API: artifact identity normalization](https://github.com/Automattic/agents-api/pull/486)
- [Agents API: routine scheduling and backend repair contract](https://github.com/Automattic/agents-api/pull/588)
- [Agents API: periodic reconciliation and atomic lock takeover](https://github.com/Automattic/agents-api/pull/589)

Verified project use: the package defines generic agent, execution-principal,
access-grant, policy, pending-action, memory, workflow, and external-client
contracts. Its pending-action boundary leaves concrete product storage, routes,
UI, permission ceilings, handlers, and terminal audit behavior to consumers.
Through version 0.16.1, the package also includes idempotent recurring-routine
registration, generation fencing, authoritative reconciliation locking, safe
drain diagnostics, bounded workflow stores, run-owned handler resolution,
cancellation fencing, durable multi-step result envelopes, centralized
step-type validation, an await primitive for suspended workflows, and retry of
transient InnoDB deadlocks during option-store lock acquisition. Version 0.16.0
removes the one-release workflow dispatch and step-type compatibility
fallbacks, so an integration must target the current contracts rather than
assuming the transition aliases remain available. These are useful operational
substrate, but do not replace AWG's application authorization, budgets,
idempotency, outcome reconciliation, approval, or evidence requirements. In
particular, a suspended or awaiting workflow is nonterminal and does not
establish human approval. Adoption should be feature-detected and adapter-based
while the project evolves.

Published 0.17.0 includes PRs 588/589's scheduling repair and PR 586's
claim-token-bound chat writes. These are no longer merely development work;
custom routine backends need `repair()`. A chat-run bearer claim authorizes
only its run/transcript operations, not general WordPress or AWG authority.

Published 0.18.0 changes the pending-action resolver argument from a resolver
string to `WP_Agent_Resolution_Actor`, derived from the authenticated execution
principal. It removes caller-asserted `resolver`, strips reserved provenance
keys, and refuses unauthenticated CLI/cron resolution without a host principal.
This improves attribution, not independent human-decision assurance. It also
defers symbols until the newest bundled copy boots at `plugins_loaded` priority
0; integrations use `agents_api_loaded` or a later hook. Shared artifact-path
normalization rejects traversal. These are implementation/compatibility review
candidates; AWG has no Agents API resolver, routine backend, chat runtime, or
package adopter to migrate. See the [integration checklist](mappings/WORDPRESS.md#21-agents-api-017018-validation-candidates).

Released Agents API 0.19.0 derives caller identity server-side, restricts
model-driven pending-action resolution, defaults autonomous capabilities to a
read-only allowlist, and reports unreadable transcripts instead of treating
them as empty. It also changes scoped-drain claims/recovery and scheduler policy.
Version 0.20.0 adds interval `first_run` anchors; 0.21.0 adds required backend
`next_runs()`, a status read that does not repair. These are conditional
[implementation/compatibility candidates](mappings/WORDPRESS.md#22-agents-api-019021-validation-candidates),
not installed features or an AWG approval assurance result. No missing Agents
API consumer is created to exercise the announcements.

Published Agents API 0.22.0-0.25.0 (December 9-13) change transcript opt-in,
store contracts, A2A chat transport and credential scope. Version 0.22 requires
named `'posts'` / `'table'` opt-in rather than boolean true. Version 0.23 uses
A2A 0.3 Task/SSE envelopes and `message.contextId`; this is not A2A 1.0
conformance. Version 0.24 adds bounded message reads/appends, summary-only lists,
message-row migration and agent-route-only Application Passwords. Its credentials
do not grant the AWG MCP endpoint. Version 0.24.2 deduplicates message appends
by supplied ID; version 0.25 adds optional owner/workspace-scoped search. None
proves tool-effect idempotency, independent approval or transcript privacy for
an untested consumer. See [the migration candidates](mappings/WORDPRESS.md#23-agents-api-022-025-validation-candidates)
and [the published changelog](https://github.com/Automattic/agents-api/blob/v0.25.0/CHANGELOG.md).
AWG has no such consumer, so no new runtime is installed.

Versions 0.25.1–0.28 are published. They change writer-private session
projection, rename transports to connectors, add participant-based channels
and replace the recording capability with agent-token ownership. Verify human
participation, per-agent session ownership, author provenance and redaction
before integrating. The [compatibility checklist](mappings/WORDPRESS.md#24-agents-api-0251028-validation-candidates)
covers the supported boundaries and release sequence. AWG has no such consumer.

### WordPress Agent User proposal [B]

- [WordPress/ai issue #923](https://github.com/WordPress/ai/issues/923)

Verified project use: an explicit, auditable agent-user identity is an open
proposal, not a stable WordPress dependency. The specification must not freeze a
proprietary permanent agent identity model.

## 3. Agent protocols

### Model Context Protocol [A/B]

- [MCP 2026-07-28 specification](https://modelcontextprotocol.io/specification/2026-07-28)
- [MCP 2026-07-28 release notes](https://blog.modelcontextprotocol.io/posts/2026-07-28/)
- [MCP Skills extension](https://modelcontextprotocol.io/extensions/skills/overview)
- [SEP-2640: Skills Extension](https://modelcontextprotocol.io/seps/2640-skills-extension)
- [MCP extension lifecycle, SEP-3392](https://modelcontextprotocol.io/seps/3392-extension-lifecycle)
- [MCP extensions overview and negotiation](https://modelcontextprotocol.io/extensions/overview)
- [Legacy negotiation documentation, PR 3364](https://github.com/modelcontextprotocol/modelcontextprotocol/pull/3364)
- [MCP composition-example correction, PR 3185](https://github.com/modelcontextprotocol/modelcontextprotocol/pull/3185)
- [MCP next-draft optional metadata restoration, PR 3469](https://github.com/modelcontextprotocol/modelcontextprotocol/pull/3469)
- [MCP authorization-guide revision, PR 3518](https://github.com/modelcontextprotocol/modelcontextprotocol/pull/3518)
- [MCP release-cycle announcement](https://blog.modelcontextprotocol.io/posts/mcp-release-cycle/)
- [MCP experimental file-transfer introduction](https://blog.modelcontextprotocol.io/posts/exploring-file-uploads-and-downloads-in-mcp/)
- [MCP issue 3394: November 12 retry/recovery observation](https://github.com/modelcontextprotocol/modelcontextprotocol/issues/3394#issuecomment-6833074067)
- [MCP SEP-3415: Events extension](https://modelcontextprotocol.io/seps/3415-events-extension)
- [MCP PR 3516: current/draft documentation corrections](https://github.com/modelcontextprotocol/modelcontextprotocol/pull/3516)
- [MCP Security Best Practices, 2026-07-28](https://modelcontextprotocol.io/docs/2026-07-28/tutorials/security/security_best_practices)
- [Official MCP conformance suite](https://github.com/modelcontextprotocol/conformance)

Verified project use: MCP provides tools, resources, prompts, discovery,
authorization, and optional extensions. The 2026-07-28 release uses a stateless
core, per-request capability information, header-based routing, Multi Round-Trip
Requests, authorization hardening, and an optional Tasks extension.

The official `io.modelcontextprotocol/skills` extension is published and
SEP-2640 is Final. It exposes workflow instructions and supporting files through
MCP Resources while implementation support remains incomplete. Skill identity
is the originating server plus URI; names are not unique. Manifests and digests
provide consistency, not trust. AWG therefore treats skill content as untrusted
input and requires separate application authority, policy, approval, and
evidence for any tool use, code execution, permission grant, or external action
that follows from a loaded skill.

Final Process SEP-3392 adds Experimental, Beta, and Stable extension stages;
the specification directory records maturity, not the repository name alone.
Skills and Tasks are Beta and may still break compatibility; Stable behavior
is fixed within a core revision. Final SEP status is not proof that an
extension is Stable or universally implemented. Future integrations must
record the exact extension contract and core revision. This process change
does not alter negotiation or grant application authority.

Merged PR 3364 documents legacy initialization-based extension negotiation as
implementation practice, without changing released schemas. It does not add
old-revision support to AWG or prove extension compatibility for every SDK.

Merged PR 3185 corrects an exclusive-field `oneOf` example in both current and
draft documentation: all supplied fields need their intended type constraints,
even when another branch matches. This is an authoring correction, not a JSON
Schema engine change; AWG does not copy that example. Merged PR 3469 restores
optional `_meta` on several input-request/result types in the next draft only,
not the pinned 2026-07-28 schema. It is a future SDK/adapter validation candidate.
The revised authorization guide foregrounds Client ID Metadata Documents and
deprecates Dynamic Client Registration in its examples; no new core revision
or AWG authentication adapter follows from that documentation update.

The November 11 release-cycle announcement schedules six-month specification
releases and targets March 30, 2027; it is planning, not a shipped wire revision.
The November 10 file-transfer article describes an optional experimental
extension without a reference implementation. Preserve destination approval,
credential isolation, and retry/outcome boundaries when reviewing a future
integration; neither publication adds an AWG adapter or normative requirement.

An issue-3394 author reports that same-key retries executed again on their
endpoint, while receipt lookup worked only when the original run ID was known.
The fixture explicitly did not inject a lost response. This is a single
implementation observation, not an AWG reproduction or a protocol-wide result.

The official security guidance is an additional implementation-review source,
including confused-deputy and credential-boundary risks. The conformance suite
is an implementation and compatibility validation candidate for the existing
WordPress/MCP E2E path. Pin the runner build and the `2026-07-28` requirement
set, and distinguish required, optional, pending, and known-failing checks.
Scope scenarios to the endpoint's transport and authentication contract;
incompatible prerequisites are verification gaps, not passing checks.
Protocol conformance complements application-governance tests; neither a green
CI exit with expected failures nor protocol tests alone establish AWG acceptance.

November 19 merged SEP-3415 is Final, but the optional Events extension is
Beta, not Stable or core. It uses the existing MCP principal and treats event
payloads as untrusted. A future integration needs subscription authorization,
replay/cursor, webhook verification, and outcome checks; AWG has no Events
adapter. PR 3516 corrects existing authorization examples, error descriptions,
and capability negotiation without selecting a new wire revision. Invalid
tool arguments are tool errors (`isError`), distinct from malformed request
errors. Its auth-extension corrections require token-endpoint exchange and
issuer-bound client assertions; AWG's Application Password E2E does not test
those OAuth roles. PR 3552 removes deprecated features from current overview
examples. No schema-shape or authentication implementation migration is claimed.

[MCP PR 3688](https://github.com/modelcontextprotocol/modelcontextprotocol/pull/3688)
clarifies the 2026-07-28 release: a relative schema reference resolving to
a network URI is covered by the no-automatic-fetch rule. MRTR retries keep
the original routing header values and are distinguished in the body. An
accepted empty approval form carries empty content. These clarifications add
native validation candidates and do not substitute transport acceptance for an
AWG approval record. [PR 3687](https://github.com/modelcontextprotocol/modelcontextprotocol/pull/3687)
changes fractional-number/null generation and result-shape guidance in the next
draft. Its edit to the released schema removes an outdated description.

The official test runner [v0.2.0](https://github.com/modelcontextprotocol/conformance/releases/tag/v0.2.0)
is published at `42652fa94e5797dab97380c765564ecb2d4ccbbe`.
Its default revision is 2026-07-28 and its [frozen requirements manifest](https://github.com/modelcontextprotocol/conformance/blob/v0.2.0/requirements/2026-07-28.yaml)
anchors requirements to 0.2.0-alpha.10 at protocol release. Use that manifest
to select the server role and required set for any future run. Keep optional
or pending, expected failures, skips and extension cases visible separately;
record endpoint/authentication, runtime and exact version. The December 20
AWG result uses its own local HTTP verifier. No official runner environment
or pass was recorded.

### WebMCP [B]

- [WebMCP Draft Community Group Report](https://webmachinelearning.github.io/webmcp/), 2026-12-24 snapshot
- [WebMCP draft source reviewed December 27](https://github.com/webmachinelearning/webmcp/tree/33c77fa7c2a20c1fec95dfae0eb287041d5b7980)
- [WebMCP repository](https://github.com/webmachinelearning/webmcp)
- [Browser and Agent Implementation Status](https://github.com/webmachinelearning/webmcp/blob/main/implementation-status.md)
- [Web Platform Tests: WebMCP source](https://github.com/web-platform-tests/wpt/tree/master/webmcp)
- [Web Platform Tests: WebMCP results dashboard](https://wpt.fyi/results/webmcp)
- [Chrome WebMCP Imperative API](https://developer.chrome.com/docs/ai/webmcp/imperative-api)
- [Chrome agent security considerations](https://developer.chrome.com/docs/agents/security)
- [Chrome WebMCP tool security](https://developer.chrome.com/docs/ai/webmcp/secure-tools)
- [Pull request 334: agent-level security guidance](https://github.com/webmachinelearning/webmcp/pull/334)
- [Pull request 326: cross-origin exposure and two-sided opt-in](https://github.com/webmachinelearning/webmcp/pull/326)
- [Pull request 254: optional output schemas](https://github.com/webmachinelearning/webmcp/pull/254)
- [Pull request 371: activation after callback invocation](https://github.com/webmachinelearning/webmcp/pull/371)
- [Pull request 380: associated Document](https://github.com/webmachinelearning/webmcp/pull/380)
- [Pull request 382: traversable discovery scope](https://github.com/webmachinelearning/webmcp/pull/382)
- [Pull request 381: Blink-aligned continuation explainer](https://github.com/webmachinelearning/webmcp/pull/381)
- [Pull request 376: proposed invisible-character guidance](https://github.com/webmachinelearning/webmcp/pull/376)
- [Issue 288: November 5 CDP self-approval observation](https://github.com/webmachinelearning/webmcp/issues/288#issuecomment-6657278511)
- [Issue 361: reported result-serialization divergence](https://github.com/webmachinelearning/webmcp/issues/361)
- [Pull request 281: origin in observed tool collections](https://github.com/webmachinelearning/webmcp/pull/281)
- [Pull request 251: JavaScript object input for `executeTool()`](https://github.com/webmachinelearning/webmcp/pull/251)
- [Pull request 279: clarified `executeTool()` and schema value shapes](https://github.com/webmachinelearning/webmcp/pull/279)
- [Pull request 302: registration and lookup algorithm corrections](https://github.com/webmachinelearning/webmcp/pull/302)
- [Pull request 245: tool activation and cancellation events](https://github.com/webmachinelearning/webmcp/pull/245)
- [Pull request 253: `debugging` tool annotation](https://github.com/webmachinelearning/webmcp/pull/253)
- [Pull request 275: Permissions Policy security mitigation](https://github.com/webmachinelearning/webmcp/pull/275)
- [Issue 255: tool collections and progressive disclosure](https://github.com/webmachinelearning/webmcp/issues/255)
- [Issue 306: closed duplicate of issue 255](https://github.com/webmachinelearning/webmcp/issues/306)
- [Issue 288: page-side approval and agent-controlled UI](https://github.com/webmachinelearning/webmcp/issues/288)
- [Issue 298: proposed page-enforced write boundaries](https://github.com/webmachinelearning/webmcp/issues/298)
- [Issue 300: unregistration and in-flight execution](https://github.com/webmachinelearning/webmcp/issues/300)
- [Issue 307: proposed non-autosubmit declarative-tool lifecycle](https://github.com/webmachinelearning/webmcp/issues/307)
- [Issue 282: proposed application-level refusal errors](https://github.com/webmachinelearning/webmcp/issues/282)
- [Issue 308: closed proposal to preserve tool outcomes](https://github.com/webmachinelearning/webmcp/issues/308)
- [Issue 323: specific execution errors](https://github.com/webmachinelearning/webmcp/issues/323)
- [Pull request 289: closed schema-validation proposal](https://github.com/webmachinelearning/webmcp/pull/289)
- [Pull request 301: `executeTool()` and navigable algorithm corrections](https://github.com/webmachinelearning/webmcp/pull/301)
- [Pull request 311: unregistration clarification](https://github.com/webmachinelearning/webmcp/pull/311)
- [Pull request 324: omitted input becomes an empty object](https://github.com/webmachinelearning/webmcp/pull/324)
- [Pull request 264: observation context-management clarification](https://github.com/webmachinelearning/webmcp/pull/264)
- [Pull request 330: removed origin-keyed agent-cluster requirement](https://github.com/webmachinelearning/webmcp/pull/330)
- [Pull request 333: proposed page-enforced write boundaries](https://github.com/webmachinelearning/webmcp/pull/333)
- [Pull request 338: declarative API removed from the specification](https://github.com/webmachinelearning/webmcp/pull/338)
- [Pull request 339: platform execution errors mapped to DOMException types](https://github.com/webmachinelearning/webmcp/pull/339)
- [Pull request 337: concurrency and detached-document algorithm corrections](https://github.com/webmachinelearning/webmcp/pull/337)
- [Pull request 345: inactive-document unregistration and registration checks](https://github.com/webmachinelearning/webmcp/pull/345)
- [Pull request 347: duplicate-name recheck after schema serialization](https://github.com/webmachinelearning/webmcp/pull/347)
- [Pull request 348: adopted Tool interface](https://github.com/webmachinelearning/webmcp/pull/348)
- [Pull request 373: adopted tool-readiness signalling](https://github.com/webmachinelearning/webmcp/pull/373)
- [Pull request 400: per-call readiness tracking](https://github.com/webmachinelearning/webmcp/pull/400)
- [Pull request 404: empty default exposure list](https://github.com/webmachinelearning/webmcp/pull/404)
- [Pull request 410: object-valued JSON serialization](https://github.com/webmachinelearning/webmcp/pull/410)
- [Generic tool-calling explainer](https://github.com/webmachinelearning/webmcp/blob/main/generalized-tool-calling.md), merged separately by PR 375
- [Pull request 393: proposed whitespace-description rejection](https://github.com/webmachinelearning/webmcp/pull/393)
- [Issue 389: proposed iframe opt-in to user-agent tool exposure](https://github.com/webmachinelearning/webmcp/issues/389)
- [Issue 312: proposed page-context synchronization](https://github.com/webmachinelearning/webmcp/issues/312)
- [Pull request 296: headless browsing scenarios explicitly in scope](https://github.com/webmachinelearning/webmcp/pull/296)
- [Pull request 217: `consequentialHint`](https://github.com/webmachinelearning/webmcp/pull/217)

Verified project use: the 2026-11-13 draft defines an imperative browser API
for exposing tools to user agents and agents, includes `consequentialHint`, and
records the provider document's origin in observed tool collections. The
annotation is a classification hint, not permission or approval. Origin is
provenance that must remain bound to tool identity; it does not grant
application authority. The agent-facing observation format remains
implementation-defined, so an adapter must not invent a missing origin or
attribute one origin's policy, delegation, or approval to a same-named tool
from another origin.

The upstream repository explicitly includes headless browsing scenarios for
client-side WebMCP tools, including transitions between human-in-the-loop and
headless experiences. AWG treats execution mode as context rather than proof of
human presence or a source of additional authority; the same governance
boundaries apply in both modes. Issue 288 provides one observed example
supporting the agent self-approval threat hypothesis; it does not establish
universal browser behavior. Issue 298 is an open proposal for person-owned write
scope, optimistic concurrency against unread human edits, and page-owned
cancellation. Its limited, author-reported evaluation is useful implementation
evidence for tool-mediated write guards, while the issue itself notes that
those guards do not cover an agent that bypasses the tool path by automating the
page. AWG therefore tracks the proposal as supporting evidence and does not
depend on it as adopted WebMCP behavior.

Issue 300 records one Chrome 152 observation where a tool's side effect
completed but `executeTool()` rejected after the tool unregistered itself.
Chrome's documentation states that Chrome 153 preserves in-flight executions
after unregistration. AWG treats this as implementation and interoperability
evidence, not as proof of universal browser behavior: tool registration
lifetime and execution cancellation remain distinct, and an ambiguous failure
after dispatch must be reconciled before a non-idempotent retry. Pull request
338 removed the declarative API from the specification while leaving it under
exploration in a separate explainer. Issue 307's non-autosubmit lifecycle
discussion is therefore proposal evidence for a possible future API, not a
current WebMCP protocol condition or AWG dependency.

Merged pull requests 251 and 279 specify that `executeTool()` receives a
discovered handle and a structured JavaScript input value directly. Adopted
PR 348 now represents that handle as `Tool`; `inputSchema` is a parsed object
or null when absent.
Chrome's September 21 documentation likewise requires a serializable object and
deprecates JSON-stringified input arguments from Chrome 155. A future AWG
WebMCP adapter should therefore pass a serializable input object, treat the
discovered schema as an object, and not depend on pre-stringified values. Merged
pull request 324 now treats omitted or `undefined` input as an empty object;
callers should still provide explicit validated input where the action contract
requires fields. Pull requests 302 and 301 corrected registration validation,
navigable lookup, input type-checking, and completion-step algorithms without
creating a new governance authority or replacing application-side validation.

Merged pull requests 245, 253, and 275 add tool-activation and cancellation
events, a `debugging` annotation, and an explicit `Permissions-Policy: tools=()`
security mitigation. Events improve lifecycle observability but do not prove a
terminal outcome or rollback. `debugging` remains non-authoritative metadata
and cannot lower policy or approval requirements. Disabling WebMCP with
Permissions Policy reduces the exposed browser attack surface, but enabling it
does not grant application authority.

Issue 306 was closed as a duplicate of issue 255. The primary issue remains an
open proposal for tool collections and progressive disclosure; it supports
least-exposure discovery but cannot grant authority. Issue 308 was closed
without adopting its proposed general outcome-preservation rule. Merged pull
request 339 closed issue 323 by assigning platform failures to `NotFoundError`,
`DataError`, `OperationError`, and `AbortError`. These exception classes improve
failure classification but do not report whether a consequential side effect
occurred, distinguish every application refusal, or establish retry safety.
Issue 282's application-level refusal discussion remains open. AWG therefore
continues to preserve known outcomes and uncertainty internally without
assuming a portable application result envelope. Pull request 289 was closed
without merge, so its proposed browser-side schema subset and error behavior
were not adopted.

Pull request 311 has merged a non-normative clarification that unregistering a
tool during its callback does not cancel an already invoked execution; separate
cancellation or document unloading can still terminate it. This confirms the
registration-versus-execution distinction but does not remove AWG's outcome
reconciliation requirement. Merged pull request 264 clarifies, non-normatively,
that each page observation still carries the complete tool map while an agent
may diff, cache, filter, or absorb repeated observations in its own context
management. Merged pull request 330 removes the origin-keyed agent-cluster
precondition; this broadens API availability but grants no application
authority. Pull request 333 is an open specification proposal based on issue
298's page-enforced write boundaries, and issue 312 remains an open proposal for
page-context synchronization. Neither is an adopted authority primitive.

Merged pull requests 337, 345, and 347 correct detached-document handling,
registration rechecks, and duplicate-name races during schema serialization.
AWG leaves these platform checks to the host and propagates registration
rejection without creating a bypass registry. Chrome's October 16 imperative
guide also records `debugging` as available from Chrome 156; browser-specific
availability does not make the hint an authorization control. PR 348 merged
November 19: discovery returns opaque `Tool` handles tied to a specific
registration, not `RegisteredTool` dictionaries. The current interface exposes
`source`; absent schemas/annotations are nullable. Consumers must not rebuild
handles by name, spread/JSON-serialize them as dictionaries, or structured-clone
them. The existing registration-only helper needs no consumer-handle migration;
native handle identity and serialization remain validation candidates.

Merged PR 334 separates general browser-agent risks from controls a WebMCP API
can enforce and links agent/tool security guidance. Site-authored descriptions
and hints are insufficient security evidence. This reinforces AWG's existing
application authority and independent human-authorization boundaries; it adds
no new API or portable approval mechanism. Chrome's linked guidance is
implementation advice, not additional AWG protocol requirements.

Open issue 361 reports differing result serialization between the draft,
Chrome, and WPT, notably for strings and `undefined`. This is an
author-reported interoperability observation, not an adopted change or an AWG
native-browser test result. The reference callback returns an application
object and has no `executeTool()` result decoder. Native result-delivery tests
remain a compatibility candidate; do not add speculative coercion or infer
safe replay from a result-serialization error.

Merged PR 326 documents cross-origin frame access through Permissions Policy,
provider `exposedTo`, and consumer `fromOrigins` opt-in. This clarifies existing
host mechanisms, not an application permission or human-approval grant.
Agent-mediated data transfer between origins remains a separate risk. AWG's
reference stays same-origin and does not forward an exposure option; its
contract regression test does not claim native-browser isolation coverage.

Merged PR 254 adds optional output-schema declarations to registered and
discovered tools. The reference helpers now clone and forward an opt-in schema
for the complete AWG outcome envelope, without adding an output-validation
engine or changing policy dispatch. Schema conformity is neither approval nor
proof of a completed effect; mismatch after dispatch cannot justify unsafe
replay. Omission remains supported. Native-browser discovery and result
delivery are compatibility candidates, not established by the test host.

A November 5 issue-288 comment reports a Chrome 156 fixture where CDP input
passed page checks for trusted events and transient activation, unlike a
script-generated click. This is author-reported, not independently reproduced
here or evidence about every host. It reinforces the existing independent
human-authorization boundary without adopting the suggested DOM marker.
PR 376's invisible-character mitigation remains an open non-normative proposal;
AWG adds no speculative text-stripping rule or schema-value rewriting.

Merged PRs 371, 380, and 382 clarify activation after callback invocation,
the owning Document, and discovery across active documents in the same
traversable. PR 381 instead updates the separate continuation explainer to
describe Blink behavior, including cancellation that leaves an unredeemed
token usable. No continuation API is added to AWG; host lifecycle and resumed
authorization remain compatibility candidates, not tested browser guarantees.

The Web Platform Tests source is a native-host validation candidate for
registration, event ordering, and cancellation. Record the test commit, browser
build, and enabled features; select cases against the adopted API rather than
assuming every test in the directory is a current specification requirement.
The dashboard is a result source, not proof that AWG or every browser passes.
No new browser run or replacement for the current helper tests is claimed here.

Chrome's November 20 imperative guide documents optional `outputSchema` from
Chrome 159. This is version-scoped documentation, not an AWG browser test.
WPT commit [`e572c0e06ac3`](https://github.com/web-platform-tests/wpt/commit/e572c0e06ac3)
renames Tool `window` to `source`; record it when selecting a native-browser
suite. WebMCP main also links `@w3c/webmcp-polyfill`; a linked package is not a
reason to add a dependency or equate polyfill tests with native behavior.

PR 373 merged November 24 and adds `waitForToolsUntil()` plus per-document
readiness in observations. Promise rejection or a host timeout also clears a
pending signal; readiness is not successful registration, authority, or an
execution result. The current algorithm does not make `getTools()` wait or
guarantee a fresh observation when readiness changes. Chrome's November 26
guide describes Chrome 160 support and a 10-second escape; that duration is
implementation-specific and is not a native-browser result from AWG. The
single-tool registration helper needs no new discovery/readiness dependency.

WPT commit [`74d6562a2881`](https://github.com/web-platform-tests/wpt/commit/74d6562a288190d1a8d3c40033a07036ecf30fa6)
adds ASCII-whitespace-description rejection while specification PR 393 remains
open and the adopted draft rejects only empty descriptions. Keep this test/spec
difference explicit; do not add speculative trimming or claim that all WPT
cases implement the adopted contract. Issue 389's cross-origin iframe opt-in
for user-agent observations is also a proposal; existing page-to-page opt-in
is not proof of that separate proposed browser-agent boundary.

Merged PR 400 replaces readiness promise-set tracking with independent
per-call counts and once-only release. Reusing the same promise must not let
one timeout release another call; settlement after timeout must not decrement
twice. PR 404 defaults `exposedTo` to `[]`, explicitly retaining same-origin
exposure. The helper already omits that option and needs no implementation
change. PR 395's example uses `Promise.allSettled()` to await every registration
attempt, including refusals; settlement still proves neither registration
success nor authorization or a completed effect.

PR 375 merges a separate generic-calling explainer, not replacement IDL in the
Draft Report. WPT [`1fcfb4937762`](https://github.com/web-platform-tests/wpt/commit/1fcfb49377623057d50e70ab8cb8ec90831c23d1)
adds tentative `window.toolManager` cases. Preserve that distinction before
migrating registration, cloning or discovery. PRs 407/408's annotation defaults
and `window.getTools()` were open at the December 6 review. The helper then
used `document.modelContext.registerTool()`.

December 10 Draft Report includes merged [PR 410](https://github.com/webmachinelearning/webmcp/pull/410)
(December 8, `818b5c0492a8a23a4ee8bc3d988416684a380f3f`): schema values and
`executeTool()` arguments must serialize back to an ECMAScript Object, including
arrays; an object whose `toJSON()` yields a primitive fails with TypeError at
the caller. The former target-side invalid-input DataError row is removed.
This is serialization shape, not schema validity or application authorization.
The registration-only helper clones schemas and propagates host failures; it
has no executeTool caller or result decoder to migrate.

WPT [`d5471d40cbd0`](https://github.com/web-platform-tests/wpt/commit/d5471d40cbd056185091e4bb751090e25cce196e)
adds these serialization cases. Commits
[`2c99c617f175`](https://github.com/web-platform-tests/wpt/commit/2c99c617f175065b2e5111c56684f60078621a3b)
and [`bf8f48515db4`](https://github.com/web-platform-tests/wpt/commit/bf8f48515db42e97f656183ab7c57b32a6b3aa4f)
cover Tool.source lifetime and inactive/BFCache discovery. These sources were
reviewed, not executed; record the selected revision and browser/flags for a
native test. PR 409's undefined-result handling and PR 413's Skills explainer
were still open at the December 13 review. Issue 415 is an agent-side discovery report,
not a normative move to navigator. PR 412's Opera status entry is an upstream
implementation listing, not AWG interoperability evidence.

The [December 18 draft](https://webmachinelearning.github.io/webmcp/) adopts
`window.toolManager` registration/readiness and model-facing metadata grouping
(PRs 416/417), and moves consumer invocation to `Tool.execute()` (PR 420).
`document.modelContext.getTools()` remained the discovery interface in that
snapshot and the result resolved to a serialized JSON string. AWG migrated its
registration helper and uses the owning document's window. This keeps its
same-origin registration default and structured application outcome. Node
contract tests passed with a fake host. [Upstream and WPT boundaries](mappings/WEBMCP.md#2-upstream-boundary).

The December 24 draft adopts `ToolSource` discovery, JSON-value results
for model-facing tools, structured serialization for tools without model
metadata, and `ToolExecutionError` for callback rejection. It replaces Boolean
annotations with enum hints, removes activation/cancel events, and introduces
`tool-composition` and the separate document/ancestor origin options. Opting out
of browser-agent composition does not disable script APIs.
The provider implementation migrates its annotations and sanitizes unexpected
callback exceptions. Its two-argument registration follows the draft rather
than the first-argument options in the matching Chromium-derived WPT cases.
[Adoption details and native candidates](mappings/WEBMCP.md#2-upstream-boundary).

### A2A Protocol [B]

- [A2A 1.0 specification](https://a2a-protocol.org/latest/specification/)
- [A2A agent discovery](https://a2a-protocol.org/latest/topics/agent-discovery/)

Verified project use: A2A defines Agent Cards, skills, messages, artifacts, task
lifecycle, security declarations, and discovery including
`/.well-known/agent-card.json`. This supports a future adapter, not a Draft 0.1
dependency or a claim of universal adoption.

December 9's [A2A Extensions List](https://a2a-protocol.org/latest/topics/extensions-list/)
separates Official, Experimental, Example and Independent entries, with separate
target-version/readiness fields (listed snapshot: December 4). Listing does not
make every extension official or endorsed. No new core wire revision or AWG A2A
adapter follows; Agents API's 0.3 implementation is separately scoped above.

## 4. Data representation and cryptography

### Canonical JSON and request digests [A/B]

- [RFC 8259: JSON](https://www.rfc-editor.org/rfc/rfc8259)
- [RFC 7493: I-JSON](https://www.rfc-editor.org/rfc/rfc7493)
- [RFC 8785: JSON Canonicalization Scheme](https://www.rfc-editor.org/rfc/rfc8785)
- [NIST FIPS 180-4: Secure Hash Standard](https://www.nist.gov/publications/secure-hash-standard-0)
- [JSON Schema Draft 2020-12](https://json-schema.org/draft/2020-12)
- [`canonicalize` for JavaScript](https://www.npmjs.com/package/canonicalize)
- [`truschery/kanon` for PHP](https://packagist.org/packages/truschery/kanon)
- [Ajv JSON Schema validator](https://ajv.js.org/)
- [Opis JSON Schema for PHP](https://opis.io/json-schema/)
- [Opis JSON Schema 2.6.3](https://github.com/opis/json-schema/releases/tag/2.6.3), published 2026-11-24
- [Opis PHP 8.6 compatibility fix](https://github.com/opis/json-schema/commit/38a6ff00d7fc0012f68980b31e2b780e9a2304fa)

Project use: RFC 0001 uses JCS as the deterministic serialization layer for
exact-action approval hashes and Draft 2020-12 for the machine-readable action
shape. JCS defines serialization, not the semantic projection of an action, and
its I-JSON number and Unicode constraints require an additional project
profile. The listed libraries form the draft cross-runtime conformance paths;
lockfiles, strict parsers, and project fixtures remain authoritative for the
tested dependency versions.

The November 29 review reproduced a local PHP 8.6 runner failure with pinned
Opis 2.6.0: its deprecated `spl_object_hash()` diagnostic polluted emitted JSON.
Released 2.6.3 includes the upstream PHP 8.6 fix plus schema bug fixes. Update
only that locked package and add PHP 8.6 beside 8.3 in CI. Full suites pass on
both runtimes with unchanged canonical bytes and outcome fixtures. This is
verification-tool compatibility, not a new WordPress E2E or acceptance result.

## 5. Japan profile sources

These sources inform technical control mappings. They do not turn the profile
into legal advice or certification.

### AI safety

- [Japan AISI: Guide to Evaluation Perspectives on AI Safety, Version 1.20](https://aisi.go.jp/output/output_information/260707/), published 2026-07-07

Verified project use: the update explicitly addresses AI agent systems and adds
an observation-and-control perspective for autonomous behavior and interaction
with external environments.

### Business guidance

- [METI: AI Guidelines for Business, Version 1.2](https://www.meti.go.jp/shingikai/mono_info_service/ai_shakai_jisso/20260331_report.html), published 2026

Project use: track governance concerns and source versions. A detailed control
mapping requires subject-matter review before being presented as authoritative.

The [IPA expert-group page](https://www.ipa.go.jp/digital/ai/expert-group-on-aigfb.html),
updated December 9, adds the October 20 eleventh-meeting summary. It records
deliberations on future guideline updates. It is
an additional monitoring source, not a replacement edition or a new binding
control. The selected published business-guidance reference remains 1.2;
closed meeting materials and reader commentary are not adopted requirements.
The newly published [meeting summary](https://www.ipa.go.jp/digital/ai/expert-group-on-aigfb/rqr7mi000000ntnf-att/expert-group-on-aigfb-20261020-summary.pdf)
discusses finer agent/tool/permission roles within the three actor categories
and aims at a March 2027 revision. This is deliberation, not a published new
edition or a new Japan-profile control.

On December 14 IPA published the [fourth risk working-group summary](https://www.ipa.go.jp/digital/ai/expert-group-on-aigfb/dbu78f0000002t7r-att/expert-group-on-aigfb-wg-20261126-summary.pdf)
for its November 26 meeting. It records continued discussion of AI-agent and
physical-AI risks and mitigation. Detailed mitigation papers are listed as
non-public. The summary documents deliberation and the profile still cites
published guideline 1.2.

### Personal information

- [Personal Information Protection Commission: Alert on the Use of Generative AI Services](https://www.ppc.go.jp/news/careful_information/230602_AI_utilize_alert/)

Project use: motivate explicit classification, minimization, recipient policy,
and evidence for personal information transmitted to external AI services.

### AI contracts

- [METI: Checklist for Contracts on the Use and Development of AI](https://www.meti.go.jp/press/2024/02/20250218003/20250218003.html), published 2025-02-18
- [Checklist PDF](https://www.meti.go.jp/policy/mono_info_service/connected_industries/sharing_and_utilization/20250218003-ar.pdf)

Project use: motivate organization metadata for input/output use, third-party
provision, retention, rights, and review ownership. Technical metadata does not
replace contract review.

### Incident monitoring

- [IPA: AI Security Bulletin](https://www.ipa.go.jp/digital/ai/security/ai-security-bulletin.html), latest listed issue: 2026-12-11; index reviewed: 2026-12-13

Project use: discover incident and threat reports relevant to the Japan profile
and deployment review. This is an official digest of other reports, not an
independent reproduction of each incident. Follow its links to original
disclosures and preserve vendor-observed and unverified limits before changing
a threat claim, control mapping, or tested baseline.

The [December bulletin](https://www.ipa.go.jp/digital/ai/security/rcu1hd0000007gji-att/2026-6_1211.pdf)
covers November 1-29. Relevant source follow-up includes the NCSC's
[agentic-attack defense guidance](https://www.ncsc.gov.uk/blogs/familiar-weaknesses-exploited-faster-defending-against-agentic-cyber-attacks)
and Apiiro's [coding-agent settings leakage report](https://apiiro.com/blog/coding-agents-leaking-secrets-github-dont-ask-again).
The first supports patching/exposure/credential controls; the second is a
vendor research observation of secrets retained in approval settings and
transcripts, not an AWG incident or independent reproduction. Keep runtime
credentials out of settings, logs and distributed archives; secret scanning
alone is not proof of absence. Neither source creates a new tested control.

## 6. Security guidance, verification, and research

### OWASP AISVS [B]

- [AISVS 1.01 release](https://github.com/OWASP/AISVS/releases/tag/v1.01)
- [AISVS 1.01 requirement source](https://github.com/OWASP/AISVS/tree/v1.01/1.01/en)

Project use: published, testable security requirements for comparison with AWG
controls and evidence, especially C9 (agentic orchestration), C10 (MCP), and C12
(monitoring and logging). Cite versioned requirement IDs. Version 1.02 is
development work, not the selected reference. The initial control-to-test mapping
is recorded in the [scoped test evidence map](mappings/AISVS-1.01.md), covering
C9, C10, and C12 with explicit remaining gaps. The map is not a claim of AISVS
conformance or a replacement for AWG's acceptance procedure and underlying
application-security checks.

December 12 merged AISVS changes target `1.02-dev`, not locked v1.01:
[PR 1246](https://github.com/OWASP/AISVS/pull/1246) adds principal-wide aggregate
budget, delegation depth and independently recorded execution-outcome checks;
[PR 1250](https://github.com/OWASP/AISVS/pull/1250) adds earlier-attempt visibility
with unconfirmed outcomes shown as unknown;
[PR 1259](https://github.com/OWASP/AISVS/pull/1259) sets independent shutdown-path
monitoring C9.6.4 to L3. Main snapshot:
`bd5a893951c25647d1751d9c4cc74e05f6c9671f`.
These inform N2/N3/N5 follow-up; do not insert 1.02 IDs/levels into the selected
1.01 matrix or credit a policy decision as an independently observed outcome.
[PR 1258](https://github.com/OWASP/AISVS/pull/1258) clarifies contributor technical
review criteria, not a new published edition or conformance result.

### OWASP Agent Control Standard [B]

- [ACS project introduction](https://genai.owasp.org/resource/agent-control-standard-acs/)
- [ACS release 0.1.6](https://github.com/GenAI-Security-Project/agent-control-standard/releases/tag/v0.1.6), commit `8eae5e395a30fae5ea106406bab9d16c9306b276`

Project use: compare runtime decision hooks, authorization boundaries, and
audit semantics with AWG. Release 0.1.5 changes HMAC derivation, response binding,
and decision-failure audit semantics while retaining namespace 0.1.0. Shared
HMAC keys do not establish independent attribution. Experimental ML-DSA signing
and gateway ASK approval are lab conventions, not complete assurance claims.
Pin a release
or commit and relevant profile, not just the schema namespace. A Guardian's
verdict is distinct from its enforced outcome. ACS-Core or a reference
implementation does not establish AWG conformance, independent human approval,
or complete bypass coverage; no ACS adapter is added from this review.

Selected comparison now uses release 0.1.6 and specification namespace 0.1.0,
with Core/Trace responsibility boundaries kept separate from experimental
Crypto/lab claims. The release requires gateway client authentication when it
holds a model key, signs TypeScript Guardian exchanges, and blocks invalid
signatures and more transport failures. Its Claude Code shim can record
`unenforced` for a result denial the host cannot enact; a deny verdict is not
proof of withholding. A published Codex hook is an upstream adapter, not an
installed AWG component. No ACS acceptance or independent-human assurance
follows. December 4 main/site fixes listed after the tag, including AgBOM
inventory confinement, are not in the pinned v0.1.6 artifact.

### NIST agent-identity design tenets [C]

- [Design Tenets for Agent Identity Management Systems](https://www.nist.gov/blogs/cybersecurity-insights/design-tenets-agent-identity-management-systems), published 2026-10-27

Project use: compare delegated-authority attenuation, revocation, separation
of reasoning from policy, deterministic access decisions, and independent
evidence with AWG's architecture. This is an official NIST blog proposing
design tenets, not a finalized Special Publication, certification, or selected
agent-identity protocol. Reader comments remain separate, attributed evidence.

### OWASP agentic-application security guidance [B]

- [Securing Agentic Applications V2](https://genai.owasp.org/resource/securing-agentic-applications-v2/), published 2026-11-10

Project use: a published review guide covering architecture, identity/access,
runtime protection, supply chains, and assurance testing. Use it to identify
review gaps alongside the versioned AISVS controls; its publication does not
automatically add normative requirements, implementation dependencies, or an
AWG acceptance result.

### Prompt-injection benchmarks [C]

- [AgentDojo: A Dynamic Environment to Evaluate Prompt Injection Attacks and Defenses for LLM Agents](https://arxiv.org/abs/2406.13352)
- [WASP: Benchmarking Web Agent Security Against Prompt Injection Attacks](https://arxiv.org/abs/2504.18575)

Project use: authenticated, tool-using agents can still be influenced by
untrusted content. Prompt injection is therefore addressed through authority
boundaries, schema validation, restrictive policy, approval, and evidence rather
than a claim of complete prevention.

## 7. Agentic Web research [C]

- [Agentic Web: Weaving the Next Web with AI Agents](https://arxiv.org/abs/2507.21206)
- [Build the Web for Agents, Not Agents for the Web](https://arxiv.org/abs/2506.10953)
- [From Semantic Web and MAS to Agentic AI: A Unified Narrative of the Web of Agents](https://arxiv.org/abs/2507.10644)
- [A Survey of Agent Interoperability Protocols](https://arxiv.org/abs/2505.02279)

Project use: these works support capability-oriented agent interfaces and the
need for governance, identity, security, and interoperability research. They do
not establish a single future web architecture.

## 8. Monitoring list

Before a release, review:

- WordPress Core Abilities changes;
- WordPress MCP Adapter releases and integration hooks;
- Automattic Agents API releases and contract stability;
- WordPress Agent User discussion;
- MCP specification and extension changes;
- WebMCP specification, implementation status, and approval-boundary work;
- A2A specification changes;
- Japan profile source versions and the IPA business-guideline expert-group updates;
- OWASP AISVS releases, ACS release/profile changes, and agentic security guidance;
- NIST agent-identity design guidance, keeping proposals and reader comments distinct;
- official MCP conformance requirements and WebMCP Web Platform Tests;
- IPA AI Security Bulletin updates, following material claims to original reports;
- relevant prompt-injection and agent-security research.

Any source-dependent normative statement should retain a version or review date.
Monitoring a source is not adoption. Review material changes to the selected
release or contract; do not turn every upstream edit into an AWG requirement.

### Review window: 2026-10-12 to 2026-10-18

- WordPress MCP Adapter 0.7.1: released security update; local E2E accepted.
- WordPress Core query/settings Abilities: merged development work for 7.2;
  retain the 7.1 reference baseline and explicit capability scope.
- WebMCP: October 16 draft and Chrome imperative guide reviewed; adopted
  algorithm fixes recorded; PR 348 remains an open compatibility candidate.
- Agents API: latest release remains 0.16.1. MCP keeps the 2026-07-28 baseline;
  upstream working-group and link edits did not require an AWG contract change.
- A2A: canonical Agent Card example correction reviewed; no AWG adapter exists
  and no new protocol dependency is introduced.
- Japan profile: AISI still lists evaluation guide 1.20; official indexed METI
  material still identifies Business Guidelines 1.2 and the 2025 contract
  checklist. Direct METI landing-page retrieval returned HTTP 403, so this
  review does not claim full page-content verification. PPC guidance and the
  AgentDojo/WASP source revisions did not justify a control change.

### Review window: 2026-10-18 to 2026-10-25

- WebMCP: October 20 draft incorporates PR 334's agent-level security guidance;
  no new registration or execution API. Chrome's imperative guide remains
  dated October 16. PR 348 and the page-enforced-write PR 333 remain open.
- Implementation and compatibility candidates: WordPress 7.2 development
  `required_capabilities`, discovery filtering, and content-query privacy/API
  changes; WebMCP issue 361's author-reported result-serialization divergence;
  Agents API's merged but unreleased routine backend `repair()` contract and
  scheduling fixes. No untested baseline upgrade or absent adapter is added.
- Official MCP Adapter and Agents API releases remain 0.7.1 and 0.16.1.
  Adapter changes this week concern development tooling and documentation.
  WordPress Agent User remains an open proposal.
- MCP changes concern working-group organization and maintainer metadata;
  A2A changes concern steering-committee membership. No protocol dependency or
  runtime change is required by either for this reference stack.
- Japan profile and cited research: no confirmed revision requiring a mapping
  change. AISI still lists evaluation guide 1.20; PPC and cited arXiv revision
  histories were checked. Direct METI landing pages again returned HTTP 403;
  indexed official material still identifies Business Guidelines 1.2 and the
  2025 contract checklist. METI content verification remains partial.
- Scope: evidence and mapping updates only; retain WordPress 7.1, MCP Adapter
  0.7.1, existing WebMCP reference behavior, and the draft.4 release. No new
  native-browser or WordPress 7.2 acceptance is claimed.

### Review window: 2026-10-25 to 2026-11-01

- WordPress 7.1.4: published security release; isolated E2E `ACCEPTED` with
  MCP Adapter 0.7.1. Exact-version and stale-cache checks now target the patched
  core. Preserve earlier acceptance as history; this review does not deploy
  or patch a public site.
- WordPress 7.2 development: shared input coercion and REST output-shape changes
  are implementation/compatibility candidates. Verify effective input binding,
  rejection before callbacks, budget accounting, and schema-preserving output
  before advancing the baseline.
- WebMCP: October 27 draft adds PR 326's cross-origin explanation. The reference
  remains same-origin, with an added contract regression. PR 348 and issue 361
  remain open; neither UUID handles nor result coercion are adopted here.
- MCP: SEP-3392 is Final; Skills and Tasks are Beta under the new lifecycle.
  Legacy negotiation and SDK/authorization tutorial corrections are published
  guidance, not a new core revision or a reason to add an absent adapter.
- Official MCP Adapter and Agents API releases remain 0.7.1 and 0.16.1.
  Adapter development updates include a Jetpack Autoloader patch; retain the
  released plugin. Agents API has no new main commits in this window; Agent
  User remains open. A2A changes are policy/link documentation, not wire/API
  changes.
- Japan profile and cited research: AISI still lists guide 1.20; PPC and arXiv
  revision histories reveal no confirmed mapping change. METI direct landing
  pages returned HTTP 403 again; indexed official sources still identify
  Business Guidelines 1.2 and the 2025 contract checklist. Retrieval remains
  partial, with no unverified Japan-profile requirements added.

### Review window: 2026-11-01 to 2026-11-08

- WebMCP: November 2 draft adopts PR 254. Implement optional `outputSchema`
  forwarding in the existing helpers and test complete outcome envelopes,
  isolated copies, omission, and host rejection. Native-browser compatibility
  remains a validation candidate; Chrome's imperative guide is still dated
  October 16. PR 348 and issue 361 remain open.
- Approval evidence: record the November 5 CDP fixture as a single
  author-reported observation. Keep independent authorization; do not promote
  trusted DOM activation or a proposed page marker into approval proof.
  Invisible-character PR 376 is still open and not an AWG requirement.
- WordPress 7.2 development: direct permission-input preparation and category
  registration remain compatibility candidates. Preserve WordPress 7.1.4 /
  official MCP Adapter 0.7.1 and the November 1 E2E acceptance as historical
  evidence, not a new 7.2 result. Adapter main contains dependency updates;
  no newer plugin release is published. Agents API remains 0.16.1 with no new
  main commits; Agent User remains open.
- MCP: distinguish the adopted current/draft composition-example correction,
  the next-draft-only `_meta` restoration, Beta Skills link maintenance, and
  published authorization tutorial changes. Do not rewrite the pinned wire
  contract or add absent sampling/elicitation/Skills adapters.
- A2A: the a2a-cli Client ID Metadata Document is implementation metadata,
  not a new protocol or AWG adapter dependency.
- Japan profile and cited research: AISI still lists evaluation guide 1.20;
  PPC and cited arXiv revision histories require no confirmed mapping update.
  METI direct pages again returned HTTP 403; indexed official material still
  identifies Business Guidelines 1.2 and the 2025 contract checklist. Retain
  partial-retrieval status and add no unverified requirements.

### Review window: 2026-11-08 to 2026-11-15

- WebMCP: November 13 draft reviewed; adopted activation/document/discovery
  clarifications are recorded. Chrome's imperative guide remains dated October
  16. PR 348, PR 376, and issue 361 remain open. PR 381 is an explainer update,
  not an adopted continuation API. The implementation-status edit references
  Brave 1.102.2 expected January 5, 2027; do not claim it is already shipping.
- Implementation and compatibility candidates: native WebMCP event ordering,
  associated-document/discovery scope, and cancellation during any future
  continuation path; WordPress 7.2's public `prepare_input()` before direct
  permission checks. Existing helpers use neither discovery nor continuations;
  the WordPress reference does not call the removed development API. No runtime
  migration or new native-browser/7.2 E2E acceptance is claimed.
- WordPress 7.2 Beta 5 is published; the tested stable stack remains 7.1.4 /
  MCP Adapter 0.7.1. Adapter main has development-dependency maintenance only;
  Agents API remains 0.16.1 with no new main commits, and Agent User stays open.
- MCP: record the release plan and experimental file-transfer work separately
  from the current 2026-07-28 contract. OAuth metadata draft-03 references affect
  next-draft documentation, not released schemas. Issue 3394's new retry/recovery
  report is author-observed, with lost-response injection explicitly unproven.
  Registry, stewardship, and community-process edits do not change AWG's API.
- A2A: documentation presentation and partner-list changes, with no protocol
  migration or new adapter dependency identified.
- Japan profile and cited research: AISI still lists evaluation guide 1.20;
  PPC and all six cited arXiv revision histories yield no confirmed mapping
  update. Direct METI landing-page requests returned HTTP 403 on retry; indexed
  official sources still identify Business Guidelines 1.2 and the 2025 contract
  checklist. Preserve partial verification and existing requirements.
- Scope: mapping and evidence updates only. Retain draft.6; no new Release or
  public-site deployment is warranted by this review.

### Source-discovery addendum: 2026-11-15

- Add previously unlisted security-verification and runtime-control references:
  published AISVS 1.01, ACS release 0.1.4, the October 27 NIST design-tenets blog,
  and the November 10 OWASP practical guide. These are new AWG references, not
  claims that all sources were first published in this review window.
- Prioritize future AISVS control-to-test mapping and ACS responsibility-boundary
  comparison. Published requirements, evolving control specifications, and
  proposed architectural tenets retain their distinct evidence levels; no new
  AWG normative adoption, adapter, or compliance claim follows automatically.
- Add implementation/compatibility validation candidates for the existing paths:
  the official MCP conformance suite at a pinned runner/requirement set, and
  native WebMCP tests at a recorded browser/test revision. This review discovers
  sources; it does not claim either suite was run or passed against AWG.
- Add the IPA digest's November 13 issue as an incident-discovery source and
  monitor future issues. Confirm material claims against their original
  disclosures before using them as implementation or Japan-profile evidence.
- Extend this document's Monitoring list accordingly. Runtime code, tested
  baselines, acceptance status, and the draft.6 release remain unchanged.
- Create the [AISVS 1.01 test evidence map](mappings/AISVS-1.01.md): all 98
  entries in C9/C10/C12, including one removed identifier, are compared with
  identified assertions and missing proof. Record bounded next tests separately
  from new integration prerequisites and absent subsystems. This is a scoped
  review of existing code/tests, not 98 passes or a new acceptance result.


### Review window: 2026-11-15 to 2026-11-24

- Adopted WebMCP change: PR 348 replaces discovered dictionaries with opaque
  registration-bound `Tool` handles. Update the mapping and native validation
  candidate; the registration-only helper uses no discovery/execute wrapper.
  November 23 draft and November 20 Chrome guide reviewed. WPT `e572c0e06ac3`
  follows the `source` rename; no WPT or native-browser pass is claimed.
  PRs 333/376 and result-serialization issue 361 remain open.
- Published stable patches: pin WordPress 7.1.5 / official MCP Adapter 0.7.2.
  The isolated E2E on November 24 returned `ACCEPTED`, including invalid input
  before callbacks, direct/MCP normalization parity, one policy reservation,
  native denial, and mandatory current-revision headers. Official Core file
  checksums match. This is local integration proof, not a public-site update.
- Implementation/compatibility candidates: 7.2 development revalidates input
  changed by sanitization (`9d7b7c2e3a`), rejects empty users-query selectors,
  and declares content-query link format. Test those only before actual 7.2
  adoption; no query Ability is added to AWG's allowlist. RC 2 is not stable.
- MCP: Events has a Final SEP and Beta extension contract. Record future
  subscription/payload/replay boundaries without creating an absent adapter.
  Current/draft documentation corrections preserve the 2026-07-28 baseline;
  auth-extension examples and tool-error classification are clarified.
  Official conformance main remains `96a6f9478b7f` (November 10); not run here.
- Additional sources: ACS 0.1.5 has substantive signing/binding/audit changes
  despite unchanged namespace 0.1.0. Compare those boundaries before a future
  integration; AWG has no ACS adapter. AISVS remains v1.01 at the selected
  commit. Refresh the evidence map only for observed tests; no row becomes a
  full control pass. OWASP's November 10 guide and NIST's October 27 design
  tenets yield no newly adopted requirement; reader comments stay separate.
- Agents API remains 0.16.1 with no new main commits; Agent User is open.
  A2A changes are documentation links. IPA's bulletin still lists November 13;
  no new incident claim is promoted. The November 18 business-guideline
  expert-group page is deliberation tracking, not a new guideline edition.
- Japan/research: AISI still lists evaluation guide 1.20; PPC and all six cited
  arXiv revision histories yield no confirmed control change. METI landing
  pages returned HTTP 403 on retry; official indexed sources identify guideline
  1.2 and the 2025 checklist, so full direct verification remains partial.


### Review window: 2026-11-24 to 2026-11-29

- Adopted WebMCP PR 373 adds readiness signalling; November 24 draft and
  November 26 Chrome guide reviewed. Readiness can clear on rejection/timeout,
  does not gate application authority, and does not make `getTools()` wait.
  Native multi-promise, timeout, lifecycle and observation tests are candidates;
  the existing single-tool helper is unchanged.
- WPT `74d6562a2881` adds whitespace-description rejection ahead of open PR 393.
  Keep the selected test revision and adopted specification distinct. Do not
  rewrite descriptions or add a speculative host emulation. Issue 389's
  iframe-to-user-agent exposure restriction remains open; no new opt-in rule
  or browser isolation guarantee is adopted here. Issue 361 remains open.
- Published Agents API 0.17.0 / 0.18.0 are implementation/compatibility
  candidates: routine `repair()`, bearer claim scope, authenticated resolution
  actors, deferred newest-copy bootstrap, and artifact identity normalization.
  Resolver provenance does not satisfy RFC 0003 human assurance by itself.
  There is no existing AWG consumer to migrate or acceptance result for these
  releases. Agent User remains open.
- WordPress 7.2 RC 3 is published, not stable or AWG-accepted. No new Abilities
  API directory commit was found in this window. MCP Adapter remains 0.7.2;
  trunk dependency/tooling maintenance does not advance the tested plugin.
  Retain WordPress 7.1.5 / Adapter 0.7.2 and historical November 24 acceptance.
- MCP: published release-cycle/roadmap and documentation corrections clarify
  subscription notification metadata, multi-select elicitation enums and
  current-version links. They select no new wire revision; no subscription,
  elicitation or sampling implementation is added. Official conformance main
  has no new commits in the window and was not run against AWG. A2A changes
  concern documentation deployment, SDK/install guidance and links, not a
  protocol migration.
- AISVS remains v1.01 and ACS remains release 0.1.5. Review their existing
  evidence boundaries without changing matrix states or asserting conformance.
  OWASP's November 10 guide and NIST's October 27 tenets add no new selected
  requirement; reader comments are not NIST requirements. IPA's bulletin and
  business-guideline group remain dated November 13 and 18 respectively.
- AISI still lists evaluation guide 1.20; PPC and the six cited arXiv histories
  yield no confirmed control change. METI landing pages returned HTTP 403 on
  retry; official indexed material still identifies guideline 1.2 and the
  2025 checklist. Preserve partial retrieval rather than claim complete review.
- Verification dependency: the default PHP 8.6 run failed on Opis 2.6.0's
  deprecated object-hash call polluting emitted JSON. Upgrade only the locked
  package to released 2.6.3 and add PHP 8.3/8.6 CI coverage. Both full local
  suites pass with unchanged canonical bytes/outcomes; diagnostics are not
  suppressed. This fixes a reproduced tool failure rather than creating mock
  coverage or changing the AWG protocol.
- Scope: reference helpers and WordPress/E2E version pins are unchanged. The
  executable verification dependency and CI matrix change; draft.8 records
  that compatibility milestone after successful CI. No new E2E ACCEPTED,
  production deployment, native-browser result or AISVS conformance is claimed.


### Review window: 2026-11-29 to 2026-12-06

- Adopted WebMCP: December 4 draft includes per-call readiness release
  (PR 400), explicit same-origin default `exposedTo: []` (PR 404), and an
  all-registration-attempts example (PR 395). The single-tool helper already matches
  the exposure boundary and uses no readiness wrapper; runtime remains unchanged.
- PR 375 merges a separate generic tool-calling explainer. WPT `1fcfb4937762`
  tests its tentative ToolManager API, not an adopted replacement for the
  current registration IDL. Open PRs 407/408 and whitespace PR 393 remain
  proposals. Chrome's imperative guide is still dated November 26. Native
  duplicate-promise/timeout and future API migration tests are candidates;
  neither WPT nor a native browser was run here.
- Published Agents API 0.19.0-0.21.0 are implementation/compatibility
  candidates for trusted caller identity, model resolution restrictions,
  autonomous allowlists, unreadable transcripts, claim release and scheduling.
  Third-party routine backends need `next_runs()` as well as `repair()`.
  No Agents API runtime/backend is present in AWG; no new adapter is added.
- WordPress 7.2 RC 4 is published, not stable or AWG-accepted. Core main's
  output errors explicitly target 7.3 development, with distinct post-execution
  schema/filter codes. Test effects and recovery before any future adoption;
  an error does not establish rollback. Category typing maintenance adds no
  required application change.
- Official MCP Adapter remains 0.7.2. Merged, unreleased PR 413 refreshes
  long-lived STDIO runtime caches. Verify cross-message state/permission changes
  and backend flush support before using that path; HTTP acceptance does not
  cover it. Preserve WordPress 7.1.5 / Adapter 0.7.2 and historical November 24
  E2E evidence. Agent User stays open.
- ACS 0.1.6 is pinned by release/commit, retaining spec namespace 0.1.0.
  Review real host enforcement, signed exchanges and gateway authentication;
  distinguish `unenforced` from withheld results and post-tag site fixes from
  released artifacts. No ACS hook is installed or acceptance claimed.
- MCP's merged opaque-token tutorial clarifies audience/expiry, scopes and
  introspection outages; it changes no selected wire revision. Application
  Password tests do not establish OAuth coverage. Official conformance has no
  new main commits and was not run here. A2A edits concern dependencies and
  integration/partner lists, not a protocol migration.
- AISVS stays v1.01 at the selected commit; matrix IDs/levels/states remain
  unchanged. Review N2/N4/N6 and conditional integration prerequisites using
  these upstream changes, without interpreting announcements as test coverage.
  OWASP's November 10 guide and NIST's October 27 design tenets add no selected
  normative revision; reader comments remain separate.
- Japan/research: IPA bulletin and guideline group remain dated November 13/18;
  AISI lists evaluation guide 1.20. PPC and the six cited arXiv revision histories
  give no confirmed control change. Direct METI pages remain inaccessible on
  retry; indexed official material identifies guideline 1.2 and the 2025
  checklist. Retain partial verification rather than assert full retrieval.
- Scope: six documentation files only. Runtime, dependencies, test assertions,
  version pins and acceptance remain unchanged. Keep draft.8; no Release or
  public-site deployment is needed for this review.


### Review window: 2026-12-06 to 2026-12-13

- Published WordPress 7.2 (December 8) / official MCP Adapter 0.7.3
  (December 10): isolated HTTP E2E `ACCEPTED` December 13. Exact versions,
  archive pins and 4,127 official Core checksums verified. Fresh-install fixture
  loading was fixed; selected required-capability and post-sanitization checks
  now have executable native evidence. Original runtime/public site retained.
- Adapter STDIO cache refresh is now released, no longer an unreleased PR;
  resource array shape and annotation mapping are published. These remain
  untested integration paths for AWG. Core main's write Abilities, routing and
  open-world annotation are 7.3 development, not 7.2 acceptance.
- Adopted WebMCP PR 410 rejects non-object serialized input/schema values at
  the caller; the December 10 draft retains document.modelContext. Relevant
  serialization/lifetime/BFCache WPT changes are reviewed source, not native
  test passes. PRs 393/407/408/409/413 remain proposals. Chrome imperative
  documentation is still dated November 26; an Opera listing adds no AWG proof.
- Agents API 0.22-0.25 are published implementation/compatibility candidates:
  named storage opt-in, transcript migration/paging, A2A 0.3 chat, route-scoped
  passwords, replay-safe message append and scoped search. No corresponding
  AWG consumer exists; do not inherit upstream test results as local acceptance.
- AISVS 1.02 development adds aggregate-budget/delegation/outcome/prior-attempt
  and shutdown-monitoring checks. Keep v1.01's 98 rows and evidence states;
  update N2/N3/N5/N6 and H-WP only to reflect actual boundaries. ACS stays
  v0.1.6 at its pinned commit/profile; site/lab publishing changes are not a
  new artifact. OWASP's November 10 guide and NIST's October 27 tenets retain
  their published/proposed status.
- MCP main changes only client support listings, not the 2026-07-28 contract
  or selected security guidance. Official conformance has no new main commits
  and was not run. A2A's new extension index separates governance/readiness
  categories; no adapter or core protocol migration is required.
- Japan: IPA publishes its December 11 bulletin and December 9 meeting summary;
  follow material threat claims to NCSC and vendor research, keeping observations
  distinct. Future guideline roles/revision remain deliberation. AISI evaluation
  guide 1.20, PPC and six cited research revision histories add no confirmed
  control change. METI landing-page retrieval remains unavailable; indexed
  official material still identifies guideline 1.2 and the 2025 checklist.
- Scope: local E2E baseline/tests and bounded documentation updates. No native
  WebMCP/WPT, STDIO/resource/prompt/OAuth conformance, production write approval,
  AISVS compliance or public-site deployment follows from the acceptance.

### Review window: 2026-12-13 to 2026-12-20

- WebMCP adopts ToolManager registration and `Tool.execute()` in the December 18
  draft. The AWG provider example migrates to ToolManager and declares both
  schemas under `naturalLanguageProperties`. Its 18 Node tests pass. The
  November 26 Chrome guide still describes the prior API. WPT source through
  `6b199f22bf686136202e5c769181b37d5eff4fea` covers registration shape,
  execution and ToolSource/observer lifecycle.
  Native verification is pending. PRs 423/424/426 and Skills are proposals.
  Issue 422 is a vendor's manual Opera AI/WooCommerce read-only observation.
- Released Adapter 0.7.4 with WordPress 7.2 is `ACCEPTED` on the isolated
  HTTP verifier. Both archive hashes matched. The new tests cover callback
  detail redaction with a persisted synthetic effect and malformed initialize
  typing. Automatic retry, server log policy and full transport conformance
  need separate evidence. The 7.3 development branch expands term/user writes,
  query Abilities, input handling and not-found handling. Review authority
  and result projection before adopting any of those Abilities. The open
  Agent User issue 923 adds a participant proposal for distinct draft and
  publishing authorship.
- Released Agents API 0.25.1–0.28.0 is a compatibility candidate for future
  connector and channel hosts. Writer-private projection, participation,
  agent-token authority and trusted authorship require verification.
- MCP Conformance v0.2.0 publishes the frozen 2026-07-28 requirement set.
  Migrating an official test baseline is a verification candidate, separate
  from the local verifier. Core MCP, Security Best Practices and A2A checks
  showed no material protocol revision. MCP client support listings and
  A2A partner documentation do not change AWG implementation contracts.
- AISVS remains pinned to v1.01. Development PR 1275 applies skill re-approval
  to changed content regardless of location, and PRs 1286/1287 clarify a
  kill-switch's observed effect. These changes inform future deployments.
  ACS 0.1.6 remains pinned to its existing commit and core/trace scope.
  Unreleased ACS PR 839 (`3676a1cae260369268460ece764b809275ddd0b1`) adds notebook-result withholding under deny and
  call-ID audit correlation on the Claude Code shim. Validate host behavior
  for each output type before making an enforcement claim. OWASP's November
  guide and NIST's October tenets retain their prior evidence classification.
- The IPA December bulletin remains current. The new December 14 working-group
  summary is deliberation for a future guidelines edition. AISI and PPC
  sources add no confirmed control revision. Indexed METI materials still
  identify guidelines 1.2 and the 2025 contract checklist, with direct
  landing-page retrieval unavailable. The six cited arXiv version histories
  show no new revision affecting this review.


### Review window: 2026-12-20 to 2026-12-27

- The December 24 WebMCP draft adopts enum hints (407), ToolSource (435),
  JSON and structured execution results (426/424), ToolExecutionError (423),
  response invalidation after detachment (429), composition policy (433/439),
  and event removal (438). It adds soft field-length guidance (386).
  AWG now uses enum annotations and fixed rejection details. The 19 Node
  cases cover the provider contract. Native compatibility remains a candidate
  because WPT `d0cc8e5c02d7a153dbb9e037553fa832c5cf5942` and the draft differ on
  option placement. Issues 392, 431, 440 and 441 remain open. Issue 430's
  site census uses a permissive stub, and issue 441's Diting result is
  author-reported. Neither gives AWG native evidence.
- WordPress remains 7.2 and Adapter remains 0.7.4. Adapter trunk changes
  concern tooling, npm dependencies and issue templates. Core development
  [198cfa1ddbf8](https://github.com/WordPress/wordpress-develop/commit/198cfa1ddbf8ebedaaadd77625efd7fd08b3d13d)
  moves the content-write author from an integer to an object with `id`.
  Canonical input and write authorization need verification if those future
  abilities are integrated. Agent User issue 923 remains open.
- Published Agents API v0.29.0–v0.67.0 advances A2A compatibility, the PHP
  minimum, channel authorization and approval storage. Default conversation
  persistence, delegated approval, and scheduler recovery deserve the
  [conditional checks](mappings/WORDPRESS.md#25-agents-api-029067-validation-candidates).
  No Agents API integration is present in this reference.
- MCP 2026-07-28 documentation clarifies relative network schema references,
  MRTR routing and empty forms (PR 3688). Changes to fractional-number/null
  validation and result schema wording in PR 3687 belong to the next draft.
  Official Conformance v0.2.0 remains the selected runner candidate.
  A2A has no new main commits in the window.
- AISVS v1.01 remains selected. The 1.02-dev glossary clarifies
  `allowed-tools` (PR 1288), and the research workflow update supplies no
  verification evidence. ACS stays on published v0.1.6, commit
  `8eae5e395a30fae5ea106406bab9d16c9306b276`, spec 0.1.0 core/trace scope.
  ACS development adds host-specific Cursor read hooks and an OpenClaw
  adapter. These require host testing and are separate from the pinned
  release. The OWASP V2 guide and NIST October design tenets remain
  guidance and proposed tenets, respectively.
- Japan sources show no new version changing the profile in this window.
  The IPA bulletin still lists the December 11 issue and the guideline
  group still lists the December 14 update. Direct METI landing access
  remains unavailable here. Indexed official materials retain the 1.2
  guidelines and the 2025 checklist. The reviewed research versions
  supply no additional changes to the AWG implementation.
