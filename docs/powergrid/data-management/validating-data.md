---
title: Validating Data
description: Validate editOnClick() updates with Livewire rules() and display field errors in PowerGrid tables.
---

# Validating Data

[[toc]]

Define Livewire `rules()` on your table component and call `$this->validate()` inside [`onPluginUpdated()`](/powergrid/data-management/editing-data#handling-updates) before persisting changes.

Because the Editable plugin stores submitted values at `$this->{$field}[$id]`, rules target `{field}.*` (e.g. `name.*`).

<DataManagementPreview demo="validating" />

## Rules & Error Display

```php [app/Livewire/ProductTable.php]
public function rules(): array
{
    return [
        'name.*' => ['required', 'string', 'max:130'],
    ];
}

public function onPluginUpdated(string $plugin, string $event, array $params): void
{
    $this->validate();

    Product::query()->find($params['id'])->update([
        $params['field'] => $params['value'],
    ]);
}
```

To render `@error($field . '.' . $id)` next to `editOnClick()` cells, add `'show_error_bag' => true` to `config/livewire-powergrid.php` (this key is not included in the published config file by default):

```php [config/livewire-powergrid.php]
'show_error_bag' => true,
```

## Validating Custom Field Components

If you render a Blade component inside a [custom field](/powergrid/data-management/formatting-data#transforming-data), pass the bag error directly into the component:

```php [app/Livewire/ProductTable.php]
->add('product_review', function ($product) {
    $error = $this->getErrorBag()->getMessages()['product_review.' . $product->id][0] ?? null;

    return new HtmlString(
        Blade::render('<x-editable :id="$id" :error="$error" />', ['id' => $product->id, 'error' => $error])
    );
});
```
