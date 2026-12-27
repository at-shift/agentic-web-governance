// SPDX-License-Identifier: GPL-2.0-or-later

import assert from "node:assert/strict";
import Ajv2020 from "ajv/dist/2020.js";

import {
  WebMcpAdapterError,
  registerGovernedWebMcpTool,
} from "../examples/webmcp/governed-tool-adapter.mjs";
import {
  registerSiteSummaryTool,
  siteSummaryAction,
} from "../examples/webmcp/site-summary-tool.mjs";

function fakeDocument() {
  const registrations = new Map();
  const documentObject = {
    location: { href: "https://example.test/dashboard?agent=1" },
    registrations,
    defaultView: {
      toolManager: {
        async registerTool(tool, options = {}) {
          assert.equal(this, documentObject.defaultView.toolManager);
          const properties = tool.naturalLanguageProperties;
          assert.equal(typeof properties.description, "string");
          assert.equal(typeof properties.inputSchema, "object");
          assert.equal(typeof properties.outputSchema, "object");
          assert.equal(Object.hasOwn(tool, "description"), false);
          registrations.set(tool.name, tool);
          options.signal?.addEventListener(
            "abort",
            () => registrations.delete(tool.name),
            { once: true },
          );
        },
      },
    },
  };
  return documentObject;
}

function kernelWith({ proposal, execution }) {
  const calls = { proposed: [], executed: [] };
  return {
    calls,
    async propose(action) {
      calls.proposed.push(structuredClone(action));
      return structuredClone(proposal);
    },
    async execute(proposalId) {
      calls.executed.push(proposalId);
      return structuredClone(execution);
    },
  };
}

async function register(documentObject, kernel, overrides = {}) {
  return registerGovernedWebMcpTool({
    document: documentObject,
    kernel,
    name: "reference_tool",
    description: "Exercises the WebMCP governance boundary.",
    annotations: { effectHint: "none" },
    validateInput: () => true,
    buildAction: ({ input, context }) => ({ input, context }),
    ...overrides,
  });
}

let passed = 0;

await assert.rejects(
  () =>
    register(
      {
        location: { href: "https://example.test/" },
        modelContext: {
          registerTool() { assert.fail("Legacy registration was attempted"); },
        },
      },
      kernelWith({}),
    ),
  (error) =>
    error instanceof WebMcpAdapterError && error.code === "WEBMCP_UNAVAILABLE",
);
passed += 1;

{
  const documentObject = fakeDocument();
  const kernel = kernelWith({});
  const hostRegister = documentObject.defaultView.toolManager.registerTool;
  let registrationOptions;
  documentObject.defaultView.toolManager.registerTool = async function (tool, options) {
    registrationOptions = options;
    assert.equal(Object.hasOwn(tool, "signal"), false);
    assert.equal(Object.hasOwn(tool, "exposedToOrigins"), false);
    assert.equal(Object.hasOwn(tool, "composedUnderAncestorOrigins"), false);
    return hostRegister.call(this, tool, options);
  };
  // Keep both draft defaults even when application callers pass origin lists.
  await register(documentObject, kernel, {
    exposedToOrigins: ["https://other.test"],
    composedUnderAncestorOrigins: ["https://other.test"],
    annotations: undefined,
  });
  assert.deepEqual(Object.keys(registrationOptions), ["signal"]);
  assert.deepEqual(
    documentObject.registrations.get("reference_tool").naturalLanguageProperties.annotations,
    { effectHint: "unknown", outputTrustHint: "unknown", audienceHint: "unknown" },
  );
  assert.deepEqual(
    documentObject.registrations.get("reference_tool")
      .naturalLanguageProperties.outputSchema,
    { type: "object" },
  );
  assert.deepEqual(kernel.calls.proposed, []);
  assert.deepEqual(kernel.calls.executed, []);
}
passed += 1;

