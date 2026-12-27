# WordPress Mapping

**Mapping version:** Draft 0.1  
**Target baseline:** WordPress 7.1+; local tested stack: 7.2 / Adapter 0.7.4

**Last reviewed:** 2026-12-27

## 1. Purpose

This mapping applies the Agentic Web Governance core to WordPress. WordPress is
the first reference platform, not a limit on the core specification.
WordPress-specific users, Abilities, hooks, storage, and MCP integration remain
inside this mapping and its adapter. They are not required core primitives.
The portability boundary and proof rule are defined in
[`RFC 0002`](../rfcs/0002-platform-adapter-boundary.md).

## 2. Upstream boundary

The reference implementation must treat the following as upstream:

```text
WordPress Core
  - Users, roles, and capabilities
  - Abilities API
  - REST API

WordPress MCP Adapter
  - Ability-to-MCP exposure
  - MCP tools, resources, and prompts
  - HTTP and STDIO transports
  - server and permission integration
  - protocol observability

Automattic Agents API, optional integration (0.21.0 reviewed, not installed)
  - execution-principal and agent contracts
  - access-grant and authorization contracts
  - action/tool policy contracts
  - pending-action contracts
  - workflow and iteration-budget substrate

Future WordPress agent identity work
  - possible Agent User or actor model
```

The project owns product-specific policy, durable materialization where
upstream does not, administration, approval routing, data handling, and
evidence.

Agents API through 0.16.1 provides operational substrate for recurring routines
and durable workflows, including idempotent registration, generation fencing,
reconciliation locking, safe drain diagnostics, bounded runtime stores,
run-owned handler resolution, cancellation fencing, durable multi-step result
envelopes, centralized step-type validation, and an await primitive for
suspended steps, plus retry of transient InnoDB deadlocks while acquiring its
option-store lock. Version 0.16.0 removes the one-release workflow dispatch and
step-type fallbacks, so an integration must use the current contracts rather
than rely on transition aliases. An AWG integration may reuse those contracts
when compatible, but must still apply application authorization, governance
budgets, idempotency and replay controls, approval, outcome reconciliation, and
evidence at its own boundary. A suspended or awaiting workflow is a nonterminal
runtime state, not AWG `APPROVAL_PENDING` and not evidence of a human decision.
Cancellation fencing and durable results reduce ambiguity but do not by
themselves prove that no external effect occurred or that authoritative
application state now matches the requested outcome.

Published Agents API 0.17.0 includes PRs 588/589's scheduling repair and
claim-bound writes for external chat runtimes. Version 0.18.0 includes
principal-derived pending-action resolution, newest-copy lazy bootstrap, and
artifact identity normalization. These optional contracts have been reviewed,
not installed or accepted by AWG's read-only reference path.

### 2.1 Agents API 0.17/0.18 validation candidates

Before adding or upgrading an actual consumer:

- custom routine backends implement `repair()`; test duplicate scheduling,
  lock takeover and recovery without repeating business effects;
- chat-write bearer claims stay bound to the claimed run/transcript; reject
  foreign or stale claims, and preserve cancellation and application authority;
- resolvers accept `WP_Agent_Resolution_Actor` instead of a resolver string,
  persist trusted actor provenance, and ignore spoofed payload/context fields;
  CLI/cron without an authenticated host principal remains denied;
- integrations register bundled copies without reading runtime symbols early,
  then use `agents_api_loaded` or a later hook after `plugins_loaded` priority 0;
  test version skew, duplicate copies, and late loading;
- package consumers use the shared artifact identity contract and reject
  absolute/traversal paths, including backslash variants, without rejecting a
  legitimate segment merely because it contains `..`.

An actor snapshot attributes an authenticated execution; a browser cookie or
Application Password does not prove that a human made the decision outside the
agent's authority. Approval still needs RFC 0003's independent verifier,
action/principal binding and execution-time checks. These are conditional
integration prerequisites, not new tests or an instruction to create a missing
Agents API adapter. The local E2E baseline is WordPress 7.2 / official MCP Adapter 0.7.4,
accepted December 20. Agents API is not installed.

### 2.2 Agents API 0.19/0.21 validation candidates

