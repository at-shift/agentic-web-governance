# WebMCP Reference Adapter

**Status:** Experimental, read-only reference implementation  
**Upstream:** WebMCP Draft Community Group Report, 24 December 2026  
**API:** Imperative `window.toolManager.registerTool()`

This directory demonstrates a narrow WebMCP protocol adapter around the AWG
governance kernel. It is not a browser polyfill and does not claim that every
browser implements WebMCP.

The December 24 draft registers tools through the owning window's
`toolManager`. This helper uses `document.defaultView.toolManager`.
Description, both schemas and enum annotations live in
`naturalLanguageProperties`. The site-summary tool declares
`audienceHint: "user"`. The business operation reads data and the kernel can
update governance state, so the example leaves `effectHint` at `"unknown"`.
Other unspecified hints also default to `"unknown"`. The optional output schema is cloned, with an
object schema as the default for the complete AWG outcome.

Registration passes the abort signal in the second argument of
`registerTool()`, as specified in the December 24 Draft Report. The draft
fields `exposedToOrigins` and `composedUnderAncestorOrigins` are omitted, so
both stay at their same-origin defaults. The former controls visibility to
other documents. The latter works with the `tool-composition` Permissions
Policy to control browser-agent exposure within a frame tree. The registration
signal removes the tool from future discovery.

Browsers expose discovered tools through `ToolSource`. `Tool.execute()`
delivers the parsed JSON value for model-facing tools. The browser can wrap
a rejected callback in `ToolExecutionError`, including its message and cause.
The AWG callback uses fixed public error text for unexpected exceptions and
cancellation. Expected denials and approval requests remain application
results. After dispatch, the caller must reconcile state before retrying.

The Node tests exercise registration and callback behavior with a fake
ToolManager. Native checks should record the browser build and flags and
account for WPT's first-argument registration options, which differ from
the current Draft Report's two-argument signature.
[Compatibility details](../../mappings/WEBMCP.md#2-upstream-boundary).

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
evidence. A WebMCP annotation such as `effectHint` is classification
metadata and does not replace those controls.

Run the adapter contract tests with:

```sh
npm run test:webmcp
```
