# blockberg/core

Reads and renders block content in PHP: the `<!-- wp:… -->` HTML that the block editor saves. No framework, no other
packages.

For the editor itself take the package of your framework, which brings this one along:
[`blockberg/laravel`](https://github.com/ShareableStudio/blockberg/blob/v1.0.0/packages/laravel/README.md), [`blockberg/symfony`](https://github.com/ShareableStudio/blockberg/blob/v1.0.0/packages/symfony/README.md) or
[`blockberg/yii3`](https://github.com/ShareableStudio/blockberg/blob/v1.0.0/packages/yii3/README.md).

```
composer require blockberg/core
```

PHP 8.4.1 – 8.6.

```php
use Blockberg\Core\Blockberg;

echo Blockberg::render($post->content);

foreach (Blockberg::parse($post->content) as $block) {
    echo $block->name; // core/paragraph
}
```

`render()` prints saved HTML as it is stored. **If not every author is trusted, give it a sanitizer**: see
[Output safety](https://github.com/ShareableStudio/blockberg/blob/v1.0.0/docs/output-safety.md). For styles on your pages see [Front-end CSS](https://github.com/ShareableStudio/blockberg/blob/v1.0.0/docs/frontend-css.md).

## Blocks rendered by PHP

A block whose output is not saved, such as a list of latest posts, is a class that implements
`Blockberg\Core\Renderer\DynamicBlockInterface`. Give a `Blockberg\Core\Registry\BlockRegistry` that holds it as the second argument of
`render()`. To give the block an editor side too, make it a Floe: see [Blockberg Floes](https://github.com/ShareableStudio/blockberg/blob/v1.0.0/docs/floes.md).

## Uploads

`Blockberg\Core\Media\MediaValidator` checks an upload by its content; a `MediaStorageInterface` stores it. The
framework packages have both: see [Upload safety](https://github.com/ShareableStudio/blockberg/blob/v1.0.0/docs/upload-safety.md).

## Licence

MIT
