# Model Context Protocol Mapping

**Mapping version:** Draft 0.1  
**Protocol baseline:** MCP 2026-07-28  
**Last reviewed:** 2026-12-06

## 1. Purpose

This document maps MCP concepts to the protocol-neutral Agentic Web Governance
core. It does not define or implement MCP.

For WordPress, the official WordPress MCP Adapter owns Ability-to-MCP exposure
and transport behavior. A reference implementation should integrate with that
project rather than ship a parallel MCP server.

## 2. Responsibility boundary

| Concern | MCP / MCP implementation | Governance core |
|---|---|---|
| Protocol messages and versioning | Owns | Does not redefine |
| Tools, resources, prompts | Owns protocol representation | Evaluates governed application actions |
| Transport routing | Owns | Consumes validated context |
| Client authentication claims | Validates according to MCP authorization | Uses claims without conflating identities |
| User consent interaction | Provides protocol mechanisms | Determines policy and approval requirements |
| Tool execution | Invokes implementation handler | Requires policy and application authorization |
| Tasks extension | Provides asynchronous protocol model | Maps only when a concrete internal work model exists |
| Skills extension | Discovers and reads workflow instructions and files | Treats loaded content as untrusted input; does not grant tool or application authority |
| Audit and evidence | May provide observability | Owns governance decision and execution evidence |

### 2.1 Extension maturity and compatibility

