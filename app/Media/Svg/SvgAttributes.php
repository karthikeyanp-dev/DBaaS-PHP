<?php

namespace App\Media\Svg;

use enshrined\svgSanitize\data\AttributeInterface;

/**
 * The SVG attributes a drawing may keep: geometry, paint, text and the filters of SvgTags. No event handlers.
 */
final class SvgAttributes implements AttributeInterface
{
    /**
     * @return array<string>
     */
    public static function getAttributes(): array
    {
        return [
            'id', 'class', 'style', 'transform', 'x', 'y', 'x1', 'y1', 'x2', 'y2', 'cx', 'cy', 'r', 'rx', 'ry', 'fx', 'fy',
            'fr', 'd', 'points', 'width', 'height', 'viewbox', 'preserveaspectratio', 'fill', 'fill-opacity', 'fill-rule',
            'stroke', 'stroke-dasharray', 'stroke-dashoffset', 'stroke-linecap', 'stroke-linejoin', 'stroke-miterlimit',
            'stroke-opacity', 'stroke-width', 'opacity', 'color', 'stop-color', 'stop-opacity', 'offset', 'gradientunits',
            'gradienttransform', 'spreadmethod', 'clip-path', 'clip-rule', 'clippathunits', 'mask', 'mask-type',
            'maskunits', 'maskcontentunits', 'patternunits', 'patterncontentunits', 'patterntransform', 'filter',
            'filterunits', 'primitiveunits', 'color-interpolation-filters', 'in', 'in2', 'result', 'mode', 'type',
            'values', 'operator', 'radius', 'k1', 'k2', 'k3', 'k4', 'dx', 'dy', 'stddeviation', 'flood-color',
            'flood-opacity', 'tablevalues', 'slope', 'intercept', 'amplitude', 'exponent', 'display', 'visibility',
            'overflow', 'isolation', 'mix-blend-mode', 'paint-order', 'vector-effect', 'shape-rendering',
            'text-rendering', 'image-rendering', 'font-family', 'font-size', 'font-style', 'font-weight',
            'letter-spacing', 'word-spacing', 'text-anchor', 'dominant-baseline', 'href', 'xlink:href', 'xml:space',
        ];
    }
}