Published 0.19.0 derives session/run-control identities server-side, strips
model-supplied principals, restricts model-driven resolution and self-resolution,
and defaults autonomous capabilities to a read-only allowlist. Before a future
consumer claims compatibility, test spoofed identity, user restoration after
channel execution, host overrides and deny precedence, and unreadable
transcripts remaining errors rather than empty history. Those mechanisms do
not substitute for independent human-decision provenance.

Scoped-drain claim release and scheduler policy also change; verify stop/budget
recovery without duplicate effects. Version 0.20.0 adds interval-only positive
`first_run` anchors without resetting existing chains when anchors are
recomputed. Version 0.21.0 adds required backend `next_runs(array $routine_ids)`;
validate missing/unknown IDs and confirm status reads perform no repairs.
AWG implements none of these consumers; these are conditional integration
candidates, not new local coverage or a reason to add an adapter.

### 2.3 Agents API 0.22-0.25 validation candidates

Published December 9-13, these releases are contract and privacy candidates,
even though version numbers remain below 1.0. No Agents API consumer is present
in AWG; do not create one merely to fill evidence rows.

- 0.22 selects default transcript storage with `'posts'` or `'table'`; the old
  boolean true opts into neither. Table selection migrates posts in verified
  batches before deletion. Test ownership, partial migration, restart and failure.
- 0.23 changes the JSON-RPC chat contract to A2A 0.3 Task/SSE envelopes and
  `message.contextId`, replacing `params.sessionId` / `message/delta`. Test owner
  isolation, stream disconnect and `tasks/get` recovery. This is one upstream
  implementation's 0.3 contract, not an AWG adoption of or proof against A2A 1.0.
- 0.24 adds paged `read_messages()`/`append_messages()`, summary-only session
  lists and staged message-row migration. Custom stores/wrappers must implement
  the current contract. Read-only legacy access is distinct from transactional
  write migration and background draining; test cursors, owner/workspace scope
  and migration ownership. 0.24.2 makes appends replay-safe by supplied message ID;
  this is not idempotency of the tools invoked by those messages.
- Agent-scoped passwords authenticate only `/agents-api/v1/agent/` routes;
  other REST routes and XML-RPC deny them. They do not grant AWG's `/mcp/`
  endpoint access. Test effective routing, revocation and agent access separately;
  a route prefix or identity does not establish independent human approval.
- 0.25 adds optional conversation-search interfaces and per-owner/workspace
  search with bounded results and FULLTEXT/substring paths. Verify snippets,
  titles, cross-owner isolation, migration and retention before exposing search.