for (const [proposalStatus, executionStatus, expectedStatus] of [
  ["denied", undefined, "denied"],
  ["pending_approval", undefined, "approval_required"],
  ["ready", "executed", "succeeded"],
  ["ready", "failed", "outcome_uncertain"],
]) {
  const documentObject = fakeDocument();
  const kernel = kernelWith({
    proposal: {
      status: proposalStatus,
      proposal_id: "schema-proposal",
      reason_codes: ["POLICY_RESULT"],
    },
    execution: {
      status: executionStatus,
      proposal_id: "schema-proposal",
      reason_codes: ["EXECUTION_RESULT"],
      result: { name: "Example" },
    },
  });
  const outputSchema = {
    type: "object",
    properties: {
      awg_version: { const: 1 },
      status: {
        enum: ["denied", "approval_required", "succeeded", "outcome_uncertain"],
      },
      reason_codes: { type: "array", items: { type: "string" } },
    },
    required: ["awg_version", "status", "reason_codes"],
  };
  await register(documentObject, kernel, { outputSchema });
  const tool = documentObject.registrations.get("reference_tool");
  assert.deepEqual(tool.naturalLanguageProperties.outputSchema, outputSchema);
  assert.notEqual(tool.naturalLanguageProperties.outputSchema, outputSchema);
  outputSchema.properties.status.enum.push("caller-mutated");
  assert.equal(
    tool.naturalLanguageProperties.outputSchema.properties.status.enum.includes("caller-mutated"),
    false,
  );

  const validate = new Ajv2020({ strict: true }).compile(tool.naturalLanguageProperties.outputSchema);
  const result = await tool.execute({});
  assert.equal(result.status, expectedStatus);
  assert.equal(validate(result), true, JSON.stringify(validate.errors));
  assert.equal(kernel.calls.executed.length, proposalStatus === "ready" ? 1 : 0);
  passed += 1;
}

{
  const documentObject = fakeDocument();
  const kernel = kernelWith({});
  const failure = new TypeError("Host rejected output schema");
  documentObject.defaultView.toolManager.registerTool = async (tool) => {
    assert.deepEqual(tool.naturalLanguageProperties.outputSchema, { type: "object" });
    throw failure;
  };
  await assert.rejects(
    () => register(documentObject, kernel, { outputSchema: { type: "object" } }),
    (error) => error === failure,
  );
  assert.equal(documentObject.registrations.size, 0);
  assert.deepEqual(kernel.calls.proposed, []);
  assert.deepEqual(kernel.calls.executed, []);
}
passed += 1;

// Registration failures belong to the real host. The adapter must propagate
// them, never fall back to a parallel registry that bypasses the browser gate.
for (const name of ["InvalidStateError", "NotAllowedError"]) {
  const documentObject = fakeDocument();
  const kernel = kernelWith({});
  const failure = new DOMException("Host rejected registration", name);
  documentObject.defaultView.toolManager.registerTool = async () => {
    throw failure;
  };
  await assert.rejects(
    () => register(documentObject, kernel),
    (error) => error === failure,
  );
  assert.equal(documentObject.registrations.size, 0);
  assert.deepEqual(kernel.calls.proposed, []);
  assert.deepEqual(kernel.calls.executed, []);
  passed += 1;
}

{
  const documentObject = fakeDocument();
  const controller = new AbortController();
  let startProposal;
  let finishProposal;
  const proposing = new Promise((resolve) => {
    startProposal = resolve;
  });
  const resumeProposal = new Promise((resolve) => {
    finishProposal = resolve;
  });
  let executionCount = 0;
  const kernel = {
    async propose() {
      startProposal();
      await resumeProposal;
      return { status: "ready", proposal_id: "cancelled-before-dispatch" };
    },
    async execute() {
      executionCount += 1;
    },
  };
  await register(documentObject, kernel);
  const invocation = documentObject.registrations
    .get("reference_tool")
    .execute({}, { signal: controller.signal });
  await proposing;
  controller.abort(
    new DOMException("Cancelled during policy evaluation", "AbortError"),
  );
  finishProposal();
  await assert.rejects(invocation, (error) => error.name === "AbortError");
  assert.equal(executionCount, 0);
}
passed += 1;

