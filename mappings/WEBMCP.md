# WebMCP Mapping

**Mapping version:** Draft 0.1  
**Upstream snapshot:** 2026-12-10 Draft Community Group Report, repository reviewed 2026-12-13  
**Last reviewed:** 2026-12-13

## 1. Purpose

This mapping applies the Agentic Web Governance core to WebMCP, the browser API
through which a web application exposes tools to user agents and agents. It
does not replace the evolving upstream API. The experimental implementation in
[`examples/webmcp/`](../examples/webmcp/) demonstrates only the imperative,
same-origin adapter boundary described here.

WebMCP and the network-oriented Model Context Protocol have related tool
concepts but distinct trust and execution boundaries. This mapping therefore
does not overload [`MCP.md`](MCP.md).

## 2. Upstream boundary

The current upstream Draft Community Group Report includes an imperative
browser API for registering and invoking tools, tool activation and
cancellation events, `consequentialHint` and `debugging` annotations, and the
provider document's origin in observed tool collections. These contracts remain
owned by WebMCP. The format in which a browser agent receives observations is
implementation-defined, so this mapping does not assume every agent-facing
tool description carries origin.

The declarative API was removed from the specification on 2026-10-08 and
remains under exploration in a separate explainer. AWG therefore has no current
declarative-WebMCP conformance dependency. Host-specific or future declarative
flows still require the same application authorization, nonterminal-state,
approval, replay, and evidence controls when they are implemented.

The reference adapter feature-detects `document.modelContext.registerTool()`,
derives provider origin from the owning document, passes structured input to
the governance kernel, and returns expected denial or approval states as
application results. Its deterministic tests exercise the adapter contract;
they are not evidence that a particular browser ships WebMCP.

Merged PRs 380 and 382 associate each `ModelContext` with its owning Document
and clarify `getTools()` discovery across exposed active documents in the same
traversable, not only descendants. Host scope checks still apply. The reference
registers on the supplied document and implements no discovery wrapper; native
document-lifecycle and discovery tests remain compatibility candidates.

The `executeTool()` caller-facing contract accepts a discovered
`Tool` handle and a JavaScript input object, rejects non-object values, and
serializes the object for transfer to the tool's document. The discovered
`Tool.inputSchema` is a parsed JavaScript object or null when absent. Chrome's
documented transition deprecates JSON-stringified input from Chrome 155. An
adapter therefore SHOULD pass a serializable object directly and MUST NOT
depend on pre-stringified arguments or schema values as its normal path. The
current draft treats an omitted or `undefined` input as an empty object; this
default does not satisfy any required application fields or reduce validation.

Merged PR 254 added optional `outputSchema`; after PR 348 it is declared on
`ModelContextTool` and exposed on `Tool`, serialized at registration and parsed
at discovery. The output is expected to match the schema and an agent may
reject a mismatch; this does not establish universal browser-side validation.
The reference helpers forward a cloned schema only when supplied. It must
describe the complete AWG application outcome, not just a successful business
payload. Omission remains supported, and host registration failure propagates
without fallback. A declaration cannot suppress refusal, satisfy approval,
prove an effect completed, or make a result-delivery failure safe to replay.
Native-browser schema discovery and result delivery remain compatibility
validation candidates, distinct from the test-host contract checks.

Each page observation still contains the complete tool map required by the
draft. A non-normative clarification permits agent products to diff, cache,
filter, or absorb repeated observations rather than append each full map to
model input verbatim. Those context-management choices do not change the
registered tools, provider provenance, or application authority.

The upstream repository now explicitly treats headless browsing scenarios as
in scope where client-side WebMCP tools are reused for task completion,
including transitions between human-in-the-loop and headless experiences. The
same clarification distinguishes WebMCP from purely server-side task completion
and from backend-focused protocols such as MCP.

Upstream annotations, descriptions, provider origin, and execution-mode
descriptions are discovery, provenance, and interoperability inputs. They are
not authoritative declarations of application permission, risk, approval, or
human presence. A WebMCP implementation may use them to inform presentation or
routing, but governance must derive the effective decision from application
authority and policy.

