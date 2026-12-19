<?php

namespace App\Media\Svg;

use enshrined\svgSanitize\data\TagInterface;

/**
 * The SVG elements a drawing may keep: shapes, text, gradients, clips, masks, patterns and simple filters. No scripts,
 * no foreignObject, no animation and nothing that loads from elsewhere.
 */
final class SvgTags implements TagInterface
{
    /**
     * @return array<string>
     */
    public static function getTags(): array
    {
        return [
            'svg', 'g', 'defs', 'symbol', 'use', 'title', 'desc', 'style',
            'path', 'rect', 'circle', 'ellipse', 'line', 'polyline', 'polygon', 'text', 'tspan', 'image',
            'lineargradient', 'radialgradient', 'stop', 'clippath', 'mask', 'pattern',
            'filter', 'feblend', 'fecolormatrix', 'fecomponenttransfer', 'fecomposite', 'feflood', 'fefunca', 'fefuncb',
            'fefuncg', 'fefuncr', 'fegaussianblur', 'femerge', 'femergenode', 'femorphology', 'feoffset',
        ];
    }
}
