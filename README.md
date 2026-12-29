# JasperReportBundle

A Symfony bundle that integrates the JasperReports Server REST client
[hboie/jasper-rest-client](https://github.com/hboie/JasperRestClient) into the
Symfony service container. It provides services for running reports, accessing
the repository and importing/exporting resources, plus console commands for
common repository tasks.

## Requirements

- PHP >= 8.1
- Symfony 6.4 or 7.x
- A running JasperReports Server (REST API `rest_v2`)

For older Symfony versions (2–5), use the releases up to v1.x of this bundle.

[Installation](#installation)<br>
[Configuration](#configuration)<br>
[Basic Usage](#basic_usage)<br>
[Search Resource Command](#search_resource_command)<br>
[Export Resource Command](#export_resource_command)<br>
[Import Resource Command](#import_resource_command)<br>
[Copying Resources between different Servers](#copying_resources)<br>

## <a name="installation"></a>Installation

Add the bundle to your project:

```shell
composer require hboie/jasper-report-bundle
```

If the bundle is not registered automatically by Symfony Flex, add it to
`config/bundles.php`:

```php
return [
    // ...
    Hboie\JasperReportBundle\HboieJasperReportBundle::class => ['all' => true],
];
```

## <a name="configuration"></a>Configuration

Create the configuration file `config/packages/hboie_jasper_report.yaml`:

```yaml
hboie_jasper_report:
    host:      '%env(HBOIE_JASPER_REPORT_HOST)%'
    username:  '%env(HBOIE_JASPER_REPORT_USERNAME)%'
    password:  '%env(HBOIE_JASPER_REPORT_PASSWORD)%'
    org_id:    '%env(HBOIE_JASPER_REPORT_ORGID)%'
```

and the corresponding entries in your `.env` (local values belong in
`.env.local`, which is not committed):

```
HBOIE_JASPER_REPORT_HOST=http://localhost:8080/jasperserver
HBOIE_JASPER_REPORT_USERNAME=jasperadmin
HBOIE_JASPER_REPORT_PASSWORD=jasperadmin
HBOIE_JASPER_REPORT_ORGID=
```

`host` is required; `username`, `password` and `org_id` are optional
(`org_id` is only relevant for multi-tenant/commercial editions).

Additional options:

```yaml
hboie_jasper_report:
    # ...
    timeout: 50    # timeout for REST requests (in seconds)
```

## <a name="basic_usage"></a>Basic Usage

The bundle supports autowiring, so you can type-hint the services directly in
your controllers or services:

```php
use Hboie\JasperReportBundle\ReportService;
use Symfony\Component\HttpFoundation\Response;

public function report(ReportService $reportService): Response
{
    $report = $reportService->runReport('/reports/TestReport', 'pdf');

    $response = new Response($report);
    $response->headers->set('Content-type', 'application/pdf');
    $response->headers->set('Content-Disposition', 'inline; filename=Report.pdf');
    $response->headers->set('Cache-Control', 'must-revalidate');

    return $response;
}
```

Available services (with autowiring aliases):

| Service ID | Class | Purpose |
|---|---|---|
| `jasperreport.client` | `Jaspersoft\Client\Client` | Direct access to the underlying REST client |
| `jasperreport.reportservice` | `Hboie\JasperReportBundle\ReportService` | Run reports, read input controls |
| `jasperreport.repositoryservice` | `Hboie\JasperReportBundle\RepositoryService` | Search/read/write repository resources |
| `jasperreport.importexportservice` | `Hboie\JasperReportBundle\ImportExportService` | Import/export resources as ZIP archives |

The connection to the JasperReports Server is created lazily on first use, so
simply booting the application (or running unrelated console commands) does not
open a connection.

## <a name="search_resource_command"></a>Search Resource Command

With `jasper:repository:search` you can search resources on the JasperReports
server:

```shell
php bin/console jasper:repository:search <Criteria> <Detail>
```

**Criteria:** search criteria<br>
**Detail:** show details (optional)<br>
If no detail value is given, only the URIs of the resources will be listed. If
a detail value greater than 0 is given, full data will be displayed.

## <a name="export_resource_command"></a>Export Resource Command

With the `jasper:export:resource` command, a given resource will be exported
from the JasperReports server and downloaded to a ZIP archive file:

```shell
php bin/console jasper:export:resource <UriOfResource> <Filename> <SkipDependentResources>
```

**UriOfResource:** URI of the resource that should be downloaded<br>
**Filename:** filename of the local target file<br>
**SkipDependentResources:** if set to "true", dependent resources, e.g. the
database connection of a report, will be skipped.<br>

## <a name="import_resource_command"></a>Import Resource Command

With the `jasper:import:resource` command, a previously exported resource can
be imported to a JasperReports server:

```shell
php bin/console jasper:import:resource <Filename> <IncludebrokenDependencies>
```

**Filename:** filename of the local import file<br>
**IncludebrokenDependencies:** if set to "true", for resources with broken
dependencies (e.g. exported with the option `SkipDependentResources`) the
import process attempts to import the resource by resolving dependencies with
local resources.<br>

## <a name="tests"></a>Tests

The bundle ships with a PHPUnit test suite (`tests/`):

- **Wiring tests** (`BundleInitializationTest`) boot a minimal Symfony kernel
  and verify the container configuration, service wiring, autowiring aliases
  and command registration. They do **not** connect to a JasperReports Server
  (the client is created lazily) and can run anywhere.
- **Command integration tests** (`CommandIntegrationTest`) run the console
  commands against a real JasperReports Server. If the server is not
  reachable, these tests are skipped automatically. They write to the
  repository, so do _not_ run them against a production server!

A suitable disposable test server can be set up with Docker using
[hboie/docker-jasperserver-ce](https://github.com/hboie/docker-jasperserver-ce)
and [hboie/jasperserver-ce-deploy](https://github.com/hboie/jasperserver-ce-deploy).
Any default installation is sufficient – the sample data (`JRS_LOAD_SAMPLES`)
is **not** required, the tests only use the `/reports` folder that every
installation provides.

The connection settings default to `http://localhost:8080/jasperserver` with
`jasperadmin`/`jasperadmin` and can be overridden via the environment
variables `JASPER_HOST`, `JASPER_USER` and `JASPER_PASSWORD` (see
`phpunit.xml`).

Running the tests requires the sibling checkout of
[hboie/jasper-rest-client](https://github.com/hboie/JasperRestClient) (the
`composer.json` references it as a path repository at `../JasperRestClient`):

```shell
composer install
vendor/bin/phpunit
```

## <a name="copying_resources"></a>Copying Resources between different Servers

You can use the export and import resource commands to copy resources from one
server to another, e.g. between different stages of an application. Use the
`SkipDependentResources` option when exporting a resource and the
`IncludebrokenDependencies` option when importing it on the second server to
avoid that the database connection is overwritten on the target server.

Take care that the export and import keys on both servers are adjusted. Read
https://community.jaspersoft.com/documentation/tibco-jasperreports-server-security-guide/v7/using-custom-keys
for further information on how to use custom keys.

Create key store:

```shell
keytool -genseckey -keystore ./mystore -storetype jceks -storepass <storepass> -keyalg AES -keysize 128 -alias importExportEncSecret -keypass <keypass>
```

Copy store to JasperReports server's buildomatic directory:

```shell
cp ./mystore /opt/jasperreports-server-cp-7.8.0/buildomatic/
```

Go to the buildomatic directory as root user and import the key to the
JasperReports server:

```shell
./js-import.sh --input-key --keystore ./mystore --storepass <storepass> --keyalias importExportEncSecret --keypass <keypass>
```

Restart the JasperReports server application or reboot the server.