Merged PR 334 adds agent-level security guidance in the October 20 draft:
general browser-agent risks exceed what one API can enforce, and site-authored
descriptions or hints cannot be the sole security basis. This supports the
existing boundaries here, not a new browser guarantee. The linked Chrome
guides offer defense-in-depth advice; their suggested character budgets are
not adopted WebMCP limits or new AWG requirements.

Merged PR 326 documents the host's cross-origin frame boundary: applicable
`tools` Permissions Policy plus provider `exposedTo` and consumer `fromOrigins`
opt-in. Browser exposure is not application authority or consent to move data
between origins. The reference deliberately omits `exposedTo`, including when
an unsupported exposure option is supplied to its registration helper. Its
contract test verifies this omission, not real-browser cross-origin behavior.

Adopted PR 373 adds `waitForToolsUntil(promise)` and per-document readiness
signals for asynchronous tool updates. Fulfilment, rejection, or an
implementation-defined timeout releases each call; the readiness
bit does not establish successful registration, application authority, approval,
or completion. It does not make `getTools()` await readiness and changing the
bit alone does not guarantee a new observation or coalesced `toolchange` event.
The initial document lifecycle and event coalescing remain upstream questions.
Chrome's November 26 guide documents Chrome 160 and a 10-second escape, not a
portable timeout or an AWG-tested browser guarantee.

The existing helper registers one tool and awaits host registration; it does
not manage asynchronous tool-set bootstrap or discovery. No readiness wrapper
is needed for that path. A future asynchronous bootstrap must feature-detect
the optional method, handle registration failure separately, and keep execution
checks effective through rejected, timed-out and changing tool-set states.

WPT `74d6562a2881` tests whitespace-only description rejection, while PR 393 is
still open and the adopted draft rejects only an empty description. This is
source drift to account for in native testing, not a new AWG rule. Issue 389
separately proposes descendant-frame opt-in to browser-agent exposure; the
existing page-to-page `exposedTo` boundary does not prove that unadopted rule.

Merged PR 400 gives each readiness call its own count and once-only release,
including repeated calls with the same Promise. Test duplicate-promise calls
with overlapping timeouts and settlement after timeout; one completion must
not release another call or decrement twice. PR 404 defaults `exposedTo` to
`[]`, explicitly exposing only to same-origin documents. The helper already
omits exposure options, so no implementation change or fallback is needed.

PR 375 adds the separate `generalized-tool-calling.md` explainer. Proposed
`window.toolManager`, window-scoped discovery, serializable values and
natural-language metadata separation are not replacement IDL in the current
Draft Report. WPT `1fcfb4937762` adds tentative ToolManager cases; PRs 407/408
remain open. Review host API availability, document ownership, exposure,
lifecycle and data-transfer semantics before any actual migration. Retain the
current helper contract; do not add speculative dual APIs or copy proposed
Permissions Policy removal into the existing authority boundary.

Adopted December 8 PR 410 serializes schemas and `executeTool()` input to JSON
and verifies the parsed value has ECMAScript Object type. Arrays meet that
platform type; primitives returned by `toJSON()` do not and cause a caller-side
TypeError. The removed target-side DataError row is not a refusal/effect result.
This serialization check is separate from JSON Schema and AWG's stricter
application-input validation. No result decoder or executeTool consumer exists
in this helper; existing cloning/host-error propagation needs no migration.

Native validation candidates now include WPT `d5471d40cbd0` schema/input
serialization, `2c99c617f175` Tool.source null after navigation/removal, and
`bf8f48515db4` inactive/BFCache discovery. An already captured WindowProxy does
not itself become null or prove provider identity after navigation. Record
browser build/flags and suite revision before claiming any of those results;
these are source reviews only. PR 409 result-null semantics, PR 413 Skills,
and agent-reported navigator discovery issue 415 do not change the adopted
registration API.

## 3. Actors and authority

The adapter must distinguish:

```text
human user or reviewer
logical agent
agent host, browser, or user agent
web page, tool owner, and tool-owning document origin
application server
application principal
```

