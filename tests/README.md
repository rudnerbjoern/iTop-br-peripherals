# PHP tests

Run from the repository root with PHP 8.0 or later, SimpleXML, and DOM enabled.
First download the two standalone schemas used by the project's XML files:

```sh
mkdir -p .tmp/schemas/3.3
curl --fail --location https://rudnerbjoern.github.io/iTop-schema/extension.xsd -o .tmp/schemas/extension.xsd
curl --fail --location https://rudnerbjoern.github.io/iTop-schema/dist/3.3/itop_design.xsd -o .tmp/schemas/3.3/itop_design.xsd
```

PowerShell alternative:

```powershell
New-Item -ItemType Directory -Force .tmp/schemas/3.3 | Out-Null
Invoke-WebRequest https://rudnerbjoern.github.io/iTop-schema/extension.xsd -OutFile .tmp/schemas/extension.xsd
Invoke-WebRequest https://rudnerbjoern.github.io/iTop-schema/dist/3.3/itop_design.xsd -OutFile .tmp/schemas/3.3/itop_design.xsd
```

Alternatively, set `ITOP_SCHEMA_DIR` to an iTop-schema checkout containing
`extension.xsd`, the `3.3/` schemas and `dist/3.3/itop_design.xsd`. Then run:

```sh
php tests/run.php
```

On Windows, use the same command with `php.exe` if needed.
No Composer packages, database, or iTop installation are required.
The runner prints each result and exits with `0` on success or `1` on failure.

For every PR targeting `main`, CI sets up PHP 8.3 with DOM and SimpleXML,
downloads both schemas into `.tmp/schemas`, and runs the same command.
This includes PRs from forks: PHP tests use read permissions and no repository
secrets. GitHub may require maintainer approval for a fork's workflow run,
depending on repository settings. The workflow uses `pull_request` to test the
PR merge revision. Normal pushes do not execute PHP tests.
The required `PR checks` job also requires this test job to succeed; a schema
download failure fails the job. Push-only runs continue to run Gitleaks only.
For `release/*` PRs, CI also validates the `release/X.Y.Z` branch name against
the manifest and module versions, and includes that result in `PR checks`.

The release preparation tests cover all three module registrations, metadata-only
updates, internal bridge dependency updates, preserved external minimum versions,
malformed versions, version mismatches, and invalid dates. The XSD tests
validate the manifest and all three module data models against local schemas.
Missing schemas fail with setup instructions. Tests run offline after setup;
refresh the cached schemas explicitly when needed.

The module tests load the real `PeripheralsUtils` and `_Workstation` classes
with minimal in-memory iTop substitutes. They cover boolean settings, device
slots against the XML model, assignment and replacement, optional location and
cost center propagation, contact operations, and deletion cleanup.

Contact operations are recorded, not executed against a database. These tests
do not verify contact-link SQL, iTop event dispatch, attribute flags, persistence,
or installation. No dependencies are added.

The TeemIP bridge references [design.xsd](../br-peripherals-bridge-for-teemip-ip-mgmt/design.xsd)
beside its data model. This schema extends the standalone iTop 3.3 schema with
TeemIP's `AttributeMacAddress` declaration. Editors need access to the included
HTTPS URL or a cached copy. No TeemIP checkout is required.

The test resolves that URL from the local cache and validates the complete
bridge model. It checks the MAC field types on `DockingStation` and
`ConferenceSystem`, then changes both to an unknown type in memory and expects
one diagnostic per field. MAC address handling at runtime is covered by the
installed iTop integration test.

## Installed iTop integration test

Use a fresh iTop 3.3 Provider/ITIL test container with End-User Devices and the
extension selected in native Setup. Start with the Peripherals bundle alone,
then repeat with the published Cost Centers 3.3.0 bundle and with TeemIP Core
3.3.1 or later to exercise the optional bridges. Mount the Peripherals checkout
at `/extension` and run the probe inside the container:

```sh
ITOP_TEST_MODE=1 php /extension/tests/integration.php
ITOP_TEST_MODE=1 php /extension/tests/integration.php --costcenter
ITOP_TEST_MODE=1 php /extension/tests/integration.php --teemip
```

Pass both flags when both bridges are expected. The probe reads the fixture
administrator password from `ITOP_TEST_ADMIN_PASSWORD` or `ITOP_ADMIN_PASSWORD`.
It requires the disposable test database `test-db/itop_test/itop_test` or the
dedicated Peripherals fixture `db/itop_peripherals_fixture/itop`. These values
identify the database host, schema, and user. Use a fresh test database for
each installation. The probe authenticates as the fixture administrator,
checks compiled layouts and bridge selection, then inserts synthetic objects
to exercise assignment, contact and location propagation, monitor replacement,
deletion, cost center updates, and MAC and IP address persistence. Its fixture
changes are rolled back.
