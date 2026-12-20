# WordPress MCP End-to-End Test

**Status:** Local acceptance environment

This environment verifies the reference path against real WordPress and MCP
implementations rather than test doubles.

## Pinned stack

- WordPress 7.2 (December 8 stable release)
- Official WordPress MCP Adapter 0.7.4
- MCP protocol `2026-07-28` sessionless HTTP requests
- PHP 8.3+
- MySQL 8.4+
- `agentic-web-governance-reference` from the current checkout

The setup script downloads the two upstream archives and checks their pinned
SHA-256 digests before extraction. Generated files, logs, database credentials,
WordPress salts, and Application Passwords stay in the ignored `runtime/`
directory.

The database is isolated as `agentic_web_governance_e2e`. Setup creates only
the dedicated `awg_e2e` database user and does not modify another WordPress
installation. The web server listens on `127.0.0.1:8081`.

## Acceptance boundary

`verify.php` passes only when all of these statements are true:

1. The running application is exactly WordPress 7.2 with MCP Adapter 0.7.4.
2. An unauthenticated sessionless MCP discovery request is rejected.
3. An authenticated client can list the default tools without creating a
   legacy MCP session.
4. MCP discovery includes `agentic-web-governance/site-summary`.
5. A capability-less WordPress user reaches the target Ability boundary but is
   denied by the Ability's own application permission.
6. An authorized user can execute the Ability and receives the expected public
   site summary.
7. Ten calls are allowed in the fixed window and the eleventh is denied by
   governance with `rate_limit_exceeded` evidence.
8. Each successful external call consumes one rate reservation even though the
   adapter checks permission more than once.
9. Evidence is bounded and contains no raw Ability input or output fields.
10. The accepted flow emits no PHP warning, notice, deprecation, parse error, or
    fatal error.
11. An oversized `2025-11-25` initialization request returns JSON-RPC `-32602`,
    creates no session header, and leaves session storage unchanged. This
    checks the current Adapter's storage fix, not support for old AWG stacks.
12. A test-only non-exposed Ability is registered but absent from discovery;
    it and an unknown Ability are refused with `ability_not_found` at the
    application boundary, and no private fixture metadata reaches the caller.

13. A synthetic input fixture rejects missing, wrong-type, and out-of-range
    arguments before permission, governance policy, or execution callbacks.
14. Direct Core and MCP executions receive the same normalized integer input;
    repeated MCP permission probes cause one policy reservation and one execution.
15. Normalized input cannot bypass native permission denial, and a current
    `2026-07-28` request without its version header still receives HTTP 400.

16. The combined `required_capabilities`/callback fixture preserves native
    denial through direct Core, native REST HTTP, and MCP calls; missing `read`
    skips the permission callback, policy reservation, and effect on MCP.
17. Direct Core and MCP reject a label made empty by sanitization. Validation
    observes both original and effective input; no permission or effect follows.
18. MCP authorizes and executes the sanitized value with one policy reservation;
    native REST returns the same prepared value for an authorized principal.

19. Malformed legacy initialization parameters receive `-32602` with the
    expected and actual types, without issuing a session identifier.
20. A thrown callback returns a fixed tool error with no private exception
    text in the response. The fixture's recorded effect persists and the
    invocation consumes one policy reservation.

The input fixture uses synthetic observations and a separate test gate, not the
shipped allowlist or production audit store. It demonstrates the 0.7.4 tool
path and selected native 7.2 preparation/capability cases, not prompt coverage,
hostile transport conformance, or general runtime schema bounds.

The test-only must-use plugin lowers the MCP Adapter's transport and execute
wrapper baselines from `read` to the `exist` pseudo-capability only after
Application Password authentication establishes a WordPress principal.
Anonymous requests receive `do_not_allow`. This does not grant the target
Ability: it lets the E2E test prove that the target WordPress
`permission_callback` remains authoritative. The fixture is installed only in
this ignored local runtime.