{
  const documentObject = fakeDocument();
  const kernel = kernelWith({
    proposal: {
      status: "ready",
      proposal_id: "proposal-1",
      reason_codes: ["READ_ALLOWED"],
    },
    execution: {
      status: "executed",
      proposal_id: "proposal-1",
      reason_codes: ["EXECUTE_ALLOWED"],
      result: { name: "Example" },
    },
  });
  const registration = await register(documentObject, kernel);
  const tool = documentObject.registrations.get("reference_tool");
  assert.equal(registration.ownerOrigin, "https://example.test");
  assert.deepEqual(tool.naturalLanguageProperties.annotations, {
    effectHint: "none",
    outputTrustHint: "unknown",
    audienceHint: "unknown",
  });

  const result = await tool.execute({ origin: "https://attacker.test" });
  assert.equal(result.status, "succeeded");
  assert.deepEqual(result.result, { name: "Example" });
  assert.equal(
    kernel.calls.proposed[0].context.owner_origin,
    "https://example.test",
  );
  registration.unregister();
  assert.equal(documentObject.registrations.has("reference_tool"), false);
}
passed += 1;

{
  const documentObject = fakeDocument();
  const controller = new AbortController();
  let markExecutionStarted;
  let finishExecution;
  const executionStarted = new Promise((resolve) => {
    markExecutionStarted = resolve;
  });
  const executionMayFinish = new Promise((resolve) => {
    finishExecution = resolve;
  });
  const kernel = {
    async propose() {
      return {
        status: "ready",
        proposal_id: "proposal-dispatched",
        reason_codes: ["READ_ALLOWED"],
      };
    },
    async execute() {
      markExecutionStarted();
      await executionMayFinish;
      return {
        status: "executed",
        proposal_id: "proposal-dispatched",
        reason_codes: ["EXECUTE_ALLOWED"],
        result: { completed: true },
      };
    },
  };
  await register(documentObject, kernel);
  const invocation = documentObject.registrations
    .get("reference_tool")
    .execute({}, { signal: controller.signal });
  await executionStarted;
  controller.abort(new DOMException("cancelled", "AbortError"));
  finishExecution();
  const result = await invocation;
  assert.equal(result.status, "succeeded");
  assert.deepEqual(result.result, { completed: true });
}
passed += 1;

{
  const documentObject = fakeDocument();
  const kernel = kernelWith({
    proposal: {
      status: "denied",
      proposal_id: "proposal-2",
      reason_codes: ["POLICY_DENIED"],
    },
  });
  await register(documentObject, kernel);
  const result = await documentObject.registrations
    .get("reference_tool")
    .execute({});
  assert.equal(result.status, "denied");
  assert.deepEqual(result.reason_codes, ["POLICY_DENIED"]);
  assert.deepEqual(kernel.calls.executed, []);
}
passed += 1;

{
  const documentObject = fakeDocument();
  const kernel = kernelWith({
    proposal: {
      status: "pending_approval",
      proposal_id: "proposal-3",
      reason_codes: ["WRITE_REQUIRES_REVIEW"],
    },
  });
  await register(documentObject, kernel);
  const result = await documentObject.registrations
    .get("reference_tool")
    .execute({});
  assert.equal(result.status, "approval_required");
  assert.deepEqual(kernel.calls.executed, []);
}
passed += 1;

{
  const documentObject = fakeDocument();
  const kernel = kernelWith({});
  await register(documentObject, kernel, {
    validateInput: () => ["INPUT_REJECTED_BY_APPLICATION"],
  });
  const result = await documentObject.registrations
    .get("reference_tool")
    .execute({});
  assert.equal(result.status, "denied");
  assert.deepEqual(result.reason_codes, ["INPUT_REJECTED_BY_APPLICATION"]);
  assert.deepEqual(kernel.calls.proposed, []);
}
passed += 1;

