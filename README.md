# Mercado Pago enrolment for Moodle (Argentina)

> **Base de código:** este plugin está basado en `mpcheckoutpro` (Enrol Mercado Pago Colombia) y adaptado para Argentina.

Moodle enrolment plugin that connects paid courses with [Mercado Pago Argentina](https://www.mercadopago.com.ar/) Checkout (Checkout Pro / Preferences API). Payments are in **ARS** (Argentine pesos) only.

This plugin is **not** a multi-country or “LATAM” gateway. It is scoped to Argentina (`mercadopagoar`).

### Lineage

This plugin takes `mpcheckoutpro` (Enrol Mercado Pago Colombia) as its starting point. The original community plugin was aimed at **Colombia** (default currency **COP**, locale `es-CO`), not at Latin America in general. This project refocuses that base for **Argentina**: ARS, `es-AR`, and Mercado Pago credentials from [mercadopago.com.ar](https://www.mercadopago.com.ar/).

### Maintainer / Contact

- Juan Pablo Giecco - `jpgiecco@gmail.com`

## Supported Moodle versions

Moodle 4.0 through 4.5 (see `version.php` for the exact `supported` list).

## Requirements

- PHP extensions: curl, json, mbstring, xml (see `environment.xml`)
- Mercado Pago application credentials (Access Token; Public Key for the checkout button)
- [Mercado Pago PHP SDK](https://www.mercadopago.com.ar/developers) (`mercadopago/dx-php` v3), installed via Composer in this plugin directory:

```bash
cd enrol/mercadopagoar
composer install --no-dev
```

## Installation

1. Copy or install this plugin as `enrol/mercadopagoar` (component `enrol_mercadopagoar`).
2. Visit **Site administration → Notifications** to complete the database install.
3. Enable the plugin under **Site administration → Plugins → Enrolments → Manage enrol plugins**.
4. Open **Settings** and enter your Mercado Pago credentials and notification URL (IPN/webhook).
5. In each paid course: **Course administration → Users → Enrolment methods → Add method → Mercado Pago AR**.

## Contributing / Moodle plugins directory

Plugin frankenstyle name: **enrol_mercadopagoar**  
Install path: **enrol/mercadopagoar**

When submitting to [moodle.org/plugins](https://moodle.org/plugins/), use the enrolment plugin type. Ensure CI passes (`moodle-plugin-ci`) and that `thirdpartylibs.xml` lists bundled libraries.

## License

GPL v3 or later. See [LICENSE](LICENSE).