[Release changelog](https://github.com/Automattic/agents-api/blob/v0.25.0/CHANGELOG.md)
and PRs [615](https://github.com/Automattic/agents-api/pull/615),
[619](https://github.com/Automattic/agents-api/pull/619),
[620](https://github.com/Automattic/agents-api/pull/620),
[622](https://github.com/Automattic/agents-api/pull/622),
[625](https://github.com/Automattic/agents-api/pull/625), and
[628](https://github.com/Automattic/agents-api/pull/628) are upstream evidence,
not assertions run by AWG.

### 2.4 Agents API 0.25.1–0.28 validation candidates

[Published releases](https://github.com/Automattic/agents-api/releases) omit
writer-private session metadata (0.25.1), rename messaging transports to
connectors (0.26), add participation-scoped channels with opt-in table storage
(0.27), and preserve stored details on bare re-records (0.27.1). Version 0.28
replaces the recording capability with agent-token identity. An agent can
operate on its own sessions in shared channels. Human access depends on a
linked non-bot participant identity. Trusted author metadata is restricted to
the authenticated agent's own session.

A future host integration should check connector migration, participation and
revocation, cross-agent ownership, author-claim filtering, writer-private field
projection and bare re-record behavior. Record the token's binding to a trusted
agent separately from the application's authorization and human review.
The current AWG reference has no Agents API consumer or channel store to migrate.

### 2.5 Agents API 0.29–0.67 validation candidates

[Published releases through 0.67.0](https://github.com/Automattic/agents-api/blob/v0.67.0/CHANGELOG.md)
change the host contract in several places:

- 0.30 extends agent-scoped passwords to Agents API ability routes. Subsequent
  releases add participant and per-agent response policies, including reply hop
  limits. Verify the authenticated route, per-session scope and participant
  revocation. The 0.46 A2A 1.0 wire and Agent Card replace the prior 0.3 contract.
  Version 0.50 raises the PHP minimum to 8.3.
- 0.55 adds built-in access and pending-action stores and a resolver.
  0.58 adds import, post-save events and a resolver policy hook. Verify
  independent authorization, self-decision refusal and imported action
  provenance. Versions 0.66 and 0.67 link actions to a conversation and
  record decisions there. A transcript entry is context for an action and
  the authoritative approval and outcome still require verification.
- 0.62 defaults to table-backed storage on sites with a registered agent
  when a host store or explicit override does not take precedence. Review
  opt-out behavior, retention and access before relying on this changed
  default. 0.65 recovers scheduler claims after a process dies. Check the
  original effect before replaying a reclaimed action.

AWG has no installed Agents API consumer. The current WordPress 7.2 and MCP
Adapter 0.7.4 local acceptance continues to apply to its documented HTTP scope.

## 3. Core mapping

| Core concept | WordPress mapping | Rule |
|---|---|---|
| Application principal | Authenticated `WP_User` or explicitly public context | Never substitute agent identity for the user |
| Capability | WordPress Ability | Do not create a second business-capability registry |
| Application authorization | Ability `permission_callback` and WordPress capability checks | Mandatory and authoritative |
| Input/output contract | Ability JSON Schema | Preserve WordPress validation |
| Native semantics | Ability annotations and metadata | Reuse before adding project metadata |
| Governance metadata | Additional namespaced Ability/site policy metadata | Add only missing governance concepts |
| Agent/client context | Validated adapter claims or Agents API execution principal | Preserve unknown status; omit unknown identity from the canonical action |
| Delegation | Subset of current WordPress user authority | Cannot add WordPress capabilities |
| Approval | Agents API pending action when compatible, plus product storage/UI and an independent human-authorization adapter | Bind to exact action, verify decision provenance when required, and re-check permission |
| Evidence | Dedicated operational event store or adapter | Do not store secrets or use posts as a high-volume log |
| MCP exposure | Official WordPress MCP Adapter | Do not ship a competing generic MCP server |
| A2A exposure | Future adapter | Not required for Draft 0.1 |

## 4. Execution path

```text
External agent/client
        |
        v
Supported adapter (official MCP Adapter, REST integration, future A2A)
        |
        v
Normalize execution context
        |
        v
WordPress Ability permission check
        |
        v
Governance policy, delegation, budget, approval
        |
        v
Execution-time permission and policy re-check
        |
        v
WP_Ability::execute()
        |
        v
Evidence event
```

No external path may bypass either WordPress permission or governance.

### 4.1 Supported interception points

The reference implementation requires WordPress 7.1+ and uses
`wp_ability_permission_result`. The filter runs after the registered
`permission_callback` and applies to `check_permissions()` and `execute()`.

Both paths preserve every non-literal-`true` WordPress result, including
`false` and `WP_Error`. Governance can therefore narrow an allow but cannot
convert an application denial into an allow. The reference gate uses maximum
filter priority so its restriction follows ordinary extension filters. As with
WordPress capability checks generally, deliberately hostile PHP running as an
installed plugin is trusted application code and is outside this adapter's
enforcement boundary.

`wp_before_execute_ability` and `wp_after_execute_ability` are observation
actions, not authorization points. `wp_pre_execute_ability` is also not the
primary governance allow path because it runs before normalization, validation,
and permission and can bypass the remainder of execution.

WordPress 6.9 and 7.0 are intentionally unsupported. They have the Abilities
registry but lack the post-permission filter, so supporting them would add a
registration-time callback wrapper and a second security-sensitive execution
path. Compatibility can be reconsidered as a separate adapter if demonstrated
deployment demand outweighs that cost.

The tested official MCP Adapter 0.6.1, 0.7.0, 0.7.1, 0.7.2, 0.7.3 and 0.7.4 paths delegate
Ability-backed tools to `WP_Ability::check_permissions()` and
`WP_Ability::execute()`. The same
governance boundary therefore covers its permission probe and execution
without an MCP-specific fork. Because that adapter performs both calls, an
allow may be memoized within one PHP request and cleared at
`wp_before_execute_ability` so a single external invocation does not reserve
its rate budget twice.

Official MCP Adapter 0.7.0 added exact MCP `2026-07-28` support,
sessionless discovery, per-request protocol metadata, and elicitation for direct
callable tools. It removes legacy generated validators and the associated
validation filter, requires custom transports to use its current request or
wire-orchestration boundary, and deprecates Composer-library bundling in favor
of the canonical plugin. The reference plugin uses neither the removed
internals nor a custom transport, so no implementation fork is added here. The
0.7.0 sessionless acceptance run confirms that this boundary remains effective
under exact MCP `2026-07-28` projection.

Version 0.7.1 introduced the stored-session bounds retained in 0.7.3. It bounds
stored initialization parameters to 4 KiB per session and returns `ability_not_found`
for both missing and non-exposed Abilities. Treat that error as a safe refusal,
not permission to bypass discovery or probe a private capability. The Adapter's
storage limit protects its transport state; AWG must still bound and minimize
its own evidence and workflow stores.

Version 0.7.2 introduced input preparation, tested November 24 on WordPress 7.1.5.
It prepares/validates input before Ability permission probes. Invalid input
stops before callbacks and late `mcp_adapter_pre_tool_call` /
`mcp_adapter_pre_prompt_get` filters; use early normalization rather than repair
in those filters. The isolated fixture verifies direct/MCP normalized-input
parity and one policy reservation despite repeated permission checks. Its
separate synthetic gate does not extend the shipped site-summary allowlist.
The current sessionless revision still requires its version header; 0.7.2's
older-client compatibility fix does not widen AWG's protocol baseline.

Released Adapter 0.7.3 was the December 13 baseline with WordPress 7.2.
It includes [PR 413](https://github.com/WordPress/mcp-adapter/pull/413)'s
per-message STDIO runtime-cache flush where `flush_runtime` is supported;
unsupported backends are untouched. It does not flush a whole persistent cache.
HTTP acceptance does not prove cross-message permission revocation or target
refresh in a long-lived STDIO process. Those remain integration candidates.

The release also maps `open_world` to `openWorldHint` (Core spelling wins,
null falls back) and reindexes resource contents into a JSON array. Core's own
`open_world` declaration is 7.3 development; do not infer its availability in
7.2 from the Adapter release. The reference adds no annotation or resource
consumer, and hints never grant execution or external-transmission authority.

Released [Adapter 0.7.4](https://github.com/WordPress/mcp-adapter/releases/tag/v0.7.4)
is the current HTTP test baseline with Core 7.2. Thrown callbacks receive a
generic client error with original detail reserved for the configured server
error handler. A deliberately returned WP_Error can still carry a public
message and must be suitable for the recipient. The test fixture verifies wire
redaction and the persistence of a synthetic effect after an error. Reconcile
the effect before attempting a retry. Prompt, resource and log behavior remain
separate validation paths. Two deprecated protocol-version helpers are unused
by AWG. The current sessionless header contract still applies.

### 4.2 WordPress 7.2 validation candidate

WordPress 7.2 is stable from December 8. The December 13 local E2E accepts it
with official MCP Adapter 0.7.3. The section anchor is retained for existing
links; validation is deliberately narrower than the complete 7.2 feature set.

The released `required_capabilities` check precedes an optional permission
callback; the final `wp_ability_permission_result` filter receives false for a
missing capability. Discovery's `has_required_capabilities` filter does not run
permission callbacks or grant execution. The combined-capability/callback
fixture now verifies denial through direct Core, authenticated native REST HTTP,
and MCP. On MCP, missing `read` reaches the final filter but not the callback,
policy reservation or executor. The shipped site-summary callback stays intact.

Core's public `prepare_input()` normalizes, validates, sanitizes, then validates
again when sanitization changes the value. Direct `check_permissions()` does
not prepare raw input itself. Use the public API, stop on WP_Error, and do not
call protected `sanitize_input()` or the superseded unreleased `coerce_input()`.
The reference gate needs no compatibility wrapper for this native path.

The synthetic fixture now proves that a whitespace label passing initial
validation becomes empty after sanitization and is rejected, both directly and
via MCP, before any permission, reservation or effect. Validation observes both
values. A valid trimmed label and normalized integer reach MCP permission and
execution unchanged with one policy reservation; native REST returns the same
prepared value. These are selected assertions, not general schema conformance.

Remaining implementation/compatibility candidates:

- capability-only registration and revocation between proposal and dispatch;
- discovery inclusion versus input-dependent permission and governance;
- schema defaults, nested sanitization/collisions, filter rejection and bounds;
- native REST empty-object/list result shapes independently of MCP projection;
- Core query Abilities' author-object contract, author visibility, nonempty
  user identifiers and URI output shapes before adding any to scope.

The reference already registers an explicit category, matching 7.2's mandatory
category contract. No Core query Ability enters the governed allowlist merely
because 7.2 registers it. Historical 7.1.5 acceptance remains separately dated.

### 4.3 WordPress 7.3 development output-error candidate

Core main commit
[`9fe0c057a65a`](https://github.com/WordPress/wordpress-develop/commit/9fe0c057a65a8813218874f307d1145c59c353e4)
marks these changes `@since 7.3.0`: output validation runs after execution;
schema mismatch uses `ability_output_schema_mismatch`, and a false validation
filter uses `ability_output_rejected`. Custom filter errors pass through.
Before adoption, test a committed effect followed by either output error,
retain authoritative result/uncertainty, and reconcile before retrying. Read-only
annotations change error messaging, not authority or proof of no side effect.
These distinct error codes are not in the released 7.2 archive; the reference
owns no decoder for them. December 9-11 main also adds content write Abilities,
PUT routing, body-input handling and `open_world` for 7.3. Do not expose those
writes, infer idempotency/rollback from annotations or adopt development routing
as tested 7.2 behavior.

## 5. Ability metadata

Use WordPress-native fields for:

- namespaced identity;
- label and description;
- category;
- input and output schema;
- execute callback;
- permission callback;
- REST/client exposure;
- native annotations provided by the platform.

Additional governance metadata may include:

```json
{
  "agentic_governance": {
    "state": "conditional",
    "risk": "write",
    "approval": "required",
    "data_classes": ["INTERNAL"],
    "external_transmission": "deny"
  }
}
```

This shape is illustrative. A final public API requires an RFC and collision
review with upstream metadata conventions.

## 6. Permission invariant

For every invocation:

```text
WordPress permission = false -> DENY
WordPress permission = true  -> continue governance evaluation
```

Governance never reverses the first result. Permission must be checked again
after approval and before the side effect because user roles, object ownership,
site state, and policy may have changed.

## 7. Identity mapping

The implementation must distinguish:

```text
WordPress user
OAuth or application client
logical agent
runtime or execution principal
delegation grant
```

Supported sources may include:

- borrowed human identity;
- dedicated WordPress user;
- Agents API execution principal;
- a future WordPress Agent User;
- validated external client and agent claims.

The implementation should expose an adapter interface rather than freeze one
permanent agent table in Draft 0.1.

## 8. Approval mapping

When Agents API is installed and compatible, use its generic pending-action
contract. The WordPress implementation remains responsible for:

- persistence selected for the product;
- REST/admin surfaces;
- approver authorization;
- verification of human decision provenance when policy requires it;
- request preview or diff;
- policy and delegation re-check;
- WordPress permission re-check;
- applying or rejecting the action;
- terminal evidence.

No action should be materialized merely because a pending-action object exists.

A logged-in WordPress session, `current_user_can()` result, REST
`permission_callback`, and WordPress nonce remain required where applicable for
identity, authorization, and request integrity. None of them proves by itself
that a human made the approval decision. A DOM click is also insufficient when
the requesting agent or its host can automate that page.

Stage 3 MUST therefore provide a human-authorization adapter outside the
requesting agent's delegated automation authority. Candidate adapters include a
trusted host confirmation surface, an out-of-band reviewer, an organizational
approval service, or a WebAuthn/passkey ceremony that displays and
cryptographically binds the exact proposal. WebAuthn is one possible adapter,
not a core requirement. Verified evidence must bind the request hash,
authorized WordPress approver, assurance method, and expiry.

## 9. Storage guidance

Use WordPress Options API for small site configuration. Consider dedicated
tables only for implemented, high-volume operational records such as:

- policy versions;
- delegations;
- pending actions and approvals;
- evidence events.

Use cache-backed counters where appropriate for rate limiting. Avoid large
autoloaded options and avoid storing high-volume evidence as posts.

Multisite scope remains unresolved.

## 10. Reference implementation stages

### Stage 1: Read-only governance

- require WordPress 7.1+;
- inventory Abilities;
- inspect native metadata;
- explicitly enable a low-risk read Ability;
- deny through governance without widening permission;
- apply rate limits;
- record evidence;
- integrate through supported official MCP Adapter mechanisms.

Exit condition:

> A read-only Ability invoked through the official MCP Adapter is governed and
> evidenced while WordPress remains the final permission authority.

The experimental plugin in
[`examples/wordpress/plugin/`](../examples/wordpress/plugin/) now implements the
Stage 1 control path and isolated boundary tests. On 2026-08-26, the deployed
HTTPS acceptance verifier completed with `ACCEPTED` against WordPress 7.1 and
the official MCP Adapter 0.6.1. It proved authenticated principal binding,
MCP-only discovery, governed read-only execution, evidence-producing policy
decisions, and fail-closed rate-limit denial. On 2026-10-12, the isolated local
E2E also completed with `ACCEPTED` against MCP Adapter 0.7.0 using exact MCP
`2026-07-28` sessionless requests. That run additionally proves strict object
encoding for empty tool arguments and rejects anonymous discovery before the
target Ability boundary. The Stage 1 exit condition is therefore satisfied for
this reference path; this does not claim production readiness or full
specification conformance.

On 2026-10-18, the isolated E2E completed with `ACCEPTED` against MCP Adapter
0.7.1. Besides the same sessionless execution path, the test verifies oversized
session initialization causes no storage write and a non-exposed fixture
Ability remains undiscoverable and uncallable. This local result does not
change the historical deployed HTTPS 0.6.1 evidence or prove deployed patching.

On 2026-11-01, the isolated E2E completed with `ACCEPTED` against the published
WordPress 7.1.4 security release and MCP Adapter 0.7.1. The official core file
checksums matched, and setup rejects a cached older core before installation.
This refreshes the tested patch baseline without adopting 7.2 development
semantics, changing the application permission boundary, or claiming any
public-site update.

On 2026-11-24, the local E2E accepted WordPress 7.1.5 / MCP Adapter 0.7.2.
A synthetic fixture proves invalid input stops before permission/policy/execute,
Core/MCP normalized-input parity, and one policy reservation per invocation.
Application denial and current-revision header requirements remain effective.
Core checksums match the official manifest. This result updates only the local
patched baseline; OAuth, native browser behavior, and the live HTTPS site were
not tested or deployed.

On 2026-12-13, isolated E2E accepted WordPress 7.2 / MCP Adapter 0.7.3 with
PHP 8.3.36 / MySQL 8.4.9. All 4,127 official Core checksums and the Adapter
asset digest matched. See [the exact acceptance boundary](../examples/wordpress/e2e/README.md).
A fresh-install MU-fixture ordering failure was fixed. Combined capability
refusal and changed-value sanitization are now real native-path assertions;
the outstanding cases above remain candidates. The original runtime and public
site were retained; no new production or AISVS assurance result follows.

### Stage 2: Scoped write delegation

- normalize agent/client identity;
- restrict delegation by Ability and resource;
- add expiry and invocation budgets;
- prove that delegation cannot exceed current WordPress authority.

### Stage 3: Approval and data transmission

- use compatible Agents API pending-action contracts;
- provide durable review and exact-request approval;
- verify required human decisions through an independent authorization adapter;
- re-check permission before execution;
- apply external-transmission policy;
- export evidence.

## 11. WordPress-specific threats

The reference implementation must test:

- bypass through an ungoverned REST, MCP, CLI, or direct Ability path;
- permission widening after governance allow;
- object-level authorization mistakes;
- CSRF on administrative and approval actions;
- agent self-approval through a browser or DOM surface available to the same
  agent host;
- capability metadata disclosure;
- approval replay and argument changes;
- unsafe outbound HTTP and SSRF;
- secret or personal-data leakage in logs;
- unbounded requests and evidence growth;
- plugin or upstream-version incompatibility.

See [../THREAT-MODEL.md](../THREAT-MODEL.md).

## 12. Upstream decision rule

Before implementing a primitive:

1. Check WordPress Core and the Abilities API.
2. Check WordPress AI work.
3. Check the official MCP Adapter.
4. Check Automattic Agents API.
5. Check the relevant protocol specification.
6. Implement only the missing product-specific governance layer.