The agent host may be able to invoke WebMCP tools and automate the same page's
DOM. A page-controlled review button is therefore not necessarily an
independent human-authorization boundary.

A headless execution path does not collapse these actor distinctions. Human
presence in a visible browser UI MUST NOT be assumed merely because a web page
registered the tool, and absence of a visible UI MUST NOT widen the automation
authority granted to the agent or host.

## 4. Core mapping

| WebMCP concept | Core mapping | Rule |
|---|---|---|
| Registered tool | Protocol-facing capability description | Registration does not create application authority |
| Tool invocation | Governed action proposal | Normalize before policy evaluation |
| Tool input schema | Protocol validation input | Application/server validation remains authoritative |
| Tool annotations | Untrusted capability metadata | Hints may restrict treatment but never grant permission or approval |
| `consequentialHint` | Risk-classification signal | `false`, absent, or stale metadata cannot suppress required controls |
| `debugging` | Developer-tooling classification hint | Does not grant developer authority or lower policy, approval, or evidence requirements |
| Observed tool origin | Provider provenance | Bind it to tool identity; origin alone grants no permission or application authority |
| `toolactivated` / `toolcancel` events | Lifecycle-observation signals | Correlate execution state; neither event proves a terminal outcome, rollback, or human decision |
| Browser or agent identity | Client or agent context | Do not substitute it for the application principal |
| Visible or headless execution mode | Execution context | Does not establish human presence, approval, or additional authority |
| Tool result or error | Protocol result mapping | Do not leak policy, credentials, or sensitive application internals |

When tools from multiple documents or origins are visible, an adapter MUST keep
same-named tools distinct by binding trusted provider origin to the normalized
tool identity. It MUST accept that origin only from a trusted browser or user
agent observation or registration context, not from caller-asserted metadata.
If provider provenance is missing, untrusted, or ambiguous, the adapter MUST
fail closed rather than borrowing another origin's policy, delegation,
classification, or approval.

## 5. Execution paths

A low-risk read path may execute after the ordinary application and governance
checks when policy does not require approval:

```text
WebMCP invocation
  -> normalize and validate
  -> application authorization
  -> governance evaluation and budgets
  -> execution-time re-check
  -> application capability
  -> minimized evidence
```

The same checks apply in a headless browsing scenario. A visible UI is not a
prerequisite for low-risk execution, and headless operation is not a reason to
skip policy, authorization, budgets, validation, or evidence.

A consequential path that requires approval must separate proposal from
execution:

```text
WebMCP invocation
  -> immutable proposal and request hash
  -> APPROVAL_PENDING
  -> independent human-authorization boundary
  -> verified, bound decision
  -> authorization, policy, budget, and state re-check
  -> application capability
  -> minimized evidence
```

If a headless invocation reaches a policy decision that requires human
approval, the action MUST remain pending or be denied until valid authorization
evidence arrives through an accepted independent boundary. An implementation
MUST NOT downgrade or bypass required approval merely because no interactive
browser surface is currently present.

The initial WebMCP tool SHOULD be proposal-only when immediate execution would
bypass a required approval boundary. The later commit or execution operation
must consume the bound decision and must not infer approval from the existence
of a pending action.

## 6. Human-authorization boundary

When policy requires human approval, the adapter MUST meet
[RFC 0003](../rfcs/0003-human-authorization-assurance.md). In particular:

- the requesting agent and agent host must not be able to produce the accepted
  decision evidence through their delegated automation authority;
- a DOM click, synthetic or host-mediated event, user-activation signal
  available to the agent host, same-session login, cookie, CSRF token, or
  asserted authorization source is not sufficient by itself;
- approver authorization and human decision provenance must both be verified;
- the decision evidence must bind the request hash, approver, assurance method,
  and expiry;
- missing, false, or failed provenance verification must remain pending or fail
  closed.

A trusted user-agent confirmation surface, out-of-band review, organizational
approval service, or cryptographically bound user-verification ceremony may
supply this boundary. The core does not require one WebMCP- or browser-specific
mechanism.

Visible, hidden, background, and headless browser execution are all untrusted
with respect to proving a human decision unless the accepted authorization
mechanism independently establishes that provenance.