Final Process [SEP-3392](https://modelcontextprotocol.io/seps/3392-extension-lifecycle)
defines Experimental, Beta, and Stable stages. Skills, Tasks, and Events are
currently Beta; Final SEP status does not imply Stable extension behavior or complete
SDK support. Beta contracts may change incompatibly. Before adding an
integration, record its core revision and exact extension specification, and
verify schema, negotiation, outcome, and authorization compatibility. Stable
behavior is fixed within one core revision, not across all future revisions.

The [extensions overview](https://modelcontextprotocol.io/extensions/overview)
also documents initialization-based negotiation used by older implementations.
That guidance does not modify released schemas or expand this mapping's
2026-07-28 baseline. No Tasks, Skills, or legacy negotiation adapter is added
merely because a capability appears in a support matrix.

[Final SEP-3415](https://modelcontextprotocol.io/seps/3415-events-extension),
merged November 19, specifies the optional Beta Events extension for MCP
2026-07-28 and later. Subscription delivery carries untrusted payloads under
the same application principal; an event is not a new permission grant or a
terminal result. Future integrations must test subscription authorization,
cursor/replay handling, and signed webhook delivery where used. No event
runtime or adapter is present in AWG.

Merged [PR 3516](https://github.com/modelcontextprotocol/modelcontextprotocol/pull/3516)
corrects examples and error descriptions in the current/draft documentation:
invalid tool arguments use `isError`, while malformed call requests use a
protocol error. Auth-extension examples correct token-endpoint exchanges and
issuer-bound client assertions. The reference uses Application Passwords and
implements no OAuth issuer/client role, so those remain integration candidates,
not authentication coverage from its local E2E.

The [November 11 release-cycle announcement](https://blog.modelcontextprotocol.io/posts/mcp-release-cycle/)
targets March 30, 2027 under a six-month cadence. This is release planning,
not a new wire revision or an instruction to upgrade existing clients now.

The [November 10 file-transfer introduction](https://blog.modelcontextprotocol.io/posts/exploring-file-uploads-and-downloads-in-mcp/)
describes optional experimental `io.modelcontextprotocol/files`, without a
reference implementation yet. If an integration becomes concrete, review
destination approval, cross-origin credential isolation, upload-state binding,
replay controls, and authoritative completion. A transfer ticket or HTTP success
does not establish application authorization or completion of the business
action. AWG adds no file adapter or requirement from this proposal.

The November 29 review records merged PRs 3586/3587: examples now carry
subscription IDs and the appropriate `subscriptions/listen` selection, distinguish
supported multi-select enum arrays in elicitation, and use version-specific
links. These clarify the current contract rather than introduce a wire
revision. AWG has no subscription, elicitation or sampling adapter to migrate.
The published [release-cycle page](https://modelcontextprotocol.io/community/release-cycle)
and roadmap describe the six-month cadence and next release planning, not a
shipped replacement for MCP 2026-07-28.

Merged [PR 3537](https://github.com/modelcontextprotocol/modelcontextprotocol/pull/3537)
clarifies opaque-token validation in the published authorization tutorial:
issuer validation APIs/SDKs or introspection can validate tokens; `active`
alone is insufficient without the intended audience and future expiry. Missing
scope produces authorization/step-up handling rather than treating a valid
token as unauthenticated, and introspection outages remain availability errors.
Future OAuth integrations must test those distinctions and expiry-bounded
caches. This changes no selected wire revision and is not OAuth coverage from
AWG's Application Password E2E.

## 3. Request mapping

An MCP tool invocation maps as follows:

| MCP value | Core value | Notes |
|---|---|---|
| Server and endpoint | `application` / adapter context | Not an authenticated user by itself |
| Client identity metadata | `client_identity` | Retain issuer and validation status |
| Tool name | `capability` mapping | Mapping must be deterministic and authorized |
| Tool arguments | `canonical_arguments` | Validate against application schema |
| Request metadata | protocol/trace/authorization context | Exclude non-authoritative metadata from request hash |
| Result or error | execution outcome | Sanitize before evidence |

MCP client identity is not automatically agent identity. MCP authorization is
not automatically delegation to a specific application action.

The merged optional-`_meta` restoration in PR 3469 targets the next draft's
sampling, elicitation, and roots types; it does not rewrite the pinned
2026-07-28 wire schema. Treat it as a future SDK/adapter compatibility candidate,
not permission to promote metadata into application authority or approval.

## 4. Discovery

Use MCP's own discovery and tool/resource/prompt mechanisms. Do not introduce a
parallel universal discovery document.

For WordPress, Ability exposure remains opt-in through the official MCP Adapter.
Governance may further hide or deny an exposed Ability, but must not imply that
all discoverable tools are safe for every user or context.

Tool descriptions and annotations are untrusted inputs unless they come from a
trusted, validated server and application source. They are not substitutes for
authorization policy.

Merged PR 3185 corrects the current and draft `find_resource` composition
example. For a schema selecting mutually exclusive fields, type-check all
supplied fields outside the selection branches and test mixed, wrongly typed
fields as well as valid single-field input. A nonmatching `oneOf` branch can
fail on a type error while another branch succeeds. This is schema-authoring
guidance, not a changed JSON Schema algorithm or a discovered AWG bypass; the
reference does not copy the affected example.

## 5. Authorization and consent

The MCP 2026-07-28 specification includes authorization hardening and emphasizes
user consent and control. Governance implementations should:

- use standards-compatible MCP authorization mechanisms;
- validate issuer and client claims through the MCP layer;
- keep application principal, client, and agent identities distinct;
- require application authorization for the mapped capability;
- separately evaluate delegated authority and external transmission;
- avoid becoming a general-purpose authorization server unless explicitly
  designed and reviewed as one.

Protocol-level user interaction is a way to collect input or confirmation. It
does not decide which actions require approval or how approvals are persisted,
authorized, expired, or evidenced.

The November 8 authorization-guide revision foregrounds Client ID Metadata
Documents, marks Dynamic Client Registration deprecated, and uses current SDK
examples with issuer, audience, scope, and origin checks. This is published
integration guidance, not a new core revision or a new AWG authorization
adapter. Review it when implementing such a client; the WordPress reference
continues to use its existing authenticated application-principal boundary.

## 6. Multi Round-Trip Requests

MCP Multi Round-Trip Requests can carry additional input or confirmation over a
stateless request flow.

When used for governance approval:

1. The initial tool call becomes an immutable proposal.
2. The server returns an input-required response through the MCP mechanism.
3. The client presents a structured review to the user.
4. The response is bound to the original canonical action.
5. Application permission and governance are re-checked on retry.
6. Execution and evidence remain implementation responsibilities.

The client must not be trusted to preserve the proposal unchanged without
server-side request binding.

The December 25 clarification keeps the original `Mcp-Method` and
`Mcp-Name` on an MRTR retry. Use the request body's `inputResponses` or
`requestState` to distinguish it. An approval-only empty form has an empty
accepted content object, so the application still needs its independent
approval evidence. [MCP PR 3688](https://github.com/modelcontextprotocol/modelcontextprotocol/pull/3688).

## 7. Statelessness and replay

The 2026-07-28 protocol core is stateless at the transport level. Governance
state such as pending actions, approvals, delegations, evidence, and budgets may
still be durable application state.

Every request must carry or resolve the context needed for policy. Implementers
must add application-level replay controls for non-idempotent actions and must
not rely on a transport session as the authorization boundary.

A [November 12 issue-3394 report](https://github.com/modelcontextprotocol/modelcontextprotocol/issues/3394#issuecomment-6833074067)
separates effect count, parameter binding, and result recovery on one author's
endpoint: same-key retries executed again, while receipt lookup required the
original run ID. The fixture did not inject a lost response. It is unreplicated
implementation evidence, not adopted protocol behavior or a new AWG test
result. A receipt digest alone therefore cannot establish replay protection
or recovery after the identifying response is lost.

## 8. Header-based routing

MCP method and name headers can support routing, metering, and early policy.
They must be validated against the parsed request and mapped application
capability. A gateway decision based only on attacker-controlled headers is not
sufficient authorization.

## 9. Tasks extension

MCP Tasks is an optional extension for long-running work. The governance core
should map Tasks only after an implementation has a concrete internal work
handle and lifecycle.

Protocol task IDs must not become the canonical governance identity without a
mapping that preserves:

- initiating request and authority;
- policy and delegation version;
- approval state;
- cancellation and expiry semantics;
- evidence correlation.

## 10. Skills extension

The official MCP Skills extension (`io.modelcontextprotocol/skills`) is
published for protocol revision 2026-07-28 or later, and SEP-2640 is Final. It
uses MCP Resources to discover and read a skill's `SKILL.md` and supporting
files. SDK and host support remains incomplete, so the governance core does not
require this extension or add a parallel skill transport.

An integration that supports MCP Skills MUST preserve the originating server
identity and skill URI together. A skill name is only a label and MUST NOT be
used as a unique identity across servers. Manifest digests establish consistency
with the serving endpoint, not trustworthiness or authority.

Skill instructions, metadata, scripts, references, and nested skills are
untrusted input. Loading a skill MUST NOT by itself:

- grant application permission, delegated authority, or tool access;
- satisfy a required human approval or strong-authentication step;
- authorize host-side code execution, filesystem access, or external
  transmission;
- extend approval to changed, added, dynamic, or cross-server content.

Where the host supports skill approval, approval SHOULD bind the originating
server, skill URI, and complete manifest. Changed content requires fresh review
under the extension's rules. Every consequential tool invocation or external
effect that follows the instructions still traverses the ordinary AWG policy,
application authorization, approval, replay, and evidence boundaries.

See the [MCP Skills extension](https://modelcontextprotocol.io/extensions/skills/overview)
and [SEP-2640](https://modelcontextprotocol.io/seps/2640-skills-extension).

## 11. Error mapping

Policy and application errors should map to stable MCP-safe responses without
exposing stack traces, secrets, private capability metadata, or rule internals.

Useful semantic categories include:

```text
authentication required
application permission denied
governance denied
approval required
strong authentication required
delegation expired or out of scope
rate or budget exceeded
invalid input
capability unavailable
execution failed
```

## 12. Conformance notes

An MCP adapter mapping is compatible with Draft 0.1 only if every governed tool
execution follows the same core policy, approval, and evidence path as other
adapters and application authorization remains mandatory.

MCP resources or prompts that only return data may still cross sensitive data
boundaries. Implementations must document whether and how they are governed.

An implementation that loads MCP Skills must also test that same-named skills
from different servers remain distinct, manifest changes invalidate retained
approval, untrusted skill content cannot grant itself authority, and nested or
cross-server reads require the host controls defined by the extension.
