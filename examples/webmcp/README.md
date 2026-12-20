# WebMCP Reference Adapter

**Status:** Experimental, read-only reference implementation  
**Upstream:** WebMCP Draft Community Group Report, 18 December 2026  
**API:** Imperative `window.toolManager.registerTool()`

This directory demonstrates a narrow WebMCP protocol adapter around the AWG
governance kernel. It is not a browser polyfill and does not claim that every
browser implements WebMCP.

The December 18 draft places registration and readiness on the owning
window's `toolManager`. This helper uses `document.defaultView.toolManager`
so an embedded document uses its own registration context. It registers a
model-facing tool whose description, annotations and both schema objects
live in `naturalLanguageProperties`. The optional caller-supplied output
schema is cloned. When omitted, AWG declares `{ type: "object" }` for the
whole outcome, including denial, approval required and uncertain outcome.
A narrower schema must cover those outcomes as well as success.

The browser owns registration checks, schema serialization and tool
visibility. The helper leaves `exposedTo` at the same-origin default and
propagates registration errors. The registration signal removes the tool
from future discovery. Once the kernel dispatches an effect, cancellation
leaves its final outcome to application evidence and reconciliation.

The draft keeps discovery on `document.modelContext.getTools()` and moves
consumer invocation to the discovered `Tool.execute()` handle. Both belong
to the browser or consuming agent. The AWG example supplies a registered
callback, derives provenance from its document and returns a structured
application result. The draft currently JSON-serializes that result to a
string for the caller. Native execution, discovery, WPT and browser version
compatibility remain verification candidates. Chrome's November 26 guide
describes the preceding registration API. See the
[dated compatibility notes](../../mappings/WEBMCP.md#2-upstream-boundary).

## Integration

Create a configured governance kernel whose application ports re-check the
current authenticated principal, policy, budget, preconditions, and target
state. The kernel's `executeAction` port must invoke the existing application
operation rather than duplicate it.

```js
import { registerSiteSummaryTool } from "./site-summary-tool.mjs";

const registration = await registerSiteSummaryTool({
  document,
  kernel,
  applicationPrincipal: { type: "application-user", id: "user-42" },
  applicationInstanceId: "example.test",
});

// Remove discovery for future calls. This does not cancel an execution that
// has already entered the tool callback.
registration.unregister();
```

`applicationPrincipal` must be supplied from the web application's trusted
session. Agent-provided identity metadata is not an authenticated application
principal.

The example exposes one read-only `site/summary:read` action. Adding write tools
requires durable proposal storage, an independent human-authorization adapter,
idempotency or replay protection, execution-time reconstruction, and minimized
evidence. A WebMCP annotation such as `consequentialHint` is classification
metadata and does not replace those controls.

Run the adapter contract tests with:

```sh
npm run test:webmcp
```