The November 5 issue-288 fixture reports that CDP input can satisfy trusted
event and transient-activation checks in Chrome 156. This is a single
author-reported observation, not an AWG reproduction or universal host claim.
It supports this boundary without adopting the proposed page marker or
reclassifying trusted activation as independent human authorization.

## 7. Validation and input handling

Browser-side schema validation is defense in depth. The application capability
or server MUST validate all security-relevant inputs and resource identifiers
again before execution. Validation success does not imply authorization,
delegation, safe data handling, or approval.

The WebMCP specification now documents `Permissions-Policy: tools=()` as a
browser-enforced mitigation that disables WebMCP for a document and its
descendants before page script runs. Sites that do not intend to expose WebMCP
SHOULD use this control to reduce attack surface. An enabled `tools` feature is
availability only: it MUST NOT be interpreted as application authorization,
delegation, approval, or permission for every script in the document.

WebMCP pull request 289 proposed more specific registration and invocation
validation behavior but was closed without merge. An adapter MUST NOT depend
on that proposal's exact schema subset, exception type, or validation timing.

Merged pull requests 302 and 301 align registration validation order with
Chromium, repair malformed `getTools()` and navigable lookup steps, correct the
inverted `executeTool()` input type check, and run completion steps in the
required parallel context. These changes improve specification correctness but
do not replace application-side validation or create authorization from a valid
tool name, description, schema, or input object. An adapter MUST retain
compatibility tests because browser implementations may lag the evolving draft.

WebMCP issue 298 and follow-up pull request 333 propose three page-enforced
protections for tool-mediated writes: a person-owned write scope, optimistic
concurrency against unread human edits, and page-owned cancellation for
long-running writes. These protections are consistent with AWG's
least-authority, execution-time re-check, state precondition, and
cancellation-evidence requirements. The proposal remains open with a limited,
author-reported evaluation, so this mapping treats it as implementation
evidence rather than adopted WebMCP semantics. Its own stated limit also
preserves the need for Section 6: a tool-body guard does not govern a separate
DOM automation path.

## 8. Evidence and errors

Evidence should correlate WebMCP registration or invocation context with the
canonical proposal and terminal outcome without copying full page state, tool
arguments, results, cookies, or credentials.

`toolactivated` and `toolcancel` events MAY support lifecycle correlation and
operator visibility. Evidence MUST still derive the terminal status from the
governed execution and authoritative application state. Activation does not
prove success, and cancellation does not prove rollback or absence of partial
effects.