## Run

MySQL must already be listening on `127.0.0.1:3306`. The harness connects as
`root` with no password by default; set `AWG_E2E_MYSQL_ROOT_PASSWORD` when
needed.
PHP must include `curl`, `mysqli`, and `pdo_mysql`. When the default `php` does
not, set `AWG_E2E_PHP` to a suitable PHP executable during setup; the selected
absolute path is recorded in the ignored runtime and reused by later commands.

```sh
npm run e2e:wordpress:setup
npm run e2e:wordpress:start
npm run e2e:wordpress:verify
npm run e2e:wordpress:stop
```

For example:

```sh
AWG_E2E_PHP=/path/to/php npm run e2e:wordpress:setup
```

`setup` and `start` are idempotent for the owned runtime. `stop` reads the PID
file and refuses to terminate a process that does not match this server.

The E2E environment is intentionally local-only. It is not a deployment recipe
and does not add compatibility paths for WordPress 6.9 or 7.0.

When the pinned WordPress version changes, setup refuses an older cached core
instead of silently accepting it or overwriting it. Stop the owned E2E server,
move `runtime/wordpress` to a private backup, and rerun setup. Keep
`runtime/credentials.json` private and in place so setup can reuse the isolated
database. The installer and acceptance verifier both check the exact core
version; a historical `ACCEPTED` run is not evidence for a newly pinned stack.

## Historical local verification: 2026-11-24 (Asia/Tokyo)

WordPress 7.1.5 / MCP Adapter 0.7.2 returned `ACCEPTED` with PHP 8.3.36 and
MySQL 8.4.9. All 3,783 official Core checksums matched; the downloaded Adapter
ZIP matched its GitHub asset SHA-256. Setup's cached-older-Core refusal was
also verified. The review used a temporary checkout and a separate database
and account on local MySQL to preserve the existing runtime. Installer defaults
remain unchanged. No public WordPress installation was modified.

The new input cases cover the default Adapter's tool/execute-Ability route;
there is no prompt-path, OAuth, native WebMCP, or WordPress 7.2 acceptance claim.


## Historical local verification: 2026-12-13 (Asia/Tokyo)

WordPress 7.2 / MCP Adapter 0.7.3 returned `ACCEPTED` with PHP 8.3.36 and
MySQL 8.4.9. All 4,127 files in the official Core checksum manifest matched;
the Adapter ZIP matched its published GitHub asset SHA-256. Both archives are
pinned in `setup.sh`; installation and verification assert the exact versions.
The cached-older-Core refusal was checked before any installation changes.

The review used a temporary checkout, separate database and account, retaining
the original ignored runtime. Fresh setup exposed a test-fixture ordering bug:
the MU fixture now waits until the reference gate class is available, so it can
load before plugin activation. Installer database defaults are unchanged.

The new assertions cover the combined capability/callback registration and
changed-value sanitization cases above. Capability-only registration,
revocation mid-invocation, Core query privacy/output shapes, post-effect error
recovery, resources, prompts, STDIO, OAuth and native WebMCP still need separate
verification. This acceptance is scoped to this loopback HTTP read-only path;
no production site was deployed or patched and no AISVS conformance is claimed.


## Latest local verification 2026-12-20 (Asia/Tokyo)

WordPress 7.2 with official MCP Adapter 0.7.4 returned `ACCEPTED` on isolated
loopback HTTP using PHP 8.3.36. The archives matched the prior verified Core
SHA-256 and the new Adapter release asset SHA-256. The run used a temporary
checkout and a fresh database and account.

The added cases cover the default tool wrapper's client-facing exception
redaction and the malformed initialize response. A failure arriving after the
fixture recorded an effect demonstrates why the client must reconcile outcomes
before retrying. Durable recovery, log retention policies, prompt/resource
redaction, STDIO, OAuth and official MCP conformance remain separate checks.
