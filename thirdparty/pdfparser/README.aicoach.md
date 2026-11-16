# Bundled PDFParser

Upstream: [smalot/pdfparser v2.13.1](https://github.com/smalot/pdfparser/releases/tag/v2.13.1).
License: LGPL v3 or later; see LICENSE.txt and the source headers. The plugin's root LICENSE contains GPL v3.
`upstream-files.json` pins each original file by its Git blob hash.

Only the upstream runtime source, licence and Composer metadata are bundled. The single source transformation replaces
`Smalot\PdfParser` with `mod_aicoach\vendor\Smalot\PdfParser` (including escaped PHP class-name strings).
This prevents conflicts with another Moodle plugin loading a different PDFParser version.

The plugin's `pdfautoload.php` loads this isolated namespace. The native mbstring extension supplies the functions for
which upstream declares symfony/polyfill-mbstring; no Symfony classes are used. iconv and zlib are also required.
Moodle already requires these PHP extensions. No Composer installation or external executable is needed to use the ZIP.

Plugin-owned adapters in `classes/local/pdf/` impose decompression and token recursion limits, reject truncated or
unsupported stream decoding, skip image content and keep encryption checks enabled. They are separate from the bundled
source and are covered by the plugin's coding checks. The reader is limited to local File-resource main files. It does
not execute PDF JavaScript, open attachments, follow URLs or perform OCR.

To update: review the upstream release and security notes; refresh all pinned source files and the licence; apply the
namespace transformation; verify the transformed Git blob hashes against the originals; then run the real PDF fixtures
and the full Moodle/PHP matrix. Do not run Composer in this directory or replace this code with an unscoped autoloader.