[Merged PR 371](https://github.com/webmachinelearning/webmcp/pull/371) moves
`toolactivated` after invocation of the `execute` callback, not after its
asynchronous completion. A listener therefore cannot gate entry to that
callback. Keep application authorization inside the governed execution path;
the reference installs no event-based authorization hook. Event ordering is a
native-host compatibility candidate, not simulated platform coverage.

When provider provenance affects routing, policy, or reconstruction, evidence
SHOULD record the normalized tool-owning origin obtained from a trusted host
context. It MUST NOT substitute origin for the application principal or retain
broader URL paths and page state merely to establish provenance.

Where execution mode affects a policy or security decision, evidence MAY record
a minimized mode indicator such as `interactive` or `headless`. The indicator
is context only and MUST NOT be treated as proof of human presence or approval.

Policy denial, approval pending, expired approval, invalid input, application
denial, and execution failure SHOULD remain distinguishable internally. Their
WebMCP-facing representation must follow the supported upstream API while
avoiding sensitive policy disclosure.

Tool registration lifetime and in-flight execution lifetime are separate. An
adapter MUST NOT treat removal of a tool from discovery as proof that an
already dispatched invocation was cancelled or produced no side effect.
Execution cancellation must use the supported per-invocation mechanism, and its
terminal outcome must be recorded independently of registration state.

If a user agent or transport reports failure after dispatch, the adapter MUST
NOT automatically retry a non-idempotent action. It SHOULD reconcile the
application result using an idempotency key, stable operation identifier, or
authoritative application-state query. If the outcome cannot be established,
evidence SHOULD preserve that uncertainty in `result_status` or reason codes
rather than claiming failure without side effects.

The specification now maps platform failures to `NotFoundError` for a missing
tool, `DataError` for invalid input, `OperationError` for a rejected tool promise
or unserializable result, and `AbortError` when the target document unloads.
These exception names improve classification but do not prove whether an
application side effect occurred, preserve every tool-defined refusal, or make
a retry safe. An adapter SHOULD preserve trustworthy result and refusal
information its host exposes, distinguish known refusal from known partial or
completed effects internally, and keep an unresolved outcome explicitly
uncertain. It MUST NOT infer retry safety from an exception after dispatch.

Open issue 361 reports draft/Chrome/WPT differences in callback-result
serialization, including string quoting and `undefined` handling. This is an
author-reported observation, not adopted API behavior or verification by AWG.
The reference callback returns an application object; no caller-side result
decoder or compatibility coercion is added. Native-browser result delivery,
including serialization failure after dispatch, is an implementation and
compatibility validation candidate. Contract tests alone do not establish
browser interoperability or terminal side-effect status.

The current specification has no declarative tool lifecycle. If a host-specific
or future declarative flow populates fields and then waits for later submission,
that waiting is nonterminal and MUST NOT be mapped to `SUCCEEDED`, execution
failure, a human decision, or AWG `APPROVAL_PENDING`. The latter is a governance
state requiring verified authorization evidence; protocol workflow waiting
establishes none. An adapter SHOULD preserve a distinct bounded waiting state
when its host exposes one, record timeout or abandonment without claiming a
terminal side-effect outcome, and MUST NOT automatically retry or submit the
form.

## 9. Compatibility posture

The upstream specification is evolving. This mapping depends only on the broad
tool registration and invocation boundary, not on an open pull request or a
particular browser's implementation behavior.

The upstream clarification that headless browsing scenarios are in scope is an
interoperability and threat-model input, not a new authority primitive. The same
authorization, policy, approval, validation, and evidence boundaries apply to
interactive and headless WebMCP execution.

`consequentialHint` and `debugging` may improve classification and user
experience, but they are hints rather than authorization assertions. Issue 288
is treated as evidence for a realistic design hypothesis: at least one observed
agent host could both
invoke a proposal tool and automate its page review control. It is not treated
as proof that every WebMCP implementation behaves that way or as a confirmed
vulnerability in this repository. Issue 298 is likewise tracked as a proposed
defense-in-depth pattern, not as a required or universally available WebMCP
control. Issue 300 is now closed after recording one Chrome 152 result-delivery
failure following self-unregistration; Chrome's documentation states that
Chrome 153 preserves in-flight executions. Merged pull request 311 adds a
non-normative clarification that unregistering during a callback does not
cancel the already invoked execution, while independent cancellation and
document unloading still apply. This mapping keeps registration and execution
lifetime separate and requires outcome reconciliation before consequential
retries.

The reviewed draft's observed tool collection carries the provider document's
origin. This mapping adopts origin as provenance while remaining independent of
the implementation-defined format used to expose observations to an agent.
The same draft adds activation and cancellation event interfaces, a `debugging`
annotation, and explicit Permissions Policy mitigation guidance. AWG adopts
these as observability, classification, and attack-surface controls, not as new
authority or proof of a terminal outcome.
Issue 306 was closed as a duplicate of issue 255. The primary issue's
tool-collection and progressive-disclosure design remains open and may improve
least-exposure discovery, but collections do not confer authority.
Pull request 338 removed the declarative API from the specification. Issue 307's
suggested lifecycle signals now remain proposal evidence for an API still being
explored separately; this mapping preserves nonterminal handling for any host
that exposes such a flow without claiming current WebMCP conformance. Issue 308
was closed without adopting a general outcome-preservation rule. Pull request
339 closed issue 323 by adopting platform-error mappings to `NotFoundError`,
`DataError`, `OperationError`, and `AbortError`; issue 282's application-level
refusal design remains open. This mapping uses the adopted failure classes but
preserves outcome uncertainty and replay protection independently. Pull request
289 was closed without merge. Pull request 324 merged and now specifies
that omitted or `undefined` `executeTool()` input becomes an empty object; this
does not bypass schema or application validation. Pull request 264 adds
non-normative observation context-management guidance while preserving the
complete observed tool map. Pull request 330 removes the origin-keyed
agent-cluster precondition, so an adapter MUST NOT treat `Origin-Agent-Cluster`
as a WebMCP authority or availability requirement. Pull request 333 and issue
312 remain open proposals for page-enforced write boundaries and page-context
synchronization. No portable
context-notification or context-description primitive is assumed by this
mapping.

The October 16 draft includes merged PRs 337, 345, and 347. These correct
detached-document execution, inactive-document notification, and registration
rechecks after schema serialization. In particular, a same-name registration
created during serialization must not be overwritten. The reference adapter
awaits the host's registration promise and propagates rejection; it does not
emulate platform registration or treat discovery as an authority grant.

PR 348 merged on November 19 and replaces `RegisteredTool` dictionaries with
opaque `Tool` objects. Each identifies one registration through a host-internal
ID; re-registering the same name cannot retarget an old handle. Discovery
creates new objects, so JavaScript `===` across calls is not registration
identity. `source` replaces `window`; schema and annotation fields may be null.
JSON serialization/spreading do not copy the attributes, and structured cloning
throws. A consumer must retain the actual host-issued handle rather than
reconstruct it from metadata. Provider origin still binds application policy;
the host handle is neither application authority nor approval evidence.

The existing helper only registers callbacks, so it needs no consumer-side
migration. Review stale-handle refusal after same-name re-registration,
nullable metadata, cross-document `source`, and cloning/serialization on a
recorded native browser plus WPT revision (`e572c0e06ac3` follows the rename).
These remain unexecuted compatibility candidates, not new mock coverage.

[Merged PR 381](https://github.com/webmachinelearning/webmcp/pull/381) updates
the separate continuation explainer to describe Blink, not the specification
API. It describes one-time tokens scoped to the same origin and tab, with a
current 30-second expiry. Cancellation leaves an unredeemed token usable;
resumption can run a callback even though its result is discarded. The
reference has no `requestToken()` or `resumeTool()` integration. If one is
introduced, validate cancellation fencing and re-check action authority before
any resumed effect; token possession is not approval or proof of no prior
effect. These are future implementation/compatibility candidates, not a new
AWG protocol requirement or a claim of independently tested Blink behavior.

## 10. Conformance scenarios

A WebMCP adapter should test at least:

- for an actual asynchronous bootstrap, readiness with multiple promises,
  rejection, host timeout, inactive documents and Permissions Policy; distinguish
  native discovery/observation behavior from permission and terminal outcomes;
- select WPT cases against the adopted specification and record tests ahead of
  it (such as whitespace-description rejection), instead of emulating them;

- optional output-schema omission, isolated copies of supplied declarations,
  propagation of host rejection, and schemas covering denial, approval pending,
  uncertain outcome, and success without changing governance dispatch;
- the same-origin reference does not forward a caller-supplied cross-origin
  exposure option to the host;
- host registration rejection, including `InvalidStateError` and
  `NotAllowedError`, propagates without a fallback tool registry;
- cancellation received while proposal evaluation is pending prevents later
  execution dispatch;
- an application denial remains a denial despite permissive tool metadata;
- absent or false `consequentialHint` does not bypass policy classification;
- `debugging: true` does not grant developer authority, bypass approval, or
  reduce evidence requirements;
- `Permissions-Policy: tools=()` prevents WebMCP use in the protected document
  tree, while enabling the feature grants no application authority;
- same-named tools from different trusted provider origins remain distinct;
- missing, caller-asserted, or ambiguous origin cannot inherit policy,
  delegation, classification, or approval from a known provider;
- provider origin never substitutes for application authorization;
- `executeTool()` receives a serializable JavaScript object rather than a
  pre-stringified JSON argument;
- a discovered `Tool.inputSchema` is a parsed JavaScript object or null,
  never a pre-stringified schema;
- a non-object or unserializable input fails before tool dispatch;
- omitted or `undefined` input becomes an empty object but still fails when the
  action contract requires fields;
- headless execution does not bypass application authorization, governance
  policy, budgets, validation, approval, or evidence requirements;
- a headless consequential action requiring human approval remains pending or
  fails closed until independent authorization evidence is verified;
- invalid inputs fail before the application side effect;
- server-side validation catches inputs accepted or altered after browser
  validation;
- writes outside the person- or application-owned allowed scope fail before a
  side effect;
- a write that would overwrite an unread intervening change fails a state
  precondition and returns only the conflict information safe for that caller;
- cancellation records whether any partial effect landed and does not imply
  rollback;
- activation and cancellation events correlate lifecycle state without being
  accepted as terminal success, no-effect, rollback, or human approval;
- unregistering a tool after dispatch does not by itself mark its in-flight
  action cancelled or prove that no side effect occurred;
- an ambiguous failure after possible dispatch triggers result reconciliation
  and does not automatically repeat a non-idempotent action;
- `NotFoundError`, `DataError`, `OperationError`, and `AbortError` map the
  platform-defined failure classes without establishing side-effect outcome or
  retry safety;
- a host-specific or future declarative waiting state remains nonterminal and
  does not establish execution success or a human approval decision;
- workflow waiting, timeout, and abandonment do not automatically retry or
  submit the form;
- a proposal tool creates no consequential side effect;
- an agent that can invoke a tool and automate the page cannot self-satisfy
  required human approval through page controls alone;
- altered arguments or target state invalidate the approval;
- expired or replayed approval fails closed;
- protocol errors and evidence do not disclose secrets.

## 11. References

- [WebMCP Draft Community Group Report](https://webmachinelearning.github.io/webmcp/)
- [WebMCP repository](https://github.com/webmachinelearning/webmcp)
- [Browser and Agent Implementation Status](https://github.com/webmachinelearning/webmcp/blob/main/implementation-status.md)
- [Chrome WebMCP Imperative API](https://developer.chrome.com/docs/ai/webmcp/imperative-api)
- [Chrome agent security considerations](https://developer.chrome.com/docs/agents/security)
- [Chrome WebMCP tool security](https://developer.chrome.com/docs/ai/webmcp/secure-tools)
- [Pull request 334: agent-level security guidance](https://github.com/webmachinelearning/webmcp/pull/334)
- [Pull request 326: cross-origin exposure and two-sided opt-in](https://github.com/webmachinelearning/webmcp/pull/326)
- [Pull request 254: optional output schemas](https://github.com/webmachinelearning/webmcp/pull/254)
- [Issue 361: reported result-serialization divergence](https://github.com/webmachinelearning/webmcp/issues/361)
- [Pull request 251: JavaScript object input for `executeTool()`](https://github.com/webmachinelearning/webmcp/pull/251)
- [Pull request 279: clarified `executeTool()` and schema value shapes](https://github.com/webmachinelearning/webmcp/pull/279)
- [Pull request 281: origin in observed tool collections](https://github.com/webmachinelearning/webmcp/pull/281)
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
- [Pull request 373: adopted readiness signalling](https://github.com/webmachinelearning/webmcp/pull/373)
- [Pull request 400: independent readiness-call accounting](https://github.com/webmachinelearning/webmcp/pull/400)
- [Pull request 404: default empty exposure list](https://github.com/webmachinelearning/webmcp/pull/404)
- [PR 375: separate generic-calling explainer](https://github.com/webmachinelearning/webmcp/pull/375)
- [Pull request 393: proposed whitespace-description rejection](https://github.com/webmachinelearning/webmcp/pull/393)
- [Issue 389: proposed frame opt-in to browser-agent exposure](https://github.com/webmachinelearning/webmcp/issues/389)
- [Issue 312: proposed page-context synchronization](https://github.com/webmachinelearning/webmcp/issues/312)
- [Pull request 296: headless browsing scenarios explicitly in scope](https://github.com/webmachinelearning/webmcp/pull/296)
- [Pull request 217: `consequentialHint`](https://github.com/webmachinelearning/webmcp/pull/217)
