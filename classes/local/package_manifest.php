<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace mod_aicoach\local;

/**
 * Read only the default organisation and its local launch targets, in manifest order.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class package_manifest {
    /** @var string In-memory base URI used to resolve relative paths. */
    public const BASE = 'https://package.invalid/';

    /**
     * Resolve a relative, static launch target within the current package.
     *
     * @param string $href Manifest or track reference.
     * @param string $base Absolute base of the containing manifest element or HTML page.
     * @return string Local relative path, or an empty string for an unsupported target.
     */
    public static function path(string $href, string $base): string {
        $href = trim($href);
        if ($href === '' || !str_starts_with($base, self::BASE) || preg_match('~^[/#?]|^[a-z][a-z0-9+.-]*:|[?#]~i', $href)) {
            return '';
        }
        try {
            $uri = \GuzzleHttp\Psr7\UriResolver::resolve(new \GuzzleHttp\Psr7\Uri($base), new \GuzzleHttp\Psr7\Uri($href));
        } catch (\InvalidArgumentException $e) {
            return '';
        }
        $path = rawurldecode(ltrim($uri->getPath(), '/'));
        if (preg_match('~(?:^|/)(?:\.{1,2})(?:/|$)|[\x00-\x1f]~', $path) || str_contains($path, '\\')) {
            return '';
        }
        return $path;
    }

    /**
     * Read the launchable items and their ancestors, excluding conditional and hidden branches.
     *
     * @param string $xml Local imsmanifest.xml.
     * @param bool $scorm Whether Moodle is serving the package through mod_scorm.
     * @return array Ordered rows with stable manifest identifiers.
     */
    public static function items(string $xml, bool $scorm): array {
        $doc = new \DOMDocument();
        if ($xml === '' || !$doc->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING) || $doc->doctype) {
            return [];
        }
        $doc->documentURI = self::BASE . 'imsmanifest.xml';
        $xp = new \DOMXPath($doc);
        $manifest = $doc->documentElement;
        if ($manifest->localName !== 'manifest' || !$manifest->namespaceURI) {
            return [];
        }
        $xp->registerNamespace('cp', $manifest->namespaceURI);
        $orgs = $xp->query('./cp:organizations/cp:organization', $manifest);
        $org = $orgs->item(0);
        if (!$org) {
            return [];
        }
        $default = $org->parentNode->getAttribute('default');
        foreach ($orgs as $candidate) {
            if ($candidate->getAttribute('identifier') === $default) {
                $org = $candidate;
                break;
            }
        }
        if ($scorm && trim($xp->evaluate('string(./cp:metadata/cp:schemaversion)', $manifest)) !== '1.2') {
            return [];
        }
        $resources = [];
        foreach ($xp->query('./cp:resources/cp:resource[@type="webcontent"]', $manifest) as $resource) {
            $resources[$resource->getAttribute('identifier')] = self::path($resource->getAttribute('href'), $resource->baseURI);
        }
        $items = [];
        $seen = [];
        $orgid = $org->getAttribute('identifier');
        foreach ($xp->query('.//cp:item', $org) as $node) {
            $id = $node->getAttribute('identifier');
            if ($id === '' || isset($seen[$id]) || count($seen) >= 1000) {
                return [];
            }
            $seen[$id] = true;
            $parent = $node->parentNode;
            $parentid = $parent === $org ? '' : $parent->getAttribute('identifier');
            if ($parent !== $org && !isset($items[$parentid])) {
                continue;
            }
            if (
                in_array(strtolower($node->getAttribute('isvisible')), ['false', '0'], true)
                    || $xp->query(
                        './*[local-name()="prerequisites" and normalize-space()!=""]|./*[local-name()="sequencing"]',
                        $node
                    )->length
            ) {
                continue;
            }
            $ref = $node->getAttribute('identifierref');
            $path = $resources[$ref] ?? '';
            $name = trim($xp->evaluate('string(./cp:title)', $node));
            $name = $name !== '' ? $name : ($path !== '' ? basename($path) : $id);
            if (strlen($name) > 1000 || ($parentid !== '' && strlen($items[$parentid]['trail']) > 4000)) {
                return [];
            }
            $trail = $parentid === '' ? $name : $items[$parentid]['trail'] . ' › ' . $name;
            $items[$id] = [
                'name' => $name, 'parent' => $parentid, 'trail' => $trail, 'path' => $path, 'ref' => $ref,
                'org' => $orgid, 'manifest' => $manifest->getAttribute('identifier'),
                'parameters' => $node->getAttribute('parameters'),
            ];
        }
        return $items;
    }
}
