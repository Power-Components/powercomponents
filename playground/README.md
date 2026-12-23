# PowerGrid playground

A small Laravel app with one job: render the docs' **Table Builder** as a real PowerGrid 7 table.
It has a single page, `GET /embed`, which the Table Builder loads in an iframe on its "Preview" tab.

- The builder sends its table description as base64url JSON (`?spec=`). It is data, never code:
  `App\Support\PlaygroundSpec` validates every key, and `App\Livewire\BuilderTable` builds the table from it.
- Rows are generated in memory. Inline edits and deletes live only in the Livewire component state. There is no database.
- Only the origins in `PLAYGROUND_DOCS_ORIGINS` may frame it (CSP `frame-ancestors`). Responses are `noindex`, and `/embed` is rate limited to 60 requests a minute per IP.

## Run it locally

```bash
composer install
npm install && npm run build
cp .env.example .env && php artisan key:generate
php artisan serve --port=8000
```

Then start the docs with the playground URL, from the repository root:

```bash
VITE_PLAYGROUND_URL=http://localhost:8000 npm run docs:dev
```

Without `VITE_PLAYGROUND_URL`, the Preview tab says "Coming soon" and the docs show only the generated code.

## Deploy

Any PHP 8.3+ host. Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, and `PLAYGROUND_DOCS_ORIGINS` to the docs origin (space separated if more than one). Build the docs with `VITE_PLAYGROUND_URL` set to the deployed playground URL.

## Tests

```bash
php artisan test
```