{
  const documentObject = fakeDocument();
  const kernel = kernelWith({
    proposal: {
      status: "ready",
      proposal_id: "proposal-4",
      reason_codes: ["READ_ALLOWED"],
    },
    execution: {
      status: "failed",
      proposal_id: "proposal-4",
      reason_codes: ["EXECUTION_FAILED"],
    },
  });
  await register(documentObject, kernel);
  const result = await documentObject.registrations
    .get("reference_tool")
    .execute({});
  assert.equal(result.status, "outcome_uncertain");
  assert.deepEqual(result.reason_codes, ["EXECUTION_FAILED"]);
}
passed += 1;

{
  const documentObject = fakeDocument();
  const kernel = kernelWith({ proposal: { status: "ready", proposal_id: "throwing" } });
  const privateFailure = new Error("Internal callback diagnostic");
  const effects = [];
  kernel.execute = async (proposalId) => {
    effects.push(proposalId);
    throw privateFailure;
  };
  await register(documentObject, kernel);
  const tool = documentObject.registrations.get("reference_tool");
  await assert.rejects(() => tool.execute({}), (error) => {
    assert.equal(error.name, "OperationError");
    assert.equal(error.message, "WebMCP tool callback failed.");
    assert.notEqual(error, privateFailure);
    assert.equal(error.cause, undefined);
    return true;
  });
  assert.deepEqual(effects, ["throwing"]);
}
passed += 1;

{
  const documentObject = fakeDocument();
  const kernel = kernelWith({
    proposal: {
      status: "ready",
      proposal_id: "proposal-5",
      reason_codes: ["READ_ALLOWED"],
    },
    execution: {
      status: "executed",
      proposal_id: "proposal-5",
      reason_codes: ["EXECUTE_ALLOWED"],
      result: {},
    },
  });
  await register(documentObject, kernel);
  const controller = new AbortController();
  controller.abort(new Error("Private cancellation detail"));
  await assert.rejects(
    () =>
      documentObject.registrations
        .get("reference_tool")
        .execute({}, { signal: controller.signal }),
    (error) => error?.name === "AbortError" && error.message === "WebMCP invocation aborted.",
  );
  assert.deepEqual(kernel.calls.proposed, []);
}
passed += 1;

{
  const documentObject = fakeDocument();
  const kernel = kernelWith({
    proposal: {
      status: "ready",
      proposal_id: "proposal-6",
      reason_codes: ["READ_ALLOWED"],
    },
    execution: {
      status: "executed",
      proposal_id: "proposal-6",
      reason_codes: ["EXECUTE_ALLOWED"],
      result: { name: "Example" },
    },
  });
  await registerSiteSummaryTool({
    document: documentObject,
    kernel,
    applicationPrincipal: { type: "application-user", id: "user-42" },
    applicationInstanceId: "example.test",
    outputSchema: { type: "object" },
  });
  assert.deepEqual(
    documentObject.registrations.get("agentic_web_governance_site_summary")
      .naturalLanguageProperties.outputSchema,
    { type: "object" },
  );
  assert.deepEqual(
    documentObject.registrations.get("agentic_web_governance_site_summary")
      .naturalLanguageProperties.annotations,
    { effectHint: "unknown", outputTrustHint: "unknown", audienceHint: "user" },
  );
  const result = await documentObject.registrations
    .get("agentic_web_governance_site_summary")
    .execute({ fields: ["name", "url"] });
  assert.equal(result.status, "succeeded");
  assert.deepEqual(kernel.calls.proposed[0],
    siteSummaryAction({
      input: { fields: ["name", "url"] },
      context: {
        protocol: "webmcp",
        owner_origin: "https://example.test",
        tool_name: "agentic_web_governance_site_summary",
      },
      applicationPrincipal: { type: "application-user", id: "user-42" },
      applicationInstanceId: "example.test",
    }),
  );
}
passed += 1;

console.log(`WebMCP adapter JavaScript: ${passed} passed`);
